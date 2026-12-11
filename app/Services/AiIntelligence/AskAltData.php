<?php

namespace App\Services\AiIntelligence;

use App\Models\Lead;
use App\Models\LeadComment;
use App\Models\Stage;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Read-only lead data for Ask ALT tools: lists, counts and one lead's story.
 * Nothing here writes. Phones are masked before text leaves this class.
 */
class AskAltData
{
    /** @var array<string, bool> */
    private array $columns = [];

    /** Whose permissions every query follows. Without one, nothing is returned. */
    private ?User $viewer = null;

    public function forViewer(?User $viewer): static
    {
        $this->viewer = $viewer;

        return $this;
    }

    /**
     * Leads this viewer may see, the same as the CRM lead list.
     */
    public function visibleLeads(): Builder
    {
        $query = Lead::query()->withoutGlobalScope('branchView');
        if (! $this->viewer) {
            return $query->whereRaw('1 = 0');
        }
        $this->viewer->applyVisibleLeadsScope($query);

        return $query;
    }

    /**
     * @return list<int>|null null = may look up everyone
     */
    /**
     * Employees the viewer may see (profile, attendance, activity) — the attendance
     * page's rule on top of the lead scope: super_admin and HR see everyone, a manager
     * or team lead also sees their subordinates, everyone else only themselves.
     * Null = everyone.
     */
    public function visiblePeopleIds(): ?array
    {
        $viewer = $this->viewer;
        if (! $viewer) {
            return [];
        }
        $ids = $viewer->visiblePeopleIds();
        if ($ids === null || $viewer->hasRole('hr')) {
            return null;
        }
        if ($viewer->isManagerOrTeamLead()) {
            $ids = array_merge($ids, array_map('intval', (array) $viewer->getAllSubordinatesIds()));
        }

        return array_values(array_unique($ids));
    }

    /** How far this viewer sees, in words the model can repeat. */
    public function viewerScope(): string
    {
        if (! $this->viewer) {
            return 'nothing';
        }
        if ($this->viewer->seesAllLeads()) {
            return 'the whole company';
        }

        return count($this->viewer->visiblePeopleIds() ?? []) > 1
            ? 'only their own team or branch'
            : 'only their own leads and their own profile';
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{total: int, leads: list<array<string, mixed>>}
     */
    public function listLeads(array $filters, int $limit = 12): array
    {
        $query = $this->filtered($filters);
        $total = (clone $query)->count();
        $leads = $query->with(['stage:id,name', 'responsiblePerson:id,name'])
            ->orderByDesc('id')
            ->limit(max(1, min(20, $limit)))
            ->get()
            ->map(fn (Lead $lead) => $this->facts($lead))
            ->values()
            ->all();

        return ['total' => $total, 'leads' => $leads];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{total: int, group_by: string, groups: list<array{key: string, count: int}>}
     */
    public function countLeads(array $filters, string $groupBy): array
    {
        $query = $this->filtered($filters);
        $total = (clone $query)->count();
        $expressions = [
            'agent' => 'responsible_person_id',
            'stage' => 'stage_id',
            'source' => 'lead_source',
            'type' => 'lead_type',
            'day' => 'SUBSTR(created_at, 1, 10)',
            'month' => 'SUBSTR(created_at, 1, 7)',
        ];
        if (! isset($expressions[$groupBy])) {
            return ['total' => $total, 'group_by' => 'none', 'groups' => []];
        }

        $expression = $expressions[$groupBy];
        $dated = in_array($groupBy, ['day', 'month'], true);
        $rows = $query->toBase()
            ->reorder()
            ->selectRaw($expression.' as group_key, COUNT(*) as group_count')
            ->groupByRaw($expression)
            ->orderByRaw($dated ? 'group_key desc' : 'group_count desc')
            ->limit($dated ? 31 : 25)
            ->get();

        $labels = [];
        if ($groupBy === 'agent') {
            $labels = User::query()->whereIn('id', $rows->pluck('group_key')->filter()->all())->pluck('name', 'id')->all();
        } elseif ($groupBy === 'stage') {
            $labels = Stage::query()->whereIn('id', $rows->pluck('group_key')->filter()->all())->pluck('name', 'id')->all();
        }

        $groups = $rows->map(function ($row) use ($labels) {
            $key = $row->group_key;
            $label = $labels[$key] ?? (($key === null || $key === '') ? 'Not set' : (string) $key);

            return ['key' => (string) $label, 'count' => (int) $row->group_count];
        })->values()->all();
        if ($dated) {
            $groups = array_reverse($groups);
        }

        return ['total' => $total, 'group_by' => $groupBy, 'groups' => $groups];
    }

    /**
     * Attendance for a date range, limited to people this viewer may see.
     *
     * @return array<string, mixed>
     */
    public function attendance(?string $from, ?string $to, ?string $status, ?int $personId): array
    {
        if (! Schema::hasTable('attendances')) {
            return ['error' => 'Attendance is not set up on this system.'];
        }
        $start = $this->date($from) ?? now();
        $end = $this->date($to) ?? $start->copy();
        if ($end->lt($start)) {
            [$start, $end] = [$end, $start];
        }
        if ($start->diffInDays($end) > 62) {
            $start = $end->copy()->subDays(62);
        }

        $query = \App\Models\Attendance::query()
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()]);
        $visible = $this->visiblePeopleIds();
        if ($visible !== null) {
            $query->whereIn('user_id', $visible === [] ? [0] : $visible);
        }
        if ($personId) {
            $query->where('user_id', $personId);
        }
        $status = trim((string) $status);
        if ($status !== '') {
            $query->where('status', $status);
        }

        $byStatus = (clone $query)->toBase()->selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status')
            ->map(fn ($n) => (int) $n)->all();
        $names = User::query()->whereIn('id', (clone $query)->whereNotNull('user_id')->distinct()->pluck('user_id'))->pluck('name', 'id');
        $rows = $query->orderByDesc('date')->orderBy('check_in')->limit(80)->get()
            ->map(function ($row) use ($names) {
                $in = $row->check_in?->format('H:i');
                $out = $row->check_out?->format('H:i');

                return [
                    'date' => $row->date?->toDateString() ?? '',
                    'person_id' => $row->user_id ? (int) $row->user_id : null,
                    'name' => (string) ($names[$row->user_id] ?? $row->employee_name ?? ''),
                    'status' => (string) ($row->status ?: 'recorded'),
                    'check_in' => $in ?? '',
                    'check_out' => $out && $out !== $in ? $out : '',
                ];
            })
            ->values()
            ->all();

        return [
            'from' => $start->toDateString(),
            'to' => $end->toDateString(),
            'records' => array_sum($byStatus),
            'by_status' => $byStatus,
            'rows' => $rows,
            'days' => $status === '' ? $this->attendanceRollCall($start, $end, $personId) : [],
            'per_person' => $this->attendancePerPerson($start, $end, $personId),
            'note' => 'Only people the person asking may see. days lists, for each day, every employee who uses attendance: '
                .'those with a record by status, and no_record = active employees with nothing recorded that day '
                .'(not checked in yet, off, or missing: never call them present or on time).',
        ];
    }

    /**
     * Totals per person for the whole range (present, late, absent…), so "whose
     * attendance is best this month" is ranked from every record, not a sample.
     *
     * @return list<array<string, mixed>>
     */
    private function attendancePerPerson(Carbon $start, Carbon $end, ?int $personId): array
    {
        $query = \App\Models\Attendance::query()->toBase()
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->whereNotNull('user_id');
        $visible = $this->visiblePeopleIds();
        if ($visible !== null) {
            $query->whereIn('user_id', $visible === [] ? [0] : $visible);
        }
        if ($personId) {
            $query->where('user_id', $personId);
        }

        $counts = [];
        foreach ($query->selectRaw('user_id, status, COUNT(*) as n')->groupBy('user_id', 'status')->get() as $row) {
            $counts[(int) $row->user_id][(string) ($row->status ?: 'recorded')] = (int) $row->n;
        }
        if ($counts === []) {
            return [];
        }
        $names = User::query()->whereIn('id', array_keys($counts))->where('status', 'active')->pluck('name', 'id');

        $people = [];
        foreach ($counts as $id => $byStatus) {
            if (! isset($names[$id])) {
                continue;
            }
            $people[] = [
                'person_id' => $id,
                'name' => (string) $names[$id],
                'days_recorded' => array_sum($byStatus),
                'by_status' => $byStatus,
            ];
        }
        usort($people, fn ($a, $b) => [($a['by_status']['late'] ?? 0) + ($a['by_status']['absent'] ?? 0), -$a['days_recorded']]
            <=> [($b['by_status']['late'] ?? 0) + ($b['by_status']['absent'] ?? 0), -$b['days_recorded']]);

        return array_slice($people, 0, 150);
    }

    /**
     * A lead picture for a period: new leads and the change from the period before,
     * top sources and agents, rent vs buy, where they stand now, how many became deals,
     * and how many nobody has commented on yet.
     *
     * @return array<string, mixed>
     */
    public function leadAnalytics(?string $from, ?string $to, ?int $agentId = null): array
    {
        $end = $this->date($to) ?? now();
        $start = $this->date($from) ?? $end->copy()->startOfMonth();
        if ($end->lt($start)) {
            [$start, $end] = [$end, $start];
        }
        $in = function (Carbon $a, Carbon $b) use ($agentId) {
            $query = $this->visibleLeads()->whereBetween('leads.created_at', [$a->copy()->startOfDay(), $b->copy()->endOfDay()]);
            if ($agentId) {
                $query->where('leads.responsible_person_id', $agentId);
            }

            return $query;
        };
        $days = $start->diffInDays($end) + 1;
        $prevEnd = $start->copy()->subDay();
        $total = (clone $in($start, $end))->count();
        $before = (clone $in($prevEnd->copy()->subDays($days - 1), $prevEnd))->count();

        $group = function (string $column, int $limit) use ($in, $start, $end) {
            return $in($start, $end)->toBase()->reorder()
                ->selectRaw($column.' as k, COUNT(*) as n')->groupByRaw($column)->orderByDesc('n')->limit($limit)->get();
        };
        $agents = $group('leads.responsible_person_id', 5);
        $stages = $group('leads.stage_id', 8);
        $people = User::query()->whereIn('id', $agents->pluck('k')->filter())->pluck('name', 'id');
        $stageNames = Stage::query()->whereIn('id', $stages->pluck('k')->filter())->pluck('name', 'id');
        $list = fn ($rows, $label) => $rows->map(fn ($r) => ['key' => $label($r->k), 'leads' => (int) $r->n])->values()->all();

        $converted = DB::table('deals')->whereNull('deleted_at')->whereNotNull('lead_id')
            ->whereIn('lead_id', $in($start, $end)->select('leads.id'))->distinct()->count('lead_id');
        $untouched = $in($start, $end)->whereNotExists(fn ($q) => $q->selectRaw('1')->from('lead_comments as c')
            ->whereColumn('c.lead_id', 'leads.id')->whereNull('c.deleted_at'))->count();

        return [
            'from' => $start->toDateString(),
            'to' => $end->toDateString(),
            'new_leads' => $total,
            'previous_period' => ['from' => $prevEnd->copy()->subDays($days - 1)->toDateString(), 'to' => $prevEnd->toDateString(), 'new_leads' => $before],
            'change_percent' => $before > 0 ? round(($total - $before) / $before * 100) : null,
            'per_day' => round($total / max(1, $days), 1),
            'top_sources' => $list($group('leads.lead_source', 6), fn ($k) => (string) ($k ?: 'Not set')),
            'by_type' => $list($group('leads.lead_type', 4), fn ($k) => (string) ($k ?: 'Not set')),
            'top_agents' => $list($agents, fn ($k) => (string) ($people[$k] ?? 'Unassigned')),
            'stage_now' => $list($stages, fn ($k) => (string) ($stageNames[$k] ?? 'Not set')),
            'became_deals' => $converted,
            'conversion_percent' => $total > 0 ? round($converted / $total * 100, 1) : null,
            'no_comment_yet' => $untouched,
            'note' => 'Leads created in the period that the person asking may see. stage_now is where those leads are today.',
        ];
    }

    /** HR date fields Ask ALT may report (dates only: never the document numbers). */
    public const EMPLOYEE_DATES = [
        'contract_end' => 'contract_end_date',
        'probation_end' => 'probation_end_date',
        'visa' => 'visa_validity',
        'passport' => 'passport_expiry_date',
        'emirates_id' => 'emirates_id_expiry_date',
        'labor_card' => 'labor_card_expiry_date',
        'insurance' => 'insurance_expiry_date',
        'iloe' => 'iloe_expiry_date',
        'joining' => 'joining_date',
    ];

    /**
     * Employees whose contract, probation, visa, passport, insurance… date falls in a
     * range ("whose contract ends this month or next"). HR data: super_admin and HR only.
     *
     * @return array<string, mixed>
     */
    public function employeeDates(string $kind, ?string $from, ?string $to): array
    {
        $viewer = $this->viewer;
        if (! $viewer || ! ($viewer->seesAllLeads() || $viewer->hasRole('hr'))) {
            return ['error' => 'Contract and document dates are HR data: only HR and super admins can see them.'];
        }
        $column = self::EMPLOYEE_DATES[$kind] ?? null;
        if (! $column || ! Schema::hasTable('employee_profiles')) {
            return ['error' => 'Unknown date type.'];
        }
        $start = $this->date($from) ?? now();
        $end = $this->date($to) ?? $start->copy()->endOfMonth();
        if ($end->lt($start)) {
            [$start, $end] = [$end, $start];
        }

        $rows = DB::table('employee_profiles as p')
            ->join('users as u', 'u.id', '=', 'p.user_id')
            ->where('u.status', 'active')
            ->whereBetween("p.{$column}", [$start->toDateString(), $end->toDateString()])
            ->orderBy("p.{$column}")
            ->limit(80)
            ->get(['u.id', 'u.name', "p.{$column} as date"]);

        $today = now()->startOfDay();

        return [
            'kind' => $kind,
            'from' => $start->toDateString(),
            'to' => $end->toDateString(),
            'total' => $rows->count(),
            'people' => $rows->map(fn ($row) => [
                'person_id' => (int) $row->id,
                'name' => (string) $row->name,
                'date' => substr((string) $row->date, 0, 10),
                'days_left' => (int) $today->diffInDays(Carbon::parse($row->date)->startOfDay(), false),
            ])->values()->all(),
            'note' => 'Active employees only. days_left is negative when the date has passed.',
        ];
    }

    /**
     * Employees the viewer may see, by name, job title, department or role, or the
     * team under one manager (everyone below them in the hierarchy).
     *
     * @return array<string, mixed>
     */
    public function people(?string $text, ?int $managerId, bool $activeOnly = true, int $limit = 40): array
    {
        $query = User::query()->with(['roles:id,name', 'parent:id,name', 'employeeProfile.designation:id,name', 'employeeProfile.department:id,name']);
        $visible = $this->visiblePeopleIds();
        if ($visible !== null) {
            $query->whereIn('id', $visible === [] ? [0] : $visible);
        }
        if ($activeOnly) {
            $query->where('status', 'active');
        }
        if ($managerId) {
            $manager = User::query()->find($managerId);
            $team = $manager ? array_diff(array_map('intval', (array) $manager->getAllSubordinatesIds()), [(int) $managerId]) : [];
            $query->whereIn('id', $team === [] ? [0] : $team);
        }
        $text = trim((string) $text);
        if ($text !== '') {
            $like = '%'.addcslashes($text, '%_\\').'%';
            $query->where(function ($q) use ($like) {
                $q->where('name', 'like', $like)
                    ->orWhere('display_name', 'like', $like)
                    ->orWhereHas('roles', fn ($r) => $r->where('name', 'like', str_replace(' ', '_', $like)))
                    ->orWhereHas('employeeProfile.designation', fn ($d) => $d->where('name', 'like', $like))
                    ->orWhereHas('employeeProfile.department', fn ($d) => $d->where('name', 'like', $like));
            });
        }

        $total = (clone $query)->count();
        $people = $query->orderBy('name')->limit(max(1, min(60, $limit)))->get()
            ->map(fn (User $user) => [
                'person_id' => (int) $user->id,
                'name' => (string) $user->name,
                'role' => (string) ($user->roles->first()->name ?? ''),
                'designation' => (string) ($user->employeeProfile?->designation?->name ?: ''),
                'department' => (string) ($user->employeeProfile?->department?->name ?: ''),
                'manager' => (string) ($user->parent?->name ?: ''),
                'status' => (string) ($user->status ?: ''),
            ])
            ->values()
            ->all();

        return ['total' => $total, 'people' => $people];
    }

    /**
     * Who did the most work in a period: comments written, tasks created and completed,
     * deals created. Counts real actions, not how many leads sit on an account.
     *
     * @return array<string, mixed>
     */
    public function activity(?string $from, ?string $to, int $limit = 15): array
    {
        $start = $this->date($from) ?? now()->subDays(29);
        $end = $this->date($to) ?? now();
        if ($end->lt($start)) {
            [$start, $end] = [$end, $start];
        }
        $range = [$start->copy()->startOfDay(), $end->copy()->endOfDay()];
        $visible = $this->visiblePeopleIds();
        $scope = function ($query, string $column) use ($visible) {
            if ($visible !== null) {
                $query->whereIn($column, $visible === [] ? [0] : $visible);
            }

            return $query;
        };

        $tally = [];
        $add = function (string $key, $rows) use (&$tally) {
            foreach ($rows as $id => $n) {
                $tally[(int) $id][$key] = (int) $n;
            }
        };
        $add('comments', $scope(DB::table('lead_comments')->whereNull('deleted_at')->whereBetween('created_at', $range), 'user_id')
            ->whereNotNull('user_id')->groupBy('user_id')->selectRaw('user_id, COUNT(*) as n')->pluck('n', 'user_id'));
        if (Schema::hasTable('lead_activities')) {
            $add('tasks_created', $scope(DB::table('lead_activities')->whereNull('deleted_at')->whereBetween('created_at', $range), 'user_id')
                ->whereNotNull('user_id')->groupBy('user_id')->selectRaw('user_id, COUNT(*) as n')->pluck('n', 'user_id'));
            $add('tasks_completed', $scope(DB::table('lead_activities')->whereNull('deleted_at')->where('is_completed', true)->whereBetween('updated_at', $range), 'user_id')
                ->whereNotNull('user_id')->groupBy('user_id')->selectRaw('user_id, COUNT(*) as n')->pluck('n', 'user_id'));
        }
        if (Schema::hasTable('deals') && Schema::hasColumn('deals', 'responsible_person_id')) {
            $add('deals_created', $scope(DB::table('deals')->whereNull('deleted_at')->whereBetween('created_at', $range), 'responsible_person_id')
                ->whereNotNull('responsible_person_id')->groupBy('responsible_person_id')->selectRaw('responsible_person_id, COUNT(*) as n')->pluck('n', 'responsible_person_id'));
        }

        $names = User::query()->whereIn('id', array_keys($tally))->where('status', 'active')->pluck('name', 'id');
        $rows = [];
        foreach ($tally as $id => $counts) {
            if (! isset($names[$id])) {
                continue;
            }
            $rows[] = ['person_id' => $id, 'name' => (string) $names[$id], 'total_actions' => array_sum($counts)] + $counts;
        }
        usort($rows, fn ($a, $b) => $b['total_actions'] <=> $a['total_actions']);

        return [
            'from' => $start->toDateString(),
            'to' => $end->toDateString(),
            'people' => array_slice($rows, 0, max(1, min(40, $limit))),
            'note' => 'Actions done in the period (comments, tasks, deals). Leads sitting on an account are not activity.',
        ];
    }

    /**
     * Every active employee the viewer may see who uses attendance (a record in the last
     * 60 days), checked day by day — so "who attended today" covers everyone, including
     * people with nothing recorded.
     *
     * @return list<array<string, mixed>>
     */
    private function attendanceRollCall(Carbon $start, Carbon $end, ?int $personId): array
    {
        if ($start->diffInDays($end) > 13) {
            return [];
        }

        $people = User::query()
            ->where('status', 'active')
            ->whereIn('id', \App\Models\Attendance::query()
                ->where('date', '>=', $end->copy()->subDays(60)->toDateString())
                ->whereNotNull('user_id')->select('user_id'));
        $visible = $this->visiblePeopleIds();
        if ($visible !== null) {
            $people->whereIn('id', $visible === [] ? [0] : $visible);
        }
        if ($personId) {
            $people->whereKey($personId);
        }
        $names = $people->orderBy('name')->limit(300)->pluck('name', 'id');
        if ($names->isEmpty()) {
            return [];
        }

        $records = \App\Models\Attendance::query()
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->whereIn('user_id', $names->keys())
            ->orderBy('check_in')
            ->get(['user_id', 'date', 'status', 'check_in', 'check_out'])
            ->groupBy(fn ($row) => $row->date?->toDateString());

        $days = [];
        for ($day = $end->copy(); $day->gte($start); $day->subDay()) {
            $date = $day->toDateString();
            $byStatus = [];
            $seen = [];
            $ins = [];
            $outs = [];
            foreach ($records[$date] ?? [] as $row) {
                if (isset($seen[$row->user_id])) {
                    continue;
                }
                $seen[$row->user_id] = true;
                $in = $row->check_in?->format('H:i');
                $label = (string) $names[$row->user_id];
                if ($in) {
                    $label .= ' ('.$in.')';
                }
                $byStatus[(string) ($row->status ?: 'recorded')][] = $label;
                if ($in) {
                    $ins[] = ['name' => (string) $names[$row->user_id], 'time' => $in];
                }
                $out = $row->check_out?->format('H:i');
                if ($out && $out !== $in) {
                    $outs[] = ['name' => (string) $names[$row->user_id], 'time' => $out];
                }
            }

            $days[] = [
                'date' => $date,
                'weekday' => $day->format('l'),
                'employees' => $names->count(),
                'by_status' => $byStatus,
                'no_record' => $names->except(array_keys($seen))->values()->all(),
                // Ready answers for "who came first / last", "who clocked out last".
                'first_check_ins' => array_slice($ins, 0, 3),
                'last_check_ins' => array_reverse(array_slice($ins, -3)),
                'last_check_outs' => array_reverse(array_slice(collect($outs)->sortBy('time')->values()->all(), -3)),
            ];
        }

        return $days;
    }

    /**
     * @return array<string, mixed>
     */
    public function leadStory(int $leadId): array
    {
        $lead = $this->visibleLeads()
            ->with(['stage:id,name', 'responsiblePerson:id,name'])
            ->find($leadId);
        if (! $lead) {
            return ['error' => 'No lead with that id that this user may see.'];
        }

        $comments = LeadComment::query()
            ->where('lead_id', $lead->id)
            ->with('user:id,name')
            ->orderByDesc('id')
            ->limit(15)
            ->get()
            ->reverse()
            ->map(fn (LeadComment $comment) => [
                'date' => $comment->created_at?->toDateString() ?? '',
                'by' => (string) ($comment->user->name ?? ''),
                'text' => mb_substr($this->mask((string) $comment->comment), 0, 300),
            ])
            ->values()
            ->all();

        $requirements = [];
        foreach (['interested_in', 'purpose_buying', 'more_information', 'address', 'nationality', 'company_name', 'priority'] as $column) {
            $value = trim((string) ($lead->{$column} ?? ''));
            if ($value !== '') {
                $requirements[$column] = mb_substr($this->mask($value), 0, 300);
            }
        }

        return $this->facts($lead) + [
            'requirements' => $requirements,
            'comments_oldest_first' => $comments,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function facts(Lead $lead): array
    {
        return [
            'lead_id' => (int) $lead->id,
            'name' => (string) ($lead->lead_name ?: $lead->first_name ?: $lead->name ?: 'Lead'),
            'stage' => (string) ($lead->stage->name ?? ''),
            'source' => (string) ($lead->lead_source ?: ''),
            'type' => (string) ($lead->lead_type ?? ''),
            'budget' => $lead->budget ? (string) $lead->budget : '',
            'agent' => (string) ($lead->responsiblePerson->name ?? ''),
            'created' => $lead->created_at?->toDateString() ?? '',
            'last_activity' => $lead->bitrix24_last_activity_at?->toDateString() ?? '',
            'notes' => mb_substr($this->mask(trim(implode(' | ', array_filter([
                (string) $lead->comment,
                (string) $lead->interested_in,
                (string) $lead->purpose_buying,
            ])))), 0, 220),
        ];
    }

    /**
     * @param  Lead  $lead
     * @return array{id: int, name: string, stage: string, source: string, reason: string}
     */
    public function card(Lead $lead, string $reason): array
    {
        return [
            'id' => (int) $lead->id,
            'name' => (string) ($lead->lead_name ?: $lead->first_name ?: $lead->name ?: 'Lead'),
            'stage' => (string) ($lead->stage->name ?? ''),
            'source' => (string) ($lead->lead_source ?: ''),
            'reason' => mb_substr($reason, 0, 240),
        ];
    }

    public function mask(string $text): string
    {
        return preg_replace('/\+?\d[\d\s\-()]{6,}\d/', '[phone]', $text) ?? $text;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function filtered(array $filters): Builder
    {
        $query = $this->visibleLeads();

        $agent = $filters['agent_id'] ?? null;
        if (is_numeric($agent) && (int) $agent > 0) {
            $query->where('responsible_person_id', (int) $agent);
        }

        $stage = trim((string) ($filters['stage'] ?? ''));
        if ($stage !== '') {
            $exact = Stage::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($stage)])->pluck('id')->all();
            $exact !== []
                ? $query->whereIn('stage_id', $exact)
                : $query->whereHas('stage', fn ($inner) => $inner->where('name', 'like', '%'.addcslashes($stage, '%_\\').'%'));
        }

        $type = (string) ($filters['lead_type'] ?? 'any');
        if (in_array($type, ['sale', 'rent'], true)) {
            $query->whereIn('lead_type', [$type, 'both']);
        }

        $source = trim((string) ($filters['source'] ?? ''));
        if ($source !== '') {
            $query->where('lead_source', 'like', '%'.addcslashes($source, '%_\\').'%');
        }

        if ($from = $this->date($filters['created_from'] ?? null)) {
            $query->where('created_at', '>=', $from->startOfDay());
        }
        if ($to = $this->date($filters['created_to'] ?? null)) {
            $query->where('created_at', '<=', $to->endOfDay());
        }

        $inactive = $filters['inactive_days'] ?? null;
        if (is_numeric($inactive) && (int) $inactive > 0) {
            $column = $this->hasColumn('bitrix24_last_activity_at') ? 'bitrix24_last_activity_at' : 'updated_at';
            $query->where($column, '<', now()->subDays((int) $inactive));
        }

        $text = trim((string) ($filters['text'] ?? ''));
        if ($text !== '') {
            $like = '%'.addcslashes($text, '%_\\').'%';
            $columns = array_values(array_filter(
                ['lead_name', 'first_name', 'last_name', 'comment', 'more_information', 'interested_in', 'purpose_buying', 'address', 'company_name'],
                fn (string $column) => $this->hasColumn($column),
            ));
            $query->where(function ($inner) use ($columns, $like) {
                foreach ($columns as $column) {
                    $inner->orWhere($column, 'like', $like);
                }
                $inner->orWhereHas('comments', fn ($comment) => $comment->where('comment', 'like', $like));
            });
        }

        return $query;
    }

    private function date(mixed $value): ?Carbon
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $value);
        } catch (\Throwable) {
            return null;
        }
    }

    private function hasColumn(string $column): bool
    {
        return $this->columns[$column] ??= Schema::hasColumn('leads', $column);
    }
}
