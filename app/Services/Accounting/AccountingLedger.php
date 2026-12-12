<?php

namespace App\Services\Accounting;

use App\Models\AccountingEntry;
use Illuminate\Database\Eloquent\Builder;

/**
 * The accountant's debit / credit book. The running balance is computed by the database
 * over the filtered entries (oldest first), so every page shows the true balance at that line.
 */
class AccountingLedger
{
    /** Filters: agent_id, deal_id, category, type, from, to, search. */
    public function query(array $filters = []): Builder
    {
        return AccountingEntry::query()
            ->when(! empty($filters['agent_id']), fn ($q) => $q->where('user_id', (int) $filters['agent_id']))
            ->when(! empty($filters['deal_id']), fn ($q) => $q->where('deal_id', (int) $filters['deal_id']))
            ->when(! empty($filters['category']), fn ($q) => $q->where('category', $filters['category']))
            ->when(! empty($filters['type']), fn ($q) => $q->where('type', $filters['type']))
            ->when(! empty($filters['from']), fn ($q) => $q->whereDate('entry_date', '>=', $filters['from']))
            ->when(! empty($filters['to']), fn ($q) => $q->whereDate('entry_date', '<=', $filters['to']))
            ->when(! empty($filters['search']), function ($q) use ($filters) {
                $s = '%'.trim((string) $filters['search']).'%';
                $q->where(fn ($w) => $w->where('reference', 'like', $s)->orWhere('note', 'like', $s));
            });
    }

    /** Newest first, each with its running balance. */
    public function entries(array $filters = [], int $perPage = 50, int $page = 1): array
    {
        $base = $this->query($filters);

        $totals = (clone $base)
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'credit' THEN amount ELSE 0 END), 0) AS credits,
                         COALESCE(SUM(CASE WHEN type = 'debit' THEN amount ELSE 0 END), 0) AS debits,
                         COUNT(*) AS cnt")
            ->first();

        $items = (clone $base)
            ->with(['deal:id,deal_number,deal_name', 'deal.properties:id,deal_id,unit_no,sort_order', 'agent:id,name,display_name', 'creator:id,name,display_name'])
            ->select('accounting_entries.*')
            ->selectRaw("SUM(CASE WHEN type = 'credit' THEN amount ELSE -amount END) OVER (ORDER BY entry_date, id) AS running_balance")
            ->orderByDesc('entry_date')
            ->orderByDesc('id')
            ->forPage(max(1, $page), $perPage)
            ->get();

        $credits = (float) ($totals->credits ?? 0);
        $debits = (float) ($totals->debits ?? 0);

        return [
            'items' => $items->map(fn (AccountingEntry $e) => $this->present($e))->all(),
            'summary' => [
                'credits' => round($credits, 2),
                'debits' => round($debits, 2),
                'balance' => round($credits - $debits, 2),
            ],
            'meta' => [
                'page' => max(1, $page),
                'per_page' => $perPage,
                'total' => (int) ($totals->cnt ?? 0),
                'last_page' => max(1, (int) ceil(((int) ($totals->cnt ?? 0)) / $perPage)),
            ],
        ];
    }

    /** Every filtered entry, oldest first, each with its running balance (for exports). */
    public function all(array $filters = []): array
    {
        return $this->query($filters)
            ->with(['deal:id,deal_number,deal_name', 'deal.properties:id,deal_id,unit_no,sort_order', 'agent:id,name,display_name', 'creator:id,name,display_name'])
            ->select('accounting_entries.*')
            ->selectRaw("SUM(CASE WHEN type = 'credit' THEN amount ELSE -amount END) OVER (ORDER BY entry_date, id) AS running_balance")
            ->orderBy('entry_date')
            ->orderBy('id')
            ->get()
            ->map(fn (AccountingEntry $e) => $this->present($e))
            ->all();
    }

    public function present(AccountingEntry $e): array
    {
        $deal = $e->relationLoaded('deal') ? $e->deal : null;
        $unit = $deal ? $deal->properties->sortBy('sort_order')->pluck('unit_no')->filter()->unique()->implode(', ') : null;

        return [
            'id' => (int) $e->id,
            'entry_date' => $e->entry_date?->toDateString(),
            'type' => $e->type,
            'category' => $e->category,
            'category_label' => AccountingEntry::CATEGORIES[$e->category][0] ?? ucfirst(str_replace('_', ' ', $e->category)),
            'amount' => round((float) $e->amount, 2),
            'deal' => $deal ? [
                'id' => (int) $deal->id,
                'deal_number' => $deal->deal_number,
                'deal_name' => $deal->deal_name ?: null,
                'unit_no' => $unit ?: null,
                'label' => self::dealLabel($deal->deal_name, $unit, $deal->deal_number, (int) $deal->id),
            ] : null,
            'agent' => $e->relationLoaded('agent') && $e->agent ? [
                'id' => (int) $e->agent->id,
                'name' => $e->agent->display_name ?: $e->agent->name,
            ] : null,
            'reference' => $e->reference,
            'note' => $e->note,
            'running_balance' => isset($e->running_balance) ? round((float) $e->running_balance, 2) : null,
            'created_by' => $e->relationLoaded('creator') && $e->creator ? ($e->creator->display_name ?: $e->creator->name) : null,
            'created_at' => $e->created_at?->toIso8601String(),
        ];
    }

    /** "Deal name · Unit 123"; falls back to the deal number, then "Deal #id". */
    public static function dealLabel(?string $name, ?string $unit, ?string $number, int $id): string
    {
        $parts = array_filter([trim((string) $name), $unit ? 'Unit '.$unit : '']);

        return $parts ? implode(' · ', $parts) : ($number ?: 'Deal #'.$id);
    }
}
