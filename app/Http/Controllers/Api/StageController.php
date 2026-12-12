<?php

namespace App\Http\Controllers\Api;

use App\Support\UaeDateRange;
use App\Http\Controllers\Controller;
use App\Helpers\ApiResponse;
use App\Http\Requests\Stage\StageRequest;
use App\Http\Requests\Stage\StageReorderRequest;
use App\Http\Resources\Lead\KanbanLeadCardResource;
use App\Http\Resources\Lead\LeadResource;
use App\Http\Resources\Stage\StageResource;
use App\Http\Resources\Stage\StageCollection;
use App\Models\Area;
use App\Models\Stage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Models\Deal;
use App\Models\Lead;
use App\Models\User;
use App\Services\LeadKanbanHeatCache;
use App\Services\LeadTextSearch;
use DB;
use Illuminate\Support\Facades\Schema;
class StageController extends Controller
{
     public function __construct()
    {
        $this->middleware('permission:stages-list', ['only' => []]);
        $this->middleware('permission:stages-create', ['only' => ['store']]);
        $this->middleware('permission:stages-edit', ['only' => ['update', 'reorder']]);
        $this->middleware('permission:stages-delete', ['only' => ['destroy']]);
    }
    /**
     * Get all stages
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $stages = Stage::query();
            if($request->stage_type){
                $stages->where('stage_type',$request->stage_type);
            }else{
                 $stages->where('stage_type','lead');
            }
            
            if($request->deal_type){
                $stages->where('deal_type',$request->deal_type);
            }
            $stages=$stages->with('revertToStage')->orderBy('order')->get();
            return ApiResponse::success(
                new StageCollection($stages),
                'Stages retrieved successfully'
            );
        } catch (\Exception $e) {
            // dd($e->getMessage());
             \Log::info('Failed to retrieve stages: ' . $e->getMessage(), [
                'stack' => $e->getTraceAsString(),
                'request' => $request->all()
            ]);
            return ApiResponse::error('Failed to retrieve stages: ' . $e->getMessage());
        }
    }

    /**
     * Create a new stage
     */
    public function store(StageRequest $request): JsonResponse
    {
        try {
            
            $data = $request->validated();

                if (!isset($data['order'])) {
                    $lastOrder = Stage::max('order'); 
                    $data['order'] = $lastOrder ? $lastOrder + 1 : 1;
                }
                 $data['notification_times'] = $data['notification_times'] ?? [30, 15, 5];
                $stage = Stage::create($data + [
                    'added_by' => auth()->id(),
                ]);
                $stage->load('revertToStage');
            return ApiResponse::success(
                new StageResource($stage),
                'Stage created successfully', 
                201
            );
        } catch (\Exception $e) {
            return ApiResponse::error('Failed to create stage: ' . $e->getMessage());
        }
    }

    /**
     * Get a single stage
     */
    public function show(Stage $stage): JsonResponse
    {
        try {
            $stage->loadCount('leads');
             $stage->load('revertToStage');
            return ApiResponse::success(
                new StageResource($stage),
                'Stage retrieved successfully'
            );
        } catch (\Exception $e) {
            return ApiResponse::error('Failed to retrieve stage: ' . $e->getMessage());
        }
    }

    /**
     * Update a stage
     */
      public function update(StageRequest $request, Stage $stage): JsonResponse
    {
        try {
            $validated = $request->validated();

            // 🔽 معالجة أوقات الإشعارات
            if (isset($validated['notification_times'])) {
                $validated['notification_times'] = $this->processNotificationTimes(
                    $validated['notification_times']
                );
            }

            if (isset($validated['revert_to_stage_id']) && 
                $validated['revert_to_stage_id'] == $stage->id) {
                return ApiResponse::error(
                    'A stage cannot revert to itself',
                    422,
                    ['revert_to_stage_id' => ['Cannot select the same stage as revert target']]
                );
            }

            if (isset($validated['revert_to_stage_id']) && $validated['revert_to_stage_id']) {
                $targetStage = Stage::find($validated['revert_to_stage_id']);
                if ($targetStage && $targetStage->order >= $stage->order) {
                    return ApiResponse::error(
                        'Revert target stage must be before the current stage',
                        422,
                        ['revert_to_stage_id' => ['Target stage must have lower order than current stage']]
                    );
                }
            }

            $stage->update($validated);

            $stage->load('revertToStage');

            return ApiResponse::success(
                new StageResource($stage),
                'Stage updated successfully'
            );
        } catch (\Exception $e) {
            return ApiResponse::error('Failed to update stage: ' . $e->getMessage());
        }
    }

    /**
     * Delete a stage
     */
     public function destroy(Stage $stage): JsonResponse
    {
        try {
            // 🔽 التحقق من عدم وجود Leads في هذه المرحلة
            if ($stage->leads()->count() > 0) {
                return ApiResponse::error(
                    'Cannot delete stage with existing leads',
                    422,
                    ['stage' => ['This stage has leads assigned to it']]
                );
            }

            // 🔽 التحقق من عدم استخدام هذه المرحلة كمرحلة مستهدفة للرجوع
            $isTargeted = Stage::where('revert_to_stage_id', $stage->id)->exists();
            if ($isTargeted) {
                return ApiResponse::error(
                    'Cannot delete stage that is used as revert target by other stages',
                    422,
                    ['stage' => ['This stage is used as revert target by other stages']]
                );
            }

            $stage->delete();

            return ApiResponse::success(null, 'Stage deleted successfully');
        } catch (\Exception $e) {
            return ApiResponse::error('Failed to delete stage: ' . $e->getMessage());
        }
    }

    /**
     * Reorder stages
     */
    public function reorder(StageReorderRequest $request): JsonResponse
    {
        try {
            foreach ($request->validated()['stages'] as $stageData) {
                Stage::where('id', $stageData['id'])->update(['order' => $stageData['order']]);
            }

            $stages = Stage::withCount('leads')->with('revertToStage')->orderBy('order')->get();

            return ApiResponse::success(
                new StageCollection($stages),
                'Stages reordered successfully'
            );
        } catch (\Exception $e) {
            return ApiResponse::error('Failed to reorder stages: ' . $e->getMessage());
        }
    }
    public function getAvailableRevertStages(Stage $stage): JsonResponse
    {
        try {
            $stages = Stage::where('id', '!=', $stage->id)
                ->where('order', '<', $stage->order) // فقط المراحل السابقة
                ->orderBy('order')
                ->get(['id', 'name', 'order', 'color']);

            return ApiResponse::success(
                $stages,
                'Available revert stages retrieved successfully'
            );
        } catch (\Exception $e) {
            return ApiResponse::error('Failed to retrieve available stages: ' . $e->getMessage());
        }
    }
      protected function processNotificationTimes($times): array
    {
        if (is_string($times)) {
            $times = array_map('trim', explode(',', $times));
        }

        if (empty($times)) {
            return [30, 15, 5];
        }

        $times = array_filter($times, function ($time) {
            return is_numeric($time) && $time > 0 && $time <= 1440;
        });

        $times = array_map('intval', $times);

        $times = array_unique($times);

        sort($times);

        return !empty($times) ? $times : [30, 15, 5];
    }

 public function getStagesWithLeads(Request $request): JsonResponse
{
    try {
        $user = auth()->user();
        // The board UI asks for 12–20; cap outside callers so one request can't pull 100+/stage.
        $perPage = max(1, min((int) $request->get('per_page', 15), 50));

        $userRole = $user->roles()->first()?->name ?? 'sales';
        $perfStart = microtime(true);
        // First paint: first page of cards only. Exact COUNT(*) / heat SUM over 80k+
        // unqualified leads is deferred (exact_counts=1 or /kanban/stage-counts).
        $deferHeavyAggregates = ! $request->boolean('exact_counts');

        if ($this->kanbanPerfQueryLogEnabled()) {
            DB::enableQueryLog();
        }

        // ================= stages allowed for this role =================
        $stageVisibility = DB::table('stage_visibility')
            ->where('role_name', $userRole)
            ->first();

        $visibleStageIds = [];
        if ($stageVisibility) {
            $decoded = json_decode($stageVisibility->visible_stages, true);
            $visibleStageIds = is_array($decoded) ? array_values(array_filter($decoded)) : [];
        }
        if (empty($visibleStageIds)) {
            $visibleStageIds = Stage::where('stage_type', 'lead')->pluck('id')->toArray();
        }

        // accountant: only the Converted stage column — no other lead stages at all.
        if ($user->isAccountant()) {
            $visibleStageIds = \App\Models\Lead::convertedStageIds() ?: [0];
        }

        // Listing-team managers and sales always see the first stage (New Lead) — they create
        // leads straight into it — even when stage visibility hides it for their role.
        // branch_admin too: they see unassigned (#1) New Lead leads (User::unassignedNewLeadStageId).
        if (($user->hasAnyRole(['manager', 'sales']) && $user->is_listing_team) || $user->hasRole('branch_admin')) {
            $newLeadStageId = Stage::where('stage_type', 'lead')->orderBy('order')->value('id');
            if ($newLeadStageId && !in_array($newLeadStageId, $visibleStageIds)) {
                $visibleStageIds[] = $newLeadStageId;
            }
        }

        // ================= stages =================
        $stagesQuery = Stage::where('stage_type', 'lead')
            ->where('name', '!=', 'lead pool')
            ->whereIn('id', $visibleStageIds)
            ->orderBy('order');
        if ($request->filled('stage_id')) {
            $stagesQuery->where('id', $request->stage_id);
        }
        $stages = $stagesQuery->get();
        $stageIds = $stages->pluck('id')->all();
        $stageOrderById = $stages->pluck('order', 'id'); // for order==1 sort branch

        if (empty($stageIds)) {
            return ApiResponse::success([
                'stages' => [],
                'analytics' => ['tempCold' => 0, 'tempWarm' => 0, 'tempHot' => 0, 'callAnswered' => 0, 'callNoAnswer' => 0],
                'pagination' => ['current_page' => $request->get('page', 1), 'per_page' => $perPage, 'total_stages' => 0],
            ], 'Stages with paginated leads retrieved successfully');
        }

        // ================= base leads query with permissions =================
        $kanbanEagerLoads = [
            'addedBy:id,name,display_name,avatar,status,parent_id',
            // parent_id: needed by KanbanLeadCardResource to resolve reports-to/branch (parent/admin_parent/office chain).
            'responsiblePerson:id,name,display_name,avatar,parent_id',
            'propertyType:id,name',
            'area:id,name',
        ];

        $baseLeadsQuery = $this->scopedLeadsQuery($request, $user);

        // Below min length is ignored (normal board) — avoids 1-char full-table LIKE scans.
        $isTextSearch = $request->filled('search') && LeadTextSearch::isActionable((string) $request->search);
        // Temporary benchmark switch — see config/lead_scoring.php → kanban_search.skip_ranking
        $skipSearchRanking = $isTextSearch && (bool) config('lead_scoring.kanban_search.skip_ranking', false);
        // Super-admin "Duplicates" toggle — same soft board path as text search (skip exact COUNT).
        $isDuplicateFilter = (($request->boolean('has_duplicate') || $request->boolean('has_blacklist'))
            && $user->canUseDuplicateFilters()) || $this->wantsBrokerOnly($request);
        $skipHeavyBoardAggregates = $isTextSearch || $skipSearchRanking || $isDuplicateFilter;

        // ================= analytics counts (chip totals, pre-heat-filter) =================
        // Fast board: serve warm cache only; miss → empty + analytics_pending for background fill.
        // Skip during free-text search / duplicates filter.
        $analyticsPending = false;
        if ($skipHeavyBoardAggregates) {
            $leadAnalytics = [
                'tempCold' => 0,
                'tempWarm' => 0,
                'tempHot' => 0,
                'callAnswered' => 0,
                'callNoAnswer' => 0,
            ];
        } elseif ($deferHeavyAggregates) {
            $exactHeat = LeadKanbanHeatCache::getExact($user, $request);
            $cachedHeat = $exactHeat ?? LeadKanbanHeatCache::getOnly($user, $request);
            if ($cachedHeat !== null) {
                $leadAnalytics = $cachedHeat;
                // Last-known (not exact) totals paint now; stage-counts refreshes them.
                $analyticsPending = $exactHeat === null;
            } else {
                $leadAnalytics = [
                    'tempCold' => 0,
                    'tempWarm' => 0,
                    'tempHot' => 0,
                    'callAnswered' => 0,
                    'callNoAnswer' => 0,
                ];
                $analyticsPending = true;
            }
        } else {
            $leadAnalytics = $this->leadHeatAnalytics($request, $user, $baseLeadsQuery, false);
        }

        // ================= apply heat chip filter (affects stage counts + lists only) =================
        if ($request->filled('heat')) {
            $heat = $request->heat;
            $baseLeadsQuery->where(function ($qq) use ($heat) {
                $qq->where('status_lead', $heat);
            });
        }

        $stagesWithLeads = [];
        $allLeadsForMeta = collect();

        // Exact per-stage totals for header badges — skip on fast first paint and during
        // free-text / duplicates filter. Soft has_more (limit+1) avoids COUNT(*) over 80k+ rows.
        $exactCountsByStage = collect();
        $countsPending = false;
        if (! $isTextSearch && ! $isDuplicateFilter && ! $deferHeavyAggregates) {
            $exactCountsByStage = \App\Support\LeadBoardIndexHint::apply(clone $baseLeadsQuery)
                ->whereIn('stage_id', $stageIds)
                ->reorder()
                ->toBase()
                ->selectRaw('stage_id, COUNT(*) as cnt')
                ->groupBy('stage_id')
                ->pluck('cnt', 'stage_id');
        } elseif (! $isTextSearch && ! $isDuplicateFilter && $deferHeavyAggregates) {
            $countsPending = true;
        }

        if ($isTextSearch) {
            $idsByStage = [];
            $orderOneStageIds = $stageOrderById->filter(fn ($o) => (int) $o === 1)->keys()->all();

            if ($skipSearchRanking) {
                // Phase 1: ONE search pass (ROW_NUMBER) instead of N per-stage LIKE queries.
                // Same id order as the previous skip-ranking path; bounded to perPage+1 per stage.
                $rankedQuery = (clone $baseLeadsQuery)
                    ->whereIn('stage_id', $stageIds)
                    ->select('leads.id', 'leads.stage_id')
                    ->selectRaw('ROW_NUMBER() OVER (PARTITION BY stage_id ORDER BY id ASC) as rn');

                $rankedRows = DB::query()->fromSub($rankedQuery, 'ranked_leads')
                    ->where('rn', '<=', $perPage + 1)
                    ->get(['id', 'stage_id', 'rn']);

                foreach ($stages as $stage) {
                    $idsByStage[$stage->id] = $rankedRows
                        ->where('stage_id', $stage->id)
                        ->pluck('id')
                        ->all();
                }
            } else {
                $searchTerm = trim((string) $request->search);
                $searchDigits = preg_replace('/\D+/', '', $searchTerm) ?? '';
                $isNarrowSearch = (
                    (strlen($searchDigits) >= 4 && preg_match('/^[\d\s\+\-\(\)]+$/', $searchTerm) === 1)
                    || str_contains($searchTerm, '@')
                );

                if ($isNarrowSearch) {
                    // Phone/email: few matches expected — one scan, no window ranking.
                    $matchRows = (clone $baseLeadsQuery)
                        ->whereIn('stage_id', $stageIds)
                        ->limit(2000)
                        ->get(['id', 'stage_id', 'created_at', 'bitrix24_last_activity_at']);

                    $grouped = $matchRows->groupBy('stage_id');
                    foreach ($stages as $stage) {
                        $rows = $grouped->get($stage->id, collect());
                        if (in_array($stage->id, $orderOneStageIds, true)) {
                            $rows = $rows->sortBy([
                                ['created_at', 'desc'],
                                ['id', 'desc'],
                            ])->values();
                        } else {
                            $rows = $rows->sortByDesc(function ($r) {
                                $activity = $r->bitrix24_last_activity_at ?: $r->created_at;
                                if ($activity instanceof \DateTimeInterface) {
                                    return $activity->getTimestamp();
                                }

                                return $activity ? strtotime((string) $activity) : 0;
                            })->values();
                        }
                        $idsByStage[$stage->id] = $rows->take($perPage + 1)->pluck('id')->all();
                    }
                } else {
                    // Broad text: one ranked ID scan (avoids repeating the LIKE filter per stage).
                    $orderOneList = implode(',', array_map('intval', $orderOneStageIds ?: [0]));
                    $rankedSql = "
                        ROW_NUMBER() OVER (
                            PARTITION BY stage_id
                            ORDER BY
                                CASE WHEN stage_id IN ({$orderOneList}) THEN created_at END DESC,
                                CASE WHEN stage_id IN ({$orderOneList}) THEN id END DESC,
                                COALESCE(bitrix24_last_activity_at, created_at) DESC
                        ) as rn
                    ";

                    $rankedQuery = (clone $baseLeadsQuery)
                        ->whereIn('stage_id', $stageIds)
                        ->select('leads.id', 'leads.stage_id')
                        ->selectRaw($rankedSql);

                    $rankedRows = DB::query()->fromSub($rankedQuery, 'ranked_leads')
                        ->where('rn', '<=', $perPage + 1)
                        ->get(['id', 'stage_id', 'rn']);

                    foreach ($stages as $stage) {
                        $idsByStage[$stage->id] = $rankedRows
                            ->where('stage_id', $stage->id)
                            ->pluck('id')
                            ->all();
                    }
                }
            }

            $allIds = collect($idsByStage)->flatten()->unique()->values()->all();
            $leadsById = empty($allIds)
                ? collect()
                : Lead::query()
                    ->select(KanbanLeadCardResource::cardSelect())
                    ->whereIn('id', $allIds)
                    ->with($kanbanEagerLoads)
                    ->withCount(['mergedLeads as merged_count'])
                    ->get()
                    ->keyBy('id');

            foreach ($stages as $stage) {
                $stageIdsList = $idsByStage[$stage->id] ?? [];
                $hasMore = count($stageIdsList) > $perPage;
                if ($hasMore) {
                    $stageIdsList = array_slice($stageIdsList, 0, $perPage);
                }

                $leads = collect($stageIdsList)
                    ->map(fn ($id) => $leadsById->get($id))
                    ->filter()
                    ->values();

                // Soft totals during search: badge falls back to loaded length when total is null;
                // has_more_pages drives Load More without an exact COUNT(*).
                $loaded = $leads->count();
                $allLeadsForMeta = $allLeadsForMeta->merge($leads);

                $stagesWithLeads[] = [
                    'id' => $stage->id,
                    'name' => $stage->name,
                    'order' => $stage->order,
                    'color' => $stage->color,
                    'lead_count' => $loaded,
                    'leads' => $leads,
                    'pagination' => [
                        'current_page' => 1,
                        'last_page' => $hasMore ? 2 : 1,
                        'per_page' => $perPage,
                        'total' => $hasMore ? null : $loaded,
                        'has_more_pages' => $hasMore,
                    ],
                    'created_at' => $stage->created_at?->toISOString(),
                    'updated_at' => $stage->updated_at?->toISOString(),
                ];
            }
        } else {
            // Same order as getMoreStageLeads(), but only the first page of each
            // stage. A ROW_NUMBER() over every lead has to sort the whole table
            // before rn <= perPage can throw the rest away.
            $idsByStage = $this->firstPageLeadIdsByStage($baseLeadsQuery, $stages, $perPage + 1);
            // Exact header badges: a Converted lead with two deals counts as two.
            // Pagination stays on lead rows (computed above); this only adds the extras.
            $convertedBadgeExtra = (! $isDuplicateFilter && ! $countsPending)
                ? $this->extraDealsByConvertedStage($baseLeadsQuery, $stageIds)
                : [];

            $allIds = collect($idsByStage)->flatten()->unique()->values()->all();
            $leadsById = empty($allIds)
                ? collect()
                : Lead::query()
                    ->select(KanbanLeadCardResource::cardSelect())
                    ->whereIn('id', $allIds)
                    ->with($kanbanEagerLoads)
                    ->withCount(['mergedLeads as merged_count'])
                    ->get()
                    ->keyBy('id');

            foreach ($stages as $stage) {
                $stageIdsList = $idsByStage[$stage->id] ?? [];
                $hasMore = count($stageIdsList) > $perPage;
                if ($hasMore) {
                    $stageIdsList = array_slice($stageIdsList, 0, $perPage);
                }

                $leads = collect($stageIdsList)
                    ->map(fn ($id) => $leadsById->get($id))
                    ->filter()
                    ->values();

                $loaded = $leads->count();
                $allLeadsForMeta = $allLeadsForMeta->merge($leads);

                if ($isDuplicateFilter || $countsPending) {
                    // Soft totals — first paint / duplicates: avoid COUNT(*) over huge stages.
                    $stagesWithLeads[] = [
                        'id' => $stage->id,
                        'name' => $stage->name,
                        'order' => $stage->order,
                        'color' => $stage->color,
                        'lead_count' => $loaded,
                        'leads' => $leads,
                        'pagination' => [
                            'current_page' => 1,
                            'last_page' => $hasMore ? 2 : 1,
                            'per_page' => $perPage,
                            'total' => $hasMore ? null : $loaded,
                            'has_more_pages' => $hasMore,
                        ],
                        'created_at' => $stage->created_at?->toISOString(),
                        'updated_at' => $stage->updated_at?->toISOString(),
                    ];
                } else {
                    $total = (int) ($exactCountsByStage[$stage->id] ?? 0);
                    $lastPage = max(1, (int) ceil($total / max(1, $perPage)));
                    $badgeCount = $total + (int) ($convertedBadgeExtra[(int) $stage->id] ?? 0);

                    $stagesWithLeads[] = [
                        'id' => $stage->id,
                        'name' => $stage->name,
                        'order' => $stage->order,
                        'color' => $stage->color,
                        'lead_count' => $total,
                        'badge_count' => $badgeCount,
                        'leads' => $leads,
                        'pagination' => [
                            'current_page' => 1,
                            'last_page' => $lastPage,
                            'per_page' => $perPage,
                            'total' => $total,
                            'has_more_pages' => $total > $perPage,
                        ],
                        'created_at' => $stage->created_at?->toISOString(),
                        'updated_at' => $stage->updated_at?->toISOString(),
                    ];
                }
            }
        }

        // Warm parent chains once for inactive-creator / office walks on cards.
        User::warmHierarchy(
            $allLeadsForMeta->flatMap(fn ($lead) => array_filter([
                $lead->relationLoaded('addedBy') ? $lead->addedBy : null,
                $lead->relationLoaded('responsiblePerson') ? $lead->responsiblePerson : null,
            ]))
        );

        // Duplicate badge: one exact-phone lookup for all leads on the board (cheap, indexed).
        // Blacklisted label: one indexed lookup of blacklisted leads by phone digits / email.
        KanbanLeadCardResource::setKanbanMeta(
            [],
            $this->kanbanServiceDuplicateFlags($allLeadsForMeta),
            KanbanLeadCardResource::duplicateIdsByLeadId($allLeadsForMeta)
        );
        KanbanLeadCardResource::setEngagementUsersByLeadId(
            KanbanLeadCardResource::engagementUsersForLeads($allLeadsForMeta)
        );
        KanbanLeadCardResource::setDealsByLeadId(
            KanbanLeadCardResource::dealsForLeads($allLeadsForMeta)
        );

        foreach ($stagesWithLeads as &$stageRow) {
            $stageRow['leads'] = KanbanLeadCardResource::collection($stageRow['leads'])->resolve();
        }
        unset($stageRow);

        KanbanLeadCardResource::clearKanbanMeta();
        KanbanLeadCardResource::clearEngagementUsers();
        $this->logKanbanPerf($request, $perfStart);
        return ApiResponse::success([
            'stages' => $stagesWithLeads,
            'analytics' => $leadAnalytics,
            'counts_pending' => $countsPending,
            'analytics_pending' => $analyticsPending,
            // Temporary benchmark marker (see KANBAN_SEARCH_SKIP_RANKING).
            'search_ranking_disabled' => $skipSearchRanking,
            'pagination' => [
                'current_page' => $request->get('page', 1),
                'per_page' => $perPage,
                'total_stages' => count($stages),
            ],
        ], 'Stages with paginated leads retrieved successfully');

    } catch (\Exception $e) {
            $this->logKanbanPerf($request, $perfStart ?? microtime(true), $e->getMessage());
        return ApiResponse::error($e->getMessage());
    }
}

    /**
     * Lightweight re-fetch of just the chip totals (temp cold/warm/hot, call answered/no
     * answer) — same filters/permissions as getStagesWithLeads(), without the stages+leads
     * payload. Lets the frontend refresh these counts from the backend after a stage
     * change instead of estimating the delta locally.
     */
    public function getLeadAnalytics(Request $request): JsonResponse
    {
        try {
            $user = auth()->user();
            $baseLeadsQuery = $this->scopedLeadsQuery($request, $user);

            $isTextSearch = $request->filled('search') && LeadTextSearch::isActionable((string) $request->search);
            $skipSearchRanking = $isTextSearch && (bool) config('lead_scoring.kanban_search.skip_ranking', false);
            $leadAnalytics = $this->leadHeatAnalytics($request, $user, $baseLeadsQuery, $isTextSearch || $skipSearchRanking);

            return ApiResponse::success($leadAnalytics, 'Lead analytics retrieved successfully');
        } catch (\Exception $e) {
            return ApiResponse::error($e->getMessage());
        }
    }

    /**
     * Exact per-stage badge totals + heat chips for the visible lead scope.
     * Called in the background after the fast board first page has painted.
     */
    public function getStageCounts(Request $request): JsonResponse
    {
        try {
            $user = auth()->user();
            $userRole = $user->roles()->first()?->name ?? 'sales';

            $stageVisibility = DB::table('stage_visibility')
                ->where('role_name', $userRole)
                ->first();

            $visibleStageIds = [];
            if ($stageVisibility) {
                $decoded = json_decode($stageVisibility->visible_stages, true);
                $visibleStageIds = is_array($decoded) ? array_values(array_filter($decoded)) : [];
            }
            if (empty($visibleStageIds)) {
                $visibleStageIds = Stage::where('stage_type', 'lead')->pluck('id')->toArray();
            }
            if ($user->isAccountant()) {
                $visibleStageIds = \App\Models\Lead::convertedStageIds() ?: [0];
            }
            if (($user->hasAnyRole(['manager', 'sales']) && $user->is_listing_team) || $user->hasRole('branch_admin')) {
                $newLeadStageId = Stage::where('stage_type', 'lead')->orderBy('order')->value('id');
                if ($newLeadStageId && ! in_array($newLeadStageId, $visibleStageIds)) {
                    $visibleStageIds[] = $newLeadStageId;
                }
            }

            $stagesQuery = Stage::where('stage_type', 'lead')
                ->where('name', '!=', 'lead pool')
                ->whereIn('id', $visibleStageIds)
                ->orderBy('order');
            if ($request->filled('stage_id')) {
                $stagesQuery->where('id', $request->stage_id);
            }
            $stageIds = $stagesQuery->pluck('id')->all();

            $baseLeadsQuery = $this->scopedLeadsQuery($request, $user);
            $isTextSearch = $request->filled('search') && LeadTextSearch::isActionable((string) $request->search);
            $isDuplicateFilter = (($request->boolean('has_duplicate') || $request->boolean('has_blacklist'))
                && $user->canUseDuplicateFilters()) || $this->wantsBrokerOnly($request);

            if ($request->filled('heat')) {
                $heat = $request->heat;
                $baseLeadsQuery->where(function ($qq) use ($heat) {
                    $qq->where('status_lead', $heat);
                });
            }

            $skipHeat = $isTextSearch || $isDuplicateFilter;

            // Fast path — no heat chip filter and no exact heat cache: the badge counts and the
            // chip totals share the same scope, so get both from ONE grouped scan instead of
            // two full passes over the visible leads.
            if (! $skipHeat && ! $request->filled('heat') && ! empty($stageIds)
                && LeadKanbanHeatCache::getExact($user, $request) === null) {
                $rows = \App\Support\LeadBoardIndexHint::apply(clone $baseLeadsQuery)
                    ->reorder()
                    ->toBase()
                    ->selectRaw(
                        "stage_id, COUNT(*) AS cnt,
                        SUM(CASE WHEN status_lead = 'cold' THEN 1 ELSE 0 END) AS temp_cold,
                        SUM(CASE WHEN status_lead = 'warm' THEN 1 ELSE 0 END) AS temp_warm,
                        SUM(CASE WHEN status_lead = 'hot'  THEN 1 ELSE 0 END) AS temp_hot,
                        SUM(CASE WHEN stage_id = 5 AND interaction_result = 'answered'  THEN 1 ELSE 0 END) AS call_answered,
                        SUM(CASE WHEN stage_id = 5 AND interaction_result = 'no_answer' THEN 1 ELSE 0 END) AS call_no_answer"
                    )
                    ->groupBy('stage_id')
                    ->get();

                $byStage = [];
                $analytics = ['tempCold' => 0, 'tempWarm' => 0, 'tempHot' => 0, 'callAnswered' => 0, 'callNoAnswer' => 0];
                foreach ($rows as $row) {
                    $byStage[(int) $row->stage_id] = (int) $row->cnt;
                    $analytics['tempCold'] += (int) $row->temp_cold;
                    $analytics['tempWarm'] += (int) $row->temp_warm;
                    $analytics['tempHot'] += (int) $row->temp_hot;
                    $analytics['callAnswered'] += (int) $row->call_answered;
                    $analytics['callNoAnswer'] += (int) $row->call_no_answer;
                }
                $counts = [];
                foreach ($stageIds as $stageId) {
                    $counts[(string) $stageId] = (int) ($byStage[$stageId] ?? 0);
                }
                LeadKanbanHeatCache::store($user, $request, $analytics);

                return ApiResponse::success([
                    'counts' => $counts,
                    'badge_counts' => $this->badgeCountsIncludingDeals($counts, $baseLeadsQuery, $stageIds),
                    'analytics' => $analytics,
                ], 'Stage counts retrieved successfully');
            }

            $counts = [];
            if (! empty($stageIds) && ! $isTextSearch && ! $isDuplicateFilter) {
                $exactCountsByStage = \App\Support\LeadBoardIndexHint::apply(clone $baseLeadsQuery)
                    ->whereIn('stage_id', $stageIds)
                    ->reorder()
                    ->toBase()
                    ->selectRaw('stage_id, COUNT(*) as cnt')
                    ->groupBy('stage_id')
                    ->pluck('cnt', 'stage_id');

                foreach ($stageIds as $stageId) {
                    $counts[(string) $stageId] = (int) ($exactCountsByStage[$stageId] ?? 0);
                }
            }

            $analytics = $this->leadHeatAnalytics(
                $request,
                $user,
                $this->scopedLeadsQuery($request, $user),
                $skipHeat
            );

            return ApiResponse::success([
                'counts' => $counts,
                'badge_counts' => $this->badgeCountsIncludingDeals($counts, $baseLeadsQuery, $stageIds),
                'analytics' => $analytics,
            ], 'Stage counts retrieved successfully');
        } catch (\Exception $e) {
            return ApiResponse::error($e->getMessage());
        }
    }

    /**
     * Top ids per stage, same order as getMoreStageLeads().
     * Order 1: created_at DESC, id DESC. Every other stage: COALESCE(activity, created_at) DESC.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $baseLeadsQuery
     * @param  iterable<int, \App\Models\Stage>  $stages
     * @return array<int, array<int>>
     */
    private function firstPageLeadIdsByStage($baseLeadsQuery, $stages, int $limit): array
    {
        $stages = collect($stages)->values();
        $idsByStage = [];
        foreach ($stages as $stage) {
            $idsByStage[(int) $stage->id] = [];
        }

        if ($stages->isEmpty()) {
            return $idsByStage;
        }

        // One round-trip: UNION ALL of the same per-stage ORDER/LIMIT selects as before.
        // Parentheses required so MySQL keeps each branch's ORDER BY + LIMIT.
        $parts = [];
        $bindings = [];
        foreach ($stages as $stage) {
            $stageId = (int) $stage->id;
            $query = (clone $baseLeadsQuery)
                ->where('leads.stage_id', $stageId)
                ->reorder()
                ->selectRaw('leads.id as id, '.$stageId.' as stage_id_key');

            if ((int) $stage->order === 1) {
                $query->orderBy('leads.created_at', 'desc')->orderBy('leads.id', 'desc');
            } else {
                $query->orderBy('leads.bitrix24_last_activity_at', 'desc')
                    ->orderBy('leads.id', 'desc');
            }

            $query->limit($limit);
            $parts[] = '('.$query->toSql().')';
            $bindings = array_merge($bindings, $query->getBindings());
        }

        try {
            $rows = DB::select(implode(' UNION ALL ', $parts), $bindings);
            foreach ($rows as $row) {
                $sid = (int) $row->stage_id_key;
                if (! array_key_exists($sid, $idsByStage)) {
                    continue;
                }
                $idsByStage[$sid][] = (int) $row->id;
            }

            return $idsByStage;
        } catch (\Throwable $e) {
            // Fallback: previous N-query loop (identical ordering / limits).
            \Log::warning('kanban firstPageLeadIdsByStage union failed; falling back', [
                'error' => $e->getMessage(),
            ]);
        }

        foreach ($stages as $stage) {
            $query = (clone $baseLeadsQuery)
                ->where('leads.stage_id', $stage->id)
                ->reorder()
                ->select('leads.id');

            if ((int) $stage->order === 1) {
                $query->orderBy('leads.created_at', 'desc')->orderBy('leads.id', 'desc');
            } else {
                $query->orderBy('leads.bitrix24_last_activity_at', 'desc')
                    ->orderBy('leads.id', 'desc');
            }

            $idsByStage[(int) $stage->id] = $query->limit($limit)->pluck('id')->map(fn ($id) => (int) $id)->all();
        }

        return $idsByStage;
    }

    /**
     * Base Lead query scoped by the current user's visibility permissions and every
     * search/shortcut filter param — shared by getStagesWithLeads() and getLeadAnalytics()
     * so the two endpoints' counts can never drift apart.
     */
    /**
     * Header badge for each stage. Same as the lead-row count, except a Converted
     * lead with extra deals counts once per deal (two deals → two).
     *
     * @param  array<int|string, int>  $counts
     * @param  \Illuminate\Database\Eloquent\Builder  $baseLeadsQuery
     * @param  array<int, int>  $stageIds
     * @return array<int|string, int>
     */
    private function badgeCountsIncludingDeals(array $counts, $baseLeadsQuery, array $stageIds): array
    {
        if ($counts === []) {
            return $counts;
        }

        $badges = $counts;
        foreach ($this->extraDealsByConvertedStage($baseLeadsQuery, $stageIds) as $stageId => $extra) {
            $key = (string) $stageId;
            if (array_key_exists($key, $badges)) {
                $badges[$key] = (int) $badges[$key] + $extra;
            } elseif (array_key_exists($stageId, $badges)) {
                $badges[$stageId] = (int) $badges[$stageId] + $extra;
            }
        }

        return $badges;
    }

    /**
     * Extra deals beyond the first on each lead sitting in a Converted stage.
     * The lead itself is already in the stage's lead count, so a card with one
     * deal adds nothing and a card with two deals adds one.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $baseLeadsQuery
     * @param  array<int, int>  $stageIds
     * @return array<int, int>  stage id => extra deals
     */
    private function extraDealsByConvertedStage($baseLeadsQuery, array $stageIds): array
    {
        $convertedIds = array_values(array_intersect(
            array_map('intval', $stageIds),
            Lead::convertedStageIds()
        ));
        if ($convertedIds === []) {
            return [];
        }

        try {
            $leadSub = \App\Support\LeadBoardIndexHint::apply(clone $baseLeadsQuery)
                ->whereIn('leads.stage_id', $convertedIds)
                ->reorder()
                ->select('leads.id', 'leads.stage_id', 'leads.converted_to_deal_id');

            $dealSub = Deal::query()->reorder()->select('deals.id', 'deals.lead_id');

            $byLeadId = DB::query()
                ->fromSub(clone $leadSub, 'conv_leads')
                ->joinSub(clone $dealSub, 'conv_deals', 'conv_deals.lead_id', '=', 'conv_leads.id')
                ->selectRaw('conv_leads.id as lead_id, conv_leads.stage_id as stage_id, conv_deals.id as deal_id');

            $byLegacyLink = DB::query()
                ->fromSub(clone $leadSub, 'conv_leads')
                ->whereNotNull('conv_leads.converted_to_deal_id')
                ->joinSub(clone $dealSub, 'conv_deals', 'conv_deals.id', '=', 'conv_leads.converted_to_deal_id')
                ->selectRaw('conv_leads.id as lead_id, conv_leads.stage_id as stage_id, conv_deals.id as deal_id');

            $perLead = DB::query()
                ->fromSub($byLeadId->union($byLegacyLink), 'pairs')
                ->groupBy('lead_id', 'stage_id')
                ->selectRaw('lead_id, stage_id, COUNT(*) as deal_cnt');

            $rows = DB::query()
                ->fromSub($perLead, 'per_lead')
                ->groupBy('stage_id')
                ->selectRaw('stage_id, SUM(CASE WHEN deal_cnt > 1 THEN deal_cnt - 1 ELSE 0 END) as extra')
                ->get();
        } catch (\Throwable $e) {
            \Log::warning('converted stage deal badge failed', ['error' => $e->getMessage()]);

            return [];
        }

        $extra = [];
        foreach ($rows as $row) {
            $extra[(int) $row->stage_id] = (int) $row->extra;
        }

        return $extra;
    }

    private function scopedLeadsQuery(Request $request, User $user)
    {
        $baseLeadsQuery = Lead::query();

        // ================= permissions =================
        if ($user->hasRole('super_admin') || $user->id == 30 || $user->id == 33) {
            // super admin sees everything
        } elseif ($user->hasAnyRole(['manager', 'team_lead', 'admin', 'branch_admin']) || $user->seesBranchLeads()) {
            $subordinatesIds = $user->leadScopeUserIds();
            // Current responsible person only — a lead reassigned outside the team
            // must stop showing up here just because someone on the team added it.
            // (+ branch_admin: unassigned New Lead leads — User::applyLeadResponsibleScope.)
            $user->applyLeadResponsibleScope($baseLeadsQuery, array_merge($subordinatesIds, [$user->id]));
            // Reverted leads stay hidden from everyone below admin level (incl. sales with
            // show-branch-leads), same as before.
            // accountant: revert timers don't apply to Converted-stage leads they review.
            if (! $user->hasAnyRole(['admin', 'branch_admin', 'accountant'])) {
                $baseLeadsQuery->whereNull('revert');
            }
        } else {
            // Once reassigned, a lead a sales agent merely added no longer belongs to them —
            // visibility is by current responsible person only, not by who created it.
            $baseLeadsQuery->where('responsible_person_id', $user->id)
                ->whereNull('revert');
        }

        // Luxvant host: Admin Luxvant branch only (no-op on OIA).
        \App\Support\Brand\BrandCrmScope::constrainLeads($baseLeadsQuery);

        // Broker leads in Lost / Unqualified live in the Lead Pool "Broker" tab, not these columns.
        $baseLeadsQuery->hideParkedBrokers();

        // Lead search "Integration ID" — super_admin + admin only.
        \App\Support\LeadIntegrationFilter::apply($baseLeadsQuery, $request, $user);
        // Lead search "Country Code" — super_admin + admin only.
        \App\Support\LeadCountryCodeFilter::apply($baseLeadsQuery, $request, $user);

        // ================= apply all filters (unchanged logic) =================
        $baseLeadsQuery->where(function ($q) use ($request) {
            if ($request->filled('changed_by')) {
                $q->whereHas('histories', function ($query) use ($request) {
                    $query->where('changes->action', 'stage_changed')
                          ->where('user_id', $request->changed_by);
                });
            }
            $responsiblePersonIds = $this->requestedResponsiblePersonIds($request);
            if ($responsiblePersonIds) {
                $q->whereIn('responsible_person_id', $responsiblePersonIds);
            }
            if ($request->filled('stage_id')) {
                $q->where('stage_id', $request->stage_id);
            }
            if ($request->filled('email')) {
                $q->where('email', $request->email);
            }
            \App\Support\PhoneSearch::applyWorkPhone($q, $request);
            if ($addedByIds = $this->requestedAddedByIds($request)) {
                $q->whereIn('added_by', $addedByIds);
            }
            // UAE calendar days (Today / Yesterday / range) — see UaeDateRange.
            UaeDateRange::apply($q, 'created_at', $request->created_from, $request->created_to, $request->created_at);
            // Lead search "Modified On" — a real change in the lead's history on those days.
            UaeDateRange::applyModified($q, $request->modified_from, $request->modified_to, $request->modified_at, $this->requestedAddedByIds($request, 'modified_by'));
            $this->applyLeadSourceFilter($q, $request);
            $this->applyHasDuplicateFilter($q, $request);
            if ($request->filled('bedrooms')) {
                $q->where('bedrooms', $request->bedrooms);
            }
            if ($request->filled('source_information')) {
                $q->where('source_information', 'like', "%{$request->source_information}%");
            }
            if ($request->filled('closed')) {
                $closed = Stage::where('stage_type', 'lead')
                    ->where('name', 'like', '%Converted%')
                    ->orderBy('order', 'desc')
                    ->first();
                $q->where('stage_id', $closed->id);
            }
            if ($request->filled('lead_name')) {
                $q->where('lead_name', 'like', "%{$request->lead_name}%");
            }
            if ($request->filled('first_name')) {
                $q->where('first_name', 'like', "%{$request->first_name}%");
            }
            if ($request->filled('lead_branch_source')) {
                $q->where('lead_branch_source', $request->lead_branch_source);
            }
           if ($request->filled('office_branch')) {
                $officeBranches = $this->requestedIdList($request->office_branch); // already handles string/array/CSV

                if ($officeBranches) {
                    $allTeamMembers = [];
                    foreach ($officeBranches as $officeBranchId) {
                        $members = \Cache::remember(
                            "office_members:{$officeBranchId}",
                            now()->addMinutes(10),
                            function () use ($officeBranchId) {
                                $office = User::find($officeBranchId);
                                return $office
                                    ? array_merge($office->getAllSubordinatesIds(), [$office->id])
                                    : [];
                            }
                        );
                        $allTeamMembers = array_merge($allTeamMembers, $members);
                    }

                    $allTeamMembers = array_values(array_unique($allTeamMembers));
                    if ($allTeamMembers) {
                        $q->whereIn('responsible_person_id', $allTeamMembers);
                    }
                }
            }
            $teamIds = $this->requestedIdList($request->input('team_id'));
            if ($teamIds) {
                // Admin with direct sales → admin + direct sales; else the whole subtree.
                $teamMemberIds = User::teamFilterMemberIdsFor($teamIds, $responsiblePersonIds);
                if ($teamMemberIds) {
                    $q->whereIn('responsible_person_id', $teamMemberIds);
                }
            }
            if ($request->filled('status_lead')) {
                $q->where('status_lead', $request->status_lead);
            }
            if ($request->filled('why_lost_lead')) {
                $q->where('why_lost_lead', $request->why_lost_lead);
            }
            if ($request->filled('lead_type')) {
                $q->selectedLeadType($request->lead_type);
            }
            if ($request->filled('property_status') && $request->property_status != 'both') {
                $q->where(function ($q) use ($request) {
                    $q->where('property_status', $request->property_status)
                      ->orWhere('property_status', 'both');
                });
            }
            $this->applyBudgetRangeFilter($q, $request);
            if ($request->filled('property_type_id')) {
                $q->where('property_type_id', $request->property_type_id);
            }
            if ($request->has('area_id')) {
                $areaId = $request->area_id;
                $area = Area::find($areaId);
                if ($area) {
                    $childAreaIds = $area->getChildIdsAttribute();
                    $allAreaIds = array_merge([$areaId], $childAreaIds);
                    $q->whereIn('area_id', $allAreaIds);
                }
            }
            if ($request->filled('interaction_result')) {
                $q->where('interaction_result', $request->interaction_result);
            }
            if ($request->filled('purpose_buying')) {
                $q->where('purpose_buying', $request->purpose_buying);
            }
            if ($request->filled('assigned_from') || $request->filled('assigned_to') || $request->filled('assigned_at')) {
                $this->applyAssignedHistoryFilter(
                    $q,
                    $request->assigned_from,
                    $request->assigned_to,
                    $request->assigned_at
                );
            }
            if ($request->filled('search') && LeadTextSearch::isActionable((string) $request->search)) {
                LeadTextSearch::apply($q, (string) $request->search, [
                    'comments' => false,
                    'relations' => true,
                    'admin' => true,
                    'lean' => true,
                ]);
            }
        });

        return $baseLeadsQuery;
    }

    /**
     * Chip totals for the visible lead scope, before the heat chip is applied.
     * Cached per user, role, branch permission, and the filters on this query.
     * Search still returns zeros and is not cached.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $baseLeadsQuery
     * @return array{tempCold: int, tempWarm: int, tempHot: int, callAnswered: int, callNoAnswer: int}
     */
    private function leadHeatAnalytics(Request $request, User $user, $baseLeadsQuery, bool $skip): array
    {
        $empty = [
            'tempCold' => 0,
            'tempWarm' => 0,
            'tempHot' => 0,
            'callAnswered' => 0,
            'callNoAnswer' => 0,
        ];
        if ($skip) {
            return $empty;
        }

        return LeadKanbanHeatCache::remember($user, $request, function () use ($baseLeadsQuery) {
            $heatCounts = \App\Support\LeadBoardIndexHint::apply(clone $baseLeadsQuery)
                ->selectRaw(
                    "SUM(CASE WHEN status_lead = 'cold' THEN 1 ELSE 0 END) AS temp_cold,
                    SUM(CASE WHEN status_lead = 'warm' THEN 1 ELSE 0 END) AS temp_warm,
                    SUM(CASE WHEN status_lead = 'hot'  THEN 1 ELSE 0 END) AS temp_hot,
                    SUM(CASE WHEN stage_id = 5 AND interaction_result = 'answered'  THEN 1 ELSE 0 END) AS call_answered,
                    SUM(CASE WHEN stage_id = 5 AND interaction_result = 'no_answer' THEN 1 ELSE 0 END) AS call_no_answer"
                )
                ->first();

            return [
                'tempCold' => (int) ($heatCounts->temp_cold ?? 0),
                'tempWarm' => (int) ($heatCounts->temp_warm ?? 0),
                'tempHot' => (int) ($heatCounts->temp_hot ?? 0),
                'callAnswered' => (int) ($heatCounts->call_answered ?? 0),
                'callNoAnswer' => (int) ($heatCounts->call_no_answer ?? 0),
            ];
        });
    }

    /**
     * Load more leads for a specific stage (infinite scroll)
     */
    public function getMoreStageLeads(Request $request, Stage $stage): JsonResponse
    {
        try {
            $user = auth()->user();
            $perPage = (int) $request->get('per_page', 15);
            $page = $request->get('page', 1);

            $leadsQuery = $stage->leads()->select(KanbanLeadCardResource::cardSelect())->withCount(['mergedLeads as merged_count'])->with([
                'addedBy:id,name,display_name,avatar,status,parent_id',
                'responsiblePerson:id,name,display_name,avatar,parent_id',
                'propertyType:id,name',
                'area:id,name',
            ]);
            // Broker leads in Lost / Unqualified live in the Lead Pool "Broker" tab, not these columns.
            $leadsQuery->hideParkedBrokers();

            if ($user->hasRole('super_admin')  || auth()->user()->id ==30 || auth()->user()->id ==33) {
            } 
            elseif ($user->hasAnyRole(['manager', 'team_lead','admin', 'branch_admin']) || $user->seesBranchLeads()) {
                $subordinatesIds = $user->leadScopeUserIds();
                // Current responsible person only — a lead reassigned outside the team
                // must stop showing up here just because someone on the team added it.
                // (+ branch_admin: unassigned New Lead leads — User::applyLeadResponsibleScope.)
                $user->applyLeadResponsibleScope($leadsQuery, array_merge($subordinatesIds, [$user->id]));
                if (! $user->hasAnyRole(['admin', 'branch_admin', 'accountant'])) {
                    $leadsQuery->whereNull('revert');
                }
            } 
            else {
                // Once reassigned, a lead a sales agent merely added no longer belongs to them —
                // visibility is by current responsible person only, not by who created it.
                $leadsQuery->where('responsible_person_id', $user->id)
                    ->whereNull('revert');
            }

            // Luxvant host: Admin Luxvant branch only (no-op on OIA).
            \App\Support\Brand\BrandCrmScope::constrainLeads($leadsQuery);

            // Lead search "Integration ID" — super_admin + admin only.
            \App\Support\LeadIntegrationFilter::apply($leadsQuery, request(), $user);
            \App\Support\LeadCountryCodeFilter::apply($leadsQuery, request(), $user);

            // ================= نفس الفلاتر =================
            if ($request->filled('changed_by')) {
                $leadsQuery->whereHas('histories', function($query) use($request) {
                    $query->where('changes->action', 'stage_changed')
                          ->where('user_id', $request->changed_by);
                });
            }
            $responsiblePersonIds = $this->requestedResponsiblePersonIds($request);
            if ($responsiblePersonIds) {
                $leadsQuery->whereIn('responsible_person_id', $responsiblePersonIds);
            }
            if ($request->filled('email')) {
                $leadsQuery->where('email', $request->email);
            }
            \App\Support\PhoneSearch::applyWorkPhone($leadsQuery, $request);
            if ($addedByIds = $this->requestedAddedByIds($request)) {
                $leadsQuery->whereIn('added_by', $addedByIds);
            }
            // UAE calendar days (Today / Yesterday / range) — see UaeDateRange.
            UaeDateRange::apply($leadsQuery, 'created_at', $request->created_from, $request->created_to, $request->created_at);
            // Lead search "Modified On" — a real change in the lead's history on those days.
            UaeDateRange::applyModified($leadsQuery, $request->modified_from, $request->modified_to, $request->modified_at, $this->requestedAddedByIds($request, 'modified_by'));
            $this->applyLeadSourceFilter($leadsQuery, $request);
            $this->applyHasDuplicateFilter($leadsQuery, $request);
            if ($request->filled('bedrooms')) {
                $leadsQuery->where('bedrooms', $request->bedrooms);
            }
            if ($request->filled('source_information')) {
                $leadsQuery->where('source_information', 'like', "%{$request->source_information}%");
            }
            if ($request->filled('lead_name')) {
                $leadsQuery->where('lead_name', 'like', "%{$request->lead_name}%");
            }
            if ($request->filled('first_name')) {
                $leadsQuery->where('first_name', 'like', "%{$request->first_name}%");
            }
            if ($request->filled('lead_branch_source')) {
                   
                    $leadsQuery->where('lead_branch_source', $request->lead_branch_source);
                }
            if ($request->filled('office_branch')) {
                $officeBranches = $this->requestedIdList($request->office_branch); // already handles string/array/CSV

                if ($officeBranches) {
                    $allTeamMembers = [];
                    foreach ($officeBranches as $officeBranchId) {
                        $members = \Cache::remember(
                            "office_members:{$officeBranchId}",
                            now()->addMinutes(10),
                            function () use ($officeBranchId) {
                                $office = User::find($officeBranchId);
                                return $office
                                    ? array_merge($office->getAllSubordinatesIds(), [$office->id])
                                    : [];
                            }
                        );
                        $allTeamMembers = array_merge($allTeamMembers, $members);
                    }

                    $allTeamMembers = array_values(array_unique($allTeamMembers));
                    if ($allTeamMembers) {
                        $leadsQuery->whereIn('responsible_person_id', $allTeamMembers);
                    }
                }
            }

            $teamIds = $this->requestedIdList($request->input('team_id'));
            if ($teamIds) {
                // Admin with direct sales → admin + direct sales; else the whole subtree.
                $teamMemberIds = User::teamFilterMemberIdsFor($teamIds, $responsiblePersonIds);
                if ($teamMemberIds) {
                    $leadsQuery->whereIn('responsible_person_id', $teamMemberIds);
                }
            }
               if ($request->filled('status_lead')) {
                    $leadsQuery->where('status_lead', $request->status_lead);
                }
               if ($request->filled('why_lost_lead')) {
                    $leadsQuery->where('why_lost_lead', $request->why_lost_lead);
                }

                // Temperature shortcut chip — match status_lead OR priority (see note above).
                if ($request->filled('heat')) {
                    $heat = $request->heat;
                    $leadsQuery->where(function ($qq) use ($heat) {
                        $qq->where('status_lead', $heat);
                        //    ->orWhere('priority', $heat);
                    });
                }
                
               
                // Lead Type
                if ($request->filled('lead_type')) {
                    $leadsQuery->selectedLeadType($request->lead_type);
                }

                // Property Status
                if ($request->filled('property_status') && $request->property_status !='both') {
                    $leadsQuery->where(function($q) use ($request) {
                        $q->where('property_status', $request->property_status)
                        ->orWhere('property_status', 'both');
                    });
                }
                
                $this->applyBudgetRangeFilter($leadsQuery, $request);
                
                // Filter by Property Type ID
                if ($request->filled('property_type_id')) {
                    $leadsQuery->where('property_type_id', $request->property_type_id);
                }
                 if ($request->has('area_id')) {
                    $areaId = $request->area_id;
                    $area = Area::find($areaId);
                
                    if ($area) {
                        $childAreaIds = $area->getChildIdsAttribute();
                        $allAreaIds = array_merge([$areaId], $childAreaIds);
                
                        $leadsQuery->where(function ($q) use ($allAreaIds) {
                            $q->whereIn('area_id', $allAreaIds)
                             ;
                        });
                    }
                }
                if ($request->filled('interaction_result')) {
                    $leadsQuery->where('interaction_result', $request->interaction_result);
                }
                if ($request->filled('purpose_buying')) {
                    $leadsQuery->where('purpose_buying', $request->purpose_buying);
                }
                if ($request->filled('assigned_from') || $request->filled('assigned_to') || $request->filled('assigned_at')) {
                    $this->applyAssignedHistoryFilter(
                        $leadsQuery,
                        $request->assigned_from,
                        $request->assigned_to,
                        $request->assigned_at
                    );
                }
                if ($request->filled('search') && LeadTextSearch::isActionable((string) $request->search)) {
                    LeadTextSearch::apply($leadsQuery->getQuery(), (string) $request->search, [
                        'comments' => false,
                        'relations' => true,
                        'admin' => true,
                        'lean' => true,
                    ]);
                }
             // ================= pagination =================
                if($stage->order==1){
                $leadsQuery
                    ->orderBy('created_at', 'desc')
                    ->orderBy('id', 'desc');
                }else{
                   
                    $leadsQuery->orderBy('leads.bitrix24_last_activity_at', 'desc')
                    ->orderBy('leads.id', 'desc');
                }

            $isTextSearch = $request->filled('search') && LeadTextSearch::isActionable((string) $request->search);
            $page = max(1, (int) $page);

            if ($isTextSearch) {
                // Soft pagination during search: avoid COUNT(*) over the LIKE predicate.
                // Frontend only needs has_more_pages (+ optional soft total).
                $offset = ($page - 1) * $perPage;
                $rows = (clone $leadsQuery)->skip($offset)->take($perPage + 1)->get();
                $hasMore = $rows->count() > $perPage;
                $leadsCollection = $rows->take($perPage)->values();
                $currentPage = $page;
                $lastPage = $hasMore ? ($page + 1) : $page;
                $total = $hasMore ? null : (($page - 1) * $perPage + $leadsCollection->count());
                $perPageOut = $perPage;
            } else {
                $paginatedLeads = $leadsQuery->paginate($perPage, ['*'], 'page', $page);
                $leadsCollection = $paginatedLeads->getCollection();
                $currentPage = $paginatedLeads->currentPage();
                $lastPage = $paginatedLeads->lastPage();
                $total = $paginatedLeads->total();
                $perPageOut = $paginatedLeads->perPage();
                $hasMore = $paginatedLeads->hasMorePages();
            }

            $duplicateCounts = $this->kanbanDuplicateCountsByWorkPhone($leadsCollection);
            $serviceDupFlags = $this->kanbanServiceDuplicateFlags($leadsCollection);
            KanbanLeadCardResource::setKanbanMeta(
                $duplicateCounts,
                $serviceDupFlags,
                KanbanLeadCardResource::duplicateIdsByLeadId($leadsCollection)
            );
            KanbanLeadCardResource::setEngagementUsersByLeadId(
                KanbanLeadCardResource::engagementUsersForLeads($leadsCollection)
            );
            KanbanLeadCardResource::setDealsByLeadId(
                KanbanLeadCardResource::dealsForLeads($leadsCollection)
            );

            $leadsPayload = KanbanLeadCardResource::collection($leadsCollection)->resolve();

            KanbanLeadCardResource::clearKanbanMeta();
            KanbanLeadCardResource::clearEngagementUsers();

            return ApiResponse::success([
                'stage_id' => $stage->id,
                'leads' => $leadsPayload,
                'pagination' => [
                    'current_page' => $currentPage,
                    'last_page' => $lastPage,
                    'per_page' => $perPageOut,
                    'total' => $total,
                    'has_more_pages' => $hasMore,
                ]
            ], 'More leads retrieved successfully');

        } catch (\Exception $e) {
            return ApiResponse::error($e->getMessage());
        }
    }
public function getTeamsWithLeads(Request $request): JsonResponse
{
    try {
        $user = auth()->user();
        
        // Handle multiple office IDs
        $officeIds = $request->input('office_ids');
        $officeAndDescendants = [];
        
        if ($officeIds) {
            // Convert to array if it's a string (coming as comma-separated)
            if (is_string($officeIds)) {
                $officeIds = explode(',', $officeIds);
            }
            
            // If it's an array of IDs
            if (is_array($officeIds) && count($officeIds) > 0) {
                foreach ($officeIds as $officeId) {
                    $selectedOffice = User::find($officeId);
                    if ($selectedOffice) {
                        // Get all users under this office (including descendants)
                        $officeDescendants = $selectedOffice->getAllSubordinatesIds();
                        $officeAndDescendants = array_merge($officeAndDescendants, $officeDescendants);
                    }
                }
                // Remove duplicates
                $officeAndDescendants = array_unique($officeAndDescendants);
            } 
            // Handle single office_id for backward compatibility
            elseif (is_numeric($officeIds)) {
                $selectedOffice = User::find($officeIds);
                if ($selectedOffice) {
                    $officeAndDescendants = $selectedOffice->getAllSubordinatesIds();
                }
            }
        }
        
        // Also check for single office_id for backward compatibility
        $singleOfficeId = $request->input('office_id');
        if ($singleOfficeId && empty($officeAndDescendants)) {
            $selectedOffice = User::find($singleOfficeId);
            if ($selectedOffice) {
                $officeAndDescendants = $selectedOffice->getAllSubordinatesIds();
            }
        }
        
        // branch_admin / show-branch-leads: teams across the whole branch (all offices),
        // matching the leads they can see — not just their own subtree.
        $hasBranchLeads = $user->seesBranchLeads();

        if (!$user->hasAnyRole(['super_admin', 'admin', 'manager']) && !$hasBranchLeads) {
            return ApiResponse::error('Unauthorized', 403);
        }

        $query = User::whereHas('children', function($query) {
            // users who have at least one child/subordinate
        })
        ->when(! $this->seesAllBranches(), function ($q) use ($hasBranchLeads, $user) {
            $q->whereIn('id', $hasBranchLeads ? $user->getBranchUserIds() : $user->getAllSubordinatesIds());
        })
        // A team leader (e.g. an office admin) must be able to pick their OWN team too.
        // Only super_admin is left out: "their team" would be the whole company.
        ->when($user->hasRole('super_admin'), fn ($q) => $q->where('id', '!=', $user->id))
        ->whereHas('roles');
        
        // Filter by offices if provided (now supports multiple)
        if (!empty($officeAndDescendants)) {
            $query->whereIn('id', $officeAndDescendants);
        }
        
        $teams = $query->withCount('children')
            ->get(['id', 'name', 'display_name', 'email', 'parent_id'])
            ->map(function($user) {
                $allSubordinates = $user->getAllSubordinatesIds();
                $teamSize = count($allSubordinates) - 1;
                
                // Get the admin parent (branch/office) for this team
                $adminParent = $user->getAdminParentAttribute();
                
                return [
                    'id' => $user->id,
                   'name' =>User::resolveDisplayName($user),
                    'email' => $user->email,
                    'team_size' => $teamSize,
                    'role' => $user->roles->pluck('name')->first(),
                    'parent_id' => $user->parent_id,
                    'admin_parent_id' => $adminParent ? $adminParent->id : null,
                    'admin_parent_name' => $adminParent ? User::resolveDisplayName($adminParent) : null,
                    'avatar' => $user->avatar ? asset('storage/' . $user->avatar) : null,
                    'role_name' => $user->roles()->first()?->name,
                       'team_id'=>$user->parent?->id,
                       'parent_name' => User::resolveDisplayName($user->parent),
                        'branch_id' => $user->office?->id,

                        'branch_name' => User::resolveDisplayName($user->office)
                ];
            });

        return ApiResponse::success($teams, 'Teams fetched successfully');

    } catch (\Exception $e) {
        return ApiResponse::error($e->getMessage());
    }
}


/** Super admin and users #30 / #33 can filter by every branch, not only their own. */
private function seesAllBranches(): bool
{
    $user = auth()->user();

    return $user->hasRole('super_admin') || in_array((int) $user->id, [30, 33], true);
}

private function getBranchIds()
{
    $query = User::role('admin')
        ->whereHas('parent', function ($q) {
            $q->whereNull('parent_id');
        });

    if (!$this->seesAllBranches()) {
        $query->where('id', auth()->user()->admin_parent?->id);
    }

    return $query->pluck('id')->toArray();
}
public function getLeadBranchSource()
{
    $query = User::role('admin')
        ->whereHas('parent', function ($q) {
            $q->whereNull('parent_id');
        });

    if (!$this->seesAllBranches()) {
        $query->where('id', auth()->user()->admin_parent?->id);
    }

    $branches = $query->select('id', 'name')->get();

    return ApiResponse::success($branches, 'Lead Branches');
}
public function getOffices()
{
    $branches = $this->getBranchIds();

    $offices = User::role('admin')
        ->whereNotNull('parent_id')
        ->whereIn('parent_id', $branches)
        ->with('parent')
        ->select('id', 'name', 'parent_id')
        ->get()
        ->map(function ($office) {
            return [
                'id' => $office->id,
                'name' => $office->name,
                'parent_id' => $office->parent_id,
                'admin_parent_name' => $office->parent?->name ?? $office->name,
                'parent' => $office->parent ? [
                    'id' => $office->parent->id,
                    'name' => $office->parent->name
                ] : null
            ];
        });

    return ApiResponse::success($offices, 'Offices retrieved successfully');
}



    /**
     * Get leads by stage for Kanban board
     */
    public function getLeadsByStage(Stage $stage): JsonResponse
    {
        try {
            $user = auth()->user();
            
            $leadsQuery = $stage->leads()->with(['responsiblePerson:id,name,display_name,email', 'addedBy:id,name,display_name,status,parent_id']);
            
            // Apply lead visibility based on user role
            if (!($user->hasRole('super_admin') || $user->hasRole('admin'))) {
                if ($user->hasRole(['manager', 'team_lead', 'branch_admin']) || $user->seesBranchLeads()) {
                    // getAllSubordinatesIds() already includes the manager's own id.
                    // Current responsible person only — a lead reassigned outside the
                    // team must stop showing up here just because someone on the team
                    // added it.
                    $subordinatesIds = $user->leadScopeUserIds();
                    $user->applyLeadResponsibleScope($leadsQuery, $subordinatesIds);
                } else {
                    // Once reassigned, a lead a sales agent merely added no longer belongs to
                    // them — visibility is by current responsible person only.
                    $leadsQuery->where('responsible_person_id', $user->id);
                }
            }

            \App\Support\Brand\BrandCrmScope::constrainLeads($leadsQuery);

            // Lead search "Integration ID" — super_admin + admin only.
            \App\Support\LeadIntegrationFilter::apply($leadsQuery, request(), $user);
            \App\Support\LeadCountryCodeFilter::apply($leadsQuery, request(), $user);

            $leads = $leadsQuery
                ->orderBy('updated_at', 'desc')
                ->orderBy('id', 'desc')
                ->get();

            return ApiResponse::success(
                LeadResource::collection($leads),
                'Leads for stage retrieved successfully'
            );
        } catch (\Exception $e) {
            return ApiResponse::error('Failed to retrieve leads for stage: ' . $e->getMessage());
        }
    }
    
    public function getStageVisibilitySettings()
    {
        try {
            $settings = DB::table('stage_visibility')->get();
             $allStages = Stage::where('stage_type', 'lead')
                ->orderBy('order')
                ->get([
                    'id', 
                    'name', 
                    'color', 
                    'order',
                    'auto_revert',
                    'revert_after_hours',
                    'notify_before_minutes',
                    'revert_to_stage_id',        
                    'revert_notification_message',
                    'notification_times'          
                ]);

            $allStages->load('revertToStage');


            return ApiResponse::success([
                'settings' => $settings,
                'all_stages' => $allStages,
                'roles' => ['super_admin', 'admin', 'manager', 'team_lead', 'sales', 'marketing']
            ], 'Stage visibility settings retrieved');
            
        } catch (\Exception $e) {
            return ApiResponse::error($e->getMessage());
        }
    }
    
  
    public function updateStageVisibility(Request $request)
    {
        try {
            $request->validate([
                'role_name' => 'required|string',
                'visible_stages' => 'required|array',
                'visible_stages.*' => 'exists:stages,id'
            ]);
            
            DB::table('stage_visibility')->updateOrInsert(
                ['role_name' => $request->role_name],
                [
                    'visible_stages' => json_encode($request->visible_stages),
                    'updated_at' => now()
                ]
            );
            
            return ApiResponse::success(null, 'Stage visibility updated successfully');
            
        } catch (\Exception $e) {
            return ApiResponse::error($e->getMessage());
        }
    }

    /**
     * Filter by lead_source: single string, or array for multiple (OR / whereIn).
     */


    /**
     * Budget filter with range-overlap support for lead cards.
     */
    private function applyBudgetRangeFilter($query, Request $request): void
    {
        $min = $request->filled('budget_from') ? (float) $request->budget_from : null;
        $max = $request->filled('budget_to') ? (float) $request->budget_to : null;

        if ($min === null && $max === null) {
            return;
        }

        if ($min !== null && $max !== null && $min > $max) {
            [$min, $max] = [$max, $min];
        }

        if ($min !== null && $max !== null) {
            $query->where(function ($q) use ($min, $max) {
                $q->where(function ($w) use ($min, $max) {
                    $w->whereNotNull('budget_from')
                      ->whereNotNull('budget_to')
                      ->where('budget_from', '<=', $max)
                      ->where('budget_to', '>=', $min);
                })
                ->orWhereBetween('budget', [$min, $max])
                ->orWhere(function ($w) use ($min, $max) {
                    $w->whereNotNull('budget_from')
                      ->whereNull('budget_to')
                      ->whereBetween('budget_from', [$min, $max]);
                })
                ->orWhere(function ($w) use ($min, $max) {
                    $w->whereNotNull('budget_to')
                      ->whereNull('budget_from')
                      ->whereBetween('budget_to', [$min, $max]);
                });
            });

            return;
        }

        if ($min !== null) {
            $query->where(function ($q) use ($min) {
                $q->where('budget', '>=', $min)
                  ->orWhere('budget_from', '>=', $min)
                  ->orWhere('budget_to', '>=', $min);
            });

            return;
        }

        $query->where(function ($q) use ($max) {
            $q->where('budget', '<=', $max)
              ->orWhere('budget_from', '<=', $max)
              ->orWhere('budget_to', '<=', $max);
        });
    }
    /** Source filter (one or several values) — shared rule, see App\Support\LeadSourceFilter. */
    private function applyLeadSourceFilter($query, Request $request): void
    {
        if (! $request->filled('source')) {
            return;
        }

        \App\Support\LeadSourceFilter::apply($query, $request->source);
    }

    /** "Duplicates only" search filter — super admin + user #30 (see Lead::scopeHasDuplicates). */
    private function applyHasDuplicateFilter($query, Request $request): void
    {
        if ($request->boolean('has_duplicate') && auth()->user()?->canUseDuplicateFilters()) {
            $query->hasDuplicates();
        }
        // "Blacklisted" toggle — leads carrying the Blacklisted label (see Lead::scopeHasBlacklistDuplicate).
        if ($request->boolean('has_blacklist') && auth()->user()?->canUseDuplicateFilters()) {
            $query->hasBlacklistDuplicate();
        }
        // "Broker" toggle (super admin): only broker-flagged leads. Lost / Unqualified brokers
        // stay off the board (hideParkedBrokers) — they live in the Lead Pool Broker tab.
        if ($this->wantsBrokerOnly($request)) {
            $query->where('leads.is_broker', true);
        }
    }

    private function wantsBrokerOnly(Request $request): bool
    {
        return $request->boolean('broker_only')
            && \App\Services\Leads\BrokerDetector::enabled()
            && (bool) auth()->user()?->hasRole('super_admin');
    }

    /**
     * @param  \Illuminate\Support\Collection<int, \App\Models\Lead>  $leads
     * @return array<string, int>
     */
    private function kanbanDuplicateCountsByWorkPhone($leads): array
    {
        $phones = $leads->pluck('work_phone')->filter()->unique()->values()->all();
        if ($phones === []) {
            return [];
        }

        $rows = Lead::query()
            ->select('work_phone', DB::raw('COUNT(*) as cnt'))
            ->whereIn('work_phone', $phones)
            ->whereNotNull('work_phone')
            ->groupBy('work_phone')
            ->get();

        $counts = [];
        foreach ($rows as $row) {
            $counts[$row->work_phone] = max(0, (int) $row->cnt - 1);
        }

        return $counts;
    }

    /**
     * @param  \Illuminate\Support\Collection<int, \App\Models\Lead>  $leads
     * @return array<int, bool>
     */
    private function kanbanServiceDuplicateFlags($leads): array
    {
        return Lead::blacklistDuplicateFlags($leads);
    }

    /**
     * Lead search can send one responsible person or several (array or comma-separated).
     *
     * @return array<int, int>
     */
    private function requestedResponsiblePersonIds(Request $request): array
    {
        // inactive_person_id: the search's "Inactive Sales" select — same filter, separate
        // select (the Responsible Person list stays active-only). "all" = every inactive
        // user the viewer can search; none at all → [0] so the search finds nothing
        // instead of dropping the filter.
        $raw = $request->input('inactive_person_id');
        $inactiveIds = \App\Support\InactiveSales::requestsAll($raw)
            ? (\App\Support\InactiveSales::ids(auth()->user()) ?: [0])
            : $this->requestedIdList($raw);

        return array_values(array_unique(array_merge(
            $this->requestedIdList($request->input('responsible_person_id')),
            $inactiveIds
        )));
    }

    /**
     * Lead search "Created By" (added_by) — one id or several. Only super_admin, admin
     * and branch_admin may filter by creator; for anyone else it is ignored.
     *
     * @return array<int, int>
     */
    private function requestedAddedByIds(Request $request, string $key = 'added_by'): array
    {
        $user = auth()->user();
        if (! $user || ! $user->hasAnyRole(['super_admin', 'admin', 'branch_admin'])) {
            return [];
        }

        return $this->requestedIdList($request->input($key));
    }

    /**
     * @return array<int, int>
     */
    private function requestedIdList(mixed $raw): array
    {
        if ($raw === null || $raw === '' || $raw === []) {
            return [];
        }

        $values = is_array($raw) ? $raw : preg_split('/\s*,\s*/', (string) $raw);
        $ids = [];
        foreach ($values as $value) {
            if (is_array($value)) {
                continue;
            }
            $id = (int) $value;
            if ($id > 0) {
                $ids[] = $id;
            }
        }

        return array_values(array_unique($ids));
    }
    /**
     * Assignment-date filter: lead_histories row with changes.action = assigned
     * inside the UAE day range. Date predicates are applied before the JSON
     * action check so MySQL can consider created_at indexes first; JSON action
     * still cannot use a B-tree index (see Phase 2.5-B audit).
     *
     * Semantics unchanged vs whereHas('histories') — still assignment history,
     * not current responsible_person_id.
     */
    private function applyAssignedHistoryFilter($leadsQuery, $assignedFrom, $assignedTo, $assignedDate): void
    {
        $leadsQuery->whereExists(function ($query) use ($assignedFrom, $assignedTo, $assignedDate) {
            $query->selectRaw('1')
                ->from('lead_histories')
                ->whereColumn('lead_histories.lead_id', 'leads.id')
                ->whereNull('lead_histories.deleted_at');

            // Prefer range predicates before JSON extract (optimizer + readability).
            UaeDateRange::apply($query, 'lead_histories.created_at', $assignedFrom, $assignedTo, $assignedDate);

            $query->where('lead_histories.changes->action', 'assigned');
        });
    }

    private function kanbanPerfQueryLogEnabled(): bool
    {
        return (bool) config('lead_scoring.kanban_perf_query_log', false);
    }

    private function logKanbanPerf(Request $request, float $startedAt, ?string $error = null): void
    {
        if (! $this->kanbanPerfQueryLogEnabled()) {
            return;
        }

        $queries = collect(DB::getQueryLog());

        \Log::channel('kanban_perf')->info('stages-with-leads', [
            'user_id'      => auth()->id(),
            'filters'      => $request->except(['page']),
            'total_ms'     => round((microtime(true) - $startedAt) * 1000, 1),
            'query_count'  => $queries->count(),
            'query_ms_sum' => round($queries->sum('time'), 1),
            'error'        => $error,
            'slowest'      => $queries->sortByDesc('time')->take(8)->map(fn ($q) => [
                'ms'  => round($q['time'], 1),
                // Keep the log readable: long IN (...) lists are collapsed.
                'sql' => preg_replace('/\(\s*(\?\s*,\s*)+\?\s*\)/', '(?...)', $q['query']),
            ])->values()->all(),
        ]);

        DB::disableQueryLog();
    }
}