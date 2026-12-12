<?php

namespace App\Services\Accounting;

use App\Models\AccountingEntry;
use App\Models\Deal;
use App\Models\User;
use App\Services\Reports\DealCommissionSheet;
use App\Services\Reports\OwnerFinancialReport;
use App\Support\DealCommissionDistribution;
use App\Support\Deals\ClosedDealStages;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Accountant page (super_admin): won deals with the finance team's commission sheet math.
 *
 *   L commission       = price × commission %
 *   M referral         = external agency amount of the saved commission split (0 if none)
 *   N after referral   = L − M
 *   P broker %         = saved agent split total ÷ N, otherwise the agent's profile %
 *   O broker share     = N × P
 *   Q received         = ledger credits "commission_received" on the deal
 *   R BS on received   = Q × P
 *   S paid to broker   = ledger debits "broker_payout" on the deal
 *   T balance          = R − S          (owed to the broker on money already in)
 *   U BS not received  = (N − Q) × P   (broker share still waiting on collection)
 *   outstanding        = N − Q          (still to collect from developer / client)
 */
class AccountantDealsReport
{
    public const STATUSES = ['uncollected', 'owed', 'settled'];

    private const EPS = 0.005;

    private ?array $branchByUser = null;

    /** The sheet math for one deal. $rate is a percent (4 = 4%), $brokerPct a fraction (0.5). */
    public static function compute(float $price, float $rate, float $referral, float $brokerPct, float $received, float $paid): array
    {
        $L = round($price * $rate / 100, 2);
        $N = round($L - $referral, 2);
        $O = round($N * $brokerPct, 2);
        $R = round($received * $brokerPct, 2);
        $T = round($R - $paid, 2);
        $U = round(($N - $received) * $brokerPct, 2);
        $outstanding = round($N - $received, 2);

        $status = $outstanding > self::EPS ? 'uncollected' : ($T > self::EPS ? 'owed' : 'settled');

        return [
            'commission' => $L,
            'referral' => round($referral, 2),
            'net_commission' => $N,
            'broker_pct' => round($brokerPct, 4),
            'broker_share' => $O,
            'received' => round($received, 2),
            'bs_received' => $R,
            'paid_to_broker' => round($paid, 2),
            'balance' => $T,
            'bs_not_received' => $U,
            'outstanding' => $outstanding,
            'status' => $status,
        ];
    }

    /**
     * Filters: from, to (Y-m-d, on the won date), deal_type, branch_id, agent_id, status, search.
     *
     * @return list<array>
     */
    public function rows(array $filters = []): array
    {
        $dateExpr = 'COALESCE(deals.won_date, deals.created_at)';

        $query = Deal::query()
            ->whereIn('deals.stage_id', ClosedDealStages::ids() ?: [0])
            ->with([
                'parties',
                'properties:id,deal_id,unit_no,developer_id,sort_order',
                'properties.developer:id,name',
                'responsiblePerson:id,name,display_name,parent_id,commission_percentage,avatar',
                'responsiblePerson.parent:id,name,display_name',
            ])
            ->when(! empty($filters['from']), fn ($q) => $q->whereRaw("DATE($dateExpr) >= ?", [$filters['from']]))
            ->when(! empty($filters['to']), fn ($q) => $q->whereRaw("DATE($dateExpr) <= ?", [$filters['to']]))
            ->when(! empty($filters['deal_type']), fn ($q) => $q->where('deals.deal_type', $filters['deal_type']))
            ->when(! empty($filters['agent_id']), fn ($q) => $q->where('deals.responsible_person_id', (int) $filters['agent_id']))
            ->when(! empty($filters['deal_id']), fn ($q) => $q->where('deals.id', (int) $filters['deal_id']))
            ->when(! empty($filters['branch_id']), function ($q) use ($filters) {
                $branch = app(OwnerFinancialReport::class)->branches()[(int) $filters['branch_id']] ?? null;
                $q->whereIn('deals.responsible_person_id', $branch['user_ids'] ?? [0]);
            })
            ->orderByRaw("$dateExpr DESC")
            ->orderByDesc('deals.id');

        $deals = $query->get();
        $ledger = $this->ledgerTotals($deals->pluck('id')->all());

        $rows = $deals->map(fn (Deal $deal) => $this->row($deal, $ledger[$deal->id] ?? null))->all();

        if (! empty($filters['status']) && in_array($filters['status'], self::STATUSES, true)) {
            $rows = array_values(array_filter($rows, fn ($r) => $r['status'] === $filters['status']));
        }

        if (! empty($filters['search'])) {
            $needle = mb_strtolower(trim((string) $filters['search']));
            $rows = array_values(array_filter($rows, function ($r) use ($needle) {
                $hay = mb_strtolower(implode(' ', [$r['deal_number'], $r['deal_name'] ?? '', $r['unit_no'], $r['buyer'], $r['seller'], $r['agent']['name'] ?? '']));

                return str_contains($hay, $needle);
            }));
        }

        return $rows;
    }

    public function totals(array $rows): array
    {
        $keys = ['price', 'commission', 'referral', 'net_commission', 'broker_share', 'received', 'bs_received', 'paid_to_broker', 'balance', 'bs_not_received', 'outstanding'];
        $out = ['count' => count($rows)];
        foreach ($keys as $k) {
            $out[$k] = round(array_sum(array_column($rows, $k)), 2);
        }

        return $out;
    }

    /** deal_id => [received, paid] from the ledger. */
    private function ledgerTotals(array $dealIds): array
    {
        if ($dealIds === []) {
            return [];
        }

        $out = [];
        foreach (array_chunk($dealIds, 1000) as $chunk) {
            AccountingEntry::query()
                ->whereIn('deal_id', $chunk)
                ->selectRaw("deal_id,
                    SUM(CASE WHEN type = 'credit' AND category = 'commission_received' THEN amount ELSE 0 END) AS received,
                    SUM(CASE WHEN type = 'debit' AND category = 'broker_payout' THEN amount ELSE 0 END) AS paid")
                ->groupBy('deal_id')
                ->get()
                ->each(function ($r) use (&$out) {
                    $out[(int) $r->deal_id] = ['received' => (float) $r->received, 'paid' => (float) $r->paid];
                });
        }

        return $out;
    }

    private function row(Deal $deal, ?array $ledger): array
    {
        $agent = $deal->responsiblePerson;
        $isRental = $deal->deal_type === 'rental';
        $props = $deal->properties;

        $buyer = DealCommissionSheet::party($deal, $isRental ? 'tenant' : 'buyer');
        $seller = DealCommissionSheet::party($deal, $isRental ? 'landlord' : 'seller');
        $sellerName = $seller
            ? trim($seller->first_name.' '.$seller->last_name)
            : ($deal->deal_type === 'primary' ? DealCommissionSheet::join($props->map(fn ($p) => $p->developer?->name)) : null);

        $price = (float) ($deal->deal_total_amount ?? 0);
        $rate = (float) ($deal->deal_commission ?? 0);
        $gross = round($price * $rate / 100, 2);

        $dist = DealCommissionDistribution::fromDeal($deal);
        $referral = ($dist && ! empty($dist['external_agency']['enabled']))
            ? (float) ($dist['external_agency']['amount'] ?? 0)
            : 0.0;

        $brokerPct = $this->brokerPct($dist, $gross - $referral, $agent);
        $won = $deal->won_date ?? $deal->created_at;

        return [
            'id' => (int) $deal->id,
            'deal_number' => $deal->deal_number,
            'deal_name' => $deal->deal_name ?: null,
            'deal_type' => $deal->deal_type,
            'deal_type_label' => DealCommissionSheet::DEAL_TYPE_LABELS[$deal->deal_type] ?? ucfirst((string) $deal->deal_type),
            'date' => $won ? Carbon::parse($won)->timezone('Asia/Dubai')->toDateString() : null,
            'branch' => $agent ? ($this->branchByUser()[(int) $agent->id] ?? null) : null,
            'team_leader' => $agent?->parent ? ($agent->parent->display_name ?: $agent->parent->name) : null,
            'agent' => $agent ? [
                'id' => (int) $agent->id,
                'name' => $agent->display_name ?: $agent->name,
            ] : null,
            'seller' => $sellerName ?: null,
            'buyer' => $buyer ? trim($buyer->first_name.' '.$buyer->last_name) : null,
            'buyer_phone' => $buyer?->phone,
            'unit_no' => DealCommissionSheet::join($props->map(fn ($p) => $p->unit_no)),
            'price' => round($price, 2),
            'rate' => $rate,
            'broker_pct_source' => $this->brokerPctSource($dist),
        ] + self::compute($price, $rate, $referral, $brokerPct, $ledger['received'] ?? 0.0, $ledger['paid'] ?? 0.0);
    }

    /** Saved split total ÷ net commission, otherwise the agent's profile %. Fraction 0..1. */
    private function brokerPct(?array $dist, float $net, ?User $agent): float
    {
        if ($dist && is_array($dist['agents'] ?? null) && count($dist['agents']) > 0 && $net > 0) {
            $total = (float) ($dist['agents_total_amount'] ?? 0);
            if ($total <= 0) {
                $total = array_sum(array_map(fn ($a) => (float) ($a['amount'] ?? 0), $dist['agents']));
            }
            if ($total > 0) {
                return min(1.0, $total / $net);
            }
        }

        return $agent?->commission_percentage !== null ? ((float) $agent->commission_percentage) / 100 : 0.0;
    }

    private function brokerPctSource(?array $dist): string
    {
        return ($dist && is_array($dist['agents'] ?? null) && count($dist['agents']) > 0) ? 'split' : 'profile';
    }

    private function branchByUser(): array
    {
        if ($this->branchByUser !== null) {
            return $this->branchByUser;
        }

        $map = [];
        foreach (app(OwnerFinancialReport::class)->branches() as $branch) {
            foreach ($branch['user_ids'] as $id) {
                $map[$id] ??= $branch['name'];
            }
        }

        return $this->branchByUser = $map;
    }

    /** Agents (id, name) who have at least one won deal — for filters and the entry form. */
    public function agentOptions(Collection|array $rows): array
    {
        return collect($rows)->pluck('agent')->filter()->unique('id')->sortBy('name')->values()->all();
    }
}
