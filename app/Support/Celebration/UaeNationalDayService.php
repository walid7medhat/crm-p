<?php

namespace App\Support\Celebration;

use App\Events\UaeNationalDayUpdated;
use App\Models\UaeNationalDaySetting;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * UAE National Day state.
 *
 * Manual start/stop always override the schedule.
 * Preview is a per-user cache flag and is never broadcast.
 * Dates are month-day values on this row. The timezone is Asia/Dubai only.
 */
class UaeNationalDayService
{
    public const TIMEZONE = 'Asia/Dubai';

    public const CACHE_KEY = 'uae_national_day:snapshot:v1';

    public const LAST_BROADCAST_KEY = 'uae_national_day:last_global_active';

    public const PREVIEW_PREFIX = 'uae_nd:preview:';

    public const CACHE_TTL_SECONDS = 30;

    public const PREVIEW_TTL_SECONDS = 7200;

    public const DEFAULT_SEASON_START = '12-02';

    public const DEFAULT_SEASON_END = '12-02';

    public const DEFAULT_WELCOME = 'Happy UAE National Day';

    public function current(): UaeNationalDaySetting
    {
        return UaeNationalDaySetting::query()->orderBy('id')->firstOrCreate([], $this->defaultAttributes());
    }

    /**
     * @return array<string, mixed>
     */
    public function snapshot(): array
    {
        return Cache::remember(self::CACHE_KEY, self::CACHE_TTL_SECONDS, function () {
            return $this->freshSnapshot();
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function freshSnapshot(): array
    {
        $row = $this->current();
        $global = $this->resolveGlobal($row);

        return [
            'global_active' => $global,
            'manual_override' => $row->manual_override,
            'schedule_enabled' => (bool) $row->schedule_enabled,
            'season_start' => (string) $row->season_start,
            'season_end' => (string) $row->season_end,
            'timezone' => self::TIMEZONE,
            'in_season' => self::inSeason(Carbon::now(self::TIMEZONE), (string) $row->season_start, (string) $row->season_end),
            'settings' => $this->visualSettings($row),
            'revision' => optional($row->updated_at)->toIso8601String(),
        ];
    }

    public function isGloballyActiveFresh(): bool
    {
        return $this->resolveGlobal($this->current());
    }

    /**
     * What this user should render. Inactive responses stay small.
     *
     * @return array<string, mixed>
     */
    public function statusFor(?User $user): array
    {
        $snap = $this->snapshot();
        $global = (bool) $snap['global_active'];
        $preview = $user ? $this->isPreviewing((int) $user->id) : false;
        $active = $global || $preview;

        $payload = [
            'active' => $active,
            'global_active' => $global,
            'preview' => $preview,
            'status' => $this->viewerStatus($global, $preview),
            'revision' => $snap['revision'],
        ];

        if ($active) {
            $payload['settings'] = $snap['settings'];
        }

        return $payload;
    }

    /**
     * @return array<string, mixed>
     */
    public function adminPayload(User $user): array
    {
        $this->assertSuperAdmin($user);
        $this->forgetCache();
        $snap = $this->snapshot();
        $viewer = $this->statusFor($user);

        return [
            'manual_override' => $snap['manual_override'],
            'schedule_enabled' => $snap['schedule_enabled'],
            'season_start' => $snap['season_start'],
            'season_end' => $snap['season_end'],
            'timezone' => self::TIMEZONE,
            'in_season' => $snap['in_season'],
            'global_active' => $viewer['global_active'],
            'preview' => $viewer['preview'],
            'status' => $viewer['status'],
            'settings' => $snap['settings'],
            'revision' => $snap['revision'],
            'viewer' => $viewer,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function start(User $user): array
    {
        $this->assertSuperAdmin($user);
        $row = $this->current();
        $row->manual_override = UaeNationalDaySetting::OVERRIDE_START;
        $row->updated_by = $user->id;
        $row->save();
        $this->clearPreview((int) $user->id);
        $this->publish();

        return $this->adminPayload($user);
    }

    /**
     * @return array<string, mixed>
     */
    public function stop(User $user): array
    {
        $this->assertSuperAdmin($user);
        $row = $this->current();
        $row->manual_override = UaeNationalDaySetting::OVERRIDE_STOP;
        $row->updated_by = $user->id;
        $row->save();
        $this->clearPreview((int) $user->id);
        $this->publish();

        return $this->adminPayload($user);
    }

    /**
     * Private preview for this super admin only. Does not change global state
     * and does not broadcast.
     *
     * @return array<string, mixed>
     */
    public function beginPreview(User $user): array
    {
        $this->assertSuperAdmin($user);
        Cache::put($this->previewKey((int) $user->id), 1, self::PREVIEW_TTL_SECONDS);

        return $this->adminPayload($user);
    }

    /**
     * @return array<string, mixed>
     */
    public function endPreview(User $user): array
    {
        $this->assertSuperAdmin($user);
        $this->clearPreview((int) $user->id);

        return $this->adminPayload($user);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function updateSettings(User $user, array $data): array
    {
        $this->assertSuperAdmin($user);
        $row = $this->current();

        if (array_key_exists('schedule_enabled', $data)) {
            $row->schedule_enabled = (bool) $data['schedule_enabled'];
        }
        if (array_key_exists('season_start', $data)) {
            $row->season_start = (string) $data['season_start'];
        }
        if (array_key_exists('season_end', $data)) {
            $row->season_end = (string) $data['season_end'];
        }
        if (array_key_exists('show_flags', $data)) {
            $row->show_flags = (bool) $data['show_flags'];
        }
        if (array_key_exists('show_badge', $data)) {
            $row->show_badge = (bool) $data['show_badge'];
        }
        if (array_key_exists('show_decorations', $data)) {
            $row->show_decorations = (bool) $data['show_decorations'];
        }
        if (array_key_exists('intensity', $data)) {
            $row->intensity = (string) $data['intensity'];
        }
        if (array_key_exists('welcome_message', $data)) {
            $row->welcome_message = trim(strip_tags((string) ($data['welcome_message'] ?? '')));
        }
        if (! empty($data['follow_schedule'])) {
            $row->manual_override = null;
        }

        $row->timezone = self::TIMEZONE;
        $row->updated_by = $user->id;
        $row->save();
        $this->publish();

        return $this->adminPayload($user);
    }

    /**
     * Scheduler hook. Broadcasts only when the effective global state flips
     * (midnight boundaries). The first observation is stored quietly so a
     * deploy does not turn the celebration on by itself.
     */
    public function syncScheduledTransition(): bool
    {
        if (! Schema::hasTable('uae_national_day_settings')) {
            return false;
        }

        $active = $this->isGloballyActiveFresh();
        $next = $active ? '1' : '0';
        $prev = Cache::get(self::LAST_BROADCAST_KEY);

        if ($prev === null) {
            Cache::put(self::LAST_BROADCAST_KEY, $next, now()->addDays(14));

            return false;
        }

        if ((string) $prev === $next) {
            return false;
        }

        $this->publish();

        return true;
    }

    public function publish(): void
    {
        $this->forgetCache();
        $snap = $this->snapshot();
        Cache::put(
            self::LAST_BROADCAST_KEY,
            $snap['global_active'] ? '1' : '0',
            now()->addDays(14)
        );

        try {
            event(new UaeNationalDayUpdated([
                'global_active' => (bool) $snap['global_active'],
                'revision' => $snap['revision'],
                'settings' => $snap['global_active'] ? $snap['settings'] : null,
            ]));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function forgetCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    public function isPreviewing(int $userId): bool
    {
        return (bool) Cache::get($this->previewKey($userId));
    }

    public function clearPreview(int $userId): void
    {
        Cache::forget($this->previewKey($userId));
    }

    public static function inSeason(CarbonInterface $moment, string $startMd, string $endMd): bool
    {
        if (! self::validMonthDay($startMd) || ! self::validMonthDay($endMd)) {
            return false;
        }

        $now = Carbon::parse($moment)->timezone(self::TIMEZONE);
        $start = self::atBoundary((int) $now->year, $startMd, true);
        $end = self::atBoundary((int) $now->year, $endMd, false);

        if ($start === null || $end === null) {
            return false;
        }

        if ($start->lessThanOrEqualTo($end)) {
            return $now->greaterThanOrEqualTo($start) && $now->lessThanOrEqualTo($end);
        }

        return $now->greaterThanOrEqualTo($start) || $now->lessThanOrEqualTo($end);
    }

    public static function validMonthDay(string $value): bool
    {
        if (! preg_match('/^(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01])$/', $value, $matches)) {
            return false;
        }

        return checkdate((int) $matches[1], (int) $matches[2], 2024);
    }

    public function assertSuperAdmin(User $user): void
    {
        if (! $user->hasRole('super_admin')) {
            throw new AuthorizationException('Only a super admin can manage the UAE National Day celebration.');
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function defaultAttributes(): array
    {
        return [
            'manual_override' => null,
            'schedule_enabled' => false,
            'season_start' => self::DEFAULT_SEASON_START,
            'season_end' => self::DEFAULT_SEASON_END,
            'timezone' => self::TIMEZONE,
            'show_flags' => true,
            'show_badge' => true,
            'show_decorations' => true,
            'intensity' => 'normal',
            'welcome_message' => self::DEFAULT_WELCOME,
            'updated_by' => null,
        ];
    }

    private function resolveGlobal(UaeNationalDaySetting $row): bool
    {
        if ($row->manual_override === UaeNationalDaySetting::OVERRIDE_START) {
            return true;
        }

        if ($row->manual_override === UaeNationalDaySetting::OVERRIDE_STOP) {
            return false;
        }

        if (! $row->schedule_enabled) {
            return false;
        }

        return self::inSeason(
            Carbon::now(self::TIMEZONE),
            (string) $row->season_start,
            (string) $row->season_end
        );
    }

    /**
     * @return array{show_flags: bool, show_badge: bool, show_decorations: bool, intensity: string, welcome_message: string}
     */
    private function visualSettings(UaeNationalDaySetting $row): array
    {
        $intensity = in_array($row->intensity, ['subtle', 'normal', 'festive'], true)
            ? (string) $row->intensity
            : 'subtle';

        return [
            'show_flags' => (bool) $row->show_flags,
            'show_badge' => (bool) $row->show_badge,
            'show_decorations' => (bool) $row->show_decorations,
            'intensity' => $intensity,
            'welcome_message' => $row->welcome_message === null
                ? self::DEFAULT_WELCOME
                : (string) $row->welcome_message,
        ];
    }

    private function viewerStatus(bool $global, bool $preview): string
    {
        if ($preview && ! $global) {
            return 'preview';
        }

        return $global ? 'active' : 'inactive';
    }

    private function previewKey(int $userId): string
    {
        return self::PREVIEW_PREFIX.$userId;
    }

    private static function atBoundary(int $year, string $monthDay, bool $startOfDay): ?Carbon
    {
        [$month, $day] = array_map('intval', explode('-', $monthDay));
        if (! checkdate($month, $day, $year)) {
            $day = (int) Carbon::create($year, $month, 1, 0, 0, 0, self::TIMEZONE)->endOfMonth()->day;
        }

        $moment = Carbon::create($year, $month, $day, 0, 0, 0, self::TIMEZONE);
        if (! $moment) {
            return null;
        }

        return $startOfDay ? $moment->startOfDay() : $moment->endOfDay();
    }
}
