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

class ReferralClientNameSearchTest extends TestCase
{
    use DatabaseTransactions;

    public function test_search_by_any_part_of_the_name(): void
    {
        $admin = $this->makeUser('super_admin');
        $agent = $this->makeUser('sales');
        $tag = 'Zq'.substr(uniqid(), -6);
        $byLeadName = $this->makeLead($agent, ['lead_name' => "Omar {$tag} Hassan"]);
        $byFirstLast = $this->makeLead($agent, ['lead_name' => '', 'first_name' => 'Mona', 'last_name' => "{$tag}son"]);

        $ids = $this->idsFor($admin, strtolower($tag));
        $this->assertContains($byLeadName->id, $ids);
        $this->assertContains($byFirstLast->id, $ids);

        $this->assertContains($byFirstLast->id, $this->idsFor($admin, "Mona {$tag}"));
        $this->assertSame([], $this->idsFor($admin, 'a'));
    }

    public function test_search_by_the_last_digits_of_the_phone(): void
    {
        if (! Schema::hasColumn('leads', 'work_phone_digits')) {
            $this->markTestSkipped('work_phone_digits is not installed');
        }

        $admin = $this->makeUser('super_admin');
        $agent = $this->makeUser('sales');
        $tail = str_pad((string) random_int(0, 9_999_999), 7, '0', STR_PAD_LEFT);
        $lead = $this->makeLead($agent, ['work_phone' => '+97158'.$tail]);

        $response = $this->search($admin, '8'.$tail);
        $this->assertContains($lead->id, collect($response->json('data'))->pluck('id')->all());
        $this->assertSame('+97158'.$tail, collect($response->json('data'))->firstWhere('id', $lead->id)['phone']);
    }

    public function test_name_search_still_hides_leads_the_user_cannot_see(): void
    {
        $admin = $this->makeUser('super_admin');
        $sales = $this->makeUser('sales');
        $tag = 'Zx'.substr(uniqid(), -6);
        $someoneElses = $this->makeLead($admin, ['lead_name' => "Hidden {$tag}"]);
        $own = $this->makeLead($sales, ['lead_name' => "Mine {$tag}"]);

        $ids = $this->idsFor($sales, $tag);
        $this->assertContains($own->id, $ids);
        $this->assertNotContains($someoneElses->id, $ids);
    }

    private function search(User $user, string $q)
    {
        return $this->withHeader('Authorization', 'Bearer '.JWTAuth::fromUser($user))
            ->getJson('/api/leads/referral-clients?'.http_build_query(['q' => $q]))
            ->assertOk();
    }

    private function idsFor(User $user, string $q): array
    {
        return collect($this->search($user, $q)->json('data'))->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    private function makeUser(string $role): User
    {
        $roleModel = Role::query()->firstOrCreate(['name' => $role, 'guard_name' => 'api']);
        $user = User::factory()->create(['name' => $role.' '.uniqid(), 'status' => 'active']);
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
            'lead_name' => 'Referral Name '.uniqid(),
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
