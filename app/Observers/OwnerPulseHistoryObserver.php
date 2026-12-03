<?php

namespace App\Observers;

use App\Models\LeadHistory;
use App\Services\OwnerPulse\OwnerPulseRecorder;

/**
 * Mirrors lead history into Owner Pulse. History rows are unchanged.
 */
class OwnerPulseHistoryObserver
{
    public function __construct(private OwnerPulseRecorder $recorder)
    {
    }

    public function created(LeadHistory $history): void
    {
        $this->recorder->record($history);
    }
}
