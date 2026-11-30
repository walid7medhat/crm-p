<?php

namespace Tests\Feature;

use App\Jobs\SendLeadAssignmentWebPush;
use App\Models\Deal;
use App\Models\Lead;
use App\Models\User;
use App\Notifications\DealConvertedAlertNotification;
use App\Services\WebPush\DealConvertedNotifier;
use App\Services\WebPush\DealConvertedPayloadBuilder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DealConvertedAlertNotificationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('services.deal_converted_alert.enabled', true);
        Config::set('services.deal_converted_alert.user_ids', [1, 30]);
        Cache::flush();
    }

    public function test_payload_omits_empty_optional_fields_and_opens_correct_lead_url(): void
    {
        $lead = new Lead([
            'id' => 55001,
            'lead_name' => 'Mohamed Ahmed',
            'nationality' => 'Egypt',
            'bedrooms' => 4,
            'budget' => 3500000,
            'currency' => 'AED',
            'lead_source' => 'Meta Ads',
            'lead_branch_source' => 'OIA Branch',
            'address' => null,
            'area_id' => null,
        ]);
        $lead->exists = true;
        $lead->setRelation('area', null);
        $lead->setRelation('responsiblePerson', new User(['id' => 59, 'name' => 'Ahmed Mohamed']));

        $payload = app(DealConvertedPayloadBuilder::class)->build($lead);

        $this->assertSame('deal_converted', $payload['type']);
        $this->assertSame('New Lead Converted!', $payload['title']);
        $this->assertSame('New Lead Converted!', $payload['headline']);
        $this->assertSame(55001, $payload['lead_id']);
        $this->assertSame('/?lead=55001', $payload['url']);
        $this->assertSame('Mohamed Ahmed', $payload['client_name']);
        $this->assertSame('🇪🇬', $payload['flag']);
        $this->assertSame('4 BR', $payload['bedrooms']);
        $this->assertSame('AED 3.5M', $payload['amount']);
        $this->assertSame('Meta Ads', $payload['campaign']);
        $this->assertSame('Ahmed Mohamed', $payload['agent_name']);
        $this->assertSame('OIA Branch', $payload['branch']);
        $this->assertNull($payload['location']);
        $this->assertStringContainsString('Mohamed Ahmed', $payload['body']);
        $this->assertStringContainsString('Agent: Ahmed Mohamed', $payload['body']);
        $this->assertStringNotContainsString('Campaign:', $payload['body']);
        $this->assertStringNotContainsString('null', strtolower($payload['body']));
        $this->assertSame('Mohamed Ahmed', $payload['card']['client_name']);
        $this->assertSame('Meta Ads', $payload['card']['campaign']);
    }

    public function test_payload_survives_when_all_optional_fields_are_missing(): void
    {
        $lead = new Lead([
            'id' => 55002,
            'lead_name' => null,
            'first_name' => null,
            'last_name' => null,
            'nationality' => null,
            'bedrooms' => null,
            'budget' => null,
            'budget_from' => null,
            'budget_to' => null,
            'lead_source' => null,
            'source_information' => null,
            'lead_branch_source' => null,
            'branch' => null,
            'address' => null,
        ]);
        $lead->exists = true;
        $lead->setRelation('area', null);
        $lead->setRelation('responsiblePerson', null);

        $payload = app(DealConvertedPayloadBuilder::class)->build($lead);

        $this->assertSame(55002, $payload['lead_id']);
        $this->assertSame('/?lead=55002', $payload['url']);
        $this->assertSame('New Lead Converted!', $payload['headline']);
        $this->assertNull($payload['client_name']);
        $this->assertSame('', $payload['flag']);
        $this->assertNull($payload['location']);
        $this->assertNull($payload['bedrooms']);
        $this->assertNull($payload['amount']);
        $this->assertNull($payload['campaign']);
        $this->assertNull($payload['agent_name']);
        $this->assertNull($payload['branch']);
        $this->assertStringContainsString('New Lead Converted!', $payload['body']);
    }

    public function test_notification_channels_and_class_name_are_not_lead_star(): void
    {
        $notification = new DealConvertedAlertNotification([
            'lead_id' => 99,
            'title' => 'ALT CRM · Deal Converted',
            'headline' => 'New Lead Converted!',
            'message' => 'New Lead Converted!',
            'body' => 'New Lead Converted!',
            'url' => '/?lead=99',
        ]);

        $this->assertSame(['database'], $notification->via(new User()));
        $this->assertSame(99, $notification->toDatabase(new User())['lead_id']);
        $this->assertDoesNotMatchRegularExpression(
            '/\\\\Lead\\w*Notification$/',
            DealConvertedAlertNotification::class
        );
    }

    public function test_first_conversion_notifies_configured_super_admins_only(): void
    {
        Notification::fake();
        Bus::fake();

        $recipients = $this->requireConfiguredSuperAdmins();
        $recipientIds = $recipients->pluck('id')->all();

        $otherSuper = User::query()
            ->whereNotIn('id', $recipientIds)
            ->where('status', 'active')
            ->get()
            ->first(fn (User $u) => $u->hasRole('super_admin'));

        $lead = new Lead([
            'id' => 55010,
            'lead_name' => 'Test Client',
            'converted_to_deal_id' => 9001,
            'stage_id' => 8,
        ]);
        $lead->exists = true;
        $lead->setRelation('area', null);
        $lead->setRelation('responsiblePerson', null);

        $deal = new Deal(['id' => 9001, 'lead_id' => 55010]);
        $deal->exists = true;

        app(DealConvertedNotifier::class)->notifyAfterFirstConversion($lead, $deal);

        foreach ($recipients as $recipient) {
            Notification::assertSentTo($recipient, DealConvertedAlertNotification::class);
        }
        if ($otherSuper) {
            Notification::assertNotSentTo($otherSuper, DealConvertedAlertNotification::class);
        }

        Notification::assertSentTimes(DealConvertedAlertNotification::class, $recipients->count());
        Bus::assertDispatchedTimes(SendLeadAssignmentWebPush::class, $recipients->count());

        foreach ($recipientIds as $userId) {
            Bus::assertDispatched(SendLeadAssignmentWebPush::class, function (SendLeadAssignmentWebPush $job) use ($userId) {
                return $job->userId === (int) $userId
                    && $job->leadId === 55010
                    && $job->type === 'deal_converted'
                    && $job->title === 'New Lead Converted!'
                    && is_array($job->card)
                    && ($job->card['action_type'] ?? null) === 'deal_converted';
            });
        }
    }

    public function test_non_super_admin_configured_user_is_rejected(): void
    {
        Notification::fake();
        Bus::fake();

        $agent = User::query()
            ->where('status', 'active')
            ->whereNotIn('id', [1, 30])
            ->get()
            ->first(fn (User $u) => ! $u->hasRole('super_admin'));

        if (! $agent) {
            $this->markTestSkipped('No active non-super-admin user available.');
        }

        Config::set('services.deal_converted_alert.user_ids', [(int) $agent->id]);

        $lead = new Lead(['id' => 55011, 'lead_name' => 'Nope']);
        $lead->exists = true;
        $lead->setRelation('area', null);
        $lead->setRelation('responsiblePerson', null);

        app(DealConvertedNotifier::class)->notifyAfterFirstConversion($lead);

        Notification::assertNothingSent();
        Bus::assertNotDispatched(SendLeadAssignmentWebPush::class);
    }

    public function test_duplicate_conversion_events_do_not_send_twice(): void
    {
        Notification::fake();
        Bus::fake();

        $recipients = $this->requireConfiguredSuperAdmins();

        $lead = new Lead(['id' => 55012, 'lead_name' => 'Once Only']);
        $lead->exists = true;
        $lead->setRelation('area', null);
        $lead->setRelation('responsiblePerson', null);

        $notifier = app(DealConvertedNotifier::class);
        $notifier->notifyAfterFirstConversion($lead);
        $notifier->notifyAfterFirstConversion($lead);

        Notification::assertSentTimes(DealConvertedAlertNotification::class, $recipients->count());
        Bus::assertDispatchedTimes(SendLeadAssignmentWebPush::class, $recipients->count());
    }

    public function test_disabled_config_sends_nothing(): void
    {
        Notification::fake();
        Bus::fake();
        Config::set('services.deal_converted_alert.enabled', false);

        $lead = new Lead(['id' => 55013, 'lead_name' => 'Disabled']);
        $lead->exists = true;
        $lead->setRelation('area', null);
        $lead->setRelation('responsiblePerson', null);

        app(DealConvertedNotifier::class)->notifyAfterFirstConversion($lead);

        Notification::assertNothingSent();
        Bus::assertNotDispatched(SendLeadAssignmentWebPush::class);
    }

    public function test_ordinary_lead_update_does_not_trigger_deal_converted_notifier(): void
    {
        Notification::fake();
        Bus::fake();

        // Mimic a normal lead field save — notifier is not wired to Lead boot updates.
        $lead = Lead::query()->first();
        if (! $lead) {
            $this->markTestSkipped('No lead available.');
        }

        $lead->forceFill([
            'source_information' => 'ordinary update '.uniqid(),
        ])->save();

        Notification::assertNotSentTo(
            User::query()->find(1) ?? new User(),
            DealConvertedAlertNotification::class
        );
        Bus::assertNotDispatched(SendLeadAssignmentWebPush::class, function (SendLeadAssignmentWebPush $job) {
            return $job->type === 'deal_converted';
        });
    }

    public function test_zero_budget_is_omitted_from_amount(): void
    {
        $lead = new Lead([
            'id' => 55014,
            'lead_name' => 'Zero Budget',
            'budget' => 0,
            'budget_from' => 0,
            'budget_to' => 0,
            'currency' => 'AED',
        ]);
        $lead->exists = true;
        $lead->setRelation('area', null);
        $lead->setRelation('responsiblePerson', null);

        $payload = app(DealConvertedPayloadBuilder::class)->build($lead);

        $this->assertNull($payload['amount']);
        $this->assertStringNotContainsString('AED 0', $payload['body']);
    }

    /**
     * @return \Illuminate\Support\Collection<int, User>
     */
    private function requireConfiguredSuperAdmins(): \Illuminate\Support\Collection
    {
        Role::findOrCreate('super_admin');

        $recipients = collect();
        foreach ([1, 30] as $userId) {
            $recipient = User::query()->find($userId);
            if (! $recipient) {
                $this->markTestSkipped("User {$userId} is required for deal converted alert tests.");
            }
            if ($recipient->status !== 'active' || ! $recipient->hasRole('super_admin')) {
                $recipient->assignRole('super_admin');
                $recipient->forceFill(['status' => 'active'])->save();
            }
            $recipients->push($recipient->fresh());
        }

        return $recipients;
    }
}
