<?php

namespace App\Http\Controllers\Api;

use App\Events\LeadUpdated;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Helpers\ApiResponse;
use App\Http\Requests\Lead\LeadRequest;
use App\Http\Requests\Lead\LeadIntegrationRequest;
use App\Http\Requests\Lead\AssignResponsiblePersonRequest;
use App\Http\Resources\Lead\LeadResource;
use App\Http\Resources\Lead\LeadCollection;
use App\Http\Resources\Lead\KanbanLeadCardResource;
use App\Models\Lead;
use App\Models\Integration;
use App\Models\LeadParticipant;
use App\Models\LeadObserver;
use App\Models\Stage;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Http\Resources\Lead\DuplicateLeadResource;
use App\Helpers\LeadHistoryHelper;
use App\Http\Resources\Lead\LeadHistoryResource;
use App\Models\LeadActivity;
use App\Models\LeadHistory;
use App\Models\LeadComment;
use Illuminate\Support\Str;
use Auth;
use App\Services\LeadTextSearch;
use App\Support\UaeDateRange;

    use App\Exports\LeadsExport;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Excel as ExcelFormat;
use App\Services\LeadPoolAssignmentService;
class LeadController extends Controller
{
    /** Branch admins can also assign leads to this user, on top of their own branch. */
    private const BRANCH_ADMIN_EXTRA_ASSIGNEE_ID = 33;

    public function __construct()
    {
        $this->middleware('permission:leads-list', ['only' => ['index', 'show', 'export']]);
        $this->middleware('permission:leads-create', ['only' => ['store']]);
        $this->middleware('permission:leads-edit', ['only' => ['update', 'updateName', 'updateSource', 'changeStage', 'assignResponsiblePerson', 'updateExtraClientRequirements']]);
        // leads-delete is assigned to super_admin only; admin must be able to archive leads too.
        $this->middleware('role_or_permission:super_admin|admin|leads-delete', ['only' => ['destroy']]);
    }

    /**
     * Get all leads with auto-revert check and hierarchy support
             */
        /**
         * Lead Pool export: super_admin / admin / branch_admin, only with a search applied.
         * $leadsQuery already carries the user's scope, the search filters and the tab.
         */
        private function exportLeadPool(Request $request, $leadsQuery): \Symfony\Component\HttpFoundation\Response
        {
            $user = auth()->user();
            if (! $user || ! $user->hasRole(['super_admin', 'admin', 'branch_admin'])) {
                return ApiResponse::error('Unauthorized - You cannot export Lead Pool leads', 403);
            }
            if ((int) $request->stage_id !== \App\Services\Leads\BrokerDetector::POOL_STAGE_ID) {
                return ApiResponse::error('Export is only available in the Lead Pool.', 422);
            }
            $base = ['stage_id', 'paginate', 'page', 'per_page', 'pool_tab', 'lead_type', 'export_excel', 'with_total', 'count_total'];
            $hasSearch = collect($request->except($base))
                ->filter(fn ($v) => is_array($v) ? array_filter($v, 'filled') !== [] : filled($v))
                ->isNotEmpty();
            if (! $hasSearch) {
                return ApiResponse::error('Apply a search before exporting.', 422);
            }

            $max = \App\Exports\LeadPoolExport::MAX_ROWS;
            $ids = (clone $leadsQuery)
                ->select('leads.id')
                ->reorder()
                ->orderByDesc('leads.id')
                ->limit($max)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $tab = preg_replace('/[^a-z]/', '', (string) $request->input('pool_tab', 'pool')) ?: 'pool';

            return Excel::download(
                new \App\Exports\LeadPoolExport($ids),
                "lead-pool-{$tab}-" . now()->format('Y-m-d-His') . '.xlsx'
            );
        }

        public function index(Request $request): \Symfony\Component\HttpFoundation\Response
        {
            try {
                // $this->checkAndRevertLeads();
        
                $user = auth()->user();
                $perPage = max(1, min(100, (int) $request->get('per_page', 20)));
                // Explicit grouped dump (legacy). Ordinary list requests — including callers
                // that omit paginate=1 — use the bounded paginated path so we never
                // Lead::latest()->get() the entire filtered set by accident.
                $wantsGrouped = $request->boolean('grouped');
                $isPaginatedPool = ! $wantsGrouped;
                $isTextSearch = $request->filled('search') && LeadTextSearch::isActionable((string) $request->search);
                $skipSearchRanking = $isTextSearch && (bool) config('lead_scoring.kanban_search.skip_ranking', false);

                // Lead Pool / paginated cards only need light relations — avoid heavy graph loads.
                // Grouped list path needs relations LeadResource reads (propertyType/area/createdHistory).
                $leadsQuery = Lead::query();
                if ($isPaginatedPool) {
                    // Skip raw_meta_data / bitrix blobs. Reading those for a page of pool
                    // cards pulls megabytes and is what made the tab sit on the spinner.
                    $leadsQuery->select([
                        'id',
                        'added_by',
                        'responsible_person_id',
                        'lead_name',
                        'lead_number',
                        'stage_id',
                        'salutation',
                        'first_name',
                        'second_name',
                        'last_name',
                        'whatsapp_number',
                        'work_phone',
                        'work_phone_2',
                        'email',
                        'lead_source',
                        'lead_branch_source',
                        'source_information',
                        'status_lead',
                        'interaction_result',
                        'bedrooms',
                        'purpose_buying',
                        'extra_client_requirements',
                        'budget',
                        'budget_from',
                        'budget_to',
                        'property_status',
                        'lead_type',
                        'property_type_id',
                        'area_id',
                        'created_at',
                        'updated_at',
                        'revert',
                        'score',
                        'priority',
                        'intent',
                        'next_action',
                    ]);
                    if (\App\Services\Leads\BrokerDetector::enabled()) {
                        $leadsQuery->addSelect(['is_broker', 'broker_override', 'broker_match']);
                    }
                }
                // After select(): select() replaces columns and would drop the count subquery.
                $leadsQuery->withCount(['mergedLeads as merged_count']);
                $leadsQuery->with($isPaginatedPool
                    ? [
                        'addedBy:id,name,display_name,avatar,email,parent_id,status',
                        'responsiblePerson:id,name,display_name,avatar,email,parent_id,status',
                        'propertyType:id,name',
                        'area:id,name',
                    ]
                    : [
                        'stage',
                        'addedBy',
                        'responsiblePerson',
                        'participants',
                        'observers.user',
                        'integration:id,project_id',
                        'propertyType:id,name',
                        'area:id,name',
                        'area.parent:id,name,parent_id',
                        'area.parent.parent:id,name,parent_id',
                        'createdHistory',
                    ]);

                // ================= Full filter set (ported from StageController so lead-pool search
                // matches the kanban-stages search modal behavior end-to-end) =================
                \App\Support\LeadIntegrationFilter::apply($leadsQuery, $request, $user);
                \App\Support\LeadCountryCodeFilter::apply($leadsQuery, $request, $user);
                $responsiblePersonIds = $this->requestedResponsiblePersonIds($request);
                if ($responsiblePersonIds) {
                    $leadsQuery->whereIn('responsible_person_id', $responsiblePersonIds);
                }
                // Lead Pool with broker detection: the stage filter is applied per tab further down
                // (the "Broker" tab also lists Lost / Unqualified brokers).
                $poolTabs = (int) $request->stage_id === \App\Services\Leads\BrokerDetector::POOL_STAGE_ID
                    && \App\Services\Leads\BrokerDetector::enabled();
                if ($request->filled('stage_id') && ! $poolTabs) {
                    $leadsQuery->where('stage_id', $request->stage_id);
                }
                if ($addedByIds = $this->requestedAddedByIds($request)) {
                    $leadsQuery->whereIn('added_by', $addedByIds);
                }
                if ($request->filled('email')) {
                    $leadsQuery->where('email', $request->email);
                }
                \App\Support\PhoneSearch::applyWorkPhone($leadsQuery, $request);
                // UAE calendar days (Today / Yesterday / range) — see UaeDateRange.
                UaeDateRange::apply($leadsQuery, 'created_at', $request->created_from, $request->created_to, $request->created_at);
                // Lead search "Modified On" — a real change in the lead's history on those days.
                UaeDateRange::applyModified($leadsQuery, $request->modified_from, $request->modified_to, $request->modified_at, $this->requestedAddedByIds($request, 'modified_by'));
                if ($request->filled('changed_by')) {
                    $leadsQuery->whereHas('histories', function ($query) use ($request) {
                        $query->where('changes->action', 'stage_changed')
                              ->where('user_id', $request->changed_by);
                    });
                }
                $this->applyLeadSourceFilter($leadsQuery, $request);
                if ($request->boolean('has_duplicate') && auth()->user()?->canUseDuplicateFilters()) {
                    $leadsQuery->hasDuplicates();
                }
                if ($request->boolean('has_blacklist') && auth()->user()?->canUseDuplicateFilters()) {
                    $leadsQuery->hasBlacklistDuplicate();
                }
                if ($request->filled('source_information')) {
                    $leadsQuery->where('source_information', 'like', "%{$request->source_information}%");
                }
                if ($request->filled('bedrooms')) {
                    $leadsQuery->where('bedrooms', $request->bedrooms);
                }
                if ($request->filled('closed')) {
                    $closed = Stage::where('stage_type', 'lead')
                        ->where('name', 'like', '%Converted%')
                        ->orderBy('order', 'desc')
                        ->first();
                    if ($closed) {
                        $leadsQuery->where('stage_id', $closed->id);
                    }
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
                    $officeBranches = $request->office_branch;
                    if (is_string($officeBranches)) {
                        $officeBranches = explode(',', $officeBranches);
                    }
                    if (is_array($officeBranches) && count($officeBranches) > 0) {
                        $allTeamMembers = [];
                        foreach ($officeBranches as $officeBranchId) {
                            if (is_numeric($officeBranchId)) {
                                $branchTeam = User::find($officeBranchId);
                                if ($branchTeam) {
                                    $teamMembers = $branchTeam->getAllSubordinatesIds();
                                    if (is_array($teamMembers)) {
                                        $allTeamMembers = array_merge($allTeamMembers, $teamMembers);
                                    }
                                    $allTeamMembers[] = $branchTeam->id;
                                }
                            }
                        }
                        $allTeamMembers = array_unique($allTeamMembers);
                        if (!empty($allTeamMembers)) {
                            $leadsQuery->whereIn('responsible_person_id', $allTeamMembers);
                        }
                    } elseif (is_numeric($officeBranches)) {
                        $branchTeam = User::find($officeBranches);
                        if ($branchTeam) {
                            $teamMembers = $branchTeam->getAllSubordinatesIds();
                            if (is_array($teamMembers)) {
                                $teamMembers[] = $branchTeam->id;
                                $leadsQuery->whereIn('responsible_person_id', $teamMembers);
                            }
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
              
                if ($request->filled('property_status') && $request->property_status != 'both') {
                    $leadsQuery->where(function ($q) use ($request) {
                        $q->where('property_status', $request->property_status)
                          ->orWhere('property_status', 'both');
                    });
                }
                $this->applyBudgetRangeFilter($leadsQuery, $request);
                if ($request->filled('property_type_id')) {
                    $leadsQuery->where('property_type_id', $request->property_type_id);
                }
                if ($request->has('area_id') && $request->filled('area_id')) {
                    $areaId = $request->area_id;
                    $area = \App\Models\Area::find($areaId);
                    if ($area) {
                        $childAreaIds = $area->getChildIdsAttribute();
                        $allAreaIds = array_merge([$areaId], $childAreaIds);
                        $leadsQuery->whereIn('area_id', $allAreaIds);
                    }
                }
                if ($request->filled('interaction_result')) {
                    $leadsQuery->where('interaction_result', $request->interaction_result);
                }
                if ($request->filled('purpose_buying')) {
                    $leadsQuery->where('purpose_buying', $request->purpose_buying);
                }
                if ($request->filled('assigned_from') || $request->filled('assigned_to') || $request->filled('assigned_at')) {
                    $assignedFrom = $request->assigned_from;
                    $assignedTo = $request->assigned_to;
                    $assignedDate = $request->assigned_at;
                    $leadsQuery->whereHas('histories', function ($query) use ($assignedFrom, $assignedTo, $assignedDate) {
                        $query->where('changes->action', 'assigned');
                        UaeDateRange::apply($query, 'created_at', $assignedFrom, $assignedTo, $assignedDate);
                    });
                }
                if ($request->filled('search') && LeadTextSearch::isActionable((string) $request->search)) {
                    $isAdminSearch = $user->hasRole(['admin', 'super_admin']);
                    LeadTextSearch::apply($leadsQuery, (string) $request->search, [
                        'comments' => false,
                        'relations' => true,
                        'admin' => $isAdminSearch,
                        'lean' => true,
                    ]);
                }
        
                // Apply permission scope to the query (without consuming it with ->get()) so
                // we can either paginate or fetch all leads depending on the request.
                if ($user->hasRole('super_admin') || $user->id == 30 || $user->id == 33 ) {
                    // Super admin sees everything on OIA; Luxvant host still scoped below.
                } elseif ($user->isAccountant()) {
                    // accountant: converted leads of their branch only — never the Lead Pool.
                    $user->applyLeadResponsibleScope($leadsQuery, $user->getBranchUserIds());
                } elseif ((int) $request->stage_id === 10
                    && ! app(LeadPoolAssignmentService::class)->isEnabledFor($user)) {
                    // Lead Pool turned off for this agent (Lead Pool Settings page).
                    $leadsQuery->whereRaw('1 = 0');
                } elseif ((int) $request->stage_id === 10) {

                        // Lead Pool:
                        // User can only see leads belonging to his branch.

                        // admin_parent is an accessor (walks parent + hasRole); resolve once,
                        // then use that branch admin's subordinate tree (includes self).
                        // Equivalent to scanning all users' admin_parent names, without N+1.
                        $branchAdmin = $user->admin_parent;
                        $userBranch = $branchAdmin?->name;

                        if ($userBranch) {

                            $branchUserIds = $branchAdmin->getAllSubordinatesIds();

                            $leadsQuery->where(function ($query) use ($userBranch, $branchUserIds) {

                                // 1. Lead already has its branch saved
                                $query->where('lead_branch_source', $userBranch)

                                    // 2. No lead_branch_source:
                                    // use responsible person's branch
                                    ->orWhere(function ($q) use ($branchUserIds) {
                                        $q->whereNull('lead_branch_source')
                                            ->whereIn('responsible_person_id', $branchUserIds);
                                    })

                                    // 3. No lead_branch_source AND no responsible:
                                    // use addedBy's branch
                                    ->orWhere(function ($q) use ($branchUserIds) {
                                        $q->whereNull('lead_branch_source')
                                            ->whereNull('responsible_person_id')
                                            ->whereIn('added_by', $branchUserIds);
                                    });
                            })

                                // A lead already assigned to the viewing user themself belongs in
                                // their own kanban/leads view, not the shared pool — never show it
                                // here even if it otherwise matches the branch scope above.
                                ->where(function ($q) use ($user) {
                                    $q->whereNull('responsible_person_id')
                                        ->orWhere('responsible_person_id', '!=', $user->id);
                                });

                            // …nor a lead this user owned when it (last) entered the pool, even if
                            // its owner changed since — they released it / it reverted from them.
                            $this->excludeLeadsUserSentToPool($leadsQuery, (int) $user->id, 10);

                        } else {

                            // User has no branch
                            $leadsQuery->whereRaw('1 = 0');
                        }

                    }  elseif ($user->hasAnyRole(['manager', 'team_lead', 'admin', 'branch_admin']) || $user->seesBranchLeads()) {
                    $subordinatesIds = $user->leadScopeUserIds();
                    // Current responsible person only — a lead reassigned outside the
                    // team must stop showing up here just because someone on the team added it.
                    // (+ branch_admin: unassigned New Lead leads — User::applyLeadResponsibleScope.)
                    $user->applyLeadResponsibleScope($leadsQuery, array_merge($subordinatesIds, [$user->id]));
                } else {
                    // Once reassigned, a lead a sales agent merely added no longer belongs to
                    // them — visibility is by current responsible person only.
                    $leadsQuery->where('responsible_person_id', $user->id);
                }

                // Luxvant host: Admin Luxvant branch only (no-op on OIA).
                \App\Support\Brand\BrandCrmScope::constrainLeads($leadsQuery);

                // Lead Pool tabs (pool_tab): all | pool | broker | blacklist. No pool_tab = legacy
                // behaviour (= all). Broker leads (leads.is_broker, set on save) are only for
                // super_admin / admin / view-broker-leads; for everyone else they are not in the pool.
                //   all       — stage 10
                //   pool      — stage 10, not broker, not Blacklisted
                //   broker    — brokers in Lead Pool + Lost + Unqualified (they keep their stage)
                //   blacklist — stage 10 with the Blacklisted label
                // Rent leads are for Sales/Leasing people only (User::canSeeRentLeads): everyone
                // else never gets a Rent-only lead in the Lead Pool ("both" stays — it is a sale too).
                $rentBlocked = (int) $request->stage_id === \App\Services\Leads\BrokerDetector::POOL_STAGE_ID
                    && ! $user->canSeeRentLeads();
                if ($rentBlocked) {
                    $leadsQuery->whereRaw('LOWER('.$this->normalizedLeadTypeSql().") <> 'rent'");
                }

                $tabQueries = null;
                if ($poolTabs) {
                    $poolStageId = \App\Services\Leads\BrokerDetector::POOL_STAGE_ID;
                    $canSeeBrokers = $user->canSeeBrokerLeads();

                    $allQ = (clone $leadsQuery)->where('leads.stage_id', $poolStageId);
                    if (! $canSeeBrokers) {
                        $allQ->where('leads.is_broker', false);
                    }
                    $tabQueries = [
                        'all' => $allQ,
                        'pool' => (clone $allQ)->where('leads.is_broker', false)
                            ->whereNot(fn ($q) => $q->hasBlacklistDuplicate()),
                        'blacklist' => (clone $allQ)->hasBlacklistDuplicate(),
                    ];
                    if ($canSeeBrokers) {
                        $tabQueries['broker'] = (clone $leadsQuery)
                            ->whereIn('leads.stage_id', array_merge([$poolStageId], \App\Services\Leads\BrokerDetector::parkedStageIds()))
                            ->where('leads.is_broker', true);
                    }

                    $tab = (string) $request->input('pool_tab', $request->boolean('is_broker') ? 'broker' : 'all');
                    if (! in_array($tab, ['all', 'pool', 'broker', 'blacklist'], true)) {
                        $tab = 'all';
                    }
                    // Broker tab without permission → empty, never the brokers.
                    $leadsQuery = clone ($tabQueries[$tab] ?? (clone $allQ)->whereRaw('1 = 0'));
                }

              $typeSql = $this->selectedLeadTypeSql();
                $normalizedTypeSql = $this->normalizedLeadTypeSql();

                if ($request->boolean('type_counts_only')) {
                        // Rent/Sale chips parse JSON on every matching lead (the whole pool),
                        // so keep the totals 60 s per user + filters. The board version is
                        // bumped when a lead is created or changes stage/owner, so a lead
                        // entering or leaving the pool refreshes the totals at once.
                        $typeCountsKey = 'leads.type_counts.v1.'.hash('sha256', json_encode([
                            'brand' => \App\Support\Brand\BrandIsolation::cacheSegment(),
                            'user' => (int) $user->id,
                            'query' => collect($request->except(['_nc', 'page', 'per_page']))->sortKeys()->all(),
                            'version' => (int) \Illuminate\Support\Facades\Cache::get(\App\Services\LeadKanbanHeatCache::VERSION_KEY, 0),
                        ]));

                        // Tab totals do not depend on the open tab or Rent/Sale chip: one cache
                        // entry for all tabs (switching tabs no longer recounts every tab).
                        $tabCountsKey = 'leads.pool_tab_counts.v1.'.hash('sha256', json_encode([
                            'brand' => \App\Support\Brand\BrandIsolation::cacheSegment(),
                            'user' => (int) $user->id,
                            'query' => collect($request->except(['_nc', 'page', 'per_page', 'pool_tab', 'lead_type', 'is_broker']))->sortKeys()->all(),
                            'version' => (int) \Illuminate\Support\Facades\Cache::get(\App\Services\LeadKanbanHeatCache::VERSION_KEY, 0),
                        ]));

                        $typeCounts = \Illuminate\Support\Facades\Cache::remember($typeCountsKey, 60, function () use ($leadsQuery, $normalizedTypeSql, $tabQueries, $tabCountsKey) {
                            $rows = (clone $leadsQuery)->setEagerLoads([])
                                ->toBase()
                                ->cloneWithout(['columns', 'orders'])
                                ->selectRaw("($normalizedTypeSql) as t, COUNT(*) as c")
                                ->groupBy('t')
                                ->pluck('c', 't');

                            $both = (int) ($rows['both'] ?? 0);

                            $counts = [
                                'rent' => (int) ($rows['rent'] ?? 0) + $both,
                                'sale' => (int) ($rows['sale'] ?? 0) + $both,
                                'none' => (int) ($rows['none'] ?? 0),
                            ];
                            // Lead Pool tab counts (broker only for viewers who may see brokers).
                            if ($tabQueries) {
                                $counts['tabs'] = \Illuminate\Support\Facades\Cache::remember($tabCountsKey, 60, function () use ($tabQueries) {
                                    $tabs = [];
                                    foreach ($tabQueries as $name => $tabQuery) {
                                        $tabs[$name] = (int) (clone $tabQuery)->setEagerLoads([])
                                            ->toBase()
                                            ->cloneWithout(['columns', 'orders'])
                                            ->count();
                                    }

                                    return $tabs;
                                });
                            }

                            return $counts;
                        });

                        if ((int) $request->stage_id === \App\Services\Leads\BrokerDetector::POOL_STAGE_ID) {
                            $typeCounts['rent_allowed'] = $user->canSeeRentLeads();
                            if (! $typeCounts['rent_allowed']) {
                                unset($typeCounts['rent']);
                            }
                        }

                        return response()->json(['success' => true, 'data' => $typeCounts]);
                    }

                // Aggregates for report KPI cards — never load lead rows.
                if ($request->boolean('stage_counts_only')) {
                    $rows = (clone $leadsQuery)->setEagerLoads([])
                        ->toBase()
                        ->cloneWithout(['columns', 'orders'])
                        ->selectRaw('stage_id, COUNT(*) as c')
                        ->groupBy('stage_id')
                        ->pluck('c', 'stage_id');

                    $stages = Stage::query()
                        ->whereIn('id', $rows->keys()->filter()->all())
                        ->get(['id', 'name']);

                    $stagePayload = $stages->map(fn (Stage $stage) => [
                        'stage_id' => (int) $stage->id,
                        'stage_name' => $stage->name,
                        'count' => (int) ($rows[$stage->id] ?? 0),
                    ])->values();

                    return response()->json([
                        'success' => true,
                        'data' => [
                            'total' => (int) $rows->sum(),
                            'by_stage_id' => $rows->map(fn ($c) => (int) $c)->all(),
                            'stages' => $stagePayload,
                        ],
                    ]);
                }

                // Lead Pool "Rent" chip: Sales/Leasing people only ($rentBlocked above).
                if ($request->filled('lead_type') && ! ($rentBlocked && $request->lead_type === 'rent')) {
                    if (in_array($request->lead_type, ['rent', 'sale'], true)) {
                        $leadsQuery->whereRaw("($typeSql) IN (?, 'both')", [$request->lead_type]);
                    } elseif ($request->lead_type === 'none') {
                        $leadsQuery->whereRaw("($normalizedTypeSql) = 'none'");
                    }
                }
                // Lead Pool "Export Excel": every lead matching the open search + tab.
                if ($request->boolean('export_excel')) {
                    return $this->exportLeadPool($request, $leadsQuery);
                }
                // Paginated response (used by Lead Pool view) — flat leads array + pagination meta.
                if ($isPaginatedPool) {
                    // Prefer simple id order when ranking is disabled for search benchmarks.
                    if ($skipSearchRanking) {
                        $leadsQuery->orderBy('id');
                    } else {
                        $leadsQuery->latest();
                    }

                    // Always use the light Kanban card resource for pool cards (LeadResource is ~20x heavier).
                    try {
                        // Lead Pool: simplePaginate — COUNT(*) over large pool sets is too slow.
                        // Reports / callers that need page totals opt in with with_total=1.
                        $withTotal = $request->boolean('with_total') || $request->boolean('count_total');
                        $paginator = $withTotal
                            ? $leadsQuery->paginate($perPage)
                            : $leadsQuery->simplePaginate($perPage);
                        $items = collect($paginator->items());

                        // Count only. Loading every duplicate id for the page (often tens of
                        // thousands of rows) held the response until a refresh felt faster.
                        KanbanLeadCardResource::setDuplicateNoByLeadId(
                            $this->leadPoolDuplicateNosByLeadId($items)
                        );
                        $serviceDupFlags = $this->leadPoolServiceDuplicateFlags($items);
                        KanbanLeadCardResource::setKanbanMeta(
                            [],
                            $serviceDupFlags,
                            []
                        );
                        // Pool cards do not show the activity avatar. Priming an empty map
                        // stops the resource from running the comments/activities window query
                        // once per card.
                        KanbanLeadCardResource::setEngagementUsersByLeadId(
                            array_fill_keys($items->pluck('id')->map(fn ($id) => (int) $id)->all(), null)
                        );
                        // Pool cards have no Converted "Deal #" label — skip the per-card deals lookup.
                        KanbanLeadCardResource::setDealsByLeadId([]);

                        $payload = KanbanLeadCardResource::collection($items)->resolve();

                        return response()->json([
                            'success' => true,
                            'data' => $payload,
                            'pagination' => [
                                'current_page' => $paginator->currentPage(),
                                'last_page'    => $withTotal
                                    ? $paginator->lastPage()
                                    : ($paginator->hasMorePages() ? ($paginator->currentPage() + 1) : $paginator->currentPage()),
                                'per_page'     => $paginator->perPage(),
                                'total'        => $withTotal ? $paginator->total() : null,
                                'has_more_pages' => $paginator->hasMorePages(),
                            ],
                            'search_ranking_disabled' => $skipSearchRanking,
                            // Lead Pool Rent chip (also in the counts), so the chip never depends
                            // on the counts request succeeding.
                            'rent_allowed' => (int) $request->stage_id === \App\Services\Leads\BrokerDetector::POOL_STAGE_ID
                                ? ! $rentBlocked
                                : null,
                            'message' => 'Leads retrieved successfully',
                        ]);
                    } finally {
                        KanbanLeadCardResource::clearKanbanMeta();
                        KanbanLeadCardResource::clearEngagementUsers();
                    }
                }

                // Explicit grouped=1 only. Refuse silently truncating huge dumps — callers
                // must narrow filters or use paginate / stage_counts_only / export endpoints.
                $groupedMax = (int) config('leads.index_grouped_max', 2000);
                $matchedTotal = (clone $leadsQuery)->setEagerLoads([])->toBase()->getCountForPagination();
                if ($matchedTotal > $groupedMax) {
                    return ApiResponse::error(
                        "Grouped lead index matched {$matchedTotal} rows (max {$groupedMax}). Narrow filters or use paginate=1 / stage_counts_only=1.",
                        422
                    );
                }

                $leads = $leadsQuery->latest()->limit($groupedMax)->get();

                try {
                    LeadResource::primeForCollection($leads);
                    $stagesWithLeads = $leads->groupBy('stage_id')->map(function ($leadsGroup, $stageId) {
                        $stage = $leadsGroup->first()->stage;
                        return [
                            'stage_name' => $stage?->name ?? 'No Stage',
                            'stage_id' => $stage?->id,
                            'leads' => LeadResource::collection($leadsGroup),
                        ];
                    })->values();
                    return ApiResponse::success(
                        $stagesWithLeads,
                        'Leads grouped by stage retrieved successfully'
                    );
                } finally {
                    LeadResource::clearCollectionPrime();
                }
        
            } catch (\Exception $e) {
                return ApiResponse::error('Failed to retrieve leads: ' . $e->getMessage());
            }
        }

        private function selectedLeadTypeSql(): string
        {
            $x = 'leads.extra_client_requirements';

            // path of the qualification_meta row, e.g. $[2]._kind -> read its .source
            $metaPath = "JSON_UNQUOTE(JSON_SEARCH($x,'one','qualification_meta',NULL,'\$[*]._kind'))";
            $source   = "JSON_UNQUOTE(JSON_EXTRACT($x, REPLACE($metaPath,'._kind','.source')))";

            // path of the extra row whose id = source, e.g. $[1].id -> read its .lead_type
            $idPath    = "JSON_UNQUOTE(JSON_SEARCH($x,'one',$source,NULL,'\$[*].id'))";
            $extraType = "JSON_UNQUOTE(JSON_EXTRACT($x, REPLACE($idPath,'.id','.lead_type')))";

            return "CASE
                WHEN $source IS NULL OR $source = 'primary' THEN NULLIF(leads.lead_type,'')
                ELSE $extraType
            END";
        }
        private function normalizedLeadTypeSql(): string
        {
            $typeSql = $this->selectedLeadTypeSql();

            // NULL, '' and JSON "null" all mean "not specified"
            return "COALESCE(NULLIF(NULLIF(($typeSql),''),'null'),'none')";
        }
    /**
     * Total count of all leads visible to the authenticated user. Respects the
     * same permission scope as index(), but ignores any UI filters (search,
     * stage, date ranges, etc.) — gives the kanban "Total Leads" KPI tile a
     * stable, full-database number that doesn't shift when columns are paged
     * or stages are hidden.
     *
     *   GET /api/leads/total-count -> { total: int }
     */
    public function totalCount(): JsonResponse
    {
        try {
            $user = auth()->user();
            $query = Lead::query();

            if ($user->hasRole('super_admin') || $user->id == 30 || $user->id == 33) {
                // super_admin sees everything — no extra constraint
            } elseif ($user->hasAnyRole(['manager', 'team_lead', 'admin', 'branch_admin']) || $user->seesBranchLeads()) {
                $subordinatesIds = $user->leadScopeUserIds();
                // Current responsible person only — a lead reassigned outside the
                // team must stop showing up here just because someone on the team added it.
                $query->whereIn('responsible_person_id', array_merge($subordinatesIds, [$user->id]));
                if ($user->isAccountant()) {
                    $query->inConvertedStage();
                }
            } else {
                // Once reassigned, a lead a sales agent merely added no longer belongs to
                // them — visibility is by current responsible person only.
                $query->where('responsible_person_id', $user->id);
            }

            return ApiResponse::success(['total' => $query->count()], 'Total leads count');
        } catch (\Exception $e) {
            return ApiResponse::error('Failed to count leads: ' . $e->getMessage());
        }
    }

    /**
     * Create a new lead -
     */
    public function store(LeadRequest $request): JsonResponse
    {
        try {
            $user = auth()->user();
            $leadData = $request->validated();

            // first_name is NOT NULL in the DB; branch_admin / listing-team sales may now
            // create a lead without it (LeadRequest) — store an empty string then.
            if (! isset($leadData['first_name']) || $leadData['first_name'] === null) {
                $leadData['first_name'] = '';
            }

            $participants = $request->input('participants', []);
            $observers = $request->input('observers', []);
             $initialComment = $request->input('comment');
            unset($leadData['participants'], $leadData['observers'],$leadData['comment']);
            $leadData['added_by'] = $user->id;
            $leadData['last_stage_change_at'] = now();

            if ($request->has('budget_from') || $request->has('budget_to')) {
                $bt = $request->input('budget_to');
                $bf = $request->input('budget_from');
                $leadData['budget'] = ($bt !== null && $bt !== '') ? $bt : (($bf !== null && $bf !== '') ? $bf : null);
            }

            // if (!empty($leadData['responsible_person_id']) && $user->hasRole(['super_admin','admin', 'manager', 'team_lead'])) {
            //     $leadData['responsible_person_id'] = $user->id;
            // } else {
            //     if (empty($leadData['responsible_person_id'])) {
            //         return ApiResponse::error('Responsible person is required', 422);
            //     }
                
            //     $responsiblePerson = User::find($leadData['responsible_person_id']);
            //     if (!$responsiblePerson->hasRole(['admin', 'manager', 'team_lead'])) {
            //         return ApiResponse::error('Responsible person must be an admin, manager, or team lead', 422);
            //     }
            // }
        
          if(!$request->stage_id){
              $leadData['stage_id']=Stage::orderBy('order','asc')->first()->id;
          }
          // Converted is reached only by creating a deal. A lead created "into" Converted
          // starts in the first lead stage; the create form then opens the deal-type picker
          // and the conversion moves it (so a failed/cancelled deal never leaves a Converted
          // lead with no deal).
          $pendingConversion = in_array((int) ($leadData['stage_id'] ?? 0), Lead::convertedStageIds(), true);
          if ($pendingConversion) {
              $leadData['stage_id'] = Stage::where('stage_type', 'lead')
                  ->whereNotIn('id', Lead::convertedStageIds())
                  ->orderBy('order')
                  ->value('id') ?? $leadData['stage_id'];
          }
           if ($request->input('lead_source') === 'referral') {
            $leadData['source_client_name'] = $request->input('source_client_name');
            $leadData['source_client_phone'] = $request->input('source_client_phone');
            $leadData['source_client_email'] = $request->input('source_client_email');
            $leadData['source_relation'] = $request->input('source_relation');

            // Referred by an existing client: keep the link only when this user can
            // see that lead in the CRM (same rule as the referral phone search).
            if ($request->input('referral_type') === 'existing') {
                $referrerId = (int) $request->input('source_client_id');
                $referrer = $referrerId > 0 ? Lead::query()->find($referrerId) : null;
                if ($referrer && $user->canViewLead($referrer)) {
                    $leadData['source_relation'] = Lead::existingClientRelation($referrer->id);
                    $leadData['source_client_name'] = $referrer->lead_name
                        ?: trim(($referrer->first_name ?? '').' '.($referrer->last_name ?? ''));
                    $leadData['source_client_phone'] = $this->leadContactPhone($referrer);
                } else {
                    $leadData['source_relation'] = Lead::existingClientRelation(null);
                }
            }
        }
            $lead = Lead::create($leadData);
       if (!empty($initialComment)) {
                $comment = LeadComment::create([
                    'lead_id' => $lead->id,
                    'user_id' => $user->id,
                    'comment' => $initialComment,
                ]);
                
                // تسجيل في الهيستوري
                LeadHistoryHelper::log(
                    $lead->id,
                    [
                        'action' => 'comment_added',
                        'comment_id' => $comment->id,
                        'comment' => Str::limit($comment->comment, 50)
                    ]
                );
            }
            if (!empty($participants)) {
                foreach ($participants as $participantData) {
                    $participantData['added_by'] = $user->id;
                    $lead->participants()->create($participantData);
                }
            }

            if (!empty($observers)) {
                foreach ($observers as $observerId) {
                    $lead->observers()->create([
                        'user_id' => $observerId,
                        'added_by' => $user->id
                    ]);
                }
            }
          $lead->lead_branch_source=$lead->responsiblePerson?->admin_parent?->name;
          $lead->save();
            LeadHistoryHelper::log(
                $lead->id,
                ['action' => 'created','name'=>$lead->lead_name,'lead_branch_source'=>$lead->responsiblePerson?->admin_parent?->name]
            );
        $autoMergedIds = app(\App\Services\EligibleStagesAutoMergeService::class)->afterLeadCreated($lead->fresh());
        $autoMergeMeta = $this->autoMergeResponseMeta($autoMergedIds, (int) $lead->id, (int) $lead->stage_id);
        $this->broadcastLeadUpdated($lead, 'created', $autoMergeMeta);


            // Lightweight kanban card payload so the frontend can insert the new lead
            // into the board locally instead of refetching the whole list.
            $lead->loadMissing([
                'stage:id,name,order,color',
                'responsiblePerson:id,name,display_name,email,avatar,status',
                'addedBy:id,name,display_name,email,avatar,status,parent_id',
                'propertyType:id,name',
                'area:id,name',
            ]);

            $card = (new KanbanLeadCardResource($lead))->resolve();
            // Embed merge meta on data so create UI drops Unq/Lost cards live
            // even if a client ignores response.meta.
            if (is_array($autoMergeMeta)) {
                $card = array_merge($card, $autoMergeMeta);
            }
            // The UI opens the deal-type picker for this lead (see $pendingConversion).
            $card['pending_conversion'] = $pendingConversion;

            return ApiResponse::success(
                $card,
                'Lead created successfully',
                201,
                $autoMergeMeta
            );
        } catch (\Exception $e) {
            return ApiResponse::error('Failed to create lead: ' . $e->getMessage());
        }
    }

    /**
     * Get a single lead with hierarchy check
     */
    public function show(Lead $lead): JsonResponse
    {
        try {
            $user = auth()->user();
            
            if (!$user->canViewLead($lead)) {
                return ApiResponse::error('You are not authorized to view this lead', 403);
            }

            // if ($lead->shouldRevertToStageOne()) {
            //     $lead->revertToStageOne();
            //     $lead->refresh();
            // }
            // LeadHistoryHelper::log(
            //     $lead->id,
            //     ['action' => 'view']
            // );

            // Fast modal open: slim relations + LeadResource::enableFastShow (no duplicate
            // table scans, no admin_parent walks). Portal links are a separate request —
            // LIKE '%propertyfinder%' on comments was multi-second on production.
            $lead->load([
                'stage',
                'addedBy:id,name,display_name,avatar,email,parent_id,status,bitrix24_id',
                'addedBy.roles:id,name',
                'responsiblePerson:id,name,display_name,avatar,email,parent_id,status,bitrix24_id',
                'responsiblePerson.roles:id,name',
                'participants',
                'observers.user:id,name,display_name,avatar,email,parent_id,status,bitrix24_id',
                'observers.user.roles:id,name',
                'integration:id,project_id',
                'propertyType:id,name',
                // Deep enough for Area::title parent walk without N+1.
                'area:id,name,parent_id,type',
                'area.parent:id,name,parent_id,type',
                'area.parent.parent:id,name,parent_id,type',
                'area.parent.parent.parent:id,name,parent_id,type',
                'createdHistory',
            ]);

            LeadResource::primeForFastShow($lead);
            LeadResource::enableFastShow();
            try {
                $data = (new LeadResource($lead))->resolve();
            } finally {
                LeadResource::disableFastShow();
                LeadResource::clearCollectionPrime();
            }

            $data['comment_portal_links'] = [];

            return ApiResponse::success($data, 'Lead retrieved successfully');
        } catch (\Exception $e) {
            return ApiResponse::error('Failed to retrieve lead: ' . $e->getMessage());
        }
    }

    /**
     * PF / Bayut URLs found in lead comments — loaded after the modal shell so show() stays fast.
     */
    public function commentPortalLinks(Lead $lead): JsonResponse
    {
        try {
            $user = auth()->user();
            if (! $user->canViewLead($lead)) {
                return ApiResponse::error('You are not authorized to view this lead', 403);
            }

            return ApiResponse::success(
                $this->commentPortalLinksForLead($lead),
                'Portal links retrieved'
            );
        } catch (\Exception $e) {
            return ApiResponse::error('Failed to retrieve portal links: '.$e->getMessage());
        }
    }

    /**
     * Property Finder / Bayut URLs found in ANY of the lead's comments. Comment visibility
     * (Lead::visibleEngagement) hides some comments from sales — e.g. ones imported from
     * Bitrix before the lead was theirs — which also hid the portal link inside them.
     * Only the URLs are returned, never the comment text, so comment privacy is kept.
     *
     * @return array<int, string>
     */
    private function commentPortalLinksForLead(Lead $lead): array
    {
        $comments = LeadComment::query()
            ->where('lead_id', $lead->id)
            ->where(function ($q) {
                $q->where('comment', 'like', '%propertyfinder%')
                    ->orWhere('comment', 'like', '%property-finder%')
                    ->orWhere('comment', 'like', '%bayut%');
            })
            ->limit(50)
            ->pluck('comment');

        $urls = [];
        foreach ($comments as $comment) {
            // Split links glued together without a space so a listing link and a project
            // link in the same comment both come back.
            $text = preg_replace('~(?<!^)(?<!\s)(https?://)~i', ' $1', html_entity_decode((string) $comment));
            if (preg_match_all('~https?://[^\s"\'<>\]\[)]*(?:propertyfinder|property-finder|bayut)[^\s"\'<>\]\[)]*~i', $text, $m)) {
                foreach ($m[0] as $url) {
                    $urls[] = rtrim($url, '.,;');
                }
            }
        }

        return array_values(array_unique($urls));
    }

    /**
     * Resolve project_id for matching listings (integration project or lead.project_id).
     * Authorized like lead show — works when integration.owner !== auth (unlike GET /integrations/{id}).
     */
    public function leadIntegrationProject(Lead $lead): JsonResponse
    {
        try {
            $user = auth()->user();
            if (!$user->canViewLead($lead)) {
                return ApiResponse::error('You are not authorized to view this lead', 403);
            }

            $lead->loadMissing('integration:id,project_id');

            $projectId = $lead->integration?->project_id;
            if ($projectId === null && $lead->integration_id) {
                $projectId = Integration::query()->whereKey($lead->integration_id)->value('project_id');
            }
            if ($projectId === null) {
                $projectId = $lead->project_id;
            }

            return ApiResponse::success([
                'project_id' => $projectId !== null ? (int) $projectId : null,
                'integration_id' => $lead->integration_id,
            ], 'Project scope resolved');
        } catch (\Exception $e) {
            return ApiResponse::error('Failed to resolve project: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Update a lead
     */
   public function update(LeadRequest $request, Lead $lead): JsonResponse
        {
            try {
                $user = auth()->user();
                
                if (!$user->canViewLead($lead)) {
                    return ApiResponse::error('You are not authorized to update this lead', 403);
                }

                $leadData = $request->validated();

                // An edit form that couldn't see the responsible person (hidden by
                // LeadResource visibility rules) sends it back empty — never blank the
                // column on save; changing the owner goes through a real value only.
                if (array_key_exists('responsible_person_id', $leadData) && empty($leadData['responsible_person_id'])) {
                    unset($leadData['responsible_person_id']);
                }

                // first_name is NOT NULL in the DB; branch_admin / listing-team sales may
                // leave it empty (LeadRequest) and the request turns "" into null.
                if (array_key_exists('first_name', $leadData) && $leadData['first_name'] === null) {
                    $leadData['first_name'] = '';
                }

                if (!auth()->user()->hasAnyRole(['admin', 'super_admin', 'branch_admin']) && !(auth()->user()->hasRole('sales') && auth()->user()->is_listing_team)) {
                        unset($leadData['email']);
                        // unset($leadData['secondary_email']);
                        unset($leadData['work_phone']);
                        // unset($leadData['work_phone_2']);
                    } elseif (!auth()->user()->hasAnyRole(['admin', 'super_admin']) && !(auth()->user()->hasRole('sales') && auth()->user()->is_listing_team)) {
                        // branch_admin can edit the lead but never its primary phone.
                        unset($leadData['work_phone']);
                    }

                // Lead source: only super_admin / admin / branch_admin may change it (the
                // edit form sends the current value back for everyone else — keep it). A change
                // is recorded in the lead history by the "updated" log below (lead_source isn't
                // in $ignoreKeys).
                if (! $user->canEditLeadSource()) {
                    unset($leadData['lead_source']);
                }
                
                $participants = $request->input('participants', []);
                $observers = $request->input('observers', []);
                
                unset($leadData['participants'], $leadData['observers']);

                $changes = [];
                
                if (!empty($leadData['responsible_person_id']) && $leadData['responsible_person_id'] != $lead->responsible_person_id) {
                    $oldPerson = User::find($lead->responsible_person_id);
                    $newPerson = User::find($leadData['responsible_person_id']);
                    
                    $changes = [
                        'old_person_id'=>$oldPerson?->id,
                        'old_person' => $oldPerson?->name,
                        'new_person' => $newPerson?->name,
                        'action' => 'assigned'
                    ];
                }

                if (!empty($leadData['responsible_person_id']) && $leadData['responsible_person_id'] !== $lead->responsible_person_id) {
                    $newResponsiblePerson = User::find($leadData['responsible_person_id']);

                    if (!$user->hasRole(['super_admin','admin', 'manager', 'team_lead', 'branch_admin'])
                        && !$user->checkPermissionTo('assign-branch-leads')) {
                        return ApiResponse::error('You are not authorized to change responsible person', 403);
                    }

                    // Same rule as assignResponsiblePerson(): below admin, the new person must be
                    // inside the caller's scope (branch for branch_admin / show-branch-leads /
                    // assign-branch-leads).
                    if (!$user->hasRole(['super_admin', 'admin'])) {
                        $allowedIds = $user->leadAssignableUserIds();
                        if ($user->hasRole('branch_admin')) {
                            $allowedIds[] = self::BRANCH_ADMIN_EXTRA_ASSIGNEE_ID;
                            $allowedIds[] = (int) $user->id; // assign to themselves
                        }
                        if (!in_array((int) $leadData['responsible_person_id'], array_map('intval', $allowedIds), true)
                            && !$this->isCrossBranchTarget($user, (int) $leadData['responsible_person_id'])) {
                            return ApiResponse::error('You can only assign responsible person from your team', 403);
                        }
                    }
                }

                if ($request->has('stage_id') && $lead->stage_id != $request->stage_id) {
                    $leadData['last_stage_change_at'] = now();
                    $leadData['notified_revert']=false;
                }

                if ($request->has('budget_from') || $request->has('budget_to')) {
                    $bt = $request->input('budget_to');
                    $bf = $request->input('budget_from');
                    $leadData['budget'] = ($bt !== null && $bt !== '') ? $bt : (($bf !== null && $bf !== '') ? $bf : null);
                }

                $old = $lead->getAttributes();
                $oldPhoneDigits = Lead::phoneDigits($old['work_phone'] ?? null);
                $oldEmail = Lead::normalizeEmail($old['email'] ?? null);

                $lead->update($leadData);

                if ($request->has('participants')) {
                    $lead->participants()->delete();
                    foreach ($request->participants as $participantData) {
                        $participantData['added_by'] = auth()->id();
                        $lead->participants()->create($participantData);
                    }
                }

                if ($request->has('observers')) {
                    $lead->observers()->delete();
                    foreach ($request->observers as $observerId) {
                        $lead->observers()->create([
                            'user_id' => $observerId,
                            'added_by' => auth()->id()
                        ]);
                    }
                }

                // ===================history==============
                $new = $lead->getAttributes();
                $ignoreKeys = ['stage_id', 'last_stage_change_at', 'responsible_person_id', 'updated_at'];

                $fields = [];
                
                foreach ($new as $key => $value) {
                    if (in_array($key, $ignoreKeys)) continue; 
                
                    if (!array_key_exists($key, $old)) continue;
                
                    if ($old[$key] != $value) {
                        $fields[$key] = [
                            'old' => $old[$key],
                            'new' => $value
                        ];
                    }
                }
                if (isset($leadData['responsible_person_id']) && $leadData['responsible_person_id'] != $old['responsible_person_id']) {
                    $fields['responsible_person_id'] = [
                        'old' => $old['responsible_person_id'],
                        'new' => $leadData['responsible_person_id']
                    ];
                    
                    // يمكنك أيضاً إضافة أسماء المستخدمين للوضوح
                    $oldPerson = User::find($old['responsible_person_id']);
                    $newPerson = User::find($leadData['responsible_person_id']);
                    
                       $changes = [
                                    'old_person_id'=>$oldPerson?->id,
                            'old_person' => $oldPerson?->name,
                            'new_person' => $newPerson?->name
                        ];
                          LeadHistoryHelper::log(
                            $lead->id,
                            [
                                'action' => 'assigned',
                                                    'old_person_id'=>$oldPerson?->id,
                                'old_person' => $oldPerson?->name,
                                'new_person' => $newPerson?->name
                            ]
                        );
                }

                           
                LeadHistoryHelper::log(
                    $lead->id,
                    [
                        'action' => 'updated',
                        'fields' => $fields
                    ]
                );

                $autoMergeMeta = $this->autoMergeMetaAfterContactChange($lead, $oldPhoneDigits, $oldEmail);

                $broadcastPayload = !empty($changes) && isset($changes['action']) && $changes['action'] === 'assigned'
                    ? array_merge($changes, $autoMergeMeta ?? [])
                    : $autoMergeMeta;
                if (!empty($changes) && isset($changes['action']) && $changes['action'] === 'assigned') {
                    $this->broadcastLeadUpdated($lead, 'assigned', $broadcastPayload);
                } else {
                    $this->broadcastLeadUpdated($lead, 'updated', $broadcastPayload);
                }

                $lead = $lead->fresh() ?? $lead;

                return ApiResponse::success(
                    new LeadResource($lead->load([
                        'responsiblePerson',
                        'participants',
                        'observers.user',
                        'integration:id,project_id',
                    ])),
                    'Lead updated successfully',
                    200,
                    $autoMergeMeta
                );
            } catch (\Exception $e) {
                return ApiResponse::error('Failed to update lead: ' . $e->getMessage());
            }
        }

    /**
     * Lead search "Inactive Sales" select: inactive sales users whose leads the viewer can
     * see, so they can still search those leads (the Responsible Person list is
     * active-only). For super_admin / admin / branch_admin / manager / team_lead.
     */
    public function inactiveSales(Request $request): JsonResponse
    {
        $user = auth()->user();
        if (! \App\Support\InactiveSales::allowed($user)) {
            return ApiResponse::success([], 'Inactive sales retrieved successfully');
        }

        // Inactive users who still own leads, in the viewer's scope — shared with the
        // "All Inactive" option (App\Support\InactiveSales).
        $query = \App\Support\InactiveSales::query($user)->with(['parent:id,name,display_name']);

        $search = mb_substr(trim((string) $request->input('search', '')), 0, 80);
        if ($search !== '') {
            $like = '%'.addcslashes($search, '%_\\').'%';
            $query->where(function ($q) use ($like) {
                $q->where('users.name', 'like', $like)
                    ->orWhere('users.display_name', 'like', $like)
                    ->orWhere('users.email', 'like', $like);
            });
        }

        $rows = $query->orderBy('users.name')
            ->limit(200)
            ->get(['users.id', 'users.name', 'users.display_name', 'users.email', 'users.avatar', 'users.parent_id'])
            ->map(fn ($person) => [
                'id' => $person->id,
                'name' => User::resolveDisplayName($person),
                'email' => $person->email,
                'avatar' => $person->avatar ? asset('storage/' . $person->avatar) : null,
                'parent_name' => User::resolveDisplayName($person->parent),
            ])
            ->values();

        return ApiResponse::success($rows, 'Inactive sales retrieved successfully');
    }

    /**
     * Create-lead form: tell super_admin / admin / branch_admin when the phone they
     * typed already belongs to other leads. Same formatting-insensitive rule as the
     * duplicate badge (work_phone_digits), checked against work_phone and work_phone_2.
     */
    public function phoneDuplicates(Request $request): JsonResponse
    {
        $user = auth()->user();
        $isPrivileged = $user->hasAnyRole(['super_admin', 'admin', 'branch_admin']);
        $isListingTeamSales = $user->hasRole('sales') && (bool) $user->is_listing_team;

        if (! $isPrivileged && ! $isListingTeamSales) {
            return ApiResponse::error('Unauthorized', 403);
        }

        $raw = trim((string) $request->query('phone', ''));
        $digits = Lead::phoneDigits($raw);
        // Too short to mean anything (e.g. only a country code typed so far).
        if (strlen(preg_replace('/\D+/', '', $digits)) < 7) {
            return ApiResponse::success(['count' => 0, 'leads' => []], 'No phone to check');
        }

        // work_phone: indexed, formatting-insensitive column. work_phone_2 has no such
        // column, so match the usual ways the same number is written.
        $secondaryVariants = array_values(array_unique(array_filter([$raw, $digits, '+' . $digits])));

        // Two single-column lookups, each on its own index (work_phone_digits,
        // work_phone_2), merged in PHP. One query with OR across both columns can't use
        // either index and scans the whole leads table.
        $ids = Lead::query()->where('work_phone_digits', $digits)->pluck('id')
            ->merge(Lead::query()->whereIn('work_phone_2', $secondaryVariants)->pluck('id'))
            ->unique()
            ->sortDesc()
            ->values();

        $count = $ids->count();
        $leads = Lead::query()
            ->whereIn('id', $ids->take(5)->all())
            ->with(['stage:id,name', 'responsiblePerson:id,name,display_name'])
            ->latest('id')
            ->get(['id', 'lead_name', 'first_name', 'stage_id', 'responsible_person_id', 'created_at'])
            ->map(fn (Lead $l) => [
                'id' => $l->id,
                'lead_name' => $l->lead_name ?: $l->first_name,
                'stage' => $l->stage?->name,
                'responsible_person' => User::resolveDisplayName($l->responsiblePerson),
                'created_at' => $l->created_at?->toDateString(),
            ]);

        return ApiResponse::success(['count' => $count, 'leads' => $leads], 'Phone duplicates checked');
    }

    /**
     * Rename a lead from the view-lead header (inline edit, like the deal title).
     * update() above validates the whole form, so the name gets its own endpoint.
     * Logged to history in the same shape update() uses: action 'updated' + fields.
     */
    public function updateName(Request $request, Lead $lead): JsonResponse
    {
        $user = auth()->user();

        if (! $user->canViewLead($lead)) {
            return ApiResponse::error('You are not authorized to update this lead', 403);
        }

        // Sales outside the listing team can't rename leads.
        if ($user->hasRole('sales') && ! $user->is_listing_team
            && ! $user->hasAnyRole(['super_admin', 'admin', 'branch_admin', 'manager', 'team_lead'])) {
            return ApiResponse::error('You are not authorized to change the lead name', 403);
        }

        $data = $request->validate([
            'lead_name' => 'required|string|max:255',
        ]);

        $oldName = $lead->lead_name;
        $newName = trim($data['lead_name']);

        if ($newName === '') {
            return ApiResponse::error('Lead name cannot be empty', 422);
        }

        if ($newName !== $oldName) {
            $lead->update(['lead_name' => $newName]);

            LeadHistoryHelper::log($lead->id, [
                'action' => 'updated',
                'fields' => [
                    'lead_name' => ['old' => $oldName, 'new' => $newName],
                ],
            ]);

            $this->broadcastLeadUpdated($lead, 'updated');
        }

        return ApiResponse::success(
            ['id' => $lead->id, 'lead_name' => $lead->lead_name],
            'Lead name updated successfully'
        );
    }

    /**
     * Change a lead's source (and referral details) from the "Lead Created" card.
     * Same rule as update(): only users with canEditLeadSource(). The referral fields
     * follow store(): an existing client is kept on source_relation as
     * "existing_client:<lead id>", any other referrer as name + phone.
     */
    public function updateSource(Request $request, Lead $lead): JsonResponse
    {
        $user = auth()->user();

        if (! $user->canViewLead($lead) || ! $user->canEditLeadSource()) {
            return ApiResponse::error('You are not authorized to change the lead source', 403);
        }

        $data = $request->validate([
            'lead_source' => 'required|string|max:255',
            'referral_type' => 'nullable|required_if:lead_source,referral|in:existing,other',
            'source_client_id' => 'nullable|required_if:referral_type,existing|integer',
            'source_client_name' => 'nullable|required_if:referral_type,other|string|max:255',
            'source_client_phone' => 'nullable|required_if:referral_type,other|string|max:50',
        ]);

        $source = trim($data['lead_source']);
        $known = $source === 'referral'
            || $source === $lead->lead_source
            || \App\Models\Source::where('name', $source)->exists();
        if (! $known) {
            return ApiResponse::error('Unknown lead source', 422);
        }

        $changes = [
            'lead_source' => $source,
            'source_client_name' => null,
            'source_client_phone' => null,
            'source_client_email' => null,
            'source_relation' => null,
        ];

        if ($source === 'referral') {
            if ($data['referral_type'] === 'existing') {
                $referrer = Lead::find((int) $data['source_client_id']);
                if (! $referrer || $referrer->id === $lead->id || ! $user->canViewLead($referrer)) {
                    return ApiResponse::error('The referring client was not found', 422);
                }
                $changes['source_client_name'] = $referrer->lead_name
                    ?: trim(($referrer->first_name ?? '').' '.($referrer->last_name ?? ''));
                $changes['source_client_phone'] = $this->leadContactPhone($referrer);
                $changes['source_relation'] = Lead::existingClientRelation($referrer->id);
            } else {
                $changes['source_client_name'] = trim((string) $data['source_client_name']);
                $changes['source_client_phone'] = $data['source_client_phone'];
            }
        }

        $fields = [];
        foreach ($changes as $key => $value) {
            $old = $lead->getAttribute($key);
            if ((string) $old !== (string) $value) {
                $fields[$key] = ['old' => $old, 'new' => $value];
            }
        }

        if ($fields) {
            $lead->update($changes);

            LeadHistoryHelper::log($lead->id, [
                'action' => 'updated',
                'fields' => $fields,
            ]);

            $this->broadcastLeadUpdated($lead, 'updated');
        }

        return ApiResponse::success([
            'id' => $lead->id,
            'lead_source' => $lead->lead_source,
            'source_client_name' => $lead->source_client_name,
            'source_client_phone' => $lead->source_client_phone,
            'source_client_email' => $lead->source_client_email,
            'source_relation' => $lead->source_relation,
            'is_existing_client_referral' => Lead::isExistingClientRelation($lead->source_relation),
            'referrer_lead_source' => Lead::referrerLeadSource($lead->source_relation),
        ], 'Lead source updated successfully');
    }

    /**
     * Assign Responsible Person to Lead
     */
   public function assignResponsiblePerson(AssignResponsiblePersonRequest $request, Lead $lead): JsonResponse
{
    try {
        $user = auth()->user();

        if (!$user->hasRole(['super_admin','admin', 'manager', 'team_lead', 'branch_admin'])
            && !$user->checkPermissionTo('assign-branch-leads')) {
            return ApiResponse::error('You are not authorized to assign responsible person', 403);
        }

        // The lead being reassigned must already be in the caller's own hierarchy —
        // otherwise a team_lead could "steal" another team's lead by reassigning it
        // to one of their own subordinates.
        if (!$user->canViewLead($lead)) {
            return ApiResponse::error('You are not authorized to reassign this lead', 403);
        }

        $responsiblePerson = \App\Support\Brand\BrandIsolation::findUserInCurrentBrand($request->responsible_person_id);
        if (! $responsiblePerson) {
            return ApiResponse::error('User not found', 404);
        }

        // if (!$responsiblePerson->hasRole(['admin', 'manager', 'team_lead'])) {
        //     return ApiResponse::error('The assigned user must be an admin, manager, or team lead', 422);
        // }

        if (!($user->hasRole('admin') || $user->hasRole('super_admin'))) {
            // branch_admin / show-branch-leads / assign-branch-leads: may assign to anyone
            // in their whole branch (assign-branch-leads still only SEES its own leads).
            $subordinatesIds = $user->leadAssignableUserIds();
            if ($user->hasRole('branch_admin')) {
                $subordinatesIds[] = self::BRANCH_ADMIN_EXTRA_ASSIGNEE_ID;
                $subordinatesIds[] = (int) $user->id; // assign to themselves
            }
            if (!in_array($request->responsible_person_id, $subordinatesIds)
                && !$this->isCrossBranchTarget($user, (int) $request->responsible_person_id)) {
                return ApiResponse::error('You can only assign responsible person from your team', 403);
            }
        }
        $oldPerson = \App\Support\Brand\BrandIsolation::findUserInCurrentBrand($lead->responsible_person_id);

        $lead->update([
            'responsible_person_id' => $request->responsible_person_id,
            'last_stage_change_at' => now(),
            'revert'=>null,
        ]);

                $changes = [
                    'old_person_id'=>$oldPerson?->id,
            'old_person' => $oldPerson?->name,
            'new_person' => $responsiblePerson?->name
        ];
        $this->broadcastLeadUpdated($lead, 'assigned', $changes);
        //  ==================================hiatory====================
        LeadHistoryHelper::log(
            $lead->id,
            [
                'action' => 'assigned',
                                    'old_person_id'=>$oldPerson?->id,
                'old_person' => $oldPerson?->name,
                'new_person' => $responsiblePerson?->name
            ]
        );


        return ApiResponse::success(
            new LeadResource($lead->load(['responsiblePerson', 'stage'])),
            'Responsible person assigned successfully'
        );
    } catch (\Exception $e) {
        return ApiResponse::error('Failed to assign responsible person: ' . $e->getMessage());
    }
}

    /**
     * Change the lead source of many leads at once (kanban select bar "Change source").
     * super_admin and users 30 / 33 only.
     *
     *   POST /api/leads/bulk-change-source { lead_ids: int[], lead_source: string }
     */
    public function bulkChangeSource(Request $request): JsonResponse
    {
        $user = auth()->user();
        if (! ($user->hasRole('super_admin') || in_array((int) $user->id, [30, 33], true))) {
            return ApiResponse::error('You are not authorized to change the lead source', 403);
        }

        $data = $request->validate([
            'lead_ids' => 'required|array|min:1|max:500',
            'lead_ids.*' => 'integer',
            'lead_source' => 'required|string|max:255|exists:sources,name',
        ]);
        $newSource = $data['lead_source'];

        $leads = Lead::whereIn('id', array_unique($data['lead_ids']))->get(['id', 'lead_source']);
        $updated = [];

        DB::transaction(function () use ($leads, $newSource, &$updated) {
            foreach ($leads as $lead) {
                $oldSource = $lead->lead_source;
                if ($oldSource === $newSource) {
                    continue;
                }
                Lead::whereKey($lead->id)->update(['lead_source' => $newSource, 'updated_at' => now()]);
                LeadHistoryHelper::log($lead->id, [
                    'action' => 'updated',
                    'fields' => ['lead_source' => ['old' => $oldSource, 'new' => $newSource]],
                ]);
                $updated[] = (int) $lead->id;
            }
        });

        return ApiResponse::success([
            'updated_ids' => $updated,
            'updated' => count($updated),
            'unchanged' => $leads->count() - count($updated),
            'not_found' => count(array_unique($data['lead_ids'])) - $leads->count(),
        ], 'Lead source updated');
    }

    /**
     * Persist additional client requirement blocks (separate from primary lead columns).
     */
    public function updateExtraClientRequirements(Request $request, Lead $lead): JsonResponse
    {
        try {
            $user = auth()->user();

            if (!$user->canViewLead($lead)) {
                return ApiResponse::error('You are not authorized to update this lead', 403);
            }

            $request->validate([
                'extra_client_requirements' => 'nullable|array',
                'extra_client_requirements.*' => 'array',
            ]);

            $lead->update([
                'extra_client_requirements' => $request->input('extra_client_requirements'),
            ]);

            $fresh = $lead->fresh()->load([
                'responsiblePerson',
                'propertyType',
                'area',
                'integration:id,project_id',
            ]);

            $this->broadcastLeadUpdated($fresh, 'updated');

            LeadHistoryHelper::log($fresh->id, [
                'action' => 'updated',
                'fields' => ['extra_client_requirements' => ['saved' => true]],
            ]);

            return ApiResponse::success(
                new LeadResource($fresh),
                'Client requirements updated'
            );
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            return ApiResponse::error('Failed to update client requirements: ' . $e->getMessage());
        }
    }

    /**
     * Get Available Responsible Persons for Assignment
     */
  public function getAvailableResponsiblePersons(): JsonResponse
{
    try {
        $user = auth()->user();
        
        // Handle multiple office IDs
        $officeIds = request()->office_ids;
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
                        $officeAndDescendants = array_merge(
                            $officeAndDescendants,
                            $selectedOffice->getAllSubordinatesIds()
                        );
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
        
        // 'office' (used below) walks up the parent chain until it finds the right admin
        // ancestor, however deep that is. Eager-loading the chain N levels deep only
        // helps rows whose office is within N levels, and costs real query time to build
        // even for rows that don't need it — stacking more levels here doesn't scale.
        // The actual fix is memoizing getOfficeAttribute() itself (see User::$officeCache
        // below): once any row's walk resolves or passes through a given ancestor, every
        // other row sharing that ancestor (siblings under the same team/branch, which is
        // most rows) reuses the cached result instead of re-walking or re-querying it.
        // Keep a shallow 3-level eager load for the common case; memoization covers the
        // rest without guessing a depth.
        $responsiblePersonRelations = [
            'roles:id,name',
            'parent:id,name,display_name,parent_id',
            'parent.parent:id,name,display_name,parent_id',
            'parent.parent.parent:id,name,display_name,parent_id',
        ];

        // A full company dump (every sales / team lead / manager, plus parent and
        // office walks) is what exhausted the 1GB memory limit. Return a short
        // page, and let the picker ask again with ?search= when the user types.
        $search = mb_substr(trim((string) request()->input('search', '')), 0, 80);
        $limit = (int) request()->input('limit', 30);
        if ($limit < 1) {
            $limit = 30;
        }
        $limit = min($limit, 50);
        $teamId = request()->input('team_id');
        $selectedIds = $this->requestedIdList(request()->input('selected_id', request()->input('selected_ids')));

        $columns = ['id', 'name', 'display_name', 'email', 'avatar', 'parent_id'];
        $present = function ($person) {
            return [
                'id' => $person->id,
                'name' => User::resolveDisplayName($person),
                'email' => $person->email,
                'avatar' => $person->avatar ? asset('storage/' . $person->avatar) : null,
                'role_name' => $person->roles->first()?->name,
                'team_id' => $person->parent?->id,
                'parent_name' => User::resolveDisplayName($person->parent),
                'branch_id' => $person->office?->id,
                'branch_name' => User::resolveDisplayName($person->office),
            ];
        };

        $base = User::query();
        if ($user->hasRole('super_admin')|| $user->id==30 || $user->id==33) {
            // Super admins may also pick themselves (they have no parent and no assignable role).
            $base->where(function ($q) use ($user) {
                $q->where(function ($q) {
                    $q->role(['team_lead', 'sales', 'manager', 'admin','branch_admin'])
                        ->whereNotNull('users.parent_id');
                })->orWhere('users.id', $user->id);
            });
        }
         elseif ($user->hasRole('admin')) {
                // Admin can assign leads only to users inside their own branch hierarchy.
                $branchUserIds = $user->getBranchUserIds();

                // Include the admin himself.
                $branchUserIds[] = (int) $user->id;

                $branchUserIds = array_values(array_unique(array_map(
                    'intval',
                    $branchUserIds
                )));

                $base->where(function ($query) use ($branchUserIds, $user) {
                    $query->role([
                        'team_lead',
                        'sales',
                        'manager',
                        'admin',
                        'branch_admin',
                    ])
                    ->whereIn('users.id', $branchUserIds)
                    ->orWhere('users.id', $user->id);
                });
            }
        elseif ($user->canAssignInWholeBranch() || $user->id == self::BRANCH_ADMIN_EXTRA_ASSIGNEE_ID) {
            // branch_admin / show-branch-leads / assign-branch-leads → agents across the
            // whole branch (all offices). Branch admins also get user #33, and user #33
            // gets the same branch-wide visibility here in return.
            $scopeIds = $user->getBranchUserIds();
            // Managers are assignable too (e.g. a listing-team manager in the branch).
            $roles = ['team_lead', 'sales', 'manager','branch_admin'];
            // Branch admins also get user #33 — and themselves (assign a lead to me).
            // assign-branch-leads users can always pick themselves back.
            $extraIds = $user->hasRole('branch_admin')
                ? [self::BRANCH_ADMIN_EXTRA_ASSIGNEE_ID, (int) $user->id]
                : [(int) $user->id];
            // Branch admins also get every user with the admin role, in ANY branch, so a
            // lead can be handed to another branch (allowed in update / assignResponsiblePerson).
            $includeAllAdmins = $user->hasRole('branch_admin');
            // Branch admins (only them) can give a lead / deal to an agent in ANY branch,
            // so list other branches' agents too.
            $includeAllBranchAgents = $user->hasRole('branch_admin');

            $base->where(function ($q) use ($scopeIds, $roles, $extraIds, $includeAllAdmins, $includeAllBranchAgents) {
                $q->where(function ($q) use ($scopeIds, $roles) {
                    $q->role($roles)->whereIn('users.id', $scopeIds);
                });
                if ($extraIds) {
                    $q->orWhereIn('users.id', $extraIds);
                }
                if ($includeAllAdmins) {
                    $q->orWhere(function ($q) {
                        $q->role('admin')->whereNotNull('users.parent_id');
                    });
                }
                if ($includeAllBranchAgents) {
                    $q->orWhere(function ($q) use ($roles) {
                        $q->role($roles)->whereNotNull('users.parent_id');
                    });
                }
            });
        } else {
            $base->role(['team_lead', 'sales'])
                ->whereIn('users.id', $user->getAllSubordinatesIds());
        }
        if (!empty($officeAndDescendants)) {
            $base->whereIn('users.id', $officeAndDescendants);
        }
        if ($teamId !== null && $teamId !== '') {
            $base->where('users.parent_id', (int) $teamId);
        }

        $listQuery = clone $base;
        if ($search !== '') {
            $like = '%'.addcslashes($search, '%_\\').'%';
            $listQuery->where(function ($query) use ($like) {
                $query->where('users.name', 'like', $like)
                    ->orWhere('users.display_name', 'like', $like)
                    ->orWhere('users.email', 'like', $like)
                    ->orWhere('users.phone', 'like', $like);
            });
        }
        // Accountants also see inactive users: deal commissions are often settled after the
        // agent has left, so the deal's responsible person / split agent must stay pickable.
        // OIA: only active users are assignable, for every role.
        if (app(\App\Support\Brand\BrandContext::class)->isOia()
            || !auth()->user()->hasAnyRole('branch_admin','admin','super_admin','accountant')) {
            $listQuery=$listQuery->where('status','active');
        }

        $responsiblePersons = $listQuery
            
            ->with($responsiblePersonRelations)
            ->orderBy('users.name')
            ->limit($limit)
            ->get($columns)
            ->map($present)
            ->values();

        // Keep the super admin's own row reachable even when it falls past the page limit.
        if ($user->hasRole('super_admin') && $search === '' && !in_array((int) $user->id, $selectedIds, true)) {
            $selectedIds[] = (int) $user->id;
        }

        foreach (array_slice($selectedIds, 0, 10) as $selectedId) {
            if ($responsiblePersons->contains(fn ($row) => (int) ($row['id'] ?? 0) === $selectedId)) {
                continue;
            }
            $selected = (clone $base)
                ->where('users.id', $selectedId)
                ->with($responsiblePersonRelations)
                ->first($columns);
            if ($selected) {
                $responsiblePersons->prepend($present($selected));
            }
        }

        return ApiResponse::success(
            $responsiblePersons,
            'Available responsible persons retrieved successfully'
        );
    } catch (\Exception $e) {
        return ApiResponse::error('Failed to retrieve available responsible persons: ' . $e->getMessage());
    }
}

    /**
     * A branch_admin may also hand a lead to an admin / agent in ANY branch
     * (shown in their assign list — getAvailableResponsiblePersons).
     */
    private function isCrossBranchTarget(User $user, int $targetId): bool
    {
        if (! $user->hasRole('branch_admin') || $targetId <= 0) {
            return false;
        }

        $target = User::find($targetId);

        return $target
            // && $target->status === 'active'
            && $target->parent_id !== null
            && $target->hasAnyRole(['admin', 'branch_admin', 'manager', 'team_lead', 'sales']);
    }

    /**
     * super_admin (and ids 30/33, matching the rest of this controller) can delete any
     * lead. A plain admin is scoped to their own hierarchy — leads added by or assigned
     * to someone in their team. Anyone else can only delete a lead they personally added.
     */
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

    private function canDeleteLead($user, Lead $lead): bool
    {
        if ($user->hasRole('super_admin') || $user->id == 30 || $user->id == 33) {
            return true;
        }

        if ($user->hasRole('admin')) {
            $subordinatesIds = $user->getAllSubordinatesIds();

            return in_array($lead->added_by, $subordinatesIds)
                || in_array($lead->responsible_person_id, $subordinatesIds);
        }

        // Branch admins can't delete leads (not even ones they added).
        if ($user->hasRole('branch_admin')) {
            return false;
        }

        return $lead->added_by === $user->id;
    }

    /**
     * Delete a lead
     */
    public function destroy(Lead $lead): JsonResponse
    {
        try {
            $user = auth()->user();

            if (! $this->canDeleteLead($user, $lead)) {
                return ApiResponse::error('You are not authorized to delete this lead', 403);
            }

            // A lead already converted to a deal must go through the deal, not be
            // deleted out from under it — that would orphan the deal's converted_to_deal_id
            // reference back to a lead that no longer exists.
            if ($lead->isConverted()) {
                return ApiResponse::error('This lead has a deal and cannot be deleted', 422);
            }

        $this->broadcastLeadUpdated($lead, 'deleted');

            $lead->delete();

            return ApiResponse::success(null, 'Lead deleted successfully');
        } catch (\Exception $e) {
            return ApiResponse::error('Failed to delete lead: ' . $e->getMessage());
        }
    }

    /**
     * super_admin (and ids 30/33, matching the rest of this controller) see every
     * archived lead; a plain admin only sees archived leads that were added by or
     * assigned to someone in their own hierarchy.
     */
    private function scopeArchivedToHierarchy($query, $user)
    {
        if ($user->hasRole('super_admin') || $user->id == 30 || $user->id == 33) {
            return $query;
        }

        $subordinatesIds = $user->getAllSubordinatesIds();

        return $query->where(function ($q) use ($subordinatesIds) {
            $q->whereIn('added_by', $subordinatesIds)
                ->orWhereIn('responsible_person_id', $subordinatesIds);
        });
    }

    /**
     * List archived (soft-deleted) leads. destroy() above only soft-deletes —
     * this is the trash bin those leads land in. Admin/super_admin only; a plain
     * admin is further scoped to their own hierarchy (see scopeArchivedToHierarchy()).
     */
    public function archived(Request $request): JsonResponse
    {
        try {
            $perPage = (int) $request->get('per_page', 20);

            $query = Lead::onlyTrashed()
                ->with([
                    'addedBy:id,name,display_name,avatar,status,parent_id',
                    'responsiblePerson:id,name,display_name,avatar',
                    'stage:id,name',
                ])
                ->orderByDesc('deleted_at');

            $query = $this->scopeArchivedToHierarchy($query, auth()->user());

            if ($request->filled('search') && LeadTextSearch::isActionable((string) $request->search)) {
                LeadTextSearch::apply($query, (string) $request->search, [
                    'comments' => false,
                    'relations' => true,
                    'admin' => true,
                    'lean' => true,
                ]);
            }

            $leads = $query->paginate($perPage);

            return ApiResponse::success([
                'data' => LeadResource::collection($leads->items()),
                'pagination' => [
                    'current_page' => $leads->currentPage(),
                    'last_page' => $leads->lastPage(),
                    'per_page' => $leads->perPage(),
                    'total' => $leads->total(),
                ],
            ], 'Archived leads retrieved successfully');
        } catch (\Exception $e) {
            return ApiResponse::error('Failed to retrieve archived leads: ' . $e->getMessage());
        }
    }

    /**
     * Full details of a single archived (soft-deleted) lead. Admin/super_admin only;
     * a plain admin is further scoped to their own hierarchy.
     */
    public function showArchived($id): JsonResponse
    {
        try {
            $lead = $this->scopeArchivedToHierarchy(Lead::onlyTrashed(), auth()->user())->find($id);

            if (! $lead) {
                return ApiResponse::error('Archived lead not found', 404);
            }

            return ApiResponse::success(
                new LeadResource($lead->load([
                    'stage',
                    'addedBy.roles:id,name,status,avatar,parent_id',
                    'addedBy.parent:id,name,display_name,avatar',
                    'addedBy.employeeProfile.companyBranch:id,name',
                    'addedBy.employeeProfile.designation:id,name',
                    'responsiblePerson.roles:id,name',
                    'responsiblePerson.parent.parent.parent.parent:id,name,display_name,avatar,parent_id',
                    'responsiblePerson.employeeProfile.companyBranch:id,name',
                    'responsiblePerson.employeeProfile.designation:id,name',
                    'participants',
                    'observers.user:id,name,display_name,avatar,email',
                    'integration:id,project_id',
                    'propertyType:id,name',
                    'area' => fn ($q) => $q->with(['parent.parent.parent.parent']),
                    'createdHistory',
                ])),
                'Archived lead retrieved successfully'
            );
        } catch (\Exception $e) {
            return ApiResponse::error('Failed to retrieve archived lead: ' . $e->getMessage());
        }
    }

    /**
     * Permanently delete an archived lead — irreversible, bypasses SoftDeletes.
     * Admin/super_admin only (also gated by the role middleware on the route);
     * a plain admin is further scoped to their own hierarchy.
     */
    public function forceDeleteArchived($id): JsonResponse
    {
        try {
            $lead = $this->scopeArchivedToHierarchy(Lead::onlyTrashed(), auth()->user())->find($id);

            if (! $lead) {
                return ApiResponse::error('Archived lead not found', 404);
            }

            $lead->forceDelete();

            return ApiResponse::success(null, 'Lead permanently deleted');
        } catch (\Exception $e) {
            return ApiResponse::error('Failed to permanently delete lead: ' . $e->getMessage());
        }
    }

    /**
     * Lead Pool "Assign To…" picker: super_admin and users 30 / 33 → every agent, other
     * admins → their own team; each agent with their Lead Pool limits status.
     *
     *   GET /api/lead-pool/assignable-agents?search=
     */
    public function leadPoolAssignableAgents(Request $request): JsonResponse
    {
        $user = auth()->user();
        $service = app(LeadPoolAssignmentService::class);
        if (! $service->canAssignToOthers($user)) {
            return ApiResponse::error('You do not have permission to assign Lead Pool leads to others', 403);
        }

        return ApiResponse::success(
            $service->assignableAgents($user, trim((string) $request->query('search', '')) ?: null),
            'Assignable agents'
        );
    }

    /**
     * Change lead stage
     */

public function changeStage(Request $request, Lead $lead): JsonResponse
{
    try {
        $user = auth()->user();
        
        if (!$user->canViewLead($lead)) {
            return ApiResponse::error('You are not authorized to change stage of this lead', 403);
        }

        // Validation rules using existing columns
        $request->validate([
            'stage_id' => 'required|exists:stages,id',
            // Saved as a lead comment (TEXT column), so a long reason is fine.
            'reason' => 'nullable|string|max:5000',

            // Stage 3: Follow Up
            'salutation' => 'nullable|string|max:50',
            
            // Stage 4: Qualified - استخدام status_lead
            'area_id' => 'nullable|exists:areas,id',
            'property_type_id' => 'nullable|exists:property_types,id',
            'budget' => 'nullable|numeric|min:0|max:999999999.99',
            'budget_from' => 'nullable|numeric|min:0|max:999999999.99',
            'budget_to' => 'nullable|numeric|min:0|max:999999999.99',
            'lead_source' => 'nullable|string|max:100',
            'purpose_buying' => 'nullable|string|max:100',
            'bedrooms' => 'nullable',
            'status_lead' => 'nullable|string|max:50', // استخدام العمود الموجود
            'property_status'=>'nullable',
            'lead_type'=>'nullable',
            'deal_name'=>'nullable',
            
            // Stage 5: Future - عمود جديد
            'available_date' => 'nullable|date',
            
            // Stage 7: Shared - عمود جديد
            'branch' => 'nullable|string|max:100|in:Abu Dhabi,Dubai,Sharjah',
            
            // Stage 8: Lost - استخدام why_lost_lead
            // already_bought is the current option; the other two are kept for older leads.
            'why_lost_lead' => 'nullable|string|max:255|in:already_bought,lost_by_other_company,lost_by_our_company',
            
            // Stage 9: Lead Pool - استخدام status_lead
            'status_lead_pool' => 'nullable|string|max:100|in:no_answer,canceled,wrong_person,contacted',
            'interaction_result' => 'nullable|string|max:20|in:answered,no_answer',

            // Call-result activity (Contacted / Follow Up) — created in this request
            'activity_title' => 'nullable|string|max:500',
            'activity_reminder_date' => 'nullable|date',
            'activity_reminders' => 'nullable|array',
            'activity_reminders.*' => 'integer',
            
            // Stage 10: Unqualified - استخدام status_lead
            'unqualified_status' => 'nullable',
            
            'responsible_person_id' => 'nullable|exists:users,id',
        ]);

        $oldStage = $lead->stage;
        $newStage = Stage::find($request->stage_id);

        // Converted is reached only by creating a deal (LeadConversionController::convert
        // moves the lead there in the same transaction). Here we save the fields the
        // conversion asked for but keep the current stage, so a deal that then fails to
        // be created never leaves the lead "Converted" with no deal.
        if (in_array((int) $newStage->id, Lead::convertedStageIds(), true)
            && ! $lead->isConverted()
            && ! $lead->isInConvertedStage()) {
            $newStage = $oldStage;
        }
        $stageChanged = (int) $newStage->id !== (int) $oldStage->id;

        // Only the lead's own responsible person may put it into the Lead Pool, plus
        // super_admin/admin/branch_admin for leads in their scope (canViewLead above).
        // Managers/team leads who can merely view the lead cannot release it.
        if ($this->isLeadPoolStage($newStage)
            && ! $this->isLeadPoolStage($oldStage)
            && ! $user->hasAnyRole(['super_admin', 'admin', 'branch_admin'])
            && (int) $lead->responsible_person_id !== (int) $user->id) {
            return ApiResponse::error('Only the responsible person can move this lead to Lead Pool', 403);
        }

        $old = $lead->getAttributes();

        // Check revert condition for stage 3
        // if ($newStage->order == 3 && $lead->stage->order == 2) {
        //     if ($lead->shouldRevertToStageOne()) {
        //         $lead->revertToStageOne();
                
        //         return ApiResponse::error(
        //             'Cannot move to stage 3. Lead has been reverted to stage 1 due to inactivity.',
        //             422
        //         );
        //     }
        // }
        
        $changes = [];
        $fields = [];
        
        if (!empty($request->responsible_person_id) && $request->responsible_person_id != $lead->responsible_person_id) {
            $oldPerson = User::find($lead->responsible_person_id);
            $newPerson = User::find($request->responsible_person_id);
            
            $changes = [
                'old_person_id' => $oldPerson?->id,
                'old_person' => $oldPerson?->name,
                'new_person' => $newPerson?->name,
                'action' => 'assigned'
            ];
       
            
        }

        // Lead Pool → assign to me / assign to an agent: hide prior comments/activities/history
        // from sales (soft delete). Admin and super_admin still see them via withTrashed on
        // Lead relations and history().
        $assigningFromLeadPool = $this->isLeadPoolStage($oldStage)
            && ! $this->isLeadPoolStage($newStage)
            && $request->filled('responsible_person_id');
        $poolAssigneeId = (int) $request->input('responsible_person_id');
        $leadPoolBatchId = $request->input('lead_pool_batch_id');

        $assigningSelfFromLeadPool = $assigningFromLeadPool && $poolAssigneeId === (int) $user->id;

        if ($assigningFromLeadPool) {
            $poolService = app(LeadPoolAssignmentService::class);

            if ($assigningSelfFromLeadPool) {
                // Assign to me: per-user limits (round / cooldown / daily).
                try {
                    $poolService->validateBatch(
                        $user->id,
                        1,
                        $leadPoolBatchId
                    );
                } catch (\RuntimeException $e) {
                    return ApiResponse::error(
                        $e->getMessage(),
                        422
                    );
                }
            } else {
                // Assign to someone else: super_admin or the assign-lead-pool-to-others
                // permission, no limits, and only to an agent they may pick (super_admin &
                // users 30 / 33 → anyone, others → own team).
                if (! $poolService->canAssignToOthers($user)) {
                    return ApiResponse::error('You do not have permission to assign Lead Pool leads to someone else', 403);
                }
                if (! $poolService->canAssignTo($user, $poolAssigneeId)) {
                    return ApiResponse::error('You can only assign Lead Pool leads to agents in your team', 403);
                }
            }
        }
            $assigningNewPerson = !empty($request->responsible_person_id)
                && (int) $request->responsible_person_id !== (int) $lead->responsible_person_id;
        if ($assigningFromLeadPool) {
            $this->softDeleteLeadPriorEngagement($lead->id);
        }
        if($newStage->order == 2 && !is_null($lead->revert)){
            $lead->update([
                'revert' => null,
            ]); 
            
            $responsiblePerson = User::find($lead->responsible_person_id);
            $revertChanges = [
                'old_person_id' => $responsiblePerson?->id,
                'old_person' => $responsiblePerson?->name,
                'new_person' => $responsiblePerson?->name,
                'action' => 'revert'
            ];
            $this->broadcastLeadUpdated($lead, 'assigned', $revertChanges);
            
            LeadHistoryHelper::log(
                $lead->id,
                [
                    'action' => 'revert',
                    'old_person_id' => $responsiblePerson?->id,
                    'old_person' => $responsiblePerson?->name,
                    'new_person' => $responsiblePerson?->name,
                    'from_lead_pool' => $assigningFromLeadPool,
                ], 
            );
        }
        // تجهيز بيانات التحديث
        $updateData = $stageChanged
            ? [
                'stage_id' => $newStage->id,
                'last_stage_change_at' => now(),
                'notified_revert' => false,
            ]
            : [];

        // إضافة جميع الحقول حسب المرحلة
        $additionalFields = [
            // الحقول الموجودة
            'area_id', 'property_type_id', 'budget', 'budget_from', 'budget_to', 'lead_source', 'deal_name',
            'purpose_buying', 'bedrooms', 'responsible_person_id','property_status','lead_type',
            'salutation',
            'status_lead',      // يستخدم للمراحل 4, 9, 10
           'status_lead_pool',     // ✅ أضيفي ده
            'unqualified_status',
            'interaction_result',
            'why_lost_lead',    // يستخدم للمرحلة 8
            'available_date',   // للمرحلة 5
            'branch'            // للمرحلة 7
        ];
        
        foreach ($additionalFields as $field) {
                if ($request->has($field) && $request->$field !== null) {

                    $targetStageOrder = $newStage->order;

                    if ($field === 'status_lead' && $targetStageOrder == 4) {
                        $updateData['status_lead'] = $request->status_lead;

                    } elseif ($field === 'status_lead_pool' && $targetStageOrder == 9) {
                        $updateData['status_lead'] = $request->status_lead_pool;

                    } elseif ($field === 'unqualified_status' && $targetStageOrder == 10) {
                        $updateData['status_lead'] = $request->unqualified_status;

                    } elseif ($field === 'why_lost_lead') {
                        $updateData['why_lost_lead'] = $request->why_lost_lead;

                    } else {
                        $updateData[$field] = $request->$field;
                    }
                }
            }

        if ($request->has('budget_from') || $request->has('budget_to')) {
            $bt = $request->has('budget_to') ? $request->input('budget_to') : $lead->budget_to;
            $bf = $request->has('budget_from') ? $request->input('budget_from') : $lead->budget_from;
            $updateData['budget_from'] = $bf;
            $updateData['budget_to'] = $bt;
            $updateData['budget'] = ($bt !== null && $bt !== '') ? $bt : (($bf !== null && $bf !== '') ? $bf : null);
        }
        if ($newStage->order == 4) {
            if ($lead->interaction_result === 'no_answer' || !$lead->interaction_result) {
                $updateData['interaction_result'] = 'answered';
            }
        }
        if ($assigningNewPerson) {
            $updateData['status_lead'] = null;
            $updateData['interaction_result'] = null;
        }

        // dd($updateData);
        // تحديث الـ Lead
        $lead->update($updateData);

        // Call-result "No Answer": create reminder activity in the same request
        // so the frontend does not need a second round-trip before change-stage.
        if ($request->input('interaction_result') === 'no_answer' && $request->filled('activity_title')) {
            $activity = LeadActivity::create([
                'lead_id' => $lead->id,
                'user_id' => auth()->id(),
                'title' => $request->activity_title,
                'reminder_date' => $request->activity_reminder_date ?: now(),
                'reminders' => $request->activity_reminders ?: [],
                'is_completed' => false,
            ]);
            $activity->calculateNextReminder();
            $activity->save();

            LeadHistoryHelper::log(
                $lead->id,
                [
                    'action' => 'activity_created',
                    'id' => $activity->id,
                    'title' => $activity->title,
                    'from_lead_pool' => $assigningFromLeadPool,
                ]
            , );
        } elseif ($request->reason) {
            // Answered / normal stage reason comment (including Contacted order 3)
            LeadComment::create([
                'lead_id' => $lead->id,
                'comment' => $request->reason,
                'user_id' => auth()->id(),
            ]);
        }

        // =================== تسجيل الهيستوري ===================
        $new = $lead->getAttributes();
        $ignoreKeys = [
            'stage_id', 'last_stage_change_at', 'responsible_person_id', 
            'updated_at', 'created_at', 'revert', 'score', 'priority', 
            'intent', 'next_action', 'last_scored_at', 'score_breakdown',
            'converted_to_deal_id', 'converted_at'
        ];

        // تجميع الحقول المتغيرة
        foreach ($new as $key => $value) {
            if (in_array($key, $ignoreKeys)) continue; 
        
            if (!array_key_exists($key, $old)) continue;
        
            if ($old[$key] != $value) {
                $fields[$key] = [
                    'old' => $old[$key],
                    'new' => $value
                ];
            }
        }

        // تسجيل تغيير المسؤول
        if (isset($updateData['responsible_person_id']) && $updateData['responsible_person_id'] != $old['responsible_person_id']) {
            $fields['responsible_person_id'] = [
                'old' => $old['responsible_person_id'],
                'new' => $updateData['responsible_person_id']
            ];
            
            $oldPerson = User::find($old['responsible_person_id']);
            $newPerson = User::find($updateData['responsible_person_id']);
            
            LeadHistoryHelper::log(
                $lead->id,
                [
                    'action' => 'assigned',
                    'old_person_id' => $oldPerson?->id,
                    'old_person' => $oldPerson?->name,
                    'new_person' => $newPerson?->name,
                    'from_lead_pool' => $assigningFromLeadPool,
                ], 
            );
        }

        // تسجيل تغيير المرحلة
        if ($stageChanged) {
            LeadHistoryHelper::log(
                $lead->id,
                [
                    'action' => 'stage_changed',
                    'old_stage' => $oldStage->name,
                    'new_stage' => $newStage->name,
                    'old_stage_id' => $oldStage->id,
                    'new_stage_id' => $newStage->id,
                    'from_lead_pool' => $assigningFromLeadPool,
                ] + ($this->isLeadPoolStage($newStage) && ! $this->isLeadPoolStage($oldStage)
                    // Who owned it when it entered the pool — they must not see it in the pool.
                    ? ['old_person_id' => $old['responsible_person_id'] ?? null]
                    : [])
            );
        }

        // تسجيل تغييرات الحقول الأخرى (history only — one broadcast below)
        if (!empty($fields)) {
            LeadHistoryHelper::log(
                $lead->id,
                [
                    'action' => 'updated',
                    'fields' => $fields,
                    'from_lead_pool' => $assigningFromLeadPool,
                ]
            );
        }

        // =================== Broadcast (single event) ===================
        $broadcastChanges = [
            'old_stage' => $oldStage->name,
            'new_stage' => $newStage->name,
            'old_stage_id' => $oldStage->id,
            'new_stage_id' => $newStage->id
        ];

        if (!empty($fields)) {
            $broadcastChanges['updated_fields'] = $fields;
        }

        if (!empty($changes) && isset($changes['action']) && $changes['action'] === 'assigned') {
            $this->broadcastLeadUpdated($lead, 'assigned', array_merge($changes, $broadcastChanges));
        } else {
            $this->broadcastLeadUpdated($lead, $stageChanged ? 'stage_changed' : 'updated', $broadcastChanges);
        }
        // Only Assign To Me counts toward the Lead Pool limits; an admin's assignment doesn't
        // use up the agent's own quota.
        if ($assigningSelfFromLeadPool) {
            app(LeadPoolAssignmentService::class)->createAssignment(
                $user->id,
                $lead->id,
                $leadPoolBatchId
            );
        }

        $autoMergeMeta = null;
        if ($stageChanged && ! \App\Services\EligibleStagesAutoMergeService::isRunning()) {
            $summary = app(\App\Services\EligibleStagesAutoMergeService::class)
                ->afterStageChanged($lead->fresh(), (int) $newStage->id);
            $autoMergeMeta = $this->autoMergeResponseMeta(
                $summary['merged_ids'] ?? [],
                $summary['primary_id'] ?? null,
                $summary['primary_stage_id'] ?? null
            );

            $raw = Lead::withoutGlobalScope('notMerged')->find($lead->id);
            if ($raw && $raw->merged_into_lead_id) {
                $absorbedIds = array_values(array_unique(array_merge(
                    $summary['merged_ids'] ?? [],
                    [(int) $raw->id]
                )));
                $primaryId = (int) $raw->merged_into_lead_id;
                $primaryStageId = (int) (Lead::query()->where('id', $primaryId)->value('stage_id')
                    ?? ($summary['primary_stage_id'] ?? config('lead_merge.lead_pool_stage_id')));

                return ApiResponse::success(
                    null,
                    'Lead soft-merged into primary duplicate',
                    200,
                    $this->autoMergeResponseMeta($absorbedIds, $primaryId, $primaryStageId, true)
                );
            }

            $lead = $lead->fresh() ?? $lead;
            if ($autoMergeMeta && ($summary['primary_id'] ?? null) === (int) $lead->id
                && ($summary['primary_stage_id'] ?? null)) {
                $lead->stage_id = (int) $summary['primary_stage_id'];
            }
        }

        // Lightweight kanban card payload (avoids LeadResource history/duplicate queries)
        $lead->loadMissing([
            'stage:id,name,order,color',
            'responsiblePerson:id,name,display_name,email,avatar,status',
            'addedBy:id,name,display_name,email,avatar,status',
            'propertyType:id,name',
            'area:id,name',
        ]);
        
        return ApiResponse::success(
            new KanbanLeadCardResource($lead),
            'Lead stage and data updated successfully',
            200,
            $autoMergeMeta
        );

    } catch (\Illuminate\Validation\ValidationException $e) {
        return ApiResponse::error($e->validator->errors()->first(), 422);
    } catch (\Exception $e) {
        \Log::error('Error in changeStage: ' . $e->getMessage());
        return ApiResponse::error('Failed to change lead stage: ' . $e->getMessage());
    }
}

    /**
     * Check and revert leads that need to be reverted
     */
    private function checkAndRevertLeads(): void
    {
        $leadsToRevert = Lead::needsRevert()->get();

        foreach ($leadsToRevert as $lead) {
            $lead->revertToStageOne();
        }
    }

    /**
     * Manual revert check endpoint
     */
    public function checkRevert(): JsonResponse
    {
        try {
            $revertedCount = 0;
            $leadsToRevert = Lead::needsRevert()->get();

            foreach ($leadsToRevert as $lead) {
                $lead->revertToStageOne();
                $revertedCount++;
            }

            return ApiResponse::success(
                ['reverted_leads_count' => $revertedCount],
                "Successfully reverted {$revertedCount} leads to stage 1"
            );
        } catch (\Exception $e) {
            return ApiResponse::error('Failed to check and revert leads: ' . $e->getMessage());
        }
    }
    public function storeIntegration(LeadIntegrationRequest $request): JsonResponse
{

    try {
        $leadData = $request->validated();



        $leadData['last_stage_change_at'] = now();
        $leadData['lead_number'] = null;

        // responsible person
        $leadData['responsible_person_id'] = (int)$leadData['responsible_person_id'] 
            ?? config('leads.default_manager');

        // default stage
        $firstStage = Stage::where('stage_type','lead')->orderBy('order','asc')->first();
        $leadData['stage_id'] = $leadData['stage_id'] 
            ?? ($firstStage ? $firstStage->id : null);

        $lead = Lead::create($leadData);

       
 LeadHistoryHelper::log(
                $lead->id,
                ['action' => 'created','name'=>$lead->lead_name,'lead_branch_source'=>$lead->responsiblePerson?->admin_parent?->name]
            );
        $autoMergedIds = app(\App\Services\EligibleStagesAutoMergeService::class)->afterLeadCreated($lead->fresh());
        $this->broadcastLeadUpdated(
            $lead,
            'created',
            $this->autoMergeResponseMeta($autoMergedIds, (int) $lead->id, (int) $lead->stage_id)
        );

        return ApiResponse::success('success', 'Success', 200, $this->autoMergeResponseMeta(
            $autoMergedIds,
            (int) $lead->id,
            (int) $lead->stage_id
        ));

    } catch (\Throwable $e) {
    return response()->json([
        'success' => false,
        'error' => [
            'message' => $e->getMessage(),
            'file'    => $e->getFile(),
            'line'    => $e->getLine(),
            'code'    => $e->getCode(),
            'trace'   => collect($e->getTrace())->take(10), 
        ]
    ], 500);
}}
  public function getDuplicate($lead_id): JsonResponse
{
    try {
        $lead = Lead::with(['responsiblePerson', 'addedBy', 'stage:id,name,order,color'])->find($lead_id);

        if (! $lead) {
            return ApiResponse::error('Lead not found', 404);
        }

        $viewer = auth()->user();
        if (! $viewer->canViewLead($lead)) {
            return ApiResponse::error('You are not authorized to view this lead', 403);
        }

        $duplicates = $lead->duplicate_leads;
        $duplicates->loadMissing(['stage:id,name', 'responsiblePerson', 'addedBy']);
        $byId = $duplicates->keyBy('id');

        $reasons = [];
        $classified = app(\App\Services\LeadMergeService::class)->classify($lead, $duplicates);
        foreach ($classified['ineligible'] as $row) {
            $reasons[$row['lead']->id] = $row['reason'];
        }
        $eligibleIds = $classified['eligible']->pluck('id')->flip();

        $allowed = [(int) config('lead_merge.unqualified_stage_id'), (int) config('lead_merge.lost_stage_id')];
        $pool    = (int) config('lead_merge.lead_pool_stage_id');
        $group = $duplicates->concat([$lead])
                  ->filter(fn ($l) => $l->id === $lead->id || $lead->sameBranchAs($l));

        $groupCanMerge = $group->count() >= 2
            && $group->contains(fn ($l) =>
                in_array((int) $l->stage_id, $allowed, true)
                && (int) $l->stage_id !== $pool
                && ! $l->converted_to_deal_id
            );

        $items = collect(DuplicateLeadResource::collection($duplicates)->resolve())
            ->map(function ($item) use ($lead, $byId, $viewer, $reasons, $eligibleIds, $groupCanMerge) {
                $dup     = $byId->get($item['id']);
                $canView = (bool) ($dup && $viewer->canViewLead($dup));

                $item['match_by'] = $dup ? $lead->matchReasonsWith($dup) : [];

                $item['can_view']  = $canView;
                $item['can_merge'] = $canView && $eligibleIds->has($item['id']);
                $item['merge_blocked_reason'] = $item['can_merge']
                    ? null
                    : ($reasons[$item['id']] ?? ($canView ? null : 'Lead belongs to a different branch.'));
                $item['stage_id']        = $dup?->stage_id;
                $item['stage_name']      = $dup?->stage?->name;
                $item['group_can_merge'] = $groupCanMerge;

                if (! $canView) {
                    $item['branch_name']  = $dup?->responsiblePerson?->admin_parent?->name;
                    $item['work_phone']   = null;
                    $item['work_phone_2'] = null;
                }

                return $item;
            })
            ->values();

        return ApiResponse::success($items, 'Duplicated Leads retrieved successfully');
    } catch (\Throwable $e) {
        \Illuminate\Support\Facades\Log::error('getDuplicate failed', [
            'lead_id' => $lead_id,
            'user_id' => auth()->id(),
            'message' => $e->getMessage(),
            'file'    => $e->getFile() . ':' . $e->getLine(),
            'trace'   => $e->getTraceAsString(),
        ]);
        return ApiResponse::error('Failed to retrieve leads: ' . $e->getMessage());
    }
}
        // ======================history =======================
        public function history(Request $request, $leadId)
    {
        // Merged leads keep their history (incl. "merged_into"), so look them up too.
        $lead = Lead::withoutGlobalScope('notMerged')->find($leadId);
        abort_unless($lead, 404);
        $query = LeadHistory::where('lead_id', $leadId)->whereNull('deal_id')
            ->with(['user:id,name,avatar', 'user.employeeProfile.designation']);
                $user = auth()->user();
                // branch_admin sits as a PEER inside the office (no downward subordinates of
                // their own), so isManagedBy() below — which walks down from $user — never
                // recognizes a lead in their own branch. Give them the same admin-level
                // history access as 'admin', but only for leads actually within their branch.
                $isBranchAdminForLead = ($user->hasRole('branch_admin')
                    && $lead->responsible_person_id
                    && in_array($lead->responsible_person_id, $user->getBranchUserIds()))
                    // Shared Leads shared with their branch.
                    || $user->seesSharedLead($lead);
                $isAdmin = $user->hasAnyRole(['admin', 'super_admin']) || $isBranchAdminForLead;
                $isResponsible = (int) $lead->responsible_person_id === (int) $user->id;
                $isManager = $lead->isManagedBy($user);
                // show-branch-leads: may open history of any lead in their branch (non-admin view).
                $isBranchViewer = $user->hasBranchLeadsPermission()
                    && $lead->responsible_person_id
                    && in_array($lead->responsible_person_id, $user->getBranchUserIds());

                if (! $isAdmin && ! $isResponsible && ! $isManager && ! $isBranchViewer) {
                    abort(403);
                }

                if (! $isAdmin) {
                    // أحداث Pool ← ليا مخفية عن غير الأدمن. لازم نستثني from_lead_pool=true بس —
                    // whereNull لوحدها كانت بتشيل أي حدث بقيمة from_lead_pool=false صراحة (مش
                    // بس اللي مالهوش المفتاح خالص)، فكانت بتشيل كل الـ history تقريبًا للسيلز.
                    $query->where(function ($q) {
                        $q->whereNull('changes->from_lead_pool')
                        ->orWhere('changes->from_lead_pool', false);
                    });
                }

                if (! $isAdmin && ! $isManager) {
                    // السيلز: Updated و Stage Changed بس (ده بيشيل View و Created أوتوماتيك)
                    $query->whereIn('changes->action', ['updated', 'stage_changed', 'merged', 'merged_into']);

                    // بعد آخر Assign بس — سواء كان ده أول تعيين للّيد (مثلاً من Lead Pool، حيث
                    // old_person_id بيبقى null) أو Reassign من سيلز لسيلز. في الحالتين السيلز
                    // ميشوفش تاريخ الليد قبل ما يتعين ليه.
                    $assignment = LeadHistory::where('lead_id', $lead->id)
                        ->where('changes->action', 'assigned')
                        ->latest('id')
                        ->first();

                    if ($assignment) {
                        $query->where('id', '>', $assignment->id);
                    }
                }
        // Lead Pool assign-to-me soft-deletes the prior history rows. Super_admin/admin (and
        // branch_admin for their own branch) should still see them; everyone else only gets
        // live history.
        if ($isAdmin) {
            $query->withTrashed();
        }
        
        // Search functionality - search in multiple fields
        if ($request->filled('search')) {
            $searchTerm = $request->search;
            $query->where(function($q) use ($searchTerm) {
                // Search in action field inside changes JSON
                $q->where('changes->action', 'LIKE', "%{$searchTerm}%")
                // Search in user name
                ->orWhereHas('user', function($userQuery) use ($searchTerm) {
                    $userQuery->where('name', 'LIKE', "%{$searchTerm}%");
                })
                // Search in old_stage
                ->orWhereRaw("JSON_EXTRACT(changes, '$.old_stage') LIKE ?", ["%{$searchTerm}%"])
                // Search in new_stage
                ->orWhereRaw("JSON_EXTRACT(changes, '$.new_stage') LIKE ?", ["%{$searchTerm}%"])
                // Search in old_person
                ->orWhereRaw("JSON_EXTRACT(changes, '$.old_person') LIKE ?", ["%{$searchTerm}%"])
                // Search in new_person
                ->orWhereRaw("JSON_EXTRACT(changes, '$.new_person') LIKE ?", ["%{$searchTerm}%"]);
            });
        }

        if ($request->filled('action')) {
            $query->where('changes->action', $request->action);
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('from_date')) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }

        // Get per_page from request or default to 10
        $perPage = $request->input('per_page', 10);
        
        $histories = $query->latest()->paginate($perPage);
        if (! $isAdmin && ! $isManager) {
            $histories->getCollection()->transform(function ($h) {
                $changes = $h->changes;
                if (is_array($changes) && isset($changes['fields']['responsible_person_id'])) {
                    unset($changes['fields']['responsible_person_id']);
                    $h->changes = $changes; // in-memory بس، مش بيتحفظ
                }
                return $h;
            });
        }

        // bitrix24_last_activity_by_id stores a user id, but /users (used by the frontend to
        // label ids) is scoped to "my subordinates" for non-super-admins — it can't resolve an
        // arbitrary other user who touched this lead. Resolve the name here instead, server-side,
        // where we're not limited by the viewer's own visibility scope.
        $activityByIds = [];
        foreach ($histories->getCollection() as $h) {
            $field = data_get($h->changes, 'fields.bitrix24_last_activity_by_id');
            if (is_array($field)) {
                if (! empty($field['old']) && is_numeric($field['old'])) {
                    $activityByIds[] = (int) $field['old'];
                }
                if (! empty($field['new']) && is_numeric($field['new'])) {
                    $activityByIds[] = (int) $field['new'];
                }
            }
        }
        if (! empty($activityByIds)) {
            $activityByNames = User::whereIn('id', array_unique($activityByIds))->pluck('name', 'id');
            $histories->getCollection()->transform(function ($h) use ($activityByNames) {
                $changes = $h->changes;
                if (is_array($changes) && isset($changes['fields']['bitrix24_last_activity_by_id'])) {
                    $field = $changes['fields']['bitrix24_last_activity_by_id'];
                    if (! empty($field['old']) && is_numeric($field['old'])) {
                        $field['old'] = $activityByNames[(int) $field['old']] ?? $field['old'];
                    }
                    if (! empty($field['new']) && is_numeric($field['new'])) {
                        $field['new'] = $activityByNames[(int) $field['new']] ?? $field['new'];
                    }
                    $changes['fields']['bitrix24_last_activity_by_id'] = $field;
                    $h->changes = $changes; // in-memory بس، مش بيتحفظ
                }
                return $h;
            });
        }

        $this->enrichMergeHistory($histories->getCollection());

        return ApiResponse::success([
            'items' => LeadHistoryResource::collection($histories),
            'pagination' => [
                'current_page' => $histories->currentPage(),
                'last_page'    => $histories->lastPage(),
                'per_page'     => $histories->perPage(),
                'total'        => $histories->total(),
                'next_page'    => $histories->nextPageUrl(),
                'prev_page'    => $histories->previousPageUrl(),
            ]
        ], 'Lead History retrieved successfully');
    }
          public function view_history($id): JsonResponse
    {
        try {
            $lead = Lead::find($id);
            if (! $lead) {
                return ApiResponse::error('Lead not found', 404);
            }

            if (! auth()->user()->canViewLead($lead)) {
                return ApiResponse::error('You are not authorized to view this lead', 403);
            }

            // Super admins open leads to check or support, not to work them — their
            // opens would only fill the lead's history (and the agent's view) with noise.
            if (auth()->user()->hasRole('super_admin')) {
                return ApiResponse::success(['id' => (int) $lead->id], 'View not recorded for super admin');
            }

            // One "view" per user per lead per minute — the same open can reach this
            // more than once (URL sync, page-mount checks, double clicks, two tabs).
            $recentlyViewed = LeadHistory::where('lead_id', $lead->id)
                ->where('user_id', auth()->id())
                ->where('changes->action', 'view')
                ->where('created_at', '>=', now()->subMinute())
                ->exists();

            if (! $recentlyViewed) {
                LeadHistoryHelper::log(
                    $lead->id,
                    ['action' => 'view']
                );
            }

            // Frontend ignores the body — avoid serializing a full LeadResource on every open.
            return ApiResponse::success(
                ['id' => (int) $lead->id],
                'Lead history saved successfully'
            );
        } catch (\Exception $e) {
            return ApiResponse::error('Failed to retrieve lead: ' . $e->getMessage());
        }
    }
    
    /**
     * Phone lookup for the Referral "Existing Client" picker.
     * Leads this user can already see in the CRM — not only leads they added —
     * matched with the same 05… / +971 rules as the lead list search.
     */
    public function searchReferralClients(Request $request): JsonResponse
    {
        $user = Auth::user();
        // ?q= is a name or a phone; ?phone= is kept for older callers.
        $typed = \App\Support\SearchText::digitsToAscii(trim((string) $request->query('q', $request->query('phone', ''))));
        $digits = \App\Support\SearchText::phoneDigits($typed);
        $isName = preg_match('/\p{L}/u', $typed) === 1;

        $query = Lead::query()->select([
            'id',
            'lead_name',
            'first_name',
            'last_name',
            'work_phone',
            'work_phone_2',
            'whatsapp_number',
        ]);

        if ($isName) {
            // Name: any part of the lead name or first + last name.
            $name = trim(preg_replace('/\s+/u', ' ', $typed));
            if (mb_strlen($name) < 2) {
                return ApiResponse::success([], 'Type at least 2 letters');
            }
            $like = '%'.addcslashes($name, '%_\\').'%';
            $query->where(function ($q) use ($like) {
                $q->where('lead_name', 'like', $like)
                    ->orWhereRaw("CONCAT_WS(' ', first_name, last_name) LIKE ?", [$like]);
            });
            $variants = [];
        } else {
            if (strlen($digits) < 3 || \App\Support\PhoneSearch::isBareUaeCode($typed)) {
                return ApiResponse::success([], 'Type at least 3 digits');
            }

            $variants = \App\Support\PhoneSearch::typedVariants($typed);
            // Start of the number in any 05… / +971 shape, or (4+ digits) any part of it,
            // e.g. the last digits of the client's number.
            $query->where(function ($q) use ($typed, $digits) {
                $q->where(function ($prefix) use ($typed) {
                    if (! \App\Support\PhoneSearch::applyReferralPhones($prefix, $typed)) {
                        $prefix->whereRaw('1 = 0');
                    }
                });
                if (strlen($digits) >= 4) {
                    $part = '%'.ltrim($digits, '0').'%';
                    $phone2 = \App\Support\PhoneSearch::digitsExpr('leads.work_phone_2');
                    $whatsapp = \App\Support\PhoneSearch::digitsExpr('leads.whatsapp_number');
                    $q->orWhere('work_phone_digits', 'like', $part)
                        ->orWhereRaw($phone2.' LIKE ?', [$part])
                        ->orWhereRaw($whatsapp.' LIKE ?', [$part]);
                }
            });
        }

        $except = (int) $request->query('except', 0);
        if ($except > 0) {
            $query->where('id', '!=', $except);
        }

        $this->applyViewerLeadScope($query, $user);

        $part = ! $isName && strlen($digits) >= 4 ? ltrim($digits, '0') : '';
        $clients = $query->orderByDesc('updated_at')->limit(8)->get()->map(function (Lead $lead) use ($variants, $part) {
            $name = $lead->lead_name ?: trim(($lead->first_name ?? '').' '.($lead->last_name ?? ''));

            return [
                'id' => $lead->id,
                'name' => $name !== '' ? $name : 'Unnamed client',
                'phone' => $this->matchedLeadPhone($lead, $variants, $part),
                'work_phone' => $lead->work_phone,
                'work_phone_2' => $lead->work_phone_2,
            ];
        });

        return ApiResponse::success($clients, 'Referral clients retrieved successfully');
    }

    /**
     * Same visibility as the lead list: a client you can open in the CRM
     * can be picked as the referrer.
     */
    private function applyViewerLeadScope($query, User $user): void
    {
        if ($user->hasRole('super_admin') || (int) $user->id === 30 || (int) $user->id === 33) {
            \App\Support\Brand\BrandCrmScope::constrainLeads($query);

            return;
        }

        if ($user->isAccountant()) {
            $user->applyLeadResponsibleScope($query, $user->getBranchUserIds());
        } elseif ($user->hasAnyRole(['manager', 'team_lead', 'admin', 'branch_admin']) || $user->seesBranchLeads()) {
            $user->applyLeadResponsibleScope($query, array_merge($user->leadScopeUserIds(), [$user->id]));
        } else {
            $query->where('responsible_person_id', $user->id);
        }

        \App\Support\Brand\BrandCrmScope::constrainLeads($query);
    }

    /** Phone shown for a referrer: the number that matched, else the first one on the lead. */
    private function matchedLeadPhone(Lead $lead, array $variants, string $part = ''): ?string
    {
        foreach (['work_phone', 'work_phone_2', 'whatsapp_number'] as $field) {
            $stored = Lead::phoneDigits($lead->{$field});
            if ($stored === '') {
                continue;
            }
            foreach ($variants as $variant) {
                if (str_starts_with($stored, $variant)) {
                    return $lead->{$field};
                }
            }
        }
        if ($part !== '') {
            foreach (['work_phone', 'work_phone_2', 'whatsapp_number'] as $field) {
                if (str_contains(Lead::phoneDigits($lead->{$field}), $part)) {
                    return $lead->{$field};
                }
            }
        }

        return $this->leadContactPhone($lead);
    }

    private function leadContactPhone(Lead $lead): ?string
    {
        foreach (['work_phone', 'work_phone_2', 'whatsapp_number'] as $field) {
            $value = trim((string) $lead->{$field});
            if ($value !== '') {
                return $value;
            }
        }

        return null;
    }

      public function getMyClients(Request $request)
    {
        try {
            $user = Auth::user();
            
            // جلب جميع الـ Leads التي أضافها المستخدم أو المسؤول عنها
            $clients = Lead::where('added_by', $user->id)
                ->orWhere('responsible_person_id', $user->id)
                ->select(
                    'id',
                    'lead_name as name',
                    'first_name',
                    'last_name',
                    'email',
                    'work_phone as phone',
                    'work_phone_2',
                    'secondary_email',
                    'salutation',
                    'area_id',
                    'property_type_id',
                    'lead_source',
                    'stage_id',
                    'created_at'
                )
                ->orderBy('created_at', 'desc')
                ->get()
                ->map(function ($lead) {
                    // تنسيق الاسم الكامل
                    if (!$lead->name && $lead->first_name) {
                        $lead->name = trim($lead->first_name . ' ' . ($lead->last_name ?? ''));
                    }
                    if (!$lead->name && $lead->lead_name) {
                        $lead->name = $lead->lead_name;
                    }
                    return $lead;
                });
            
            return ApiResponse::success($clients, 'Clients retrieved successfully');
            
        } catch (\Exception $e) {
            return ApiResponse::error('Failed to retrieve clients: ' . $e->getMessage(), 500);
        }
    }
    
    /**
     * جلب قائمة العملاء مع إمكانية البحث والتصفية
     */
    /**
     * Expand "website" / "portal" parent source picks into all their known partial values
     * (mirrors StageController::applyLeadSourceFilter so lead-pool search behaves identically).
     */
    /** Source filter (one or several values) — shared rule, see App\Support\LeadSourceFilter. */
    private function applyLeadSourceFilter($query, Request $request): void
    {
        if (! $request->filled('source')) {
            return;
        }

        \App\Support\LeadSourceFilter::apply($query, $request->source);
    }

    /**
     * Budget filter with range-overlap support (mirrors StageController).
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

    public function getClientsList(Request $request)
    {
        try {
            $user = Auth::user();
            
            $query = Lead::where(function ($q) use ($user) {
                $q->where('added_by', $user->id)
                  ->orWhere('responsible_person_id', $user->id);
            });
            
            // Shared LeadTextSearch (phone digits, email, FULLTEXT/LIKE identity).
            if ($request->filled('search') && LeadTextSearch::isActionable((string) $request->search)) {
                LeadTextSearch::apply($query, (string) $request->search, [
                    'comments' => false,
                    'relations' => false,
                    'admin' => true,
                    'lean' => true,
                ]);
            }
            
            // تصفية حسب المرحلة
            if ($request->has('stage_id') && $request->stage_id) {
                $query->where('stage_id', $request->stage_id);
            }
            
            $clients = $query->select(
                'id',
                'lead_name as name',
                'first_name',
                'last_name',
                'email',
                'work_phone as phone',
                'work_phone_2',
                'secondary_email',
                'salutation',
                'area_id',
                'property_type_id',
                'lead_source',
                'stage_id',
                'created_at'
            )
            ->orderBy('created_at', 'desc')
            ->paginate($request->get('per_page', 20));
            
            // تنسيق الاسم لكل عميل
            $clients->getCollection()->transform(function ($lead) {
                if (!$lead->name && $lead->first_name) {
                    $lead->name = trim($lead->first_name . ' ' . ($lead->last_name ?? ''));
                }
                if (!$lead->name && $lead->lead_name) {
                    $lead->name = $lead->lead_name;
                }
                return $lead;
            });
            
            return ApiResponse::success($clients, 'Clients retrieved successfully');
            
        } catch (\Exception $e) {
            return ApiResponse::error('Failed to retrieve clients: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Whether a stage is the Lead Pool column (name or kanban order 9).
     */
    private function excludeLeadsUserSentToPool($query, int $userId, int $poolStageId): void
    {
        // The lead's entry into the pool: an automatic revert to the pool stage, or a
        // manual stage change into it.
        $poolEntry = function ($q) use ($poolStageId) {
            $q->where(function ($r) use ($poolStageId) {
                $r->where('changes->action', 'revert')->where('changes->target_stage_id', $poolStageId);
            })->orWhere(function ($s) use ($poolStageId) {
                $s->where('changes->action', 'stage_changed')->where('changes->new_stage_id', $poolStageId);
            });
        };

        // Resolved up front as an id list. The old correlated NOT EXISTS re-grouped the whole
        // lead_histories table per pool row, which is what made the pool slow for every
        // non-super-admin.
        // 1. Pool entries made by / released from this user, for leads still in the pool.
        $candidates = DB::table('lead_histories as ph')
            ->join('leads', 'leads.id', '=', 'ph.lead_id')
            ->where('leads.stage_id', $poolStageId)
            ->where(fn ($q) => $poolEntry($q))
            ->where(function ($q) use ($userId) {
                // Owner at that moment (recorded on reverts, and on manual moves from now on)…
                $q->where('ph.changes->old_person_id', $userId)
                    // …or, for older manual moves without it, whoever moved it.
                    ->orWhere(function ($w) use ($userId) {
                        $w->whereNull('ph.changes->old_person_id')
                            ->where('ph.changes->action', 'stage_changed')
                            ->where('ph.user_id', $userId);
                    });
            })
            ->get(['ph.id', 'ph.lead_id']);

        if ($candidates->isEmpty()) {
            return;
        }

        // 2. Only counts when that entry is the lead's latest entry into the pool.
        $candidateIds = array_flip($candidates->pluck('id')->map(fn ($id) => (int) $id)->all());
        $excludedLeadIds = DB::table('lead_histories')
            ->selectRaw('lead_id, MAX(id) as id')
            ->whereIn('lead_id', $candidates->pluck('lead_id')->unique()->values()->all())
            ->where(fn ($q) => $poolEntry($q))
            ->groupBy('lead_id')
            ->get()
            ->filter(fn ($row) => isset($candidateIds[(int) $row->id]))
            ->pluck('lead_id')
            ->all();

        if ($excludedLeadIds !== []) {
            $query->whereNotIn('leads.id', $excludedLeadIds);
        }
    }

    private function isLeadPoolStage(?Stage $stage): bool
    {
        if (! $stage) {
            return false;
        }

        $name = strtolower(trim((string) $stage->name));

        return $name === 'lead pool'
            || $name === 'leadpool'
            || (int) $stage->order === 9;
    }

    /**
     * Soft-delete prior engagement when a lead is claimed from Lead Pool.
     * Visible only to admin / super_admin (see Lead::{comments,activities,histories} and history()).
     */
    private function softDeleteLeadPriorEngagement(int $leadId): void
    {
        LeadComment::where('lead_id', $leadId)->delete();
        LeadActivity::where('lead_id', $leadId)->delete();
        LeadHistory::where('lead_id', $leadId)->whereNull('deal_id')->delete();
    }

    private function broadcastLeadUpdated(Lead $lead, string $actionType, ?array $changes = null): void
    {
        broadcast(new LeadUpdated($lead, $actionType, auth()->id(), $changes, 'crm'));
    }

    /**
     * Readable merge history (in memory only): lead names for "merged" / "merged_into" rows,
     * stage names for rows that only stored stage ids, and the user who ran a manual merge.
     */
    private function enrichMergeHistory($rows): void
    {
        $leadIds = [];
        $stageIds = [];
        $userIds = [];
        foreach ($rows as $h) {
            $c = is_array($h->changes) ? $h->changes : [];
            foreach ((array) ($c['merged_ids'] ?? []) as $id) {
                $leadIds[] = (int) $id;
            }
            if (! empty($c['primary_id'])) {
                $leadIds[] = (int) $c['primary_id'];
            }
            foreach (['old_stage', 'new_stage'] as $key) {
                if (empty($c[$key]) && ! empty($c[$key . '_id'])) {
                    $stageIds[] = (int) $c[$key . '_id'];
                }
            }
            if (! empty($c['merged_by'])) {
                $userIds[] = (int) $c['merged_by'];
            }
        }
        if ($leadIds === [] && $stageIds === [] && $userIds === []) {
            return;
        }

        $leads = $leadIds === [] ? collect() : Lead::withoutGlobalScope('notMerged')->withTrashed()
            ->whereIn('id', array_unique($leadIds))->get(['id', 'lead_name', 'lead_number'])->keyBy('id');
        $stages = $stageIds === [] ? collect() : Stage::whereIn('id', array_unique($stageIds))->pluck('name', 'id');
        $users = $userIds === [] ? collect() : User::whereIn('id', array_unique($userIds))->get()->keyBy('id');

        $leadRef = fn (int $id) => [
            'id' => $id,
            'lead_name' => $leads->get($id)?->lead_name,
            'lead_number' => $leads->get($id)?->lead_number,
        ];

        foreach ($rows as $h) {
            $c = is_array($h->changes) ? $h->changes : [];
            $action = $c['action'] ?? null;

            if ($action === 'merged') {
                $c['merged_leads'] = array_map($leadRef, array_map('intval', (array) ($c['merged_ids'] ?? [])));
            } elseif ($action === 'merged_into' && ! empty($c['primary_id'])) {
                $c['primary_lead'] = $leadRef((int) $c['primary_id']);
            }
            foreach (['old_stage', 'new_stage'] as $key) {
                if (empty($c[$key]) && ! empty($c[$key . '_id'])) {
                    $c[$key] = $stages[(int) $c[$key . '_id']] ?? null;
                }
            }
            if (! empty($c['merged_by']) && $users->has((int) $c['merged_by'])) {
                $c['merged_by_name'] = User::resolveDisplayName($users->get((int) $c['merged_by']));
            }

            $h->changes = $c;
        }
    }

    /**
     * Meta for Kanban clients: drop soft-merged cards without a full board refetch.
     *
     * @param  int[]  $mergedIds
     */
    private function autoMergeResponseMeta(
        array $mergedIds,
        ?int $primaryId = null,
        ?int $primaryStageId = null,
        bool $leadAbsorbed = false
    ): ?array {
        $mergedIds = array_values(array_unique(array_map('intval', $mergedIds)));
        if ($mergedIds === [] && ! $leadAbsorbed) {
            return null;
        }

        $meta = ['auto_merged_lead_ids' => $mergedIds];
        if ($primaryId) {
            $meta['auto_merge_primary_id'] = $primaryId;
        }
        if ($primaryStageId) {
            $meta['auto_merge_primary_stage_id'] = $primaryStageId;
        }
        if ($leadAbsorbed) {
            $meta['lead_absorbed'] = true;
        }

        return $meta;
    }

    /**
     * Rule B / Rule A after a real work_phone digit or email change (formatting/case-only = no-op).
     */
    private function autoMergeMetaAfterContactChange(Lead $lead, string $oldPhoneDigits, string $oldEmail): ?array
    {
        if (\App\Services\EligibleStagesAutoMergeService::isRunning()) {
            return null;
        }

        $fresh = $lead->fresh();
        if (! $fresh) {
            return null;
        }

        if ($oldPhoneDigits === Lead::phoneDigits($fresh->work_phone)
            && $oldEmail === Lead::normalizeEmail($fresh->email)) {
            return null;
        }

        $svc = app(\App\Services\EligibleStagesAutoMergeService::class);
        $newStageId = $svc->newLeadStageId();

        if ($newStageId && (int) $fresh->stage_id === $newStageId) {
            $mergedIds = $svc->absorbEligibleIntoNewLead($fresh);

            return $this->autoMergeResponseMeta($mergedIds, (int) $fresh->id, (int) $fresh->stage_id);
        }

        if (! in_array((int) $fresh->stage_id, $svc->eligibleStageIds(), true)) {
            return null;
        }

        $summary = $svc->afterStageChanged($fresh, (int) $fresh->stage_id);
        $meta = $this->autoMergeResponseMeta(
            $summary['merged_ids'] ?? [],
            $summary['primary_id'] ?? null,
            $summary['primary_stage_id'] ?? null
        );

        $raw = Lead::withoutGlobalScope('notMerged')->find($fresh->id);
        if ($raw && $raw->merged_into_lead_id) {
            $absorbedIds = array_values(array_unique(array_merge(
                $summary['merged_ids'] ?? [],
                [(int) $raw->id]
            )));
            $primaryId = (int) $raw->merged_into_lead_id;
            $primaryStageId = (int) (Lead::query()->where('id', $primaryId)->value('stage_id')
                ?? ($summary['primary_stage_id'] ?? config('lead_merge.lead_pool_stage_id')));

            return $this->autoMergeResponseMeta($absorbedIds, $primaryId, $primaryStageId, true);
        }

        return $meta;
    }

    /**
     * @param  \Illuminate\Support\Collection<int, \App\Models\Lead>  $leads
     * @return array<string, int>
     */
    /**
     * Duplicate badge counts for one Lead Pool page.
     * One grouped COUNT on work_phone_digits — same match rule as the duplicates modal,
     * without loading every matching lead id into the card payload.
     *
     * @param  \Illuminate\Support\Collection<int, \App\Models\Lead>  $leads
     * @return array<int, int>
     */
    private function leadPoolDuplicateNosByLeadId($leads): array
    {
        $map = Lead::duplicateIdsMap($leads);

        $counts = [];
        foreach ($leads as $lead) {
            $counts[(int) $lead->id] = count($map[(int) $lead->id] ?? []);
        }

        return $counts;
    }

    /**
     * @param  \Illuminate\Support\Collection<int, \App\Models\Lead>  $leads
     * @return array<int, bool>
     */
    private function leadPoolServiceDuplicateFlags($leads): array
    {
        return Lead::blacklistDuplicateFlags($leads);
    }

public function export()
{
    return Excel::download(
        new LeadsExport,
        'leads.csv',
        ExcelFormat::CSV
    );
    }
}