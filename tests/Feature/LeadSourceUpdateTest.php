<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\Stage;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Role;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class LeadSourceUpdateTest extends TestCase
{
    use DatabaseTransactions;

    public function test_super_admin_can_set_other_referral_and_switch_back(): void
    {
        $admin = $this->makeUser('super_admin');
        $lead = $this->makeLead($admin, ['lead_source' => 'Website']);

        $this->asUser($admin)->patchJson("/api/leads/{$lead->id}/source", [
            'lead_source' => 'referral',
            'referral_type' => 'other',
            'source_client_name' => 'Ali Referrer',
            'source_client_phone' => '+971501234567',
        ])->assertOk()->assertJsonFragment(['source_client_name' => 'Ali Referrer']);

        $lead->refresh();
        $this->assertSame('referral', $lead->lead_source);
        $this->assertSame('+971501234567', $lead->source_client_phone);

        // Back to a source from the sources table; an unknown one is refused.
        $this->asUser($admin)->patchJson("/api/leads/{$lead->id}/source", [
            'lead_source' => 'Not A Real Source '.uniqid(),
        ])->assertStatus(422);

        $known = \App\Models\Source::query()->value('name');
        if (! $known) {
            $this->markTestSkipped('No sources in the table.');
        }

        $this->asUser($admin)->patchJson("/api/leads/{$lead->id}/source", [
            'lead_source' => $known,
        ])->assertOk();

        $lead->refresh();
        $this->assertSame($known, $lead->lead_source);
        $this->assertNull($lead->source_client_name);
        $this->assertNull($lead->source_relation);
    }

    public function test_existing_client_referral_is_stored_on_source_relation(): void
    {
        $admin = $this->makeUser('super_admin');
        $referrer = $this->makeLead($admin, ['lead_name' => 'Referrer Client', 'work_phone' => '+971500000001']);
        $lead = $this->makeLead($admin, ['lead_source' => 'Website']);

        $this->asUser($admin)->patchJson("/api/leads/{$lead->id}/source", [
            'lead_source' => 'referral',
            'referral_type' => 'existing',
            'source_client_id' => $referrer->id,
        ])->assertOk()->assertJsonFragment(['is_existing_client_referral' => true]);

        $lead->refresh();
        $this->assertSame(Lead::existingClientRelation($referrer->id), $lead->source_relation);
        $this->assertSame('Referrer Client', $lead->source_client_name);
    }

    public function test_other_referral_requires_name_and_phone(): void
    {
        $admin = $this->makeUser('super_admin');
        $lead = $this->makeLead($admin, ['lead_source' => 'Website']);

        $this->asUser($admin)->patchJson("/api/leads/{$lead->id}/source", [
            'lead_source' => 'referral',
            'referral_type' => 'other',
        ])->assertStatus(422);
    }

    public function test_sales_cannot_change_the_source(): void
    {
        $sales = $this->makeUser('sales');
        $lead = $this->makeLead($sales, ['lead_source' => 'Website']);

        $this->asUser($sales)->patchJson("/api/leads/{$lead->id}/source", [
            'lead_source' => 'referral',
            'referral_type' => 'other',
            'source_client_name' => 'X',
            'source_client_phone' => '+971501234567',
        ])->assertForbidden();

        $this->assertSame('Website', $lead->fresh()->lead_source);
    }

    private function asUser(User $user)
    {
        return $this->withHeader('Authorization', 'Bearer '.JWTAuth::fromUser($user));
    }

    private function makeLead(User $owner, array $attributes = []): Lead
    {
        $stageId = Stage::query()->where('stage_type', 'lead')->where('id', '!=', 10)->value('id');
        if (! $stageId) {
            $this->markTestSkipped('No lead stage.');
        }

        return Lead::withoutEvents(fn () => Lead::query()->create(array_merge([
            'lead_name' => 'Source Lead '.uniqid(),
            'first_name' => 'Source',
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
}
