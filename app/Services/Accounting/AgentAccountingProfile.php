<?php

namespace App\Services\Accounting;

use App\Models\AccountingEntry;
use App\Models\User;
use App\Services\Reports\OwnerFinancialReport;
use Illuminate\Support\Carbon;

/**
 * Everything the Accountant → agent page shows: info card, balance, won deals,
 * statement (debit / credit / balance) and simple analytics.
 */
class AgentAccountingProfile
{
    public function __construct(
        private AccountantDealsReport $report,
        private AccountingLedger $ledger,
    ) {
    }

    public function build(User $agent, array $filters = []): array
    {
        $agent->loadMissing(['parent:id,name,display_name', 'employeeProfile', 'roles:id,name']);

        $rows = $this->report->rows(['agent_id' => $agent->id] + array_intersect_key($filters, array_flip(['from', 'to', 'deal_type'])));
        $statement = $this->ledger->entries(['agent_id' => $agent->id], 500);

        $paid = (float) AccountingEntry::query()
            ->where('user_id', $agent->id)
            ->where('type', AccountingEntry::TYPE_DEBIT)
            ->where('category', 'broker_payout')
            ->sum('amount');

        $earned = array_sum(array_column($rows, 'broker_share'));
        $bsReceived = array_sum(array_column($rows, 'bs_received'));

        return [
            'profile' => $this->profile($agent),
            'summary' => [
                'won_deals' => count($rows),
                'broker_share' => round($earned, 2),
                'bs_received' => round($bsReceived, 2),
                'paid' => round($paid, 2),
                'balance' => round($bsReceived - $paid, 2),
                'bs_not_received' => round(array_sum(array_column($rows, 'bs_not_received')), 2),
                'credits' => $statement['summary']['credits'],
                'debits' => $statement['summary']['debits'],
            ],
            'deals' => $rows,
            'totals' => $this->report->totals($rows),
            'entries' => $statement['items'],
            'analytics' => $this->analytics($agent, $rows, $paid),
        ];
    }

    private function profile(User $agent): array
    {
        $branchName = null;
        foreach (app(OwnerFinancialReport::class)->branches() as $branch) {
            if (in_array((int) $agent->id, $branch['user_ids'], true)) {
                $branchName = $branch['name'];
                break;
            }
        }

        $joined = $agent->employeeProfile?->joining_date ?? $agent->created_at;

        return [
            'id' => (int) $agent->id,
            'name' => $agent->display_name ?: $agent->name,
            'avatar' => $agent->avatar ? asset('storage/'.$agent->avatar) : null,
            'email' => $agent->email,
            'phone' => $agent->phone,
            'status' => $agent->status,
            'role' => $agent->roles->pluck('name')->map(fn ($r) => str_replace('_', ' ', $r))->first(),
            'employee_code' => $agent->employeeProfile?->employee_code,
            'joined' => $joined ? Carbon::parse($joined)->toDateString() : null,
            'team_leader' => $agent->parent ? ($agent->parent->display_name ?: $agent->parent->name) : null,
            'branch' => $branchName,
            'commission_percentage' => $agent->commission_percentage !== null ? (float) $agent->commission_percentage : null,
        ];
    }

    private function analytics(User $agent, array $rows, float $paid): array
    {
        // Earned (broker share by won month) vs paid (payout debits by entry month).
        $months = [];
        foreach ($rows as $r) {
            if (! $r['date']) {
                continue;
            }
            $m = substr($r['date'], 0, 7);
            $months[$m]['earned'] = ($months[$m]['earned'] ?? 0) + $r['broker_share'];
        }
        AccountingEntry::query()
            ->where('user_id', $agent->id)
            ->where('category', 'broker_payout')
            ->where('type', AccountingEntry::TYPE_DEBIT)
            ->selectRaw("DATE_FORMAT(entry_date, '%Y-%m') AS m, SUM(amount) AS total")
            ->groupBy('m')
            ->get()
            ->each(function ($r) use (&$months) {
                $months[$r->m]['paid'] = ($months[$r->m]['paid'] ?? 0) + (float) $r->total;
            });
        ksort($months);
        $monthly = [];
        foreach (array_slice($months, -12, null, true) as $m => $v) {
            $monthly[] = ['month' => $m, 'earned' => round($v['earned'] ?? 0, 2), 'paid' => round($v['paid'] ?? 0, 2)];
        }
        $best = collect($monthly)->sortByDesc('earned')->first();

        $types = [];
        $typeCounts = [];
        foreach ($rows as $r) {
            $types[$r['deal_type_label']] = ($types[$r['deal_type_label']] ?? 0) + $r['broker_share'];
            $typeCounts[$r['deal_type_label']] = ($typeCounts[$r['deal_type_label']] ?? 0) + 1;
        }
        arsort($types);

        // Days from the won date to the first payout on that deal.
        $firstPayout = AccountingEntry::query()
            ->where('category', 'broker_payout')
            ->whereIn('deal_id', array_column($rows, 'id') ?: [0])
            ->selectRaw('deal_id, MIN(entry_date) AS first_date')
            ->groupBy('deal_id')
            ->pluck('first_date', 'deal_id');
        $days = [];
        foreach ($rows as $r) {
            if ($r['date'] && isset($firstPayout[$r['id']])) {
                $days[] = Carbon::parse($r['date'])->diffInDays(Carbon::parse($firstPayout[$r['id']]), false);
            }
        }

        $count = count($rows);
        $net = array_sum(array_column($rows, 'net_commission'));
        $received = array_sum(array_column($rows, 'received'));
        $bsReceived = array_sum(array_column($rows, 'bs_received'));

        return [
            'monthly' => $monthly,
            'type_mix' => collect($types)->map(fn ($v, $k) => ['type' => $k, 'broker_share' => round($v, 2), 'deals' => $typeCounts[$k] ?? 0])->values()->all(),
            'avg_deal_size' => $count ? round(array_sum(array_column($rows, 'price')) / $count, 2) : null,
            'avg_commission_rate' => $count ? round(array_sum(array_column($rows, 'rate')) / $count, 2) : null,
            'collection_rate' => $net > 0 ? round($received / $net, 4) : null,
            'payout_rate' => $bsReceived > 0 ? round($paid / $bsReceived, 4) : null,
            'avg_days_to_payout' => $days ? (int) round(array_sum($days) / count($days)) : null,
            'best_month' => $best && $best['earned'] > 0 ? $best['month'] : null,
            ...$this->rank($agent),
        ];
    }

    /** Rank among agents by total broker share on won deals. */
    private function rank(User $agent): array
    {
        $byAgent = [];
        foreach ($this->report->rows() as $r) {
            if ($r['agent']) {
                $byAgent[$r['agent']['id']] = ($byAgent[$r['agent']['id']] ?? 0) + $r['broker_share'];
            }
        }
        arsort($byAgent);
        $pos = array_search((int) $agent->id, array_keys($byAgent), true);

        return [
            'rank' => $pos === false ? null : $pos + 1,
            'rank_of' => count($byAgent),
        ];
    }
}
