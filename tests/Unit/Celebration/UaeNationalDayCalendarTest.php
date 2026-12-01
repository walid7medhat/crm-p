<?php

namespace Tests\Unit\Celebration;

use App\Support\Celebration\UaeNationalDayService;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\TestCase;

class UaeNationalDayCalendarTest extends TestCase
{
    public function test_national_day_window_uses_asia_dubai(): void
    {
        $start = UaeNationalDayService::DEFAULT_SEASON_START;
        $end = UaeNationalDayService::DEFAULT_SEASON_END;

        $inside = Carbon::parse('2026-12-02 00:30:00', 'Asia/Dubai');
        $before = Carbon::parse('2026-12-01 23:30:00', 'Asia/Dubai');
        $after = Carbon::parse('2026-12-03 00:05:00', 'Asia/Dubai');

        $this->assertTrue(UaeNationalDayService::inSeason($inside, $start, $end));
        $this->assertFalse(UaeNationalDayService::inSeason($before, $start, $end));
        $this->assertFalse(UaeNationalDayService::inSeason($after, $start, $end));
    }

    public function test_utc_evening_before_national_day_is_already_the_holiday_in_dubai(): void
    {
        $moment = Carbon::parse('2026-12-01 20:30:00', 'UTC');

        $this->assertTrue(UaeNationalDayService::inSeason(
            $moment,
            UaeNationalDayService::DEFAULT_SEASON_START,
            UaeNationalDayService::DEFAULT_SEASON_END
        ));
    }

    public function test_month_day_validation_rejects_impossible_dates(): void
    {
        $this->assertTrue(UaeNationalDayService::validMonthDay('12-02'));
        $this->assertTrue(UaeNationalDayService::validMonthDay('02-29'));
        $this->assertFalse(UaeNationalDayService::validMonthDay('13-01'));
        $this->assertFalse(UaeNationalDayService::validMonthDay('02-31'));
        $this->assertFalse(UaeNationalDayService::validMonthDay('2026-12-02'));
    }
}
