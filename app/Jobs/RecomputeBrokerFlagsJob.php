<?php

namespace App\Jobs;

use App\Services\Leads\BrokerDetector;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/** Re-check every lead after super_admin changes the broker words / domains list. */
class RecomputeBrokerFlagsJob implements ShouldQueue, ShouldBeUniqueUntilProcessing
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $timeout = 1800;

    public int $tries = 1;

    /** Several quick edits before the run starts → one run (it reads the latest list). */
    public int $uniqueFor = 120;

    public function handle(BrokerDetector $detector): void
    {
        $detector->recompute();
    }
}
