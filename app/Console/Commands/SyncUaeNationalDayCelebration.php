<?php

namespace App\Console\Commands;

use App\Support\Celebration\UaeNationalDayService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class SyncUaeNationalDayCelebration extends Command
{
    protected $signature = 'celebrations:uae-national-day';

    protected $description = 'Broadcast UAE National Day only when the Dubai schedule flips the global state';

    public function handle(UaeNationalDayService $service): int
    {
        if (! Schema::hasTable('uae_national_day_settings')) {
            $this->info('UAE National Day settings are not migrated.');

            return self::SUCCESS;
        }

        $changed = $service->syncScheduledTransition();
        $this->info($changed ? 'UAE National Day state changed.' : 'UAE National Day state unchanged.');

        return self::SUCCESS;
    }
}
