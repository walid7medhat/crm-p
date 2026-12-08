<?php

namespace Tests\Feature;

use App\Helpers\LeadHistoryHelper;
use App\Models\Deal;
use App\Models\Lead;
use App\Models\LeadHistory;
use App\Models\OwnerPulseAcknowledgement;
use App\Models\OwnerPulseEvent;
use App\Models\Stage;
use App\Models\User;
use App\Services\OwnerPulse\OwnerPulseRecorder;
use App\Support\OwnerPulse\OwnerPulseAccess;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class OwnerPulseTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        OwnerPulseEvent::query()->delete();
        OwnerPulseAcknowledgement::query()->delete();
    }

    public function test_every_super_admin_can_read_owner_pulse(): void
    {
        $owner = $this->makeUser('super_admin');
        $otherAdmin = $this->makeUser('super_admin');
        $agent = $this->makeUser('sales');
        config(['owner_pulse.owner_user_id' => $owner->id]);

        $this->asUser($otherAdmin)->getJson('/api/owner-pulse')->assertOk();
        $this->asUser($owner)->getJson('/api/owner-pulse/pending')->assertOk()->assertJsonPath('data.count', 0);
        $this->asUser($agent)->getJson('/api/owner-pulse/pending')->assertForbidden();

        config(['owner_pulse.owner_user_id' => $agent->id]);
        $this->asUser($agent)->getJson('/api/owner-pulse')->assertOk();
    }

    public function test_closing_is_separate_for_super_admin_and_user_30(): void
    {
        $admin = $this->makeUser('super_admin');
        $owner = $this->makeUser('sales');
        $agent = $this->makeUser('sales');
        config(['owner_pulse.owner_user_id' => $owner->id]);

        $stages = $this->stages();
        $lead = $this->lead($agent, $stages['new'], ['lead_name' => 'Shared Lead']);
        LeadHistoryHelper::log($lead->id, ['action' => 'created', 'name' => 'Shared Lead'], $agent->id);

        $adminView = $this->asUser($admin)->getJson('/api/owner-pulse')->assertOk();
        $ownerView = $this->asUser($owner)->getJson('/api/owner-pulse')->assertOk();
        $adminView->assertJsonPath('data.counts.new', 1);
        $ownerView->assertJsonPath('data.counts.new', 1);

        $this->asUser($admin)->postJson('/api/owner-pulse/acknowledge', [
            'snapshot_at' => $adminView->json('data.snapshot_at'),
            'through_event_id' => $adminView->json('data.through_event_id'),
        ])->assertOk();

        $this->asUser($admin)->getJson('/api/owner-pulse')->assertOk()->assertJsonPath('data.pending_count', 0);
        $this->asUser($owner)->getJson('/api/owner-pulse')->assertOk()->assertJsonPath('data.counts.new', 1);

        $this->asUser($owner)->postJson('/api/owner-pulse/acknowledge', [
            'snapshot_at' => $ownerView->json('data.snapshot_at'),
            'through_event_id' => $ownerView->json('data.through_event_id'),
        ])->assertOk();

        $this->asUser($owner)->getJson('/api/owner-pulse')->assertOk()->assertJsonPath('data.pending_count', 0);

        $later = $this->lead($agent, $stages['new'], ['lead_name' => 'After Both Closed']);
        LeadHistoryHelper::log($later->id, ['action' => 'created', 'name' => 'After Both Closed'], $agent->id);

        $this->asUser($owner)->getJson('/api/owner-pulse')->assertOk()
            ->assertJsonPath('data.counts.new', 1)
            ->assertJsonPath('data.sections.0.items.0.client_name', 'After Both Closed');
        $this->asUser($admin)->getJson('/api/owner-pulse')->assertOk()
            ->assertJsonPath('data.counts.new', 1);
    }

    public function test_briefing_tracks_stage_events_and_acknowledgement(): void
    {
        $owner = $this->makeUser('super_admin');
        $agent = $this->makeUser('sales');
        config(['owner_pulse.owner_user_id' => $owner->id]);

        $stages = $this->stages();
        $lead = $this->lead($agent, $stages['new'], [
            'lead_name' => 'Nora Hassan',
            'work_phone' => '+971500000111',
            'lead_source' => 'Website',
            'budget' => 2500000,
            'bedrooms' => '2',
            'property_status' => 'off_plan',
            'interaction_result' => 'no_answer',
            'branch' => 'Dubai',
        ]);

        LeadHistoryHelper::log($lead->id, ['action' => 'created', 'name' => $lead->lead_name], $agent->id);
        LeadHistoryHelper::log($lead->id, [
            'action' => 'stage_changed',
            'old_stage' => 'New',
            'new_stage' => 'Contacted',
            'old_stage_id' => $stages['new']->id,
            'new_stage_id' => $stages['contacted']->id,
        ], $agent->id);
        Lead::withoutEvents(fn () => $lead->update([
            'stage_id' => $stages['qualified']->id,
            'interaction_result' => 'answered',
        ]));
        LeadHistoryHelper::log($lead->id, [
            'action' => 'stage_changed',
            'old_stage' => 'Contacted',
            'new_stage' => 'Qualified',
            'new_stage_id' => $stages['qualified']->id,
        ], $agent->id);

        $dealStage = Stage::query()->firstOrCreate(
            ['name' => 'Deal Open', 'stage_type' => 'deal'],
            ['order' => 1, 'deal_type' => 'primary']
        );
        $deal = Deal::withoutEvents(fn () => Deal::query()->create([
            'lead_id' => $lead->id,
            'deal_number' => 'OP-'.$lead->id,
            'deal_type' => 'primary',
            'stage_id' => $dealStage->id,
            'deal_total_amount' => 1800000,
            'currency' => 'AED',
            'created_by' => $owner->id,
            'added_by' => $owner->id,
            'responsible_person_id' => $agent->id,
        ]));
        Lead::withoutEvents(fn () => $lead->update([
            'stage_id' => $stages['converted']->id,
            'converted_to_deal_id' => $deal->id,
            'status_lead' => 'converted',
        ]));
        LeadHistoryHelper::log($lead->id, [
            'action' => 'stage_changed',
            'old_stage' => 'Qualified',
            'new_stage' => 'Converted',
            'new_stage_id' => $stages['converted']->id,
        ], $agent->id);

        $this->assertSame(4, OwnerPulseEvent::query()->where('lead_id', $lead->id)->count());

        $response = $this->asUser($owner)->getJson('/api/owner-pulse')->assertOk();
        $response->assertJsonPath('data.counts.new', 1);
        $response->assertJsonPath('data.counts.contacted', 1);
        $response->assertJsonPath('data.counts.qualified', 1);
        $response->assertJsonPath('data.counts.converted', 1);
        $response->assertJsonPath('data.pending_count', 4);

        $contacted = collect($response->json('data.sections'))->firstWhere('key', 'contacted');
        $this->assertSame('No Answer', $contacted['items'][0]['contact_outcome']);
        $this->assertSame('Nora Hassan', $contacted['items'][0]['client_name']);

        $qualified = collect($response->json('data.sections'))->firstWhere('key', 'qualified');
        $this->assertSame('AED 2,500,000', $qualified['items'][0]['budget']);
        $this->assertStringContainsString('2', (string) $qualified['items'][0]['requirement_summary']);

        $converted = collect($response->json('data.sections'))->firstWhere('key', 'converted');
        $this->assertSame('OP-'.$lead->id, $converted['items'][0]['deal_number']);
        $this->assertSame('AED 1,800,000', $converted['items'][0]['deal_value']);

        $detail = $this->asUser($owner)->getJson('/api/owner-pulse/leads/'.$lead->id)->assertOk();
        $detail->assertJsonPath('data.phone', '+971500000111');
        $detail->assertJsonPath('data.source', 'Website');
        $this->assertNotEmpty($detail->json('data.requirements'));

        $this->asUser($owner)->postJson('/api/owner-pulse/acknowledge', [
            'snapshot_at' => $response->json('data.snapshot_at'),
            'through_event_id' => $response->json('data.through_event_id'),
        ])->assertOk()->assertJsonPath('data.count', 0);

        $this->asUser($owner)->getJson('/api/owner-pulse')->assertOk()->assertJsonPath('data.pending_count', 0);

        $later = $this->lead($agent, $stages['new'], ['lead_name' => 'After Close']);
        LeadHistoryHelper::log($later->id, ['action' => 'created', 'name' => 'After Close'], $agent->id);

        $next = $this->asUser($owner)->getJson('/api/owner-pulse')->assertOk();
        $next->assertJsonPath('data.counts.new', 1);
        $next->assertJsonPath('data.counts.contacted', 0);
        $this->assertSame('After Close', $next->json('data.sections.0.items.0.client_name'));
    }

    public function test_branch_permission_sees_only_its_own_branch(): void
    {
        Permission::findOrCreate(OwnerPulseAccess::BRANCH_PERMISSION, 'api');

        // Tree: root (parent null) → branch nodes → agents.
        $root = $this->makeUser('super_admin');
        $dubai = $this->makeUser('admin', $root);
        $abuDhabi = $this->makeUser('admin', $root);
        $dubaiAgent = $this->makeUser('sales', $dubai);
        $adAgent = $this->makeUser('sales', $abuDhabi);
        config(['owner_pulse.owner_user_id' => $root->id]);

        // No permission yet → no access.
        $this->asUser($dubai)->getJson('/api/owner-pulse/pending')->assertForbidden();

        $dubai->givePermissionTo(OwnerPulseAccess::BRANCH_PERMISSION);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $dubai = $dubai->fresh();

        $stages = $this->stages();
        $dubaiLead = $this->lead($dubaiAgent, $stages['new'], ['lead_name' => 'Dubai Lead']);
        LeadHistoryHelper::log($dubaiLead->id, ['action' => 'created', 'name' => 'Dubai Lead'], $dubaiAgent->id);
        $adLead = $this->lead($adAgent, $stages['new'], ['lead_name' => 'Abu Dhabi Lead']);
        LeadHistoryHelper::log($adLead->id, ['action' => 'created', 'name' => 'Abu Dhabi Lead'], $adAgent->id);

        $branchNames = collect(
            $this->asUser($dubai)->getJson('/api/owner-pulse')->assertOk()->json('data.sections.0.items')
        )->pluck('client_name');
        $this->assertTrue($branchNames->contains('Dubai Lead'));
        $this->assertFalse($branchNames->contains('Abu Dhabi Lead'));

        $this->asUser($dubai)->getJson("/api/owner-pulse/leads/{$dubaiLead->id}")->assertOk();
        $this->asUser($dubai)->getJson("/api/owner-pulse/leads/{$adLead->id}")->assertNotFound();

        // super_admin still sees both branches.
        $allNames = collect(
            $this->asUser($root)->getJson('/api/owner-pulse')->assertOk()->json('data.sections.0.items')
        )->pluck('client_name');
        $this->assertTrue($allNames->contains('Dubai Lead'));
        $this->assertTrue($allNames->contains('Abu Dhabi Lead'));
    }

    public function test_the_same_history_row_is_not_counted_twice(): void
    {
        $agent = $this->makeUser('sales');
        $stages = $this->stages();
        $lead = $this->lead($agent, $stages['new'], ['lead_name' => 'Once']);
        LeadHistoryHelper::log($lead->id, ['action' => 'created', 'name' => 'Once'], $agent->id);
        $history = LeadHistory::query()->where('lead_id', $lead->id)->first();

        app(OwnerPulseRecorder::class)->record($history);
        app(OwnerPulseRecorder::class)->record($history);

        $this->assertSame(1, OwnerPulseEvent::query()->where('lead_history_id', $history->id)->count());
    }

    public function test_current_pipeline_is_visible_before_new_history(): void
    {
        $agent = $this->makeUser('sales');
        $stages = $this->stages();
        $lead = $this->lead($agent, $stages['new'], ['lead_name' => 'Already On The Board']);

        app(OwnerPulseRecorder::class)->writeCurrentPipeline();

        $event = OwnerPulseEvent::query()->where('lead_id', $lead->id)->first();
        $this->assertNotNull($event);
        $this->assertSame('new', $event->category);
        $this->assertNull($event->lead_history_id);
    }

    public function test_unrelated_updates_are_ignored(): void
    {
        $agent = $this->makeUser('sales');
        $stages = $this->stages();
        $lead = $this->lead($agent, $stages['new'], ['lead_name' => 'Edit']);
        LeadHistoryHelper::log($lead->id, [
            'action' => 'updated',
            'fields' => ['lead_name' => ['old' => 'A', 'new' => 'Edit']],
        ], $agent->id);

        $this->assertSame(0, OwnerPulseEvent::query()->where('lead_id', $lead->id)->count());
    }

    private function stages(): array
    {
        $names = ['new' => 'New', 'contacted' => 'Contacted', 'qualified' => 'Qualified', 'converted' => 'Converted'];
        $stages = [];
        $order = 1;
        foreach ($names as $key => $name) {
            $stages[$key] = Stage::query()->firstOrCreate(
                ['name' => $name, 'stage_type' => 'lead'],
                ['order' => $order]
            );
            $order++;
        }

        return $stages;
    }

    private function lead(User $agent, Stage $stage, array $extra = []): Lead
    {
        return Lead::withoutEvents(fn () => Lead::query()->create(array_merge([
            'lead_name' => 'Pulse Lead '.uniqid(),
            'first_name' => 'Pulse',
            'stage_id' => $stage->id,
            'responsible_person_id' => $agent->id,
            'added_by' => $agent->id,
            'assignment_hold' => 0,
            'available_to_everyone' => 0,
            'no_answer_count' => 0,
            'lead_pool_visits' => 0,
            'notified_revert' => 0,
        ], $extra)));
    }

    private function asUser(User $user)
    {
        return $this->withHeader('Authorization', 'Bearer '.JWTAuth::fromUser($user));
    }

    private function makeUser(string $role, ?User $parent = null): User
    {
        $roleModel = Role::query()->firstOrCreate(['name' => $role, 'guard_name' => 'api']);
        $user = User::factory()->create([
            'name' => $role.' '.uniqid(),
            'status' => 'active',
            'parent_id' => $parent?->id,
        ]);
        $user->assignRole($roleModel);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user->fresh();
    }
}
