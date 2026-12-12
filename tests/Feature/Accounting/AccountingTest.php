<?php

namespace Tests\Feature\Accounting;

use App\Models\AccountingEntry;
use App\Models\Deal;
use App\Models\User;
use App\Services\Accounting\AccountantDealsReport;
use App\Support\Brand\BrandContext;
use App\Support\Deals\ClosedDealStages;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class AccountingTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('accounting_entries')) {
            $this->markTestSkipped('accounting_entries not migrated');
        }

        app(BrandContext::class)->set(config('brands.brands.oia'));
    }

    // ---- sheet math (rows of the finance team's Google Sheet) ----

    public function test_compute_matches_sheet_row_with_half_received(): void
    {
        // Row 3: 10,559,400 × 4%, broker 50%, received N/2, paid R − 10,000.
        $r = AccountantDealsReport::compute(10559400, 4, 0, 0.5, 211188, 95594);

        $this->assertEqualsWithDelta(422376, $r['commission'], 0.01);
        $this->assertEqualsWithDelta(422376, $r['net_commission'], 0.01);
        $this->assertEqualsWithDelta(211188, $r['broker_share'], 0.01);
        $this->assertEqualsWithDelta(105594, $r['bs_received'], 0.01);
        $this->assertEqualsWithDelta(10000, $r['balance'], 0.01);
        $this->assertEqualsWithDelta(105594, $r['bs_not_received'], 0.01);
        $this->assertSame('uncollected', $r['status']);
    }

    public function test_compute_subtracts_referral(): void
    {
        // Row 22: 4,105,000 × 6% − referral 41,050.
        $r = AccountantDealsReport::compute(4105000, 6, 41050, 0.5, 102625, 41312.5);

        $this->assertEqualsWithDelta(246300, $r['commission'], 0.01);
        $this->assertEqualsWithDelta(205250, $r['net_commission'], 0.01);
        $this->assertEqualsWithDelta(102625, $r['broker_share'], 0.01);
        $this->assertEqualsWithDelta(51312.5, $r['bs_not_received'], 0.01);
    }

    public function test_compute_status_owed_and_settled(): void
    {
        $owed = AccountantDealsReport::compute(200000, 5, 0, 0.2, 10000, 1500);
        $this->assertSame('owed', $owed['status']);
        $this->assertEqualsWithDelta(500, $owed['balance'], 0.01);

        $settled = AccountantDealsReport::compute(68000, 5, 0, 0.2, 3400, 680);
        $this->assertSame('settled', $settled['status']);
    }

    // ---- access ----

    public function test_only_super_admin_can_use_accounting_api(): void
    {
        foreach (['admin', 'accountant', 'sales'] as $role) {
            $user = $this->makeUser($role);
            $this->asUser($user)->getJson('/api/accounting/deals')->assertForbidden();
            $this->asUser($user)->getJson('/api/accounting/entries')->assertForbidden();
            $this->asUser($user)->postJson('/api/accounting/entries', [
                'entry_date' => '2026-01-01', 'type' => 'credit', 'category' => 'other', 'amount' => 10,
            ])->assertForbidden();
        }
    }

    public function test_view_accountant_page_permission_opens_the_api(): void
    {
        \Spatie\Permission\Models\Permission::findOrCreate(AccountingEntry::PERMISSION, 'api');
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        // Through a role…
        $role = Role::findOrCreate('accountant-page-test-role', 'api');
        $role->givePermissionTo(AccountingEntry::PERMISSION);
        $viaRole = $this->makeUser('sales');
        $viaRole->assignRole($role);
        $this->asUser($viaRole->fresh())->getJson('/api/accounting/deals')->assertOk();

        // …or given to the user directly.
        $direct = $this->makeUser('accountant');
        $this->asUser($direct)->getJson('/api/accounting/entries')->assertForbidden();
        $direct->givePermissionTo(AccountingEntry::PERMISSION);
        $this->asUser($direct->fresh())->getJson('/api/accounting/entries')->assertOk();
        $this->asUser($direct->fresh())->postJson('/api/accounting/entries', [
            'entry_date' => '2026-01-01', 'type' => 'credit', 'category' => 'other', 'amount' => 10,
        ])->assertCreated();

        $this->assertTrue(AccountingEntry::canAccess($direct->fresh()));
        $this->assertFalse(AccountingEntry::canAccess($this->makeUser('admin')));
    }

    // ---- ledger feeds the deal ----

    public function test_ledger_entries_feed_deal_received_paid_and_balance(): void
    {
        $stageId = ClosedDealStages::ids()[0] ?? null;
        if (! $stageId) {
            $this->markTestSkipped('No "won" deal stage seeded');
        }

        $admin = $this->makeUser('super_admin');
        $agent = $this->makeUser('sales');
        $agent->forceFill(['commission_percentage' => 50])->save();

        $deal = Deal::query()->create([
            'deal_type' => 'primary',
            'stage_id' => $stageId,
            'created_by' => $admin->id,
            'added_by' => $admin->id,
            'responsible_person_id' => $agent->id,
            'deal_total_amount' => 10559400,
            'deal_commission' => 4,
        ]);

        $post = fn (array $body) => $this->asUser($admin)->postJson('/api/accounting/entries', $body + [
            'entry_date' => '2026-01-10', 'deal_id' => $deal->id,
        ])->assertCreated();

        $post(['type' => 'credit', 'category' => 'commission_received', 'amount' => 211188]);
        $post(['type' => 'debit', 'category' => 'broker_payout', 'amount' => 95594]); // agent filled from the deal

        $res = $this->asUser($admin)->getJson('/api/accounting/deals/'.$deal->id)->assertOk();
        $row = $res->json('data.row');

        $this->assertEqualsWithDelta(422376, $row['net_commission'], 0.01);
        $this->assertEqualsWithDelta(211188, $row['received'], 0.01);
        $this->assertEqualsWithDelta(105594, $row['bs_received'], 0.01);
        $this->assertEqualsWithDelta(95594, $row['paid_to_broker'], 0.01);
        $this->assertEqualsWithDelta(10000, $row['balance'], 0.01);
        $this->assertEqualsWithDelta(105594, $row['bs_not_received'], 0.01);
        $this->assertCount(1, $res->json('data.received_entries'));
        $this->assertCount(1, $res->json('data.paid_entries'));

        $this->assertSame($agent->id, AccountingEntry::query()->where('category', 'broker_payout')->where('deal_id', $deal->id)->value('user_id'));

        // Agent page: balance = BS on received − payouts.
        $this->asUser($admin)->getJson('/api/accounting/agents/'.$agent->id)
            ->assertOk()
            ->assertJsonPath('data.profile.id', $agent->id)
            ->assertJsonPath('data.summary.won_deals', 1);
        $summary = $this->asUser($admin)->getJson('/api/accounting/agents/'.$agent->id)->json('data.summary');
        $this->assertEqualsWithDelta(10000, $summary['balance'], 0.01);
    }

    public function test_running_balance_over_debits_and_credits(): void
    {
        $admin = $this->makeUser('super_admin');
        $note = 'rb-test-'.uniqid();

        foreach ([
            ['2026-02-01', 'credit', 1000],
            ['2026-02-02', 'debit', 300],
            ['2026-02-03', 'credit', 50.5],
        ] as [$date, $type, $amount]) {
            $this->asUser($admin)->postJson('/api/accounting/entries', [
                'entry_date' => $date, 'type' => $type, 'category' => $type === 'credit' ? 'other' : 'expense',
                'amount' => $amount, 'note' => $note,
            ])->assertCreated();
        }

        $res = $this->asUser($admin)->getJson('/api/accounting/entries?search='.$note)->assertOk();
        $items = $res->json('data.items');

        $this->assertCount(3, $items);
        // Newest first.
        $this->assertEqualsWithDelta(750.5, $items[0]['running_balance'], 0.01);
        $this->assertEqualsWithDelta(700, $items[1]['running_balance'], 0.01);
        $this->assertEqualsWithDelta(1000, $items[2]['running_balance'], 0.01);
        $this->assertEqualsWithDelta(750.5, $res->json('data.summary.balance'), 0.01);
    }

    public function test_ledger_and_agent_statement_export_excel(): void
    {
        $admin = $this->makeUser('super_admin');
        $agent = $this->makeUser('sales');
        $note = 'export-test-'.uniqid();

        foreach ([['credit', 'other', 1000], ['debit', 'broker_payout', 400]] as [$type, $cat, $amount]) {
            $this->asUser($admin)->postJson('/api/accounting/entries', [
                'entry_date' => '2026-03-01', 'type' => $type, 'category' => $cat, 'amount' => $amount,
                'user_id' => $agent->id, 'note' => $note,
            ])->assertCreated();
        }

        $ledger = $this->asUser($admin)->get('/api/accounting/entries/export?search='.$note)->assertOk();
        $this->assertStringContainsString('spreadsheetml', (string) $ledger->headers->get('content-type'));
        $sheet = $this->readXlsx($ledger)->getSheetByName('Ledger');
        $this->assertSame('Balance', $sheet->getCell('I1')->getValue());
        $this->assertEqualsWithDelta(600, (float) $sheet->getCell('I4')->getValue(), 0.01); // totals row balance

        $statement = $this->asUser($admin)->get('/api/accounting/agents/'.$agent->id.'/export')->assertOk();
        $book = $this->readXlsx($statement);
        $this->assertSame(['Summary', 'Statement', 'Won deals'], $book->getSheetNames());
        $this->assertEqualsWithDelta(400, (float) $book->getSheetByName('Statement')->getCell('F3')->getValue(), 0.01);

        $other = $this->makeUser('accountant');
        $this->asUser($other)->get('/api/accounting/entries/export')->assertForbidden();
        $this->asUser($other)->get('/api/accounting/agents/'.$agent->id.'/export')->assertForbidden();
    }

    private function readXlsx($response): \PhpOffice\PhpSpreadsheet\Spreadsheet
    {
        $path = tempnam(sys_get_temp_dir(), 'acc').'.xlsx';
        $base = $response->baseResponse;
        file_put_contents($path, $base instanceof \Symfony\Component\HttpFoundation\BinaryFileResponse
            ? file_get_contents($base->getFile()->getPathname())
            : $response->streamedContent());
        $book = \PhpOffice\PhpSpreadsheet\IOFactory::load($path);
        @unlink($path);

        return $book;
    }

    public function test_entry_validation(): void
    {
        $admin = $this->makeUser('super_admin');

        $this->asUser($admin)->postJson('/api/accounting/entries', [
            'entry_date' => '2026-02-01', 'type' => 'credit', 'category' => 'other', 'amount' => 0,
        ])->assertStatus(422);

        $this->asUser($admin)->postJson('/api/accounting/entries', [
            'entry_date' => '2026-02-01', 'type' => 'sideways', 'category' => 'other', 'amount' => 5,
        ])->assertStatus(422);
    }

    public function test_entries_are_company_scoped(): void
    {
        $admin = $this->makeUser('super_admin');
        $note = 'brand-test-'.uniqid();

        app(BrandContext::class)->set(config('brands.brands.luxvant'));
        AccountingEntry::query()->create([
            'entry_date' => '2026-02-01', 'type' => 'credit', 'category' => 'other', 'amount' => 99, 'note' => $note,
        ]);
        $this->assertSame('luxvant', AccountingEntry::query()->where('note', $note)->value('brand_key'));

        app(BrandContext::class)->set(config('brands.brands.oia'));
        $this->assertSame(0, AccountingEntry::query()->where('note', $note)->count());
    }

    private function makeUser(string $role): User
    {
        Role::findOrCreate($role, 'api');
        $user = User::factory()->create(['status' => 'active', 'password' => bcrypt('password')]);
        $user->assignRole($role);

        return $user->fresh();
    }

    private function asUser(User $user)
    {
        return $this->withHeader('Authorization', 'Bearer '.JWTAuth::fromUser($user));
    }
}
