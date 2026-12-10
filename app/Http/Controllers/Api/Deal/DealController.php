<?php

namespace App\Http\Controllers\Api\Deal;

use App\Http\Controllers\Controller;
use App\Http\Requests\Deal\UpdateDealRequest;
use App\Http\Resources\Deal\DealResource;
use App\Http\Resources\Deal\DealKanbanCardResource;
use App\Models\Deal;
use App\Models\Lead;
use App\Models\Stage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\LeadHistory;
use App\Http\Resources\Deal\DealHistoryResource;
use App\Events\DealUpdated;
use App\Helpers\DealHistoryHelper;
use App\Helpers\ApiResponse;
use App\Http\Requests\Deal\CheckStageRequirementsRequest;
use App\Http\Requests\Deal\UpdatePartialRequest;
use App\Services\DealStageValidator;
use App\Services\DealStageValidatorService;
use Illuminate\Support\Facades\Log; 
use App\Models\DealDocument;
use App\Models\DealParty;
use App\Models\User;
use App\Helpers\ImageHelper;
use App\Http\Requests\Deal\UpdatePropertyRequest;
use App\Http\Resources\Deal\PropertyDocumentResource;
use App\Models\DealProperty;
use App\Support\DealCommissionDistribution;
use App\Support\Listing\ListingSellerParty;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\UploadedFile;
use Carbon\Carbon;
class DealController extends Controller
{
    /**
     * Broadcasting is a best-effort, real-time side channel (e.g. Pusher rejects
     * any event whose payload exceeds 10KB). A failure here must never roll back
     * or fail the actual deal update, so every dispatch goes through this helper.
     */
    private function broadcastDealUpdate(Deal $deal, string $actionType, ?int $userId = null, ?array $changes = null, bool $toOthers = false): void
    {
        try {
            $pending = broadcast(new DealUpdated($deal, $actionType, $userId, $changes));
            if ($toOthers) {
                $pending->toOthers();
            }
        } catch (\Throwable $e) {
            Log::error('Failed to broadcast deal update', [
                'deal_id' => $deal->id,
                'action_type' => $actionType,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * When a deal's stage moves to that deal type's "Lost" stage, sync the linked lead
     * to the "Lost Lead" stage (id 2) as well.
     */
    private function syncLeadStageOnDealLost(Deal $deal, int $newStageId): void
    {
        if (!$deal->lead_id) {
            return;
        }

        $targetStage = Stage::find($newStageId);
        if (!$targetStage) {
            return;
        }

        $isLost = ($deal->deal_type === 'primary' && (int) $targetStage->order === 6)
            || (in_array($deal->deal_type, ['secondary', 'rental'], true) && (int) $targetStage->order === 8);

        if ($isLost) {
            \App\Models\Lead::where('id', $deal->lead_id)->update(['stage_id' => 2]);
        }
    }

    /**
     * 1. جلب كل الصفقات مع فلترة متقدمة
     *
     * Full DealResource shape is preserved for any REST/list consumers. Collection
     * priming + detail-graph eager loads avoid per-row assignment-history, user,
     * listing/area, and party-document queries (same priming pattern as Kanban).
     */
    public function index(Request $request)
    {
        // Same light user graph as getDealsGroupedByStage — formatLeadUser / hierarchy.
        $userEager = [
            'roles:id,name',
            'employeeProfile.companyBranch:id,name',
            'employeeProfile.designation:id,name',
            'parent:id,name,display_name,avatar,parent_id,status,background_id',
            'parent.roles:id,name',
        ];

        // List/index only — do NOT merge Deal::detailGraphRelations() here.
        // Six-level area trees, listing.agent graphs, and party documents belong on
        // GET /deals/{id} (show). DealListView needs thumbs, area labels, party names,
        // commission fields, and stage/agent chips — not SPA/EOI document blobs.
        $areaParents = 'parent.parent.parent.parent.parent';
        $with = [
            'lead:id,lead_name,email,work_phone,converted_at',
            'stage:id,name,color,order,deal_type,stage_type',
            'parties',
            'properties.propertyType:id,name',
            'properties.area.'.$areaParents,
            'properties.listing:id,reference_number,unit_number,status,number_of_bedrooms,size_sqft,price,selling_price,hero_image_path,property_type_id',
            'properties.listing.firstGalleryImage',
            'properties.listing.propertyType:id,name',
            'listing:id,reference_number,hero_image_path,area_id,agent_id',
            'listing.firstGalleryImage',
            'listing.agent:id,name,display_name',
        ];

        $orderBy = $request->get('order_by', 'created_at');
        $allowedOrder = [
            'created_at',
            'updated_at',
            'deal_total_amount',
            'deal_name',
            'deal_number',
            'won_date',
            'spa_date',
            'booking_date',
            'mou_date',
            'status',
        ];
        if (! in_array($orderBy, $allowedOrder, true)) {
            $orderBy = 'created_at';
        }
        $orderDir = strtolower((string) $request->get('order_dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        $deals = Deal::with($with)
            ->with([
                'responsiblePerson' => fn ($q) => $q->with($userEager),
                'addedBy' => fn ($q) => $q->with($userEager),
            ])
            ->visibleFor(auth()->user())
            ->filter($request)
            ->orderBy($orderBy, $orderDir)
            ->paginate($request->get('per_page',15));

        try {
            DealResource::primeForCollection($deals->getCollection());
            DealKanbanCardResource::warmCardUsers($deals->getCollection());
            DealResource::enableListMode();

            return response()->json([
                'success' => true,
                'data' => DealResource::collection($deals),
                'meta' => [
                    'total' => $deals->total(),
                    'current_page' => $deals->currentPage(),
                    'last_page' => $deals->lastPage()
                ]
            ]);
        } finally {
            DealResource::disableListMode();
            DealResource::clearCollectionPrime();
        }
    }

    /**
     * 2. جلب صفقة واحدة بالتفصيل
     */
    public function show(Deal $deal)
    {
        if (!auth()->user()->canViewDeal($deal)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 403);
        }

        $deal->load(Deal::withDetailGraph([
            'lead',
            'stage',
            'responsiblePerson',
            'parties.documents',
            'documents',
            'properties',
        ]));

        return response()->json([
            'success' => true,
            'data' => new DealResource($deal)
        ]);
    }

    /**
     * 3. تحديث صفقة
     */
    public function update(UpdateDealRequest $request, Deal $deal)
    {
        if (!$this->authorizeAccess($deal)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 403);
        }

        DB::beginTransaction();
        try {
            $changes = [];
            $oldDeal = $deal->getOriginal();

            // تحديث البيانات الأساسية فقط (الحقول العامة)
            $deal->update($request->only([
                'deal_name',
                'deal_total_amount',
                'deal_commission',
                'agent_share',
                'company_share',
                'property_link',
                'lost_reason',
                'listing_id',
                  'eoi_date', 'booking_date', 'spa_date', 
            'security_deposit_date', 'mou_date', 'noc_date'
            ]));

            if ($deal->getChanges()) {
                $changes['deal'] = [
                    'old' => $oldDeal,
                    'new' => $deal->getChanges()
                ];
            }

            // تحديث الـ Properties
            if ($request->has('properties')) {
                $this->syncProperties($deal, $request->properties);
                $changes['properties'] = 'updated';
            } else {
                // listing_id may have changed above.
                ListingSellerParty::reconcile($deal->fresh());
            }

            // تحديث الـ Parties — only parties that belong to this deal
            if ($request->filled('parties')) {
                foreach ($request->parties as $partyData) {
                    if (empty($partyData['id'])) {
                        continue;
                    }
                    $party = $deal->parties()->whereKey($partyData['id'])->first();
                    if (!$party || ! ListingSellerParty::canSee(auth()->user(), $party)) {
                        continue;
                    }

                    $oldParty = $party->getOriginal();
                    $partyPayload = collect($partyData)->except(['id', 'deal_id'])->all();
                    $party->update($partyPayload);

                    if ($party->getChanges()) {
                        $changes['parties'][] = [
                            'party_id' => $party->id,
                            'type' => $party->party_type,
                            'old' => $oldParty,
                            'new' => $party->getChanges()
                        ];
                    }
                }
            }

            // رفع المستندات
            if ($request->hasFile('documents')) {
                foreach ($request->file('documents') as $index => $file) {
                    $docData = $request->documents[$index];

                    // Only attach to a party of this deal the viewer may see.
                    if (! empty($docData['deal_party_id'])) {
                        $targetParty = $deal->parties()->whereKey($docData['deal_party_id'])->first();
                        if (! $targetParty || ! ListingSellerParty::canSee(auth()->user(), $targetParty)) {
                            continue;
                        }
                    }

                    $storagePath = "deals/{$deal->id}/{$docData['category']}";
                    
                    $isImage = in_array($file->getMimeType(), ['image/jpeg', 'image/png', 'image/jpg', 'image/gif', 'image/webp']);
                    
                    if ($isImage) {
                        $imageOptions = [
                            'quality' => 80,
                            'max_width' => 1920,
                            'max_height' => 1080,
                            'watermark' => ['enabled' => false]
                        ];
                        $result = ImageHelper::compressAndConvertToWebP($file, $storagePath, $imageOptions);
                        $filePath = $result['path'];
                        $fileSize = $result['compressed_size'] ?? $file->getSize();
                    } else {
                        $path = \App\Support\Brand\BrandIsolation::storeInDirectory($file, $storagePath);
                        $filePath = $path;
                        $fileSize = $file->getSize();
                    }
            
                    DealDocument::create([
                        'deal_id' => $deal->id,
                        'deal_party_id' => $docData['deal_party_id'] ?? null,
                        'document_category' => $docData['category'],
                        'document_type' => $docData['type'],
                        'file_name' => $file->getClientOriginalName(),
                        'file_path' => $filePath,
                        'file_size' => $fileSize,
                        'mime_type' => $file->getMimeType(),
                        'uploaded_by' => auth()->id()
                    ]);
                }
                $changes['documents_uploaded'] = count($request->file('documents'));
            }

            // تسجيل التاريخ
            if (!empty($changes)) {
                DealHistoryHelper::log($deal->id, [
                    'action' => 'updated',
                    'changes' => $changes,
                    'user_id' => auth()->id()
                ]);
            }

            $deal->load(Deal::withDetailGraph([
                'stage',
                'parties',
                'documents',
                'responsiblePerson',
                'properties',
            ]));

            $this->broadcastDealUpdate($deal, 'updated', null, null, true);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Deal updated successfully',
                'data' => new DealResource($deal)
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to update deal',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * 4. جلب الصفقات مجمعة حسب المرحلة (للكانبان)
     */
    public function getDealsGroupedByStage(Request $request)
    {
        $user = auth()->user();
        $perPage = max(1, (int) $request->input('per_page', 10));

        $stages = Stage::where('stage_type', 'deal')
            ->when($request->deal_type, fn ($q) => $q->where('deal_type', $request->deal_type))
            ->orderBy('deal_type')
            ->orderBy('order')
            ->get();

        if ($stages->isEmpty()) {
            return response()->json([
                'success' => true,
                'data' => [],
            ]);
        }

        $stageIds = $stages->pluck('id')->all();

        // Shared filter/permission base — counts and ID pages reuse this instead of
        // per-stage count() + paginate() (which was ~3 queries × N stages).
        $baseQuery = Deal::query()
            ->visibleFor($user)
            ->filter($request)
            ->whereIn('stage_id', $stageIds);

        // Count and total amount per stage in one grouped query (board header + stage headers).
        $totalsByStage = (clone $baseQuery)
            ->reorder()
            ->toBase()
            ->selectRaw('stage_id, COUNT(*) as cnt, COALESCE(SUM(deals.deal_total_amount), 0) as amount')
            ->groupBy('stage_id')
            ->get()
            ->keyBy('stage_id');
        $countsByStage = $totalsByStage->map(fn ($row) => (int) $row->cnt);
        $amountsByStage = $totalsByStage->map(fn ($row) => (float) $row->amount);

        // ID-first: top (per_page + 1) deal ids per stage via window (MySQL 8+).
        $rankedQuery = (clone $baseQuery)
            ->reorder()
            ->select('deals.id', 'deals.stage_id')
            ->selectRaw(
                'ROW_NUMBER() OVER (PARTITION BY deals.stage_id ORDER BY deals.updated_at DESC, deals.id DESC) as rn'
            );

        // SoftDeletes must not wrap the outer fromSub (subquery has no deleted_at).
        $rankedRows = Deal::query()
            ->withoutGlobalScopes()
            ->fromSub($rankedQuery, 'ranked_deals')
            ->where('rn', '<=', $perPage + 1)
            ->orderBy('stage_id')
            ->orderBy('rn')
            ->get(['id', 'stage_id', 'rn']);

        $idsByStage = [];
        foreach ($stages as $stage) {
            $idsByStage[$stage->id] = [];
        }
        foreach ($rankedRows as $row) {
            $idsByStage[(int) $row->stage_id][] = (int) $row->id;
        }

        $pageIds = [];
        foreach ($idsByStage as $stageId => $ids) {
            $pageIds = array_merge($pageIds, array_slice($ids, 0, $perPage));
        }
        $pageIds = array_values(array_unique($pageIds));

        // Kanban cards only — hover/formatLeadUser needs light user graph (not parent×3 + docs/properties).
        $userEager = [
            'roles:id,name',
            'employeeProfile.companyBranch:id,name',
            'employeeProfile.designation:id,name',
            'parent:id,name,display_name,avatar,parent_id,status,background_id',
            'parent.roles:id,name',
        ];

        $dealsById = $pageIds === []
            ? collect()
            : Deal::query()
                ->whereIn('id', $pageIds)
                ->with([
                    'lead:id,lead_name,email,work_phone,converted_at',
                    'stage:id,name,color,order,deal_type,stage_type',
                    'responsiblePerson' => fn ($q) => $q->with($userEager),
                    'addedBy' => fn ($q) => $q->with($userEager),
                    // buyer_name only — documents belong on GET /deals/{id}
                    'parties:id,deal_id,party_type,party_role,first_name,last_name',
                ])
                ->get()
                ->keyBy('id');

        try {
            DealKanbanCardResource::primeForCollection($dealsById->values());
            DealKanbanCardResource::warmCardUsers($dealsById->values());

            $result = $stages->map(function ($stage) use ($idsByStage, $dealsById, $countsByStage, $amountsByStage, $perPage) {
                $stageIdList = $idsByStage[$stage->id] ?? [];
                $hasMoreFromIds = count($stageIdList) > $perPage;
                $pageStageIds = array_slice($stageIdList, 0, $perPage);

                $stageDeals = collect($pageStageIds)
                    ->map(fn ($id) => $dealsById->get($id))
                    ->filter()
                    ->values();

                $totalCount = (int) ($countsByStage[$stage->id] ?? 0);

                return [
                    'stage_id' => $stage->id,
                    'stage_name' => $stage->name,
                    'stage_color' => $stage->color,
                    'deal_type' => $stage->deal_type,
                    'order' => $stage->order,
                    'deals_count' => $totalCount,
                    'total_count' => $totalCount,
                    'total_amount' => round((float) ($amountsByStage[$stage->id] ?? 0), 2),
                    'current_page' => 1,
                    'per_page' => $perPage,
                    'deals' => DealKanbanCardResource::collection($stageDeals)->resolve(),
                    // Match LengthAwarePaginator::hasMorePages() for page 1.
                    'has_more_pages' => $hasMoreFromIds || $totalCount > $perPage,
                ];
            })->values();
        } finally {
            DealKanbanCardResource::clearCollectionPrime();
        }

        return response()->json([
            'success' => true,
            'data' => $result,
        ]);
    }

    /**
     * جلب صفقات مرحلة معينة مع Pagination
     */
    public function getDealsByStage(Request $request)
    {
        $user = auth()->user();
        
        $request->validate([
            'stage_id' => 'required|exists:stages,id',
            'page' => 'integer|min:1',
            'per_page' => 'integer|min:1|max:100'
        ]);
        
        $stageId = $request->stage_id;
        $page = $request->input('page', 1);
        $perPage = $request->input('per_page', 10);

        $userEager = [
            'roles:id,name',
            'employeeProfile.companyBranch:id,name',
            'employeeProfile.designation:id,name',
            'parent:id,name,display_name,avatar,parent_id,status,background_id',
            'parent.roles:id,name',
        ];
        
        $dealsQuery = Deal::with([
            'lead:id,lead_name,email,work_phone,converted_at',
            'stage:id,name,color,order,deal_type,stage_type',
            'responsiblePerson' => fn ($q) => $q->with($userEager),
            'addedBy' => fn ($q) => $q->with($userEager),
            'parties:id,deal_id,party_type,party_role,first_name,last_name',
        ])
        ->visibleFor($user)
        ->filter($request)
        ->where('stage_id', $stageId)->orderBy('updated_at','desc');
        
        $deals = $dealsQuery->paginate($perPage, ['*'], 'page', $page);

        try {
            DealKanbanCardResource::primeForCollection($deals->getCollection());
            DealKanbanCardResource::warmCardUsers($deals->getCollection());
            $cardData = DealKanbanCardResource::collection($deals->getCollection())->resolve();
        } finally {
            DealKanbanCardResource::clearCollectionPrime();
        }
        
        return response()->json([
            'success' => true,
            'data' => $cardData,
            'current_page' => $deals->currentPage(),
            'last_page' => $deals->lastPage(),
            'per_page' => $deals->perPage(),
            'total' => $deals->total(),
            'has_more_pages' => $deals->hasMorePages()
        ]);
    }

    /**
     * تعيين شخص مسؤول للصفقة
     */
    public function assignResponsiblePerson(Request $request, Deal $deal): JsonResponse
    {
        try {
            $user = auth()->user();

            if (!($user->hasRole(['super_admin','admin', 'manager', 'team_lead', 'branch_admin']))) {
                return ApiResponse::error('You are not authorized to assign responsible person', 403);
            }

            // The deal being reassigned must already be in the caller's own hierarchy —
            // otherwise a team_lead could "steal" another team's deal by reassigning it
            // to one of their own subordinates.
            if (!$this->authorizeAccess($deal)) {
                return ApiResponse::error('You are not authorized to reassign this deal', 403);
            }

            $responsiblePerson = \App\Support\Brand\BrandIsolation::findUserInCurrentBrand($request->responsible_person_id);
            if (! $responsiblePerson) {
                return ApiResponse::error('User not found', 404);
            }

            // branch_admin may hand a deal to an agent in any branch (same list as the
            // ?context=deal responsible-person picker).
            if (!($user->hasRole('admin') || $user->hasRole('super_admin') || $user->hasRole('branch_admin'))) {
                $subordinatesIds = $user->hasRole('branch_admin')
                    ? $user->getBranchAdminSubordinateIds()
                    : $user->getAllSubordinatesIds();
                if (!in_array($request->responsible_person_id, $subordinatesIds)) {
                    return ApiResponse::error('You can only assign responsible person from your team', 403);
                }
            }

            $oldPerson = \App\Support\Brand\BrandIsolation::findUserInCurrentBrand($deal->responsible_person_id);

            $deal->update([
                'responsible_person_id' => $request->responsible_person_id,
                'last_stage_change_at' => now(),
                'revert' => null,
            ]);
            
            $changes = [
                'old_person_id' => $oldPerson?->id,
                'old_person' => $oldPerson?->name,
                'new_person' => $responsiblePerson?->name
            ];
            
            $this->broadcastDealUpdate($deal, 'assigned', null, $changes);
            
            DealHistoryHelper::log($deal->id, [
                'action' => 'assigned',
                'old_person_id' => $oldPerson?->id,
                'old_person' => $oldPerson?->name,
                'new_person' => $responsiblePerson?->name
            ]);

            return ApiResponse::success(
                new DealResource($deal->load(['responsiblePerson', 'stage'])),
                'Responsible person assigned successfully'
            );
        } catch (\Exception $e) {
            return ApiResponse::error('Failed to assign responsible person: ' . $e->getMessage());
        }
    }

    /**
     * تاريخ الصفقة
     */
    public function history(Request $request, $dealId)
    {
        $deal = Deal::find($dealId);
        if (!$deal) {
            return response()->json([
                'success' => false,
                'message' => 'Deal not found'
            ], 404);
        }

        if (!$this->authorizeAccess($deal)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $query = LeadHistory::where('deal_id', $dealId)
            ->when($deal->lead_id, function($q) use($deal) {
                $q->orWhere('lead_id', $deal->lead_id);
            })
            ->with(['user:id,name,avatar', 'deal:id,deal_name,source,responsible_person_id', 'deal.responsiblePerson:id,name,parent_id']);
        
        if ($request->filled('search')) {
            $searchTerm = trim((string) $request->search);
            $query->where(function($q) use ($searchTerm) {
                $q->where('changes->action', 'LIKE', "%{$searchTerm}%")
                  ->orWhereRaw('CAST(changes AS CHAR) LIKE ?', ["%{$searchTerm}%"])
                  ->orWhereHas('user', function($userQuery) use ($searchTerm) {
                      $userQuery->where('name', 'LIKE', "%{$searchTerm}%");
                  })
                  ->orWhereHas('deal', function($dealQuery) use ($searchTerm) {
                      $dealQuery->where('deal_name', 'LIKE', "%{$searchTerm}%")
                          ->orWhere('source', 'LIKE', "%{$searchTerm}%")
                        //   ->orWhere('unit_no', 'LIKE', "%{$searchTerm}%")
                          ->orWhereHas('responsiblePerson', function ($userQuery) use ($searchTerm) {
                              $userQuery->where('name', 'LIKE', "%{$searchTerm}%");
                          });
                  })
                  ->orWhereRaw("JSON_EXTRACT(changes, '$.old_stage') LIKE ?", ["%{$searchTerm}%"])
                  ->orWhereRaw("JSON_EXTRACT(changes, '$.new_stage') LIKE ?", ["%{$searchTerm}%"])
                  ->orWhereRaw("JSON_EXTRACT(changes, '$.old_person') LIKE ?", ["%{$searchTerm}%"])
                  ->orWhereRaw("JSON_EXTRACT(changes, '$.new_person') LIKE ?", ["%{$searchTerm}%"]);
            });
        }

        $actionFilter = $request->input('action', $request->input('event_type'));
        if (!empty($actionFilter)) {
            $query->where('changes->action', $actionFilter);
        }

        $createdBy = $request->input('user_id', $request->input('created_by'));
        if (!empty($createdBy)) {
            $query->where('user_id', $createdBy);
        }

        if ($request->filled('from_date')) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }

        if ($request->filled('date')) {
            $datePreset = (string) $request->date;
            switch ($datePreset) {
                case 'today':
                    $query->whereDate('created_at', now()->toDateString());
                    break;
                case 'yesterday':
                    $query->whereDate('created_at', now()->subDay()->toDateString());
                    break;
                case 'this_week':
                    $query->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()]);
                    break;
                case 'this_month':
                    $query->whereYear('created_at', now()->year)->whereMonth('created_at', now()->month);
                    break;
                case 'current_quarter':
                    $query->whereBetween('created_at', [now()->firstOfQuarter(), now()->lastOfQuarter()]);
                    break;
                case 'last_week':
                    $query->whereBetween('created_at', [now()->subWeek()->startOfWeek(), now()->subWeek()->endOfWeek()]);
                    break;
                case 'last_30_days':
                    $query->where('created_at', '>=', now()->subDays(30));
                    break;
                case 'last_60_days':
                    $query->where('created_at', '>=', now()->subDays(60));
                    break;
                default:
                    break;
            }
        }

        $perPage = $request->input('per_page', 10);
        $histories = $query->latest()->paginate($perPage);

        return ApiResponse::success([
            'items' => DealHistoryResource::collection($histories),
            'pagination' => [
                'current_page' => $histories->currentPage(),
                'last_page'    => $histories->lastPage(),
                'per_page'     => $histories->perPage(),
                'total'        => $histories->total(),
                'next_page'    => $histories->nextPageUrl(),
                'prev_page'    => $histories->previousPageUrl(),
            ]
        ], 'Deal History retrieved successfully');
    }

    /**
     * تسجيل مشاهدة الصفقة في التاريخ
     */
    public function view_history($id)
    {
        try {
            $deal = Deal::find($id);
            if (!$deal) {
                return ApiResponse::error('Deal not found', 404);
            }
            if (!$this->authorizeAccess($deal)) {
                return ApiResponse::error('Unauthorized', 403);
            }
            // Same rule as leads: super admins open deals to check or support, not to work
            // them — their opens would only fill the deal's history with noise.
            if (auth()->user()->hasRole('super_admin')) {
                return ApiResponse::success(['id' => (int) $deal->id], 'View not recorded for super admin');
            }

            // One "view" per user per deal per minute (double clicks, URL sync, two tabs).
            $recentlyViewed = \App\Models\LeadHistory::where('deal_id', $deal->id)
                ->where('user_id', auth()->id())
                ->where('changes->action', 'view')
                ->where('created_at', '>=', now()->subMinute())
                ->exists();

            if (! $recentlyViewed) {
                DealHistoryHelper::log($deal->id, ['action' => 'view']);
            }

            return ApiResponse::success(
                new DealResource($deal),
                'Deal history saved successfully'
            );
        } catch (\Exception $e) {
            return ApiResponse::error('Failed to retrieve lead: ' . $e->getMessage());
        }
    }

    /**
     * التحقق من متطلبات المرحلة
     */
    public function checkStageRequirements(CheckStageRequirementsRequest $request, DealStageValidator $validator)
    {
        $deal = Deal::find($request->deal_id);

        if (!$deal) {
            return response()->json([
                'success' => false,
                'message' => 'Deal not found'
            ], 404);
        }

        if (!$this->authorizeAccess($deal)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $deal->load(['parties', 'documents', 'properties']);

        $guard = app(DealStageValidatorService::class);
        
        $result = $guard->validateStageChange(
            $deal, 
            (int) $request->target_stage_id, 
            $request->deal_type,
            $request->listing_id
        );

        $response = [
            'success' => $result['valid'],
            'valid' => $result['valid'],
            'missing_fields' => $result['missing_fields'] ?? [],
            'grouped_missing' => $result['grouped_missing'] ?? ['sections' => [], 'by_stage' => []],
            'grouped_by_stage' => $result['grouped_by_stage'] ?? [],
            'message' => $result['message'] ?? ($result['valid'] ? 'Validation passed' : 'Missing required fields'),
            'has_listing_id' => $result['has_listing_id'] ?? false,
            'deal_type' => $result['deal_type'] ?? $request->deal_type,
                'required_fields' => $result['required_fields'] ?? [],
        ];

        if (!empty($result['missing_fields'])) {
            $response['missing_fields_grouped'] = $result['missing_fields_grouped'] ?? ['sections' => []];
            $response['missing_by_stage'] = $result['missing_by_stage'] ?? [];
            $response['missing_fields_grouped_by_stage'] = $result['missing_fields_grouped_by_stage'] ?? ['stages' => []];
        }

        return response()->json($response);
    }

    /**
     * Completeness of a deal: every field required by the stage rules from the first
     * stage up to and including the deal's CURRENT stage that is still empty.
     * Same validators as the stage-move gate, so the view summary never disagrees with it.
     */
    public function completeness($id, DealStageValidatorService $guard, DealStageValidator $validator)
    {
        $deal = Deal::find($id);

        if (!$deal) {
            return response()->json(['success' => false, 'message' => 'Deal not found'], 404);
        }

        if (!$this->authorizeAccess($deal)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        if (!$deal->stage_id) {
            return response()->json(['success' => true, 'complete' => true, 'missing_count' => 0, 'missing' => []]);
        }

        $deal->load(['parties', 'documents', 'properties']);

        $result = $guard->validateStageChange(
            $deal,
            (int) $deal->stage_id,
            $deal->deal_type,
            null,
            ['completeness' => true]
        );

        $missingKeys = $result['missing_fields'] ?? [];
        $missing = $validator->labelMissingFieldsForSummary($missingKeys);

        return response()->json([
            'success' => true,
            'complete' => empty($missing),
            'missing_count' => count($missing),
            'missing' => $missing,
            'missing_fields' => $missingKeys,
        ]);
    }

    /**
     * تحديث جزئي للصفقة
     */
    public function updatePartial(UpdatePartialRequest $request, $id)
    {
        $deal = Deal::find($id);
        
        if (!$deal) {
            return response()->json([
                'success' => false,
                'message' => 'Deal not found'
            ], 404);
        }

        if (!$this->authorizeAccess($deal)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 403);
        }

        try {
            DB::beginTransaction();

            // 1. تحديث الحقول الأساسية
            $dealData = $request->except(['_token', 'commission_distribution']);
            
            $dealData = array_filter($dealData, function($value, $key) {
                if (str_starts_with($key, 'buyer_') || 
                    str_starts_with($key, 'seller_') || 
                    str_starts_with($key, 'tenant_') || 
                    str_starts_with($key, 'landlord_')) {
                    return false;
                }
                return $value !== null && $value !== '';
            }, ARRAY_FILTER_USE_BOTH);
            
            if (!empty($dealData)) {
                $deal->update($dealData);
            }

            DealCommissionDistribution::applyFromRequest($deal->fresh(), $request);
            $deal->refresh();

            // 2. تحديث الـ Buyer
            $buyerData = [];
            if ($request->filled('buyer_first_name')) $buyerData['first_name'] = $request->buyer_first_name;
            if ($request->filled('buyer_last_name')) $buyerData['last_name'] = $request->buyer_last_name;
            if ($request->filled('buyer_phone')) $buyerData['phone'] = $request->buyer_phone;
            if ($request->filled('buyer_email')) $buyerData['email'] = $request->buyer_email;
            if ($request->filled('buyer_nationality')) $buyerData['nationality'] = $request->buyer_nationality;
            if ($request->filled('buyer_dob')) $buyerData['date_of_birth'] = $request->buyer_dob;
            if ($request->filled('buyer_residency_status')) $buyerData['residency_status'] = $request->buyer_residency_status;
            if ($request->filled('buyer_city')) $buyerData['city'] = $request->buyer_city;
            if ($request->filled('buyer_country')) $buyerData['country'] = $request->buyer_country;
            if ($request->filled('buyer_language')) $buyerData['language'] = $request->buyer_language;
            if ($request->filled('buyer_amount')) $buyerData['amount'] = $request->buyer_amount;

            if (!empty($buyerData)) {
                $buyer = $deal->parties()
                    ->where('party_type', 'buyer')
                    ->where('party_role', 'primary')
                    ->first();

                if ($buyer) {
                    $buyer->update($buyerData);
                } else {
                    if (isset($buyerData['first_name']) && isset($buyerData['last_name'])) {
                        $deal->parties()->create([
                            'party_type' => 'buyer',
                            'party_role' => 'primary',
                            ...$buyerData
                        ]);
                    }
                }
            }

            // 3. تحديث الـ Seller
            $sellerData = [];
            if ($request->filled('seller_first_name')) $sellerData['first_name'] = $request->seller_first_name;
            if ($request->filled('seller_last_name')) $sellerData['last_name'] = $request->seller_last_name;
            if ($request->filled('seller_phone')) $sellerData['phone'] = $request->seller_phone;
            if ($request->filled('seller_email')) $sellerData['email'] = $request->seller_email;
            if ($request->filled('seller_nationality')) $sellerData['nationality'] = $request->seller_nationality;
            if ($request->filled('seller_dob')) $sellerData['date_of_birth'] = $request->seller_dob;
            if ($request->filled('seller_residency_status')) $sellerData['residency_status'] = $request->seller_residency_status;
            if ($request->filled('seller_city')) $sellerData['city'] = $request->seller_city;
            if ($request->filled('seller_country')) $sellerData['country'] = $request->seller_country;
            if ($request->filled('seller_language')) $sellerData['language'] = $request->seller_language;

            // Listing seller hidden from this viewer → leave it untouched (see ListingSellerParty).
            if (!empty($sellerData) && ! ListingSellerParty::mayEditSellers($deal, auth()->user())) {
                $sellerData = [];
            }

            if (!empty($sellerData)) {
                $seller = $deal->parties()
                    ->where('party_type', 'seller')
                    ->where('party_role', 'primary')
                    ->first();

                if ($seller) {
                    $seller->update($sellerData);
                } else {
                    if (isset($sellerData['first_name']) && isset($sellerData['last_name'])) {
                        $deal->parties()->create([
                            'party_type' => 'seller',
                            'party_role' => 'primary',
                            ...$sellerData
                        ]);
                    }
                }
            }

            // 4. تحديث الـ Tenant
            $tenantData = [];
            if ($request->filled('tenant_first_name')) $tenantData['first_name'] = $request->tenant_first_name;
            if ($request->filled('tenant_last_name')) $tenantData['last_name'] = $request->tenant_last_name;
            if ($request->filled('tenant_phone')) $tenantData['phone'] = $request->tenant_phone;
            if ($request->filled('tenant_email')) $tenantData['email'] = $request->tenant_email;
            if ($request->filled('tenant_nationality')) $tenantData['nationality'] = $request->tenant_nationality;
            if ($request->filled('tenant_dob')) $tenantData['date_of_birth'] = $request->tenant_dob;
            if ($request->filled('tenant_residency_status')) $tenantData['residency_status'] = $request->tenant_residency_status;
            if ($request->filled('tenant_city')) $tenantData['city'] = $request->tenant_city;
            if ($request->filled('tenant_country')) $tenantData['country'] = $request->tenant_country;
            if ($request->filled('tenant_language')) $tenantData['language'] = $request->tenant_language;
            if ($request->filled('tenant_amount')) $tenantData['amount'] = $request->tenant_amount;

            if (!empty($tenantData)) {
                $tenant = $deal->parties()
                    ->where('party_type', 'tenant')
                    ->where('party_role', 'primary')
                    ->first();

                if ($tenant) {
                    $tenant->update($tenantData);
                } else {
                    if (isset($tenantData['first_name']) && isset($tenantData['last_name'])) {
                        $deal->parties()->create([
                            'party_type' => 'tenant',
                            'party_role' => 'primary',
                            ...$tenantData
                        ]);
                    }
                }
            }

            // 5. تحديث الـ Landlord
            $landlordData = [];
            if ($request->filled('landlord_first_name')) $landlordData['first_name'] = $request->landlord_first_name;
            if ($request->filled('landlord_last_name')) $landlordData['last_name'] = $request->landlord_last_name;
            if ($request->filled('landlord_phone')) $landlordData['phone'] = $request->landlord_phone;
            if ($request->filled('landlord_email')) $landlordData['email'] = $request->landlord_email;
            if ($request->filled('landlord_nationality')) $landlordData['nationality'] = $request->landlord_nationality;
            if ($request->filled('landlord_dob')) $landlordData['date_of_birth'] = $request->landlord_dob;
            if ($request->filled('landlord_residency_status')) $landlordData['residency_status'] = $request->landlord_residency_status;
            if ($request->filled('landlord_city')) $landlordData['city'] = $request->landlord_city;
            if ($request->filled('landlord_country')) $landlordData['country'] = $request->landlord_country;
            if ($request->filled('landlord_language')) $landlordData['language'] = $request->landlord_language;

            // Listing landlord hidden from this viewer → leave it untouched (see ListingSellerParty).
            if (!empty($landlordData) && ! ListingSellerParty::mayEditSellers($deal, auth()->user(), 'landlord')) {
                $landlordData = [];
            }

            if (!empty($landlordData)) {
                $landlord = $deal->parties()
                    ->where('party_type', 'landlord')
                    ->where('party_role', 'primary')
                    ->first();

                if ($landlord) {
                    $landlord->update($landlordData);
                } else {
                    if (isset($landlordData['first_name']) && isset($landlordData['last_name'])) {
                        $deal->parties()->create([
                            'party_type' => 'landlord',
                            'party_role' => 'primary',
                            ...$landlordData
                        ]);
                    }
                }
            }

            // 6. تحديث الـ Properties
            if ($request->has('properties')) {
                $this->syncProperties($deal, $request->properties);
            } else {
                // deal_type / listing_id may have changed above.
                ListingSellerParty::reconcile($deal->fresh());
            }

            DealHistoryHelper::log($deal->id, [
                'action' => 'updated',
                'user_id' => auth()->id()
            ]);

            DB::commit();

            $deal->load(Deal::withDetailGraph(['parties', 'documents', 'stage', 'properties']));
            $this->broadcastDealUpdate($deal, 'updated');

            return response()->json([
                'success' => true,
                'message' => 'Deal updated successfully',
                'data' => new DealResource($deal)
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to update deal',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * الحصول على الحقول المطلوبة لمرحلة معينة
     */
    public function getStageRequiredFields(Request $request)
    {
        $deal = Deal::find($request->deal_id);
        $targetStage = Stage::find($request->target_stage_id);
        
        if (!$deal || !$targetStage) {
            return response()->json([
                'success' => false,
                'required_fields' => []
            ]);
        }
        
        $validator = new DealStageValidator();
        $requiredFields = $validator->getRequiredFieldsForStage($deal, (int) $request->target_stage_id, $request->deal_type);
        
        return response()->json([
            'success' => true,
            'required_fields' => $requiredFields
        ]);
    }

    /**
     * تحديث المرحلة والمعلومات معاً
     */
    public function updateStage(Request $request, $id)
    {
        $deal = Deal::find($id);
        
        if (!$deal) {
            return response()->json([
                'success' => false,
                'message' => 'Deal not found'
            ], 404);
        }

        if (!$this->authorizeAccess($deal)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 403);
        }

        try {
            DB::beginTransaction();

            $oldStageId = $deal->stage_id;
            $changes = [];

            // 1. تحديث المرحلة
            if ($request->filled('stage_id')) {
                $guard = app(DealStageValidatorService::class);
                $paymentProofRootCount = count($this->extractRootKeyedValidFiles($request, 'payment_proof'));
                $newPaymentProofUploads = $paymentProofRootCount > 0
                    ? $paymentProofRootCount
                    : $this->countPropertyPaymentProofViaDocumentsSlots($request);
                $validation = $guard->validateStageChange(
                    $deal,
                    (int) $request->stage_id,
                    $deal->deal_type,
                    null,
                    ['new_payment_proof_uploads' => $newPaymentProofUploads]
                );

                if (!$validation['valid']) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'valid' => false,
                        'message' => $validation['message'] ?? 'Missing required fields',
                        'missing_fields' => $validation['missing_fields'] ?? [],
                        'grouped_missing' => $validation['grouped_missing'] ?? ['sections' => [], 'by_stage' => []],
                        'grouped_by_stage' => $validation['grouped_by_stage'] ?? ($validation['missing_by_stage'] ?? []),
                    ], 422);
                }

                $deal->stage_id = $request->stage_id;
                $this->syncLeadStageOnDealLost($deal, (int) $request->stage_id);
                $changes['stage'] = [
                    'old' => $oldStageId,
                    'new' => $request->stage_id
                ];
            }

            // 2. تحديث المعلومات الأساسية
            $basicFields = [
                'source', 'deal_name', 'deal_total_amount', 'deal_commission', 
                'agent_share', 'company_share', 'currency', 'responsible_person_id',
                 'lost_reason'
            ];

            $dealData = [];
            foreach ($basicFields as $field) {
                if ($request->has($field)) {
                    $dealData[$field] = $request->$field;
                }
            }

            if (!empty($dealData)) {
                $deal->update($dealData);
                $changes['basic'] = $dealData;
            }

            if (DealCommissionDistribution::applyFromRequest($deal->fresh(), $request)) {
                $changes['commission_distribution'] = 'updated';
                $deal->refresh();
            }

            // 3. تحديث الـ Properties
            if ($request->has('properties')) {
                $this->syncProperties($deal, $request->properties);
                $changes['properties'] = 'updated';
            }

            // 4. تحديث الـ parties
            $partyTypes = ['buyer', 'seller', 'tenant', 'landlord'];
            // Listing seller / landlord hidden from this viewer → never overwrite it.
            foreach (array_keys(ListingSellerParty::TYPES) as $listingPartyType) {
                if (! ListingSellerParty::mayEditSellers($deal, auth()->user(), $listingPartyType)) {
                    $partyTypes = array_values(array_diff($partyTypes, [$listingPartyType]));
                }
            }
            foreach ($partyTypes as $type) {
                if ($request->has($type)) {
                    $partyData = $request->$type;
                    
                    $party = $deal->parties()
                        ->where('party_type', $type)
                        ->where('party_role', 'primary')
                        ->first();

                    if ($party) {
                        $party->update($partyData);
                    } else {
                        $deal->parties()->create([
                            'party_type' => $type,
                            'party_role' => 'primary',
                            ...$partyData
                        ]);
                    }
                    $changes['parties'][$type] = $partyData;
                }
            }

            // 5. حفظ التاريخ
            if (!empty($changes)) {
                DealHistoryHelper::log($deal->id, [
                    'action' => 'stage_changed',
                    'changes' => $changes,
                    'user_id' => auth()->id()
                ]);
            }

            DB::commit();

            $this->broadcastDealUpdate($deal->fresh(), 'stage_changed');

            return response()->json([
                'success' => true,
                'message' => 'Deal stage and info updated successfully',
                'data' => new DealResource($deal->load(Deal::withDetailGraph(['parties', 'documents', 'stage', 'properties'])))
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to update deal',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * تغيير المرحلة فقط
     */
    public function changeStage(Request $request, $id)
    {
        $deal = Deal::find($id);
        
        if (!$deal) {
            return response()->json([
                'success' => false,
                'message' => 'Deal not found'
            ], 404);
        }

        if (!$this->authorizeAccess($deal)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 403);
        }

        $dealType = $deal->deal_type;
        $newStageId = (int) $request->stage_id;

        if (!$newStageId) {
            return response()->json([
                'success' => false,
                'message' => 'Stage ID is required'
            ], 400);
        }

        $guard = app(DealStageValidatorService::class);
        $validation = $guard->validateStageChange($deal, $newStageId, $dealType);

        if (!$validation['valid']) {
            return response()->json([
                'success' => false,
                'valid' => false,
                'message' => $validation['message'] ?? 'Complete all required fields before changing stage.',
                'missing_fields' => $validation['missing_fields'] ?? [],
                'grouped_missing' => $validation['grouped_missing'] ?? ['sections' => [], 'by_stage' => []],
                'grouped_by_stage' => $validation['grouped_by_stage'] ?? ($validation['missing_by_stage'] ?? []),
            ], 422);
        }

        try {
            DB::beginTransaction();

            $oldStageId = $deal->stage_id;
            $deal->stage_id = $newStageId;
            $deal->save();
        $this->updateStageDate($deal, $newStageId);
        $this->syncLeadStageOnDealLost($deal, $newStageId);

            // Dropping a card back on its own column is not a stage change.
            if ((int) $oldStageId !== $newStageId) {
                DealHistoryHelper::log($deal->id, [
                    'action' => 'stage_changed',
                    'old_stage' => $oldStageId,
                    'new_stage' => $newStageId,
                    'user_id' => auth()->id()
                ]);
            }

            DB::commit();

            $deal->load(Deal::withDetailGraph(['stage', 'parties', 'documents', 'properties']));
            $this->broadcastDealUpdate($deal, 'stage_changed');

            return response()->json([
                'success' => true,
                'message' => 'Deal stage changed successfully',
                'data' => new DealResource($deal)
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to change deal stage',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * تحديث وتغيير المرحلة معاً (للمودال)
     */
    public function updateAndChangeStage(Request $request, $id)
    {
        Log::info('updateAndChangeStage called', [
            'deal_id' => $id,
            'all_input' => $request->all(),
            'has_files' => $request->hasFile('documents'),
        ]);

        $deal = Deal::find($id);
        
        if (!$deal) {
            return response()->json(['success' => false, 'message' => 'Deal not found'], 404);
        }

        if (!$this->authorizeAccess($deal)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 403);
        }

        // Money fields: accept formatted input ("20,560,000.00", "5 %", "AED 1,000") and
        // tell the user which field is wrong instead of a 500 "Unable to cast value to a decimal".
        if ($moneyErrors = $this->normalizeDealNumbers($request)) {
            return response()->json([
                'success' => false,
                'message' => reset($moneyErrors),
                'errors' => $moneyErrors,
            ], 422);
        }

        // Section save from the deal view (edit_section = the card being edited). The view
        // sends every section's fields, so only the edited section is written and checked:
        // saving the commission split must not fail on buyer / property / stage rules.
        // No edit_section (create flow, stage move, mobile) = the old "everything" behaviour.
        $scope = $this->editSectionScope($request->input('edit_section'));

        // Joint (shared) buyer safety net — only reject what is clearly wrong instead of
        // answering "success" while saving nothing.
        if ($scope['parties'] === null || in_array('shared_buyer', $scope['parties'], true)) {
            $jointErrors = $this->jointBuyerErrors($deal, $request);
        } else {
            $jointErrors = [];
        }
        if ($jointErrors) {
            return response()->json([
                'success' => false,
                'message' => reset($jointErrors),
                'errors' => $jointErrors,
            ], 422);
        }

        try {
            DB::beginTransaction();

            // 1. تحديث البيانات الأساسية
            $updateData = [];
            
            $dealFields = [
                'source', 'deal_name', 'deal_total_amount', 'deal_commission', 
                'agent_share', 'company_share', 'currency', 'responsible_person_id',
                'property_link', 'property_reference', 'lost_reason', 'eoi_date', 'booking_date', 'spa_date', 
            'security_deposit_date', 'mou_date', 'noc_date'
            ];
            if ($scope['deal_fields'] !== null) {
                // Responsible person is shown under every section in the edit form.
                $dealFields = array_values(array_intersect(
                    $dealFields,
                    array_merge($scope['deal_fields'], ['responsible_person_id'])
                ));
            }

            foreach ($dealFields as $field) {
                if ($request->has($field) && $request->$field !== null && $request->$field !== '') {
                    $updateData[$field] = $request->$field;
                }
            }

            // Kept for the history entry below: what the stage and fields were before this save.
            $oldStageId = (int) $deal->stage_id;
            $fieldChanges = [];
            foreach ($updateData as $field => $value) {
                if ((string) $deal->getOriginal($field) !== (string) $value) {
                    $fieldChanges[$field] = ['old' => $deal->getOriginal($field), 'new' => $value];
                }
            }

            if (!empty($updateData)) {
                $deal->update($updateData);
            }

            // Optional commission distribution (metadata only — does not affect base financial fields)
            if ($scope['commission']) {
                DealCommissionDistribution::applyFromRequest($deal->fresh(), $request);
                $deal->refresh();
            }

            // 2. تحديث الأطراف
            if ($scope['parties'] === null || $scope['parties'] !== []) {
                $this->updatePartiesFromRequest($deal, $request, $scope['parties']);
            }

            // 3. تحديث الـ Properties — مصفوفة كاملة، أو حقول مسطحة من مودال عرض الصفقة (property_details)
            if ($scope['properties']) {
                if ($request->has('properties')) {
                    $this->syncProperties($deal, $request->properties);
                } else {
                    $this->syncPrimaryPropertyFromFlatRequest($deal, $request);
                }

                // 3b. Root-level property files (payment_proof[*], spa_document[*]) —
                // merged onto the primary property even when properties JSON exists.
                $this->mergeRootPropertyFilesOntoPrimaryProperty($deal, $request);
            }

            // 4. رفع المستندات
            if ($request->hasFile('documents')) {
                $files = $request->file('documents');
                $documentTypes = $request->input('document_types', []);
                $categories = $request->input('categories', []);
                $partyTypes = $request->input('party_types', []);
                
                foreach ($files as $index => $file) {
                    $docType = $documentTypes[$index] ?? 'unknown';
                    $category = $categories[$index] ?? 'other';
                    $partyType = $partyTypes[$index] ?? null;
                    
                    $party = null;
                    if ($partyType) {
                        // 'shared_buyer' uploads belong to the secondary buyer row.
                        $isSharedBuyer = $partyType === 'shared_buyer';
                        $party = $deal->parties()
                            ->where('party_type', $isSharedBuyer ? 'buyer' : $partyType)
                            ->where('party_role', $isSharedBuyer ? 'secondary' : 'primary')
                            ->first();

                        // Listing seller hidden from this viewer: don't attach files to it.
                        if ($party && ! ListingSellerParty::canSee(auth()->user(), $party)) {
                            continue;
                        }
                    }

                    // Safety net against duplicate rows from a retried/re-submitted request
                    // (e.g. the user re-clicking Save after a slow response that looked stuck) —
                    // skip if the identical file was already recorded moments ago.
                    $isDuplicateRetry = DealDocument::where('deal_id', $deal->id)
                        ->where('deal_party_id', $party?->id)
                        ->where('document_type', $docType)
                        ->where('file_name', $file->getClientOriginalName())
                        ->where('file_size', $file->getSize())
                        ->where('created_at', '>=', now()->subMinutes(3))
                        ->exists();
                    if ($isDuplicateRetry) {
                        continue;
                    }

                    $storagePath = "deals/{$deal->id}/{$category}";
                    $path = \App\Support\Brand\BrandIsolation::storeInDirectory($file, $storagePath);

                    DealDocument::create([
                        'deal_id' => $deal->id,
                        'deal_party_id' => $party?->id,
                        'document_category' => $category,
                        'document_type' => $docType,
                        'file_name' => $file->getClientOriginalName(),
                        'file_path' => $path,
                        'file_size' => $file->getSize(),
                        'mime_type' => $file->getMimeType(),
                        'uploaded_by' => auth()->id()
                    ]);
                }
            }

            // 5. تغيير المرحلة
            // A section save that keeps the same stage is a plain edit: don't re-run the stage
            // requirements (they belong to other sections and would block e.g. a commission save).
            $sectionSameStage = $scope['section'] !== null && (int) $request->input('stage_id') === $oldStageId;
            if ($request->filled('stage_id') && ! $sectionSameStage) {
                // syncProperties()/syncPrimaryPropertyFromFlatRequest() above write straight to
                // the DB via $deal->properties() (the query builder) — they never touch $deal's
                // own cached `properties` relation. If anything earlier in this request already
                // lazy-loaded $deal->properties (caching it), the validator below would see that
                // stale pre-sync snapshot (e.g. the old property_type_id) instead of what was
                // just saved, wrongly requiring bedrooms on a plot/land unit. Force a fresh load
                // right before validation so it always sees the just-synced rows.
                $deal->load('properties.propertyType');
                $guard = app(DealStageValidatorService::class);
                $paymentProofRootCount = count($this->extractRootKeyedValidFiles($request, 'payment_proof'));
                $newPaymentProofUploads = $paymentProofRootCount > 0
                    ? $paymentProofRootCount
                    : $this->countPropertyPaymentProofViaDocumentsSlots($request);
                $validation = $guard->validateStageChange(
                    $deal,
                    (int) $request->stage_id,
                    $deal->deal_type,
                    null,
                    ['new_payment_proof_uploads' => $newPaymentProofUploads]
                );

                if (!$validation['valid']) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'valid' => false,
                        'message' => $validation['message'] ?? 'Missing required fields',
                        'missing_fields' => $validation['missing_fields'] ?? [],
                        'grouped_missing' => $validation['grouped_missing'] ?? ['sections' => [], 'by_stage' => []],
                        'grouped_by_stage' => $validation['grouped_by_stage'] ?? ($validation['missing_by_stage'] ?? []),
                    ], 422);
                }

                $deal->stage_id = $request->stage_id;
                $deal->save();
                  $this->updateStageDate($deal, (int) $request->stage_id);
                  $this->syncLeadStageOnDealLost($deal, (int) $request->stage_id);
            }

            // 6. تسجيل التاريخ
            // This endpoint also saves plain edits (deal modal, mobile assign) with the
            // current stage_id, so only log a stage change when the stage really moved.
            $newStageId = (int) $deal->stage_id;
            if ($newStageId !== $oldStageId) {
                DealHistoryHelper::log($deal->id, [
                    'action' => 'stage_changed',
                    'old_stage' => $oldStageId ?: null,
                    'new_stage' => $newStageId,
                    'user_id' => auth()->id()
                ]);
            }
            if ($fieldChanges || $newStageId === $oldStageId) {
                DealHistoryHelper::log($deal->id, [
                    'action' => 'updated',
                    'changes' => $fieldChanges,
                    'user_id' => auth()->id()
                ]);
            }

            DB::commit();

            $this->broadcastDealUpdate($deal->fresh(), 'updated');

            return response()->json([
                'success' => true,
                'message' => 'Deal updated successfully',
                'data' => new DealResource($deal->load(Deal::withDetailGraph(['parties', 'documents', 'stage', 'properties'])))
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error in updateAndChangeStage', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to update deal',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Field errors for the joint (shared) buyer, or [] when fine.
     *
     * Adding a joint buyer (no joint buyer row yet, and the user filled at least one of its
     * fields) must pass the same required fields as the main buyer: names, phone, email,
     * nationality, date of birth, residency status, city (resident) / country (non-resident)
     * and language. The deal view sends every section's fields on every save, so a joint
     * buyer form that is completely empty is not treated as "adding" one.
     * A new or changed joint buyer email must be a valid address (an unchanged stored one is left alone).
     *
     * @return array<string, string>
     */
    private function jointBuyerErrors(Deal $deal, Request $request): array
    {
        $value = function (string $field) use ($request): string {
            $raw = $request->input('shared_buyer_' . $field, '');
            if (is_array($raw)) {
                return implode(',', array_filter(array_map('strval', $raw), fn ($v) => trim($v) !== ''));
            }
            $str = trim((string) $raw);
            // Language arrives as a JSON list ("[]" when nothing is picked).
            if ($str !== '' && $str[0] === '[') {
                $list = json_decode($str, true);
                if (is_array($list)) {
                    return implode(',', array_filter(array_map('strval', $list), fn ($v) => trim($v) !== ''));
                }
            }
            return $str;
        };

        $fields = ['first_name', 'last_name', 'phone', 'email', 'nationality', 'dob', 'residency_status', 'city', 'country', 'language'];
        $values = [];
        foreach ($fields as $field) {
            $values[$field] = $value($field);
        }
        $errors = [];

        $joint = $deal->parties()->where('party_type', 'buyer')->where('party_role', 'secondary')->first();
        $hasJoint = $joint !== null;
        $adding = ! $hasJoint && count(array_filter($values, fn ($v) => $v !== '')) > 0;

        if ($adding) {
            $required = [
                'first_name' => 'First name is required',
                'last_name' => 'Last name is required',
                'phone' => 'Phone is required',
                'email' => 'Email is required',
                'nationality' => 'Nationality is required',
                'dob' => 'Date of birth is required',
                'residency_status' => 'Residency status is required',
                'language' => 'Language is required',
            ];
            foreach ($required as $field => $message) {
                if ($values[$field] === '') {
                    $errors['shared_buyer_' . $field] = $message;
                }
            }
            if ($values['residency_status'] === 'resident') {
                if ($values['city'] === '') $errors['shared_buyer_city'] = 'City is required';
            } elseif ($values['country'] === '') {
                $errors['shared_buyer_country'] = 'Country is required';
            }
        }

        // Only a new or edited email is checked: the view resends the stored value on every
        // save, so a legacy invalid email must not block saving another section
        // (e.g. the accountant saving the commission split).
        $storedEmail = trim((string) ($joint?->email ?? ''));
        $emailChanged = strcasecmp($values['email'], $storedEmail) !== 0;
        if ($values['email'] !== '' && $emailChanged && ! isset($errors['shared_buyer_email']) && ! filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['shared_buyer_email'] = 'Enter a valid email address';
        }

        return $errors;
    }

    /**
     * Clean the deal's decimal fields in the request (strip thousands separators, currency,
     * %, spaces) so the decimal cast never throws. Returns field => message for any value
     * that still isn't a number.
     *
     * @return array<string, string>
     */
    private function normalizeDealNumbers(Request $request): array
    {
        $labels = [
            'deal_total_amount' => 'Deal amount',
            'deal_commission' => 'Deal commission',
            'agent_share' => 'Agent share',
            'company_share' => 'Company share',
        ];
        $errors = [];
        $clean = [];

        foreach ($labels as $field => $label) {
            if (! $request->has($field)) {
                continue;
            }
            $raw = $request->input($field);
            if ($raw === null || is_array($raw)) {
                continue;
            }
            $str = trim((string) $raw);
            if ($str === '' || strtolower($str) === 'null') {
                continue;
            }

            // Arabic-Indic digits → ASCII, then drop everything but digits, dot and minus.
            $str = strtr($str, ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9', '٫' => '.', '٬' => ',']);
            $str = preg_replace('/[^0-9.\-]/', '', str_replace(',', '', $str));

            if ($str === '' || ! is_numeric($str)) {
                $errors[$field] = "{$label} must be a number (you entered \"{$raw}\").";
                continue;
            }
            if ((float) $str < 0) {
                $errors[$field] = "{$label} cannot be negative.";
                continue;
            }
            if ($field === 'deal_commission' && (float) $str > 100) {
                $errors[$field] = 'Deal commission is a percentage and cannot be more than 100.';
                continue;
            }
            $clean[$field] = $str;
        }

        if ($clean) {
            $request->merge($clean);
        }

        return $errors;
    }

    /**
     * What one deal-view section save may write. null values mean "everything" (no section
     * given, or an unknown one — keeps the old behaviour). Uploaded files are always kept.
     *
     * @return array{section: ?string, deal_fields: ?array, parties: ?array, properties: bool, commission: bool}
     */
    private function editSectionScope($section): array
    {
        $all = ['section' => null, 'deal_fields' => null, 'parties' => null, 'properties' => true, 'commission' => true];
        $section = is_string($section) ? trim($section) : '';
        if ($section === '') {
            return $all;
        }

        $none = ['section' => $section, 'deal_fields' => [], 'parties' => [], 'properties' => false, 'commission' => false];
        $partySections = [
            'buyer' => 'buyer', 'seller' => 'seller', 'tenant' => 'tenant',
            'landlord' => 'landlord', 'shared_buyer' => 'shared_buyer',
        ];

        switch ($section) {
            case 'deal_information':
            case 'source_deal_name':
            case 'client_details':
                return array_merge($none, ['deal_fields' => [
                    'source', 'deal_name', 'responsible_person_id', 'property_link', 'property_reference', 'lost_reason',
                ]]);
            case 'stage_dates':
                return array_merge($none, ['deal_fields' => [
                    'eoi_date', 'booking_date', 'spa_date', 'security_deposit_date', 'mou_date', 'noc_date',
                ]]);
            case 'deal_financials':
                return array_merge($none, [
                    'deal_fields' => ['deal_total_amount', 'deal_commission', 'agent_share', 'company_share', 'currency'],
                    'commission' => true,
                ]);
            case 'property_details':
            case 'property_documents':
            case 'add_new_property':
                return array_merge($none, ['properties' => true]);
        }

        if (preg_match('/^(shared_buyer|buyer|seller|tenant|landlord)_(details|documents)$/', $section, $m)) {
            return array_merge($none, ['parties' => $m[2] === 'details' ? [$partySections[$m[1]]] : []]);
        }

        return $all;
    }

    /**
     * تحديث الأطراف من الـ Request
     */
    private function updatePartiesFromRequest($deal, $request, ?array $onlyPrefixes = null)
    {
        // prefix => [party_type, party_role]. The shared buyer is the deal's single
        // secondary buyer row (same model lead conversion uses for a co-buyer).
        $partyTypes = [
            'buyer' => ['buyer', 'primary'],
            'seller' => ['seller', 'primary'],
            'tenant' => ['tenant', 'primary'],
            'landlord' => ['landlord', 'primary'],
            'shared_buyer' => ['buyer', 'secondary'],
        ];

        if ($onlyPrefixes !== null) {
            $partyTypes = array_intersect_key($partyTypes, array_flip($onlyPrefixes));
        }

        // The seller (sold-out listing) / landlord (rented listing) is managed by the listing
        // side; a viewer who can't see it (the deal's sales agent) must not overwrite it or
        // add a second one.
        foreach (array_keys(ListingSellerParty::TYPES) as $listingPartyType) {
            if (isset($partyTypes[$listingPartyType])
                && ! ListingSellerParty::mayEditSellers($deal, auth()->user(), $listingPartyType)) {
                unset($partyTypes[$listingPartyType]);
            }
        }

        foreach ($partyTypes as $requestPrefix => [$type, $role]) {
            $partyData = [];
            $prefix = $requestPrefix . '_';

            $partyFields = [
                'first_name', 'last_name', 'phone', 'email', 'nationality', 
                'dob', 'residency_status', 'city', 'country', 'language', 'amount'
            ];
            
            foreach ($partyFields as $field) {
                $key = $prefix . $field;
                if ($request->has($key) && $request->$key !== null && $request->$key !== '') {
                    $dbField = ($field === 'dob') ? 'date_of_birth' : $field;
                    $partyData[$dbField] = $request->$key;
                }
            }
            
            if (!empty($partyData)) {
                $party = $deal->parties()
                    ->where('party_type', $type)
                    ->where('party_role', $role)
                    ->first();

                if ($party) {
                    $party->update($partyData);
                } else {
                    if (isset($partyData['first_name']) && isset($partyData['last_name'])) {
                        $deal->parties()->create([
                            'party_type' => $type,
                            'party_role' => $role,
                            ...$partyData
                        ]);
                    }
                }
            }
        }
    }

    /**
     * Delete (archive) a deal — super_admin only. Deal uses SoftDeletes, so like
     * LeadController::destroy() this only soft-deletes the row.
     */
    public function destroy(Deal $deal): JsonResponse
    {
        if (! auth()->user()->hasRole('super_admin')) {
            return ApiResponse::error('You are not authorized to delete this deal', 403);
        }

        try {
            DB::transaction(function () use ($deal) {
                // The lead would otherwise keep pointing at a deleted deal. Move the pointer
                // to another live deal of the same lead, or clear it if this was the only one.
                if ($deal->lead_id) {
                    $lead = Lead::find($deal->lead_id);
                    if ($lead && (int) $lead->converted_to_deal_id === (int) $deal->id) {
                        $lead->update([
                            'converted_to_deal_id' => Deal::where('lead_id', $lead->id)
                                ->where('id', '!=', $deal->id)
                                ->latest('id')
                                ->value('id'),
                        ]);
                    }
                }

                $deal->delete();
            });

            $this->broadcastDealUpdate($deal, 'deleted', auth()->id());

            return ApiResponse::success(null, 'Deal deleted successfully');
        } catch (\Exception $e) {
            return ApiResponse::error('Failed to delete deal: ' . $e->getMessage());
        }
    }

    /**
     * حذف مستند
     */
    public function deleteDocument($id)
    {
        try {
            $document = DealDocument::find($id);

            if (!$document) {
                return response()->json([
                    'success' => false,
                    'message' => 'Document not found'
                ], 404);
            }

            $deal = $document->deal;

            if (!$deal || !$this->authorizeAccess($deal)
                || ! ListingSellerParty::canSeeDocument(auth()->user(), $document)) {
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
            }

            if (\App\Support\Brand\BrandStorage::diskHolding($document->file_path) !== null) {
                \App\Support\Brand\BrandIsolation::deletePublicPath($document->file_path);
            }

            $document->delete();
            $this->broadcastDealUpdate($deal->fresh(), 'updated');
            
            return response()->json([
                'success' => true,
                'message' => 'Document deleted successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Delete failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update or create the primary deal_property row from flat multipart fields (view-deal inline save).
     * Only keys present on the request are applied so other sections can save without wiping property data.
     */
    private function syncPrimaryPropertyFromFlatRequest(Deal $deal, Request $request): void
    {
        $scalarKeys = [
            'unit_no',
            'property_type_id',
            'bedrooms',
            'unit_size',
            'area_id',
            'project_id',
            'listing_id',
            'developer_id',
            'developer_name',
            'developer_phone',
            'budget_from',
            'budget_to',
            'purchase_price',
            'rental_price',
            'commission',
        ];

        $data = [];
        foreach ($scalarKeys as $key) {
            if (!$request->has($key)) {
                continue;
            }
            $val = $request->input($key);
            if ($val === '' || $val === null) {
                $data[$key] = null;
            } else {
                $data[$key] = $val;
            }
        }

        if (empty($data)) {
            return;
        }

        $property = $deal->properties()->orderBy('sort_order')->orderBy('id')->first();

        if ($property) {
            $property->update($data);
        } elseif (($data['area_id'] ?? null) || ($data['unit_no'] ?? null)) {
            // No row yet: create if we have enough to show as a property (area and/or unit)
            $deal->properties()->create(array_merge($data, [
                'sort_order' => 0,
            ]));
        }

        // listing_id may have changed → keep the sold-out listing's seller link in step.
        ListingSellerParty::reconcile($deal);
    }

    /**
     * True when multipart key belongs to root uploads like payment_proof, payment_proof[0], spa_document.1
     */
    private function isRootFileFieldKey(string $key, string $prefix): bool
    {
        if ($key === $prefix) {
            return true;
        }
        $len = strlen($prefix);
        if (strlen($key) <= $len || substr($key, 0, $len) !== $prefix) {
            return false;
        }
        $next = $key[$len];

        return $next === '[' || $next === '.';
    }

    /**
     * @return list<UploadedFile>
     */
    private function flattenValidUploadedFiles(mixed $node): array
    {
        if ($node instanceof UploadedFile) {
            return $node->isValid() ? [$node] : [];
        }
        if (! is_array($node)) {
            return [];
        }
        $out = [];
        foreach ($node as $child) {
            $out = array_merge($out, $this->flattenValidUploadedFiles($child));
        }

        return $out;
    }

    /**
     * Collect valid uploads for root keys payment_proof* / spa_document* (handles payment_proof[0], payment_proof[], Laravel dot keys).
     *
     * @return list<UploadedFile>
     */
    private function extractRootKeyedValidFiles(Request $request, string $prefix): array
    {
        $out = [];
        foreach ($request->allFiles() as $key => $payload) {
            if (! $this->isRootFileFieldKey((string) $key, $prefix)) {
                continue;
            }
            $out = array_merge($out, $this->flattenValidUploadedFiles($payload));
        }

        return $out;
    }

    /**
     * Property payment proofs sent via documents[] + categories + document_types (when not split to root keys).
     */
    private function countPropertyPaymentProofViaDocumentsSlots(Request $request): int
    {
        if (! $request->hasFile('documents')) {
            return 0;
        }
        $files = $request->file('documents');
        $types = $request->input('document_types', []);
        $categories = $request->input('categories', []);
        $list = is_array($files) && ! ($files instanceof UploadedFile)
            ? $files
            : [$files];
        $count = 0;
        foreach ($list as $index => $file) {
            if (! ($file instanceof UploadedFile) || ! $file->isValid()) {
                continue;
            }
            $cat = strtolower((string) ($categories[$index] ?? ''));
            $typ = strtolower((string) ($types[$index] ?? ''));
            if ($cat === 'property' && ($typ === 'payment_proof' || $typ === 'payment')) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * Append SPA / Payment Proof uploads from multipart root keys onto the primary deal property (no properties[] payload).
     */
    private function mergeRootPropertyFilesOntoPrimaryProperty(Deal $deal, Request $request): void
{
    $properties = $deal->properties()
        ->orderBy('sort_order')
        ->orderBy('id')
        ->get();

    if ($properties->isEmpty()) {
        return;
    }

    foreach ($properties as $index => $property) {

        $paymentFiles = $this->extractPropertyFiles($request, 'payment_proof', $index);
        $spaFiles = $this->extractPropertyFiles($request, 'spa_document', $index);
        $eoiFiles = $this->extractPropertyFiles($request, 'eoi_documents', $index);
        $bookingFiles = $this->extractPropertyFiles($request, 'booking_documents', $index);
        $mouFiles = $this->extractPropertyFiles($request, 'mou_documents', $index);
        $nocFiles = $this->extractPropertyFiles($request, 'noc_documents', $index);
        $titleDeedFiles = $this->extractPropertyFiles($request, 'title_deed_documents', $index);
        $contractFiles = $this->extractPropertyFiles($request, 'contract_document', $index);
        $ejariFiles = $this->extractPropertyFiles($request, 'ejari_document', $index);

        $changed = false;

        // =========================
        // Payment Proof
        // =========================
        if (!empty($paymentFiles)) {

            $existing = is_array($property->payment_proof)
                ? $property->payment_proof
                : [];

            foreach ($paymentFiles as $file) {

                $path = \App\Support\Brand\BrandIsolation::storeInDirectory($file, "deals/{$deal->id}/properties/{$property->id}/payment_proof");

                $existing[] = [
                    'original_name' => $file->getClientOriginalName(),
                    'path' => $path,
                    'mime_type' => $file->getMimeType(),
                    'size' => $file->getSize(),
                ];
            }

            $property->payment_proof = $existing;
            $changed = true;
        }

        // =========================
        // SPA Document
        // =========================
        if (!empty($spaFiles)) {

            $existing = is_array($property->spa_document)
                ? $property->spa_document
                : [];

            foreach ($spaFiles as $file) {

                $path = \App\Support\Brand\BrandIsolation::storeInDirectory($file, "deals/{$deal->id}/properties/{$property->id}/spa_document");

                $existing[] = [
                    'original_name' => $file->getClientOriginalName(),
                    'path' => $path,
                    'mime_type' => $file->getMimeType(),
                    'size' => $file->getSize(),
                ];
            }

            $property->spa_document = $existing;
            $changed = true;
        }

        // =========================
        // EOI documents (per property index)
        // =========================
        if (!empty($eoiFiles)) {
            $existing = is_array($property->eoi_documents) ? $property->eoi_documents : [];
            foreach ($eoiFiles as $file) {
                $path = \App\Support\Brand\BrandIsolation::storeInDirectory($file, "deals/{$deal->id}/properties/{$property->id}/eoi_documents");
                $existing[] = [
                    'original_name' => $file->getClientOriginalName(),
                    'path' => $path,
                    'mime_type' => $file->getMimeType(),
                    'size' => $file->getSize(),
                ];
            }
            $property->eoi_documents = array_values($existing);
            $changed = true;
        }

        // =========================
        // Booking documents (per property index)
        // =========================
        if (!empty($bookingFiles)) {
            $existing = is_array($property->booking_documents) ? $property->booking_documents : [];
            foreach ($bookingFiles as $file) {
                $path = \App\Support\Brand\BrandIsolation::storeInDirectory($file, "deals/{$deal->id}/properties/{$property->id}/booking_documents");
                $existing[] = [
                    'original_name' => $file->getClientOriginalName(),
                    'path' => $path,
                    'mime_type' => $file->getMimeType(),
                    'size' => $file->getSize(),
                ];
            }
            $property->booking_documents = array_values($existing);
            $changed = true;
        }

        // =========================
        // MOU documents (per property index)
        // =========================
        if (!empty($mouFiles)) {
            $existing = is_array($property->mou_documents) ? $property->mou_documents : [];
            foreach ($mouFiles as $file) {
                $path = \App\Support\Brand\BrandIsolation::storeInDirectory($file, "deals/{$deal->id}/properties/{$property->id}/mou_documents");
                $existing[] = [
                    'original_name' => $file->getClientOriginalName(),
                    'path' => $path,
                    'mime_type' => $file->getMimeType(),
                    'size' => $file->getSize(),
                ];
            }
            $property->mou_documents = array_values($existing);
            $changed = true;
        }

        // =========================
        // NOC documents (per property index)
        // =========================
        if (!empty($nocFiles)) {
            $existing = is_array($property->noc_documents) ? $property->noc_documents : [];
            foreach ($nocFiles as $file) {
                $path = \App\Support\Brand\BrandIsolation::storeInDirectory($file, "deals/{$deal->id}/properties/{$property->id}/noc_documents");
                $existing[] = [
                    'original_name' => $file->getClientOriginalName(),
                    'path' => $path,
                    'mime_type' => $file->getMimeType(),
                    'size' => $file->getSize(),
                ];
            }
            $property->noc_documents = array_values($existing);
            $changed = true;
        }

        // =========================
        // Title Deed documents (per property index)
        // =========================
        if (!empty($titleDeedFiles)) {
            $existing = is_array($property->title_deed_documents) ? $property->title_deed_documents : [];
            foreach ($titleDeedFiles as $file) {
                $path = \App\Support\Brand\BrandIsolation::storeInDirectory($file, "deals/{$deal->id}/properties/{$property->id}/title_deed_documents");
                $existing[] = [
                    'original_name' => $file->getClientOriginalName(),
                    'path' => $path,
                    'mime_type' => $file->getMimeType(),
                    'size' => $file->getSize(),
                ];
            }
            $property->title_deed_documents = array_values($existing);
            $changed = true;
        }

        // =========================
        // Contract documents (per property index)
        // =========================
        if (!empty($contractFiles)) {
            $existing = is_array($property->contract_document) ? $property->contract_document : [];
            foreach ($contractFiles as $file) {
                $path = \App\Support\Brand\BrandIsolation::storeInDirectory($file, "deals/{$deal->id}/properties/{$property->id}/contract_document");
                $existing[] = [
                    'original_name' => $file->getClientOriginalName(),
                    'path' => $path,
                    'mime_type' => $file->getMimeType(),
                    'size' => $file->getSize(),
                ];
            }
            $property->contract_document = array_values($existing);
            $changed = true;
        }

        // =========================
        // Ejari documents (per property index)
        // =========================
        if (!empty($ejariFiles)) {
            $existing = is_array($property->ejari_document) ? $property->ejari_document : [];
            foreach ($ejariFiles as $file) {
                $path = \App\Support\Brand\BrandIsolation::storeInDirectory($file, "deals/{$deal->id}/properties/{$property->id}/ejari_document");
                $existing[] = [
                    'original_name' => $file->getClientOriginalName(),
                    'path' => $path,
                    'mime_type' => $file->getMimeType(),
                    'size' => $file->getSize(),
                ];
            }
            $property->ejari_document = array_values($existing);
            $changed = true;
        }

        if ($changed) {
            $property->save();
        }
    }
}

    /**
     * مزامنة الـ Properties (Multi Properties)
     */
    private function syncProperties(Deal $deal, $propertiesData)
{
    // ✅ تحويل string إلى array إذا لزم الأمر
    if (is_string($propertiesData)) {
        $decoded = json_decode($propertiesData, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            $propertiesData = $decoded;
        } else {
            // محاولة فك ترميز URL-encoded string
            parse_str($propertiesData, $parsed);
            if (isset($parsed['properties']) && is_array($parsed['properties'])) {
                $propertiesData = $parsed['properties'];
            } elseif (isset($parsed[0]) && is_array($parsed[0])) {
                $propertiesData = $parsed;
            } else {
                Log::warning('syncProperties: Could not decode properties data', [
                    'type' => gettype($propertiesData),
                    'data' => substr($propertiesData, 0, 500)
                ]);
                $propertiesData = [];
            }
        }
    }
    
    // ✅ تأكد أنه array
    if (!is_array($propertiesData)) {
        Log::error('syncProperties: propertiesData is not an array', [
            'type' => gettype($propertiesData)
        ]);
        $propertiesData = [];
    }
    
    // Update the existing rows in place (matched by id when sent, else by position) instead of
    // delete + recreate — recreating gave every property a new id, so an already-open deal
    // view then failed to save its property card ("No query results for model DealProperty").
    $existing = $deal->properties()->orderBy('sort_order')->orderBy('id')->get();
    $byId = $existing->keyBy('id');
    $unused = $existing->values();
    $keptIds = [];

    foreach (array_values(array_filter($propertiesData, 'is_array')) as $index => $propertyData) {
        $row = [
            'sort_order' => $index,
            'unit_no' => $propertyData['unit_no'] ?? null,
            'property_type_id' => $propertyData['property_type_id'] ?? null,
            'bedrooms' => $propertyData['bedrooms'] ?? null,
            'unit_size' => $propertyData['unit_size'] ?? null,
            'area_id' => $propertyData['area_id'] ?? null,
            'project_id' => $propertyData['project_id'] ?? null,
            'listing_id' => $propertyData['listing_id'] ?? null,
            'developer_id' => $propertyData['developer_id'] ?? null,
            'developer_name' => $propertyData['developer_name'] ?? null,
            'developer_phone' => $propertyData['developer_phone'] ?? null,
            'budget_from' => $propertyData['budget_from'] ?? null,
            'budget_to' => $propertyData['budget_to'] ?? null,
            'purchase_price' => $propertyData['purchase_price'] ?? null,
            'rental_price' => $propertyData['rental_price'] ?? null,
            'payment_proof' => $propertyData['payment_proof'] ?? null,
            'spa_document' => $propertyData['spa_document'] ?? null,
            'contract_document' => $propertyData['contract_document'] ?? null,
            'ejari_document' => $propertyData['ejari_document'] ?? null,
            'eoi_documents' => $propertyData['eoi_documents'] ?? null,
            'booking_documents' => $propertyData['booking_documents'] ?? null,
            'mou_documents' => $propertyData['mou_documents'] ?? null,
            'noc_documents' => $propertyData['noc_documents'] ?? null,
            'title_deed_documents' => $propertyData['title_deed_documents'] ?? null,
        ];

        $property = (! empty($propertyData['id']) && $byId->has((int) $propertyData['id']) && ! in_array((int) $propertyData['id'], $keptIds, true))
            ? $byId->get((int) $propertyData['id'])
            : $unused->first(fn ($p) => ! in_array($p->id, $keptIds, true));

        if ($property) {
            $property->update($row);
        } else {
            $property = $deal->properties()->create($row);
        }
        $keptIds[] = $property->id;
    }

    // Properties removed from the list.
    $deal->properties()->whereNotIn('id', $keptIds ?: [0])->delete();

    // Link / unlink sold-out listing sellers to match the new unit list (removing a unit
    // gives its seller back to the listing; the main unit's seller is primary).
    ListingSellerParty::reconcile($deal);
}

    /**
     * جلب الـ Properties لصفقة معينة
     */
    public function getProperties(Deal $deal)
    {
        return response()->json([
            'success' => true,
            'data' => $deal->properties()->with(['propertyType', 'area', 'developer'])->get()
        ]);
    }

     public function updateProperty(UpdatePropertyRequest $request, Deal $deal, DealProperty $property)
{
    // Check authorization
    if (!$this->authorizeAccess($deal)) {
        return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
    }

    try {
        DB::beginTransaction();

        // Update text fields
        $property->update($request->only([
            'unit_no', 'property_type_id', 'bedrooms', 'unit_size',
            'area_id', 'listing_id', 'developer_id', 'developer_name', 'developer_phone',
            'budget_from', 'budget_to', 'purchase_price', 'commission'
        ]));

        // ✅ Handle EOI Documents (append)
        if ($request->hasFile('eoi_documents')) {
            $existing = is_array($property->eoi_documents) ? $property->eoi_documents : [];
            $newEoiDocs = [];
            foreach ($request->file('eoi_documents') as $file) {
                $path = \App\Support\Brand\BrandIsolation::storeInDirectory($file, "deals/{$deal->id}/properties/eoi_documents");
                $newEoiDocs[] = [
                    'original_name' => $file->getClientOriginalName(),
                    'path' => $path,
                    'mime_type' => $file->getMimeType(),
                    'size' => $file->getSize(),
                ];
            }
            $property->eoi_documents = array_values(array_merge($existing, $newEoiDocs));
        }

        // ✅ Handle Booking Documents (append)
        if ($request->hasFile('booking_documents')) {
            $existing = is_array($property->booking_documents) ? $property->booking_documents : [];
            $newBookingDocs = [];
            foreach ($request->file('booking_documents') as $file) {
                $path = \App\Support\Brand\BrandIsolation::storeInDirectory($file, "deals/{$deal->id}/properties/booking_documents");
                $newBookingDocs[] = [
                    'original_name' => $file->getClientOriginalName(),
                    'path' => $path,
                    'mime_type' => $file->getMimeType(),
                    'size' => $file->getSize(),
                ];
            }
            $property->booking_documents = array_values(array_merge($existing, $newBookingDocs));
        }

        // Handle payment_proof files (append)
        if ($request->hasFile('payment_proof')) {
            $existing = is_array($property->payment_proof) ? $property->payment_proof : [];
            $newProof = [];
            foreach ($request->file('payment_proof') as $file) {
                $path = \App\Support\Brand\BrandIsolation::storeInDirectory($file, "deals/{$deal->id}/properties/payment_proof");
                $newProof[] = [
                    'original_name' => $file->getClientOriginalName(),
                    'path' => $path,
                    'mime_type' => $file->getMimeType(),
                    'size' => $file->getSize(),
                ];
            }
            $property->payment_proof = array_values(array_merge($existing, $newProof));
        }

        // Handle spa_document files (append)
        if ($request->hasFile('spa_document')) {
            $existing = is_array($property->spa_document) ? $property->spa_document : [];
            $newSpa = [];
            foreach ($request->file('spa_document') as $file) {
                $path = \App\Support\Brand\BrandIsolation::storeInDirectory($file, "deals/{$deal->id}/properties/spa_document");
                $newSpa[] = [
                    'original_name' => $file->getClientOriginalName(),
                    'path' => $path,
                    'mime_type' => $file->getMimeType(),
                    'size' => $file->getSize(),
                ];
            }
            $property->spa_document = array_values(array_merge($existing, $newSpa));
        }

        // ✅ Handle MOU Documents (append)
        if ($request->hasFile('mou_documents')) {
            $existing = is_array($property->mou_documents) ? $property->mou_documents : [];
            $newMou = [];
            foreach ($request->file('mou_documents') as $file) {
                $path = \App\Support\Brand\BrandIsolation::storeInDirectory($file, "deals/{$deal->id}/properties/mou_documents");
                $newMou[] = [
                    'original_name' => $file->getClientOriginalName(),
                    'path' => $path,
                    'mime_type' => $file->getMimeType(),
                    'size' => $file->getSize(),
                ];
            }
            $property->mou_documents = array_values(array_merge($existing, $newMou));
        }

        // ✅ Handle NOC Documents (append)
        if ($request->hasFile('noc_documents')) {
            $existing = is_array($property->noc_documents) ? $property->noc_documents : [];
            $newNoc = [];
            foreach ($request->file('noc_documents') as $file) {
                $path = \App\Support\Brand\BrandIsolation::storeInDirectory($file, "deals/{$deal->id}/properties/noc_documents");
                $newNoc[] = [
                    'original_name' => $file->getClientOriginalName(),
                    'path' => $path,
                    'mime_type' => $file->getMimeType(),
                    'size' => $file->getSize(),
                ];
            }
            $property->noc_documents = array_values(array_merge($existing, $newNoc));
        }

        // ✅ Handle Title Deed Documents (append)
        if ($request->hasFile('title_deed_documents')) {
            $existing = is_array($property->title_deed_documents) ? $property->title_deed_documents : [];
            $newTitleDeed = [];
            foreach ($request->file('title_deed_documents') as $file) {
                $path = \App\Support\Brand\BrandIsolation::storeInDirectory($file, "deals/{$deal->id}/properties/title_deed_documents");
                $newTitleDeed[] = [
                    'original_name' => $file->getClientOriginalName(),
                    'path' => $path,
                    'mime_type' => $file->getMimeType(),
                    'size' => $file->getSize(),
                ];
            }
            $property->title_deed_documents = array_values(array_merge($existing, $newTitleDeed));
        }

        $property->save();

        // The unit's listing may have changed → relink the sold-out listing's seller.
        ListingSellerParty::reconcile($deal);

        DB::commit();

        // Load relationships for response
        $property->load(['propertyType', 'area.parent.parent.parent.parent.parent', 'developer']);

        $payload = $property->toArray();
        $payload['payment_proof'] = (new PropertyDocumentResource($property->payment_proof, 'payment_proof', (int) $property->id))->resolve($request);
        $payload['spa_document'] = (new PropertyDocumentResource($property->spa_document, 'spa', (int) $property->id))->resolve($request);
        $payload['eoi_documents'] = (new PropertyDocumentResource($property->eoi_documents, 'eoi', (int) $property->id))->resolve($request);
        $payload['booking_documents'] = (new PropertyDocumentResource($property->booking_documents, 'booking', (int) $property->id))->resolve($request);
        $payload['mou_documents'] = (new PropertyDocumentResource($property->mou_documents, 'mou', (int) $property->id))->resolve($request);
        $payload['noc_documents'] = (new PropertyDocumentResource($property->noc_documents, 'noc', (int) $property->id))->resolve($request);

        return response()->json([
            'success' => true,
            'data' => $payload,
            'message' => 'Property updated successfully'
        ]);

    } catch (\Exception $e) {
        DB::rollBack();
        \Log::error('Error updating property: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Failed to update property: ' . $e->getMessage()
        ], 500);
    }
}

    private function authorizeAccess($deal)
    {
        // Matches Deal::scopeVisibleFor() and User::canViewDeal() — current responsible
        // person (+ their manager/team_lead/admin hierarchy) or super_admin only. A deal
        // reassigned outside the team shouldn't stay accessible just because someone on
        // the team originally added it.
        return auth()->user()->canViewDeal($deal);
    }


public function deletePropertyDocument(Request $request)
{
    try {
        $deal = Deal::find($request->deal_id);
        $property = null;
        if ($request->filled('property_id')) {
            $property = DealProperty::find($request->property_id);
        }
        if (!$property && $deal) {
            $property = $deal->properties()->orderBy('sort_order')->orderBy('id')->first();
        }
        
        if (!$deal || !$property) {
            return response()->json(['success' => false, 'message' => 'Not found'], 404);
        }

        if (!$this->authorizeAccess($deal)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }
        
        // ✅ دعم جميع أنواع المستندات
        $validDocumentTypes = ['payment_proof', 'spa_document', 'eoi_documents', 'booking_documents', 'mou_documents', 'noc_documents', 'title_deed_documents'];
        $documentType = $request->document_type;
        
        if (!in_array($documentType, $validDocumentTypes, true)) {
            return response()->json(['success' => false, 'message' => 'Invalid document type'], 422);
        }

        $filePath = (string) $request->file_path;
        $normalizedInputPath = ltrim(parse_url($filePath, PHP_URL_PATH) ?: $filePath, '/');
        $inputBasename = $normalizedInputPath ? basename($normalizedInputPath) : null;

        // DealProperty casts payment_proof/spa_document to array
        $currentDocs = $property->{$documentType};
        if (!is_array($currentDocs)) {
            if (is_string($currentDocs) && $currentDocs !== '') {
                $decoded = json_decode($currentDocs, true);
                $currentDocs = is_array($decoded) ? $decoded : [];
            } else {
                $currentDocs = [];
            }
        }

        // Never delete from a client-supplied path alone — only remove storage for a
        // path that is actually associated with this property document field.
        $matchedStoragePath = null;
        $filteredDocs = [];
        foreach ($currentDocs as $doc) {
            $docPath = (string) ($doc['path'] ?? $doc['file_path'] ?? '');
            $docUrl = (string) ($doc['url'] ?? $doc['file_url'] ?? '');
            $docOriginalName = (string) ($doc['original_name'] ?? $doc['file_name'] ?? $doc['name'] ?? '');

            $normalizedDocPath = ltrim(parse_url($docPath, PHP_URL_PATH) ?: $docPath, '/');
            $normalizedDocUrlPath = ltrim(parse_url($docUrl, PHP_URL_PATH) ?: $docUrl, '/');
            $docBasename = $normalizedDocPath ? basename($normalizedDocPath) : ($normalizedDocUrlPath ? basename($normalizedDocUrlPath) : null);

            $matchesByPath = $normalizedInputPath !== '' && (
                $normalizedDocPath === $normalizedInputPath ||
                $normalizedDocUrlPath === $normalizedInputPath
            );
            $matchesByBasename = $inputBasename && $docBasename && $inputBasename === $docBasename;
            $matchesByOriginalName = $inputBasename && $docOriginalName !== '' && $docOriginalName === $inputBasename;

            if ($matchesByPath || $matchesByBasename || $matchesByOriginalName) {
                if ($normalizedDocPath !== '') {
                    $matchedStoragePath = $normalizedDocPath;
                }
                continue;
            }
            $filteredDocs[] = $doc;
        }

        if ($matchedStoragePath !== null) {
            \App\Support\Brand\BrandIsolation::deletePublicPath($matchedStoragePath);
        }

        $property->{$documentType} = !empty($filteredDocs) ? array_values($filteredDocs) : null;
        $property->save();
        
        return response()->json([
            'success' => true,
            'message' => 'Document deleted successfully'
        ]);
        
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => 'Delete failed: ' . $e->getMessage()
        ], 500);
    }
}
public function addProperty(Request $request, Deal $deal)
{
    if (!$this->authorizeAccess($deal)) {
        return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
    }
    
    // ✅ Validation rules
    // Developer/sales-person fields are primary-only (off-plan) — secondary/rental units
    // come from a linked listing and never carry a developer contact. unit_size/bedrooms
    // are still nullable there since a land/plot listing has no bedrooms.
    $isPrimary = $deal->deal_type === 'primary';
    $validated = $request->validate([
        'unit_no' => 'required|string|max:255',
        'property_type_id' => 'required|exists:property_types,id',
        'bedrooms' => 'nullable|string|max:50',
        'unit_size' => $isPrimary ? 'required|numeric|min:0' : 'nullable|numeric|min:0',
        'area_id' => 'required|exists:areas,id',
        'developer_id' => $isPrimary ? 'required|exists:developers,id' : 'nullable|exists:developers,id',
        'developer_name' => $isPrimary ? 'required|string|max:255' : 'nullable|string|max:255',
        'developer_phone' => $isPrimary ? 'required|string|max:50' : 'nullable|string|max:50',
        'budget_from' => 'nullable|numeric|min:0',
        'budget_to' => 'nullable|numeric|min:0|gte:budget_from',
        'purchase_price' => 'nullable|numeric|min:0',
        'commission' => 'nullable|numeric|min:0|max:100',
        'listing_id' => 'nullable|exists:listings,id',
    ]);
    
    try {
        DB::beginTransaction();
        
        $property = $deal->properties()->create([
            'sort_order' => $deal->properties()->count(),
            'unit_no' => $validated['unit_no'] ?? null,
            'property_type_id' => $validated['property_type_id'] ?? null,
            'bedrooms' => $validated['bedrooms'] ?? null,
            'unit_size' => $validated['unit_size'] ?? null,
            'area_id' => $validated['area_id'] ?? null,
            'listing_id' => $validated['listing_id'] ?? null,
            'developer_id' => $validated['developer_id'] ?? null,
            'developer_name' => $validated['developer_name'] ?? null,
            'developer_phone' => $validated['developer_phone'] ?? null,
            'budget_from' => $validated['budget_from'] ?? null,
            'budget_to' => $validated['budget_to'] ?? null,
            'purchase_price' => $validated['purchase_price'] ?? null,
            'commission' => $validated['commission'] ?? null,
        ]);

        // Same file-handling as updateProperty() — a freshly-added property can already
        // carry its Title Deed / Proof of Payment if the stage they're adding it at
        // already requires one (e.g. Won).
        if ($request->hasFile('title_deed_documents')) {
            $newTitleDeed = [];
            foreach ($request->file('title_deed_documents') as $file) {
                $path = \App\Support\Brand\BrandIsolation::storeInDirectory($file, "deals/{$deal->id}/properties/title_deed_documents");
                $newTitleDeed[] = [
                    'original_name' => $file->getClientOriginalName(),
                    'path' => $path,
                    'mime_type' => $file->getMimeType(),
                    'size' => $file->getSize(),
                ];
            }
            $property->title_deed_documents = $newTitleDeed;
        }

        if ($request->hasFile('payment_proof')) {
            $newProof = [];
            foreach ($request->file('payment_proof') as $file) {
                $path = \App\Support\Brand\BrandIsolation::storeInDirectory($file, "deals/{$deal->id}/properties/payment_proof");
                $newProof[] = [
                    'original_name' => $file->getClientOriginalName(),
                    'path' => $path,
                    'mime_type' => $file->getMimeType(),
                    'size' => $file->getSize(),
                ];
            }
            $property->payment_proof = $newProof;
        }

        if ($property->isDirty()) {
            $property->save();
        }

        // New unit on a sold-out listing → link that listing's seller.
        ListingSellerParty::reconcile($deal);

        DB::commit();

        // Load relationships for response
        $property->load(['propertyType', 'area.parent.parent.parent.parent.parent', 'developer']);
        
        return response()->json([
            'success' => true,
            'data' => $property,
            'message' => 'Property added successfully'
        ]);
        
    } catch (\Illuminate\Validation\ValidationException $e) {
        DB::rollBack();
        return response()->json([
            'success' => false,
            'message' => 'Validation failed',
            'errors' => $e->errors()
        ], 422);
    } catch (\Exception $e) {
        DB::rollBack();
        return response()->json([
            'success' => false,
            'message' => 'Failed to add property: ' . $e->getMessage()
        ], 500);
    }
}
private function extractPropertyFiles(Request $request, string $key, int $index): array
{
    $files = $request->file($key);

    if (!is_array($files)) {
        return [];
    }

    $fileGroup = $files[$index] ?? null;

    if (!$fileGroup) {
        return [];
    }

    return $this->flattenValidUploadedFiles($fileGroup);
}
   private function getStageDateField(int $stageOrder, string $dealType): ?string
    {
        $dateFieldMap = [
            'primary' => [
                2 => 'eoi_date',
                3 => 'booking_date',
                4 => 'spa_date',
                // 5 => 'won_date',
            ],
            'secondary' => [
                2 => 'security_deposit_date',
                3 => 'mou_date',
                4 => 'noc_date',
                // 5 => 'won_date',
            ],
            // 'rental' => [
            //     2 => 'application_date',
            //     3 => 'contract_date',
            //     4 => 'ejari_date',
            //     5 => 'won_date',
            // ],
        ];

        return $dateFieldMap[$dealType][$stageOrder] ?? null;
    }

    /**
     * تحديث تاريخ المرحلة تلقائياً عند الوصول إليها
     */
    private function updateStageDate(Deal $deal, int $newStageId)
    {
        $stage = Stage::find($newStageId);
        if (!$stage) {
            return;
        }

        $stageOrder = (int) $stage->order;
        $dealType = $deal->deal_type;
        $dateField = $this->getStageDateField($stageOrder, $dealType);

        if ($dateField && empty($deal->$dateField)) {
            $deal->$dateField = Carbon::now();
            $deal->save();

            Log::info('Stage date auto-updated', [
                'deal_id' => $deal->id,
                'stage' => $stage->name,
                'field' => $dateField,
                'date' => $deal->$dateField
            ]);
        }
    }


    /**
 * Change a deal's type (primary / secondary / rental). Admin & super_admin only.
 * Stages are per deal type, so the deal is moved to the equivalent stage of the new type.
 */
public function changeDealType(Request $request, Deal $deal): JsonResponse
{
    $user = auth()->user();

    if (!$user->hasRole(['super_admin', 'admin'])) {
        return response()->json([
            'success' => false,
            'message' => 'Only admins can change the deal type',
        ], 403);
    }

    if (!$this->authorizeAccess($deal)) {
        return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
    }

    $validated = $request->validate([
        'deal_type' => 'required|in:primary,secondary,rental',
    ]);

    $oldType = $deal->deal_type;
    $newType = $validated['deal_type'];

    if ($oldType === $newType) {
        return response()->json([
            'success' => true,
            'message' => 'Deal type is unchanged',
            'data' => new DealResource($deal->load(Deal::withDetailGraph(['lead', 'stage', 'parties.documents', 'documents', 'responsiblePerson', 'properties']))),
        ]);
    }

    try {
        DB::beginTransaction();

        $oldStageId = $deal->stage_id;
        $newStage = $this->resolveStageForDealType($newType);

        if (!$newStage) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => "No stages are configured for deal type '{$newType}'",
            ], 422);
        }

        $deal->deal_type = $newType;
        $deal->stage_id = $newStage->id;
        $deal->save();

        // Listing sellers only belong to secondary deals.
        ListingSellerParty::reconcile($deal);

        // Keep the linked lead in sync if the deal landed on the Lost stage.
        $this->syncLeadStageOnDealLost($deal, (int) $newStage->id);

        DealHistoryHelper::log($deal->id, [
            'action' => 'updated',
            'changes' => [
                'deal_type' => ['old' => $oldType, 'new' => $newType],
                'stage' => ['old' => $oldStageId, 'new' => $newStage->id],
            ],
            'user_id' => $user->id,
        ]);

        DB::commit();

        $deal->load(Deal::withDetailGraph(['lead', 'stage', 'parties.documents', 'documents', 'responsiblePerson', 'properties']));
        $this->broadcastDealUpdate($deal, 'updated');

        return response()->json([
            'success' => true,
            'message' => 'Deal type changed successfully',
            'data' => new DealResource($deal),
        ]);
    } catch (\Throwable $e) {
        DB::rollBack();
        Log::error('Error in changeDealType', ['deal_id' => $deal->id, 'error' => $e->getMessage()]);
        return response()->json([
            'success' => false,
            'message' => 'Failed to change deal type',
            'error' => $e->getMessage(),
        ], 500);
    }
}

/**
 * Always land on the first stage (lowest order) of the target deal type.
 */
private function resolveStageForDealType(string $newType): ?Stage
{
    return Stage::where('stage_type', 'deal')
        ->where('deal_type', $newType)
        ->orderBy('order')
        ->orderBy('id')
        ->first();
}
}