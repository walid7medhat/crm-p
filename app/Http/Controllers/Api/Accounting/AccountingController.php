<?php

namespace App\Http\Controllers\Api\Accounting;

use App\Exports\AccountantDealsExport;
use App\Exports\AccountingLedgerExport;
use App\Exports\AgentStatementExport;
use Illuminate\Support\Str;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Accounting\AccountingEntryRequest;
use App\Models\AccountingEntry;
use App\Models\Deal;
use App\Models\User;
use App\Services\Accounting\AccountantDealsReport;
use App\Services\Accounting\AccountingLedger;
use App\Services\Accounting\AgentAccountingProfile;
use App\Services\Reports\OwnerFinancialReport;
use App\Support\Brand\BrandIsolation;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Accountant page — super_admin only (route middleware role:super_admin).
 * Deals / ledger / agents are all company-scoped by BrandScope.
 */
class AccountingController extends Controller
{
    private const DEAL_FILTERS = ['from', 'to', 'deal_type', 'branch_id', 'agent_id', 'status', 'search'];
    private const LEDGER_FILTERS = ['agent_id', 'deal_id', 'category', 'type', 'from', 'to', 'search'];

    public function __construct(
        private AccountantDealsReport $report,
        private AccountingLedger $ledger,
    ) {
    }

    /** Filter + form options: agents with won deals, branches, categories, won deals. */
    public function options()
    {
        $rows = $this->report->rows();

        return ApiResponse::success([
            'agents' => $this->report->agentOptions($rows),
            'branches' => collect(app(OwnerFinancialReport::class)->branches())
                ->map(fn ($b) => ['id' => $b['id'], 'name' => $b['name']])->values(),
            'categories' => collect(AccountingEntry::CATEGORIES)
                ->map(fn ($v, $k) => ['value' => $k, 'label' => $v[0], 'type' => $v[1]])->values(),
            'deals' => collect($rows)->map(fn ($r) => [
                'id' => $r['id'],
                'label' => AccountingLedger::dealLabel($r['deal_name'], $r['unit_no'], $r['deal_number'], $r['id']),
                'hint' => implode(' · ', array_filter([$r['agent']['name'] ?? null, $r['deal_number']])),
                'agent_id' => $r['agent']['id'] ?? null,
            ])->values(),
        ]);
    }

    public function deals(Request $request)
    {
        $rows = $this->report->rows($request->only(self::DEAL_FILTERS));

        return ApiResponse::success([
            'rows' => $rows,
            'totals' => $this->report->totals($rows),
        ]);
    }

    public function export(Request $request)
    {
        $rows = $this->report->rows($request->only(self::DEAL_FILTERS));

        return Excel::download(new AccountantDealsExport($rows), 'accountant-deals-'.now()->format('Y-m-d').'.xlsx');
    }

    /** One deal's accounting block (deal → commission section). */
    public function deal(int $deal)
    {
        $row = $this->report->rows(['deal_id' => $deal])[0] ?? null;
        if (! $row) {
            // Not won (yet) or not in this company: still allow recording against it.
            if (! Deal::query()->whereKey($deal)->exists()) {
                return ApiResponse::error('Deal not found', 404);
            }
        }

        $entries = $this->ledger->entries(['deal_id' => $deal], 200);

        return ApiResponse::success([
            'row' => $row,
            'is_won' => $row !== null,
            'received_entries' => array_values(array_filter($entries['items'], fn ($e) => $e['type'] === 'credit' && $e['category'] === 'commission_received')),
            'paid_entries' => array_values(array_filter($entries['items'], fn ($e) => $e['type'] === 'debit' && $e['category'] === 'broker_payout')),
        ]);
    }

    public function entries(Request $request)
    {
        $perPage = min(200, max(10, (int) $request->input('per_page', 50)));

        return ApiResponse::success($this->ledger->entries(
            $request->only(self::LEDGER_FILTERS),
            $perPage,
            (int) $request->input('page', 1)
        ));
    }

    /** Ledger → Excel with the same filters as the Ledger tab (all pages, oldest first). */
    public function exportEntries(Request $request)
    {
        $entries = $this->ledger->all($request->only(self::LEDGER_FILTERS));

        return Excel::download(new AccountingLedgerExport($entries), 'ledger-'.now()->format('Y-m-d').'.xlsx');
    }

    /** Agent page → Excel: Summary, Statement, Won deals. */
    public function exportAgent(Request $request, int $user, AgentAccountingProfile $profile)
    {
        $agent = BrandIsolation::constrainUsers(User::query())->whereKey($user)->first();
        if (! $agent) {
            return ApiResponse::error('Agent not found', 404);
        }

        $data = $profile->build($agent, $request->only(['from', 'to', 'deal_type']));
        $entries = $this->ledger->all(['agent_id' => $agent->id]);
        $name = Str::slug($data['profile']['name'] ?: 'agent') ?: 'agent';

        return Excel::download(new AgentStatementExport($data, $entries), 'statement-'.$name.'-'.now()->format('Y-m-d').'.xlsx');
    }

    public function store(AccountingEntryRequest $request)
    {
        $data = $this->validatedScoped($request);
        if ($data instanceof \Illuminate\Http\JsonResponse) {
            return $data;
        }

        $entry = AccountingEntry::create($data + ['created_by' => $request->user()->id]);
        $entry->load(['deal:id,deal_number,deal_name', 'deal.properties:id,deal_id,unit_no,sort_order', 'agent:id,name,display_name', 'creator:id,name,display_name']);

        return ApiResponse::success($this->ledger->present($entry), 'Entry added', 201);
    }

    public function update(AccountingEntryRequest $request, int $entry)
    {
        $model = AccountingEntry::query()->find($entry);
        if (! $model) {
            return ApiResponse::error('Entry not found', 404);
        }

        $data = $this->validatedScoped($request);
        if ($data instanceof \Illuminate\Http\JsonResponse) {
            return $data;
        }

        $model->update($data);
        $model->load(['deal:id,deal_number,deal_name', 'deal.properties:id,deal_id,unit_no,sort_order', 'agent:id,name,display_name', 'creator:id,name,display_name']);

        return ApiResponse::success($this->ledger->present($model), 'Entry updated');
    }

    public function destroy(int $entry)
    {
        $model = AccountingEntry::query()->find($entry);
        if (! $model) {
            return ApiResponse::error('Entry not found', 404);
        }
        $model->delete();

        return ApiResponse::success(null, 'Entry deleted');
    }

    public function restore(int $entry)
    {
        $model = AccountingEntry::onlyTrashed()->find($entry);
        if (! $model) {
            return ApiResponse::error('Entry not found', 404);
        }
        $model->restore();

        return ApiResponse::success(null, 'Entry restored');
    }

    public function agent(Request $request, int $user, AgentAccountingProfile $profile)
    {
        $agent = BrandIsolation::constrainUsers(User::query())->whereKey($user)->first();
        if (! $agent) {
            return ApiResponse::error('Agent not found', 404);
        }

        return ApiResponse::success($profile->build($agent, $request->only(['from', 'to', 'deal_type'])));
    }

    /**
     * Validated data, with the deal and agent re-checked against this company
     * (exists: rules alone would accept another company's ids).
     */
    private function validatedScoped(AccountingEntryRequest $request)
    {
        $data = $request->validated();

        if (! empty($data['deal_id']) && ! Deal::query()->whereKey($data['deal_id'])->exists()) {
            return ApiResponse::error('Deal not found', 422);
        }
        if (! empty($data['user_id']) && ! BrandIsolation::constrainUsers(User::query())->whereKey($data['user_id'])->exists()) {
            return ApiResponse::error('Agent not found', 422);
        }

        // A broker payout on a deal with no agent picked goes to the deal's agent.
        if (empty($data['user_id']) && ! empty($data['deal_id']) && $data['category'] === 'broker_payout') {
            $data['user_id'] = Deal::query()->whereKey($data['deal_id'])->value('responsible_person_id');
        }

        return $data;
    }
}
