<?php

namespace App\Jobs;

use App\Models\Lead;
use App\Services\Leads\BrokerDetector;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/**
 * A lead may enter the Lead Pool 5 times; on the 6th entry it is archived (Archived bin,
 * soft delete — an admin can restore it). Runs after the save that moved it into the pool,
 * so the request that moved it never works on a deleted lead.
 */
class ArchiveRepeatPoolLeadJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use \App\Support\Brand\Concerns\BrandAwareJob;

    public int $tries = 3;

    public function __construct(public int $leadId)
    {
        $this->initializeBrandContextForLead($leadId);
    }

    public function handle(): void
    {
        $this->runWithBrandContext(function () {
            $lead = Lead::query()->find($this->leadId);
            if (! $lead
                || (int) $lead->stage_id !== BrokerDetector::POOL_STAGE_ID
                || (int) $lead->lead_pool_visits < Lead::POOL_VISITS_ARCHIVE_AT) {
                return; // left the pool meanwhile, or the count was undone
            }

            $lead->archiveLead('pool_visits_limit');
        });
    }
}
