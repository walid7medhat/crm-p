<?php

namespace Tests\Feature\Celebration;

use App\Events\UaeNationalDayUpdated;
use App\Models\UaeNationalDaySetting;
use App\Models\User;
use App\Support\Brand\BrandContext;
use App\Support\Celebration\UaeNationalDayService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class UaeNationalDayCelebrationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('uae_national_day_settings')) {
            $this->markTestSkipped('uae_national_day_settings not migrated');
        }

        Event::fake([UaeNationalDayUpdated::class]);
        Cache::forget(UaeNationalDayService::CACHE_KEY);
        Cache::forget(UaeNationalDayService::LAST_BROADCAST_KEY);

        UaeNationalDaySetting::query()->update([
            'manual_override' => null,
            'schedule_enabled' => false,
            'season_start' => UaeNationalDayService::DEFAULT_SEASON_START,
            'season_end' => UaeNationalDayService::DEFAULT_SEASON_END,
            'timezone' => UaeNationalDayService::TIMEZONE,
            'show_flags' => true,
            'show_badge' => true,
            'show_decorations' => true,
            'intensity' => 'subtle',
            'welcome_message' => UaeNationalDayService::DEFAULT_WELCOME,
            'updated_by' => null,
        ]);

        app(UaeNationalDayService::class)->forgetCache();
        app(BrandContext::class)->set(config('brands.brands.oia'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_celebration_is_inactive_until_a_super_admin_starts_it(): void
    {
        $agent = $this->makeUser('sales');

        $this->assertFalse(app(UaeNationalDayService::class)->isGloballyActiveFresh());

        $response = $this->asUser($agent)->getJson('/api/celebrations/uae-national-day/status');
        $response->assertOk()
            ->assertJsonPath('data.active', false)
            ->assertJsonPath('data.global_active', false)
            ->assertJsonPath('data.preview', false)
            ->assertJsonPath('data.status', 'inactive');

        $this->assertArrayNotHasKey('settings', $response->json('data'));
    }

    public function test_guests_and_non_admins_cannot_control_the_celebration(): void
    {
        $agent = $this->makeUser('sales');
        $admin = $this->makeUser('admin');

        $this->getJson('/api/celebrations/uae-national-day/status')->assertStatus(401);

        foreach ([$agent, $admin] as $user) {
            $this->asUser($user)->postJson('/api/celebrations/uae-national-day/start')->assertStatus(403);
            $this->asUser($user)->postJson('/api/celebrations/uae-national-day/stop')->assertStatus(403);
            $this->asUser($user)->postJson('/api/celebrations/uae-national-day/preview')->assertStatus(403);
            $this->asUser($user)->putJson('/api/celebrations/uae-national-day/settings', [
                'intensity' => 'festive',
            ])->assertStatus(403);
            $this->asUser($user)->getJson('/api/celebrations/uae-national-day')->assertStatus(403);
        }

        $this->assertFalse(app(UaeNationalDayService::class)->isGloballyActiveFresh());
        Event::assertNotDispatched(UaeNationalDayUpdated::class);
    }

    public function test_preview_is_private_and_does_not_broadcast_or_activate_globally(): void
    {
        $super = $this->makeUser('super_admin');
        $agent = $this->makeUser('sales');

        $this->asUser($super)->postJson('/api/celebrations/uae-national-day/preview')
            ->assertOk()
            ->assertJsonPath('data.preview', true)
            ->assertJsonPath('data.global_active', false)
            ->assertJsonPath('data.status', 'preview')
            ->assertJsonPath('data.viewer.active', true)
            ->assertJsonPath('data.viewer.settings.intensity', 'subtle');

        Event::assertNotDispatched(UaeNationalDayUpdated::class);
        $this->assertFalse(app(UaeNationalDayService::class)->isGloballyActiveFresh());
        $this->assertNull(UaeNationalDaySetting::query()->value('manual_override'));

        $this->asUser($agent)->getJson('/api/celebrations/uae-national-day/status')
            ->assertOk()
            ->assertJsonPath('data.active', false)
            ->assertJsonPath('data.preview', false);

        $this->asUser($super)->getJson('/api/celebrations/uae-national-day/status')
            ->assertOk()
            ->assertJsonPath('data.active', true)
            ->assertJsonPath('data.preview', true)
            ->assertJsonPath('data.status', 'preview');

        $this->asUser($super)->deleteJson('/api/celebrations/uae-national-day/preview')
            ->assertOk()
            ->assertJsonPath('data.preview', false)
            ->assertJsonPath('data.status', 'inactive');
    }

    public function test_start_and_stop_apply_globally_for_signed_in_users(): void
    {
        $super = $this->makeUser('super_admin');
        $agent = $this->makeUser('sales');

        $this->asUser($super)->postJson('/api/celebrations/uae-national-day/start')
            ->assertOk()
            ->assertJsonPath('data.global_active', true)
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.manual_override', 'start');

        Event::assertDispatched(UaeNationalDayUpdated::class, function (UaeNationalDayUpdated $event) {
            return ($event->payload['global_active'] ?? false) === true;
        });

        $this->asUser($agent)->getJson('/api/celebrations/uae-national-day/status')
            ->assertOk()
            ->assertJsonPath('data.active', true)
            ->assertJsonPath('data.global_active', true)
            ->assertJsonPath('data.preview', false)
            ->assertJsonPath('data.settings.show_flags', true);

        $this->asUser($super)->postJson('/api/celebrations/uae-national-day/stop')
            ->assertOk()
            ->assertJsonPath('data.global_active', false)
            ->assertJsonPath('data.status', 'inactive')
            ->assertJsonPath('data.manual_override', 'stop');

        $this->asUser($agent)->getJson('/api/celebrations/uae-national-day/status')
            ->assertOk()
            ->assertJsonPath('data.active', false)
            ->assertJsonPath('data.global_active', false);
    }

    public function test_manual_start_and_stop_override_the_dubai_schedule(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-02 10:00:00', 'Asia/Dubai'));
        $service = app(UaeNationalDayService::class);
        $row = $service->current();
        $row->schedule_enabled = true;
        $row->manual_override = null;
        $row->season_start = '12-02';
        $row->season_end = '12-02';
        $row->save();
        $service->forgetCache();

        $this->assertTrue($service->isGloballyActiveFresh());

        $row->manual_override = UaeNationalDaySetting::OVERRIDE_STOP;
        $row->save();
        $service->forgetCache();
        $this->assertFalse($service->isGloballyActiveFresh());

        Carbon::setTestNow(Carbon::parse('2026-07-01 10:00:00', 'Asia/Dubai'));
        $row->manual_override = UaeNationalDaySetting::OVERRIDE_START;
        $row->save();
        $service->forgetCache();
        $this->assertTrue($service->isGloballyActiveFresh());
    }

    public function test_scheduler_broadcasts_only_when_the_global_state_flips(): void
    {
        $service = app(UaeNationalDayService::class);

        $this->artisan('celebrations:uae-national-day')->assertSuccessful();
        Event::assertNotDispatched(UaeNationalDayUpdated::class);

        Carbon::setTestNow(Carbon::parse('2026-12-02 09:00:00', 'Asia/Dubai'));
        Cache::put(UaeNationalDayService::LAST_BROADCAST_KEY, '0', now()->addDays(14));
        $row = $service->current();
        $row->schedule_enabled = true;
        $row->manual_override = null;
        $row->save();
        $service->forgetCache();

        $this->assertTrue($service->syncScheduledTransition());
        Event::assertDispatched(UaeNationalDayUpdated::class);

        Event::fake([UaeNationalDayUpdated::class]);
        $this->assertFalse($service->syncScheduledTransition());
        Event::assertNotDispatched(UaeNationalDayUpdated::class);
    }

    private function makeUser(string $role): User
    {
        Role::findOrCreate($role, 'api');
        $user = User::factory()->create([
            'status' => 'active',
            'password' => bcrypt('password'),
        ]);
        $user->assignRole($role);

        return $user->fresh();
    }

    private function asUser(User $user)
    {
        return $this->withHeader('Authorization', 'Bearer '.JWTAuth::fromUser($user));
    }
}
