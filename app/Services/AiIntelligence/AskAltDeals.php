<?php

namespace App\Services\AiIntelligence;

use App\Models\Deal;
use App\Models\DealComment;
use App\Models\Stage;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Read-only deal data for Ask ALT. Every query goes through Deal::visibleFor(),
 * the same rule as the deals page, so a viewer never sees another team's deals.
 */
class AskAltDeals
{
    private ?User $viewer = null;

    /** @var list<int>|null */
    private ?array $wonStages = null;

    public function __construct(private AskAltData $data)
    {
    }

    public function forViewer(?User $viewer): static
    {
        $this->viewer = $viewer;

        return $this;
    }

    public function visible(): Builder
    {
        $query = Deal::query();
        if (! $this->viewer) {
            return $query->whereRaw('1 = 0');
        }

        return $query->visibleFor($this->viewer);
    }

    /**
     * A deal performance picture for a period: closed count and value, average deal,
     * win rate, days to close, best agents and sources, a 6-month trend, the open
     * pipeline by stage, and the change from the period before.
     *
     * @return array<string, mixed>
     */
    public function analytics(?string $from, ?string $to, string $dealType = 'any', ?int $agentId = null): array
    {
        $end = $this->date($to) ?? now();
        $start = $this->date($from) ?? $end->copy()->startOfMonth();
        if ($end->lt($start)) {
            [$start, $end] = [$end, $start];
        }
        $closedIds = $this->wonStageIds();
        $lostIds = Stage::query()->where('stage_type', 'deal')->whereRaw('LOWER(name) LIKE ?', ['%lost%'])->pluck('id')->map(fn ($id) => (int) $id)->all();
        $closedOn = $this->closedDate();

        $base = function () use ($dealType, $agentId) {
            $query = $this->visible();
            if (in_array($dealType, ['primary', 'secondary', 'rental'], true)) {
                $query->where('deals.deal_type', $dealType);
            }
            if ($agentId) {
                $query->where('deals.responsible_person_id', $agentId);
            }

            return $query;
        };
        $closedIn = fn (Carbon $a, Carbon $b) => $base()->whereIn('deals.stage_id', $closedIds ?: [0])
            ->whereBetween(DB::raw($closedOn), [$a->copy()->startOfDay(), $b->copy()->endOfDay()]);
        $summary = function (Carbon $a, Carbon $b) use ($closedIn) {
            $row = $closedIn($a, $b)->toBase()->reorder()
                ->selectRaw('COUNT(*) as n, COALESCE(SUM(deal_total_amount), 0) as amount, COALESCE(SUM(deal_total_amount * deal_commission / 100), 0) as commission')
                ->first();

            return ['closed' => (int) $row->n, 'amount' => round((float) $row->amount, 2), 'commission' => round((float) $row->commission, 2)];
        };

        $now = $summary($start, $end);
        $days = $start->diffInDays($end) + 1;
        $prevEnd = $start->copy()->subDay();
        $before = $summary($prevEnd->copy()->subDays($days - 1), $prevEnd);
        $change = fn ($a, $b) => $b > 0 ? round(($a - $b) / $b * 100) : null;

        $lost = $base()->whereIn('deals.stage_id', $lostIds ?: [0])
            ->whereBetween('deals.updated_at', [$start->copy()->startOfDay(), $end->copy()->endOfDay()])->count();
        $speed = $closedIn($start, $end)->whereNotNull('deals.won_date')->toBase()->reorder()
            ->selectRaw('AVG(DATEDIFF(deals.won_date, deals.created_at)) as d')->value('d');

        $group = function (string $column, int $limit) use ($closedIn, $start, $end) {
            return $closedIn($start, $end)->toBase()->reorder()
                ->selectRaw($column.' as k, COUNT(*) as n, COALESCE(SUM(deal_total_amount), 0) as amount')
                ->groupByRaw($column)->orderByDesc('amount')->limit($limit)->get();
        };
        $agents = $group('deals.responsible_person_id', 5);
        $names = User::query()->whereIn('id', $agents->pluck('k')->filter())->pluck('name', 'id');
        $rows = fn ($items, $label) => $items->map(fn ($r) => ['key' => $label($r->k), 'closed' => (int) $r->n, 'amount' => round((float) $r->amount, 2)])->values()->all();

        $trendStart = $end->copy()->startOfMonth()->subMonths(5);
        $trend = $base()->whereIn('deals.stage_id', $closedIds ?: [0])
            ->where(DB::raw($closedOn), '>=', $trendStart)->where(DB::raw($closedOn), '<=', $end->copy()->endOfDay())
            ->toBase()->reorder()
            ->selectRaw("DATE_FORMAT({$closedOn}, '%Y-%m') as m, COUNT(*) as n, COALESCE(SUM(deal_total_amount), 0) as amount")
            ->groupBy('m')->orderBy('m')->get()
            ->map(fn ($r) => ['month' => $r->m, 'closed' => (int) $r->n, 'amount' => round((float) $r->amount, 2)])->all();

        $pipeline = $base()->whereNotIn('deals.stage_id', array_merge($closedIds, $lostIds) ?: [0])->toBase()->reorder()
            ->selectRaw('deals.stage_id as k, COUNT(*) as n, COALESCE(SUM(deal_total_amount), 0) as amount')
            ->groupBy('deals.stage_id')->get();
        $stageNames = Stage::query()->whereIn('id', $pipeline->pluck('k')->filter())->get(['id', 'name', 'deal_type'])->keyBy('id');

        return [
            'from' => $start->toDateString(),
            'to' => $end->toDateString(),
            'closed' => $now['closed'],
            'closed_amount' => $now['amount'],
            'commission' => $now['commission'],
            'average_deal' => $now['closed'] ? round($now['amount'] / $now['closed'], 2) : 0,
            'previous_period' => $before + ['from' => $prevEnd->copy()->subDays($days - 1)->toDateString(), 'to' => $prevEnd->toDateString()],
            'change_percent' => ['closed' => $change($now['closed'], $before['closed']), 'amount' => $change($now['amount'], $before['amount'])],
            'lost' => $lost,
            'win_rate_percent' => ($now['closed'] + $lost) > 0 ? round($now['closed'] / ($now['closed'] + $lost) * 100) : null,
            'average_days_to_close' => $speed !== null ? (int) round((float) $speed) : null,
            'by_type' => $rows($group('deals.deal_type', 3), fn ($k) => (string) ($k ?: 'Not set')),
            'top_agents' => $rows($agents, fn ($k) => (string) ($names[$k] ?? 'Not set')),
            'top_sources' => $rows($group('deals.source', 5), fn ($k) => (string) ($k ?: 'Not set')),
            'monthly_trend' => $trend,
            'open_pipeline' => $pipeline->map(fn ($r) => [
                'stage' => (string) ($stageNames[$r->k]->name ?? 'Not set').' ('.($stageNames[$r->k]->deal_type ?? '').')',
                'deals' => (int) $r->n,
                'amount' => round((float) $r->amount, 2),
            ])->sortByDesc('amount')->values()->all(),
            'note' => 'Closed = in a Deal Won stage, dated by won date, else the last stage change, else created date. Amounts in AED. Lost = moved to Lost in the period.',
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{total: int, total_amount: float, deals: list<array<string, mixed>>}
     */
    public function listDeals(array $filters, int $limit = 12): array
    {
        $query = $this->filtered($filters);
        $total = (clone $query)->count();
        $amount = (float) (clone $query)->sum('deal_total_amount');
        $deals = $query->with(['stage:id,name', 'responsiblePerson:id,name'])
            ->orderByRaw(($this->closedOnly($filters) ? $this->closedDate() : 'deals.created_at').' desc')
            ->orderByDesc('deals.id')
            ->limit(max(1, min(20, $limit)))
            ->get()
            ->map(fn (Deal $deal) => $this->facts($deal))
            ->values()
            ->all();

        return ['total' => $total, 'total_amount' => round($amount, 2), 'deals' => $deals];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function countDeals(array $filters, string $groupBy): array
    {
        $query = $this->filtered($filters);
        $total = (clone $query)->count();
        $amount = (float) (clone $query)->sum('deal_total_amount');
        $dateColumn = $this->closedOnly($filters) ? $this->closedDate() : 'deals.created_at';
        $expressions = [
            'agent' => 'responsible_person_id',
            'stage' => 'stage_id',
            'type' => 'deal_type',
            'status' => 'status',
            'source' => 'source',
            'month' => 'SUBSTR('.$dateColumn.', 1, 7)',
        ];
        if (! isset($expressions[$groupBy])) {
            return ['total' => $total, 'total_amount' => round($amount, 2), 'group_by' => 'none', 'groups' => []];
        }

        $expression = $expressions[$groupBy];
        $dated = $groupBy === 'month';
        $rows = $query->toBase()
            ->reorder()
            ->selectRaw($expression.' as group_key, COUNT(*) as group_count, SUM(deal_total_amount) as group_amount')
            ->groupByRaw($expression)
            ->orderByRaw($dated ? 'group_key desc' : 'group_count desc')
            ->limit($dated ? 24 : 25)
            ->get();

        $labels = [];
        if ($groupBy === 'agent') {
            $labels = User::query()->whereIn('id', $rows->pluck('group_key')->filter()->all())->pluck('name', 'id')->all();
        } elseif ($groupBy === 'stage') {
            $labels = Stage::query()->whereIn('id', $rows->pluck('group_key')->filter()->all())->pluck('name', 'id')->all();
        }

        $groups = $rows->map(fn ($row) => [
            'key' => (string) ($labels[$row->group_key] ?? (($row->group_key === null || $row->group_key === '') ? 'Not set' : $row->group_key)),
            'count' => (int) $row->group_count,
            'amount' => round((float) $row->group_amount, 2),
        ])->values()->all();

        return [
            'total' => $total,
            'total_amount' => round($amount, 2),
            'group_by' => $groupBy,
            'groups' => $dated ? array_reverse($groups) : $groups,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function dealStory(int $dealId): array
    {
        $deal = $this->visible()
            ->with(['stage:id,name', 'responsiblePerson:id,name', 'lead:id,lead_name,first_name', 'listing:id,reference_number,title'])
            ->find($dealId);
        if (! $deal) {
            return ['error' => 'No deal with that id that this user may see.'];
        }

        $comments = DealComment::query()
            ->where('deal_id', $deal->id)
            ->with('user:id,name')
            ->orderByDesc('id')
            ->limit(15)
            ->get()
            ->reverse()
            ->map(fn (DealComment $comment) => [
                'date' => $comment->created_at?->toDateString() ?? '',
                'by' => (string) ($comment->user->name ?? ''),
                'text' => mb_substr($this->data->mask((string) $comment->comment), 0, 300),
            ])
            ->values()
            ->all();

        $milestones = [];
        foreach (['eoi_date' => 'EOI', 'booking_date' => 'Booking', 'spa_date' => 'SPA', 'security_deposit_date' => 'Security deposit', 'mou_date' => 'MOU', 'noc_date' => 'NOC', 'won_date' => 'Won'] as $column => $label) {
            if ($deal->{$column}) {
                $milestones[$label] = $deal->{$column}->toDateString();
            }
        }

        return $this->facts($deal) + [
            'commission' => $deal->deal_commission !== null ? (string) $deal->deal_commission : '',
            'client_lead' => $deal->lead ? ['lead_id' => (int) $deal->lead->id, 'name' => (string) ($deal->lead->lead_name ?: $deal->lead->first_name ?: '')] : null,
            'listing' => $deal->listing ? ['listing_id' => (int) $deal->listing->id, 'reference' => (string) ($deal->listing->reference_number ?? '')] : null,
            'milestones' => $milestones,
            'lost_reason' => mb_substr($this->data->mask((string) ($deal->lost_reason ?? '')), 0, 200),
            'comments_oldest_first' => $comments,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function facts(Deal $deal): array
    {
        return [
            'deal_id' => (int) $deal->id,
            'name' => (string) ($deal->deal_name ?: $deal->deal_number ?: 'Deal'),
            'number' => (string) ($deal->deal_number ?? ''),
            'type' => (string) ($deal->deal_type ?? ''),
            'stage' => (string) ($deal->stage->name ?? ''),
            'status' => (string) ($deal->status ?? ''),
            'amount' => $deal->deal_total_amount !== null ? (string) $deal->deal_total_amount : '',
            'currency' => (string) ($deal->currency ?: 'AED'),
            'agent' => (string) ($deal->responsiblePerson->name ?? ''),
            'source' => (string) ($deal->source ?? ''),
            'created' => $deal->created_at?->toDateString() ?? '',
            'won' => $deal->won_date?->toDateString() ?? '',
            'closed_on' => in_array((int) $deal->stage_id, $this->wonStageIds(), true)
                ? substr((string) ($deal->won_date ?? DB::table('lead_histories')->where('deal_id', $deal->id)->whereNull('deleted_at')
                    ->where('changes', 'like', '%stage_changed%')->max('created_at') ?? $deal->created_at), 0, 10)
                : '',
        ];
    }

    /**
     * @param  array<string, mixed>  $facts
     * @return array<string, mixed>
     */
    public function card(array $facts, string $reason): array
    {
        $meta = array_values(array_filter([
            $facts['stage'] ?? '',
            ($facts['amount'] ?? '') !== '' ? trim(($facts['currency'] ?? '').' '.number_format((float) $facts['amount'])) : '',
            $facts['agent'] ?? '',
        ]));

        return [
            'kind' => 'deal',
            'id' => (int) $facts['deal_id'],
            'name' => (string) $facts['name'],
            'meta' => implode(' · ', $meta),
            'reason' => mb_substr($reason, 0, 240),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function filtered(array $filters): Builder
    {
        $query = $this->visible();

        $agent = $filters['agent_id'] ?? null;
        if (is_numeric($agent) && (int) $agent > 0) {
            $query->where('responsible_person_id', (int) $agent);
        }

        $stage = trim((string) ($filters['stage'] ?? ''));
        if ($stage !== '') {
            $like = '%'.addcslashes($stage, '%_\\').'%';
            $query->whereHas('stage', fn ($inner) => $inner->where('name', 'like', $like));
        }

        $type = (string) ($filters['deal_type'] ?? 'any');
        if (in_array($type, ['primary', 'secondary', 'rental'], true)) {
            $query->where('deal_type', $type);
        }

        // Deals keep status "draft"; a guessed "won" / "closed" means closed deals, not a status.
        $status = trim((string) ($filters['status'] ?? ''));
        if ($status !== '' && ! $this->meansClosed($status)) {
            $query->where('deals.status', $status);
        }

        // Closed = in a "won" deal stage, dated by won_date or else created_at: the same
        // rule as the owner financial report, so the numbers match it.
        $closed = $this->closedOnly($filters);
        if ($closed) {
            $query->whereIn('deals.stage_id', $this->wonStageIds() ?: [0]);
        }
        $dateColumn = $closed ? DB::raw($this->closedDate()) : 'deals.created_at';
        if ($from = $this->date($filters['date_from'] ?? null)) {
            $query->where($dateColumn, '>=', $from->startOfDay());
        }
        if ($to = $this->date($filters['date_to'] ?? null)) {
            $query->where($dateColumn, '<=', $to->endOfDay());
        }

        foreach (['min_amount' => '>=', 'max_amount' => '<='] as $key => $operator) {
            if (is_numeric($filters[$key] ?? null)) {
                $query->where('deal_total_amount', $operator, (float) $filters[$key]);
            }
        }

        $text = trim((string) ($filters['text'] ?? ''));
        if ($text !== '') {
            $like = '%'.addcslashes($text, '%_\\').'%';
            $query->where(fn ($inner) => $inner->where('deal_name', 'like', $like)->orWhere('deal_number', 'like', $like));
        }

        return $query;
    }

    private function closedOnly(array $filters): bool
    {
        return ($filters['date_field'] ?? 'created') === 'won' || $this->meansClosed((string) ($filters['status'] ?? ''));
    }

    private function meansClosed(string $status): bool
    {
        return in_array(mb_strtolower(trim($status)), ['won', 'closed', 'completed', 'complete', 'done', 'deal won', 'success', 'successful'], true);
    }

    /**
     * When a closed deal closed, read without changing the deal: its won date, else its
     * last stage change in the deal history (the move into the closed stage it is in),
     * else when it was created.
     */
    private function closedDate(): string
    {
        return "COALESCE(deals.won_date, (SELECT MAX(h.created_at) FROM lead_histories h WHERE h.deal_id = deals.id AND h.deleted_at IS NULL AND h.changes LIKE '%stage_changed%'), deals.created_at)";
    }

    /** @return list<int> */
    private function wonStageIds(): array
    {
        return $this->wonStages ??= \App\Support\Deals\ClosedDealStages::ids();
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
}
