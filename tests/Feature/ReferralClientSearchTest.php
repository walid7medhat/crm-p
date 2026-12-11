<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\Stage;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class ReferralClientSearchTest extends TestCase
{
    use DatabaseTransactions;

    public function test_search_finds_other_agents_clients_in_either_phone_shape(): void
    {
        if (! Schema::hasColumn('leads', 'work_phone_digits')) {
            $this->markTestSkipped('work_phone_digits is not installed');
        }

        $admin = $this->makeUser('super_admin');
        $agent = $this->makeUser('sales');
        $national = $this->uniqueMobile();
        $international = '+971'.substr($national, 1);

        $storedInternational = $this->makeLead($agent, [
            'lead_name' => 'Intl Referrer',
            'work_phone' => $international,
        ]);
        $storedLocal = $this->makeLead($agent, [
            'lead_name' => 'Local Referrer',
            'work_phone' => $this->uniqueMobile(),
        ]);
        $onWhatsapp = $this->makeLead($agent, [
            'lead_name' => 'WhatsApp Referrer',
            'work_phone' => null,
            'whatsapp_number' => '+971'.substr($this->uniqueMobile(), 1),
        ]);

        $fromLocal = $this->idsFor($admin, $national);
        $this->assertContains($storedInternational->id, $fromLocal, 'Local 05 search missed a +971 number');

        $fromIntl = $this->idsFor($admin, '+971 '.substr($storedLocal->work_phone, 1, 2).' '.substr($storedLocal->work_phone, 3));
        $this->assertContains($storedLocal->id, $fromIntl, '+971 search missed a local 05 number');

        $whatsappDigits = Lead::phoneDigits($onWhatsapp->whatsapp_number);
        $this->assertContains($onWhatsapp->id, $this->idsFor($admin, '0'.substr($whatsappDigits, 3)));

        $this->assertSame([], $this->idsFor($admin, '05'));
    }

    public function test_search_hides_leads_the_user_cannot_see_and_the_lead_being_edited(): void
    {
        if (! Schema::hasColumn('leads', 'work_phone_digits')) {
            $this->markTestSkipped('work_phone_digits is not installed');
        }

        $admin = $this->makeUser('super_admin');
        $sales = $this->makeUser('sales');
        $national = $this->uniqueMobile();

        $someoneElses = $this->makeLead($admin, ['work_phone' => '+971'.substr($national, 1)]);
        $own = $this->makeLead($sales, ['work_phone' => $national]);

        $asSales = $this->idsFor($sales, $national);
        $this->assertContains($own->id, $asSales);
        $this->assertNotContains($someoneElses->id, $asSales);

        $exceptOwn = $this->idsFor($sales, $national, $own->id);
        $this->assertNotContains($own->id, $exceptOwn);
    }

    private function idsFor(User $user, string $phone, ?int $except = null): array
    {
        $query = ['phone' => $phone];
        if ($except) {
            $query['except'] = $except;
        }

        $response = $this->withHeader('Authorization', 'Bearer '.JWTAuth::fromUser($user))
            ->getJson('/api/leads/referral-clients?'.http_build_query($query));

        $response->assertOk();

        return collect($response->json('data'))->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    private function uniqueMobile(): string
    {
        return '058'.str_pad((string) random_int(0, 9_999_999), 7, '0', STR_PAD_LEFT);
    }

    private function makeUser(string $role): User
    {
        $roleModel = Role::query()->firstOrCreate(['name' => $role, 'guard_name' => 'api']);

        $user = User::factory()->create([
            'name' => $role.' '.uniqid(),
            'status' => 'active',
        ]);
        $user->assignRole($roleModel);

        return $user->fresh();
    }

    private function makeLead(User $owner, array $attributes = []): Lead
    {
        $stageId = Stage::query()->where('stage_type', 'lead')->where('id', '!=', 10)->value('id');
        if (! $stageId) {
            $this->markTestSkipped('No lead stage.');
        }

        return Lead::withoutEvents(fn () => Lead::query()->create(array_merge([
            'lead_name' => 'Referral Search '.uniqid(),
            'first_name' => 'Referral',
            'stage_id' => $stageId,
            'responsible_person_id' => $owner->id,
            'added_by' => $owner->id,
            'assignment_hold' => 0,
            'available_to_everyone' => 0,
            'no_answer_count' => 0,
            'lead_pool_visits' => 0,
            'notified_revert' => 0,
        ], $attributes)));
    }
}
