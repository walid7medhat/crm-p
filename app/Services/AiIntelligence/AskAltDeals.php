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
                ? (($deal->won_date ?? $deal->created_at)?->toDateString() ?? '')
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

        $status = trim((string) ($filters['status'] ?? ''));
        if ($status !== '') {
            $query->where('status', $status);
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
        return ($filters['date_field'] ?? 'created') === 'won';
    }

    /** When a closed deal closed: its won date, else when it was created (as the owner report). */
    private function closedDate(): string
    {
        return 'COALESCE(deals.won_date, deals.created_at)';
    }

    /** @return list<int> */
    private function wonStageIds(): array
    {
        return $this->wonStages ??= Stage::query()
            ->where('stage_type', 'deal')
            ->whereRaw('LOWER(name) LIKE ?', ['%won%'])
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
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
