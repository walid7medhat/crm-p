<?php

namespace App\Console\Commands;

use App\Services\Leads\BrokerDetector;
use Illuminate\Console\Command;

/**
 * Set leads.is_broker on Lead Pool / New Lead / Contacted / Lost / Unqualified leads (run once after deploy;
 * the scheduler re-checks those stages every 10 minutes for leads moved in/out without model
 * events, e.g. raw updates) and clear it on leads that are no longer in one of them.
 */
class DetectBrokerLeadsCommand extends Command
{
    protected $signature = 'leads:detect-brokers
        {--recent= : Only leads created/updated in the last N minutes}
        {--chunk=1000 : Leads per batch}
        {--dry-run : Count only, write nothing}
        {--show=0 : List up to N broker leads found (id, name, email, reason)}';

    protected $description = 'Flag Lead Pool, New Lead, Lost and Unqualified broker leads from the broker words / email domains list';

    public function handle(BrokerDetector $detector): int
    {
        if (! BrokerDetector::enabled()) {
            $this->error('Run the migration first (leads.is_broker / broker_keywords missing).');

            return self::FAILURE;
        }

        $recent = (int) $this->option('recent');
        $since = $recent > 0 ? now()->subMinutes($recent) : null;
        $dryRun = (bool) $this->option('dry-run');
        $show = max(0, (int) $this->option('show'));
        $quiet = $since !== null || $show > 0;
        $list = [];

        [$checked, $changed, $brokers] = $detector->recompute(
            $since,
            max(100, (int) $this->option('chunk')),
            $dryRun,
            $quiet ? null : fn ($c, $ch) => $this->output->write("\rChecked {$c} · changed {$ch}"),
            $show > 0 ? function ($row, $reason) use (&$list, $show) {
                if (count($list) < $show) {
                    $list[] = [
                        $row->id,
                        mb_strimwidth((string) ($row->lead_name ?: $row->first_name), 0, 30, '…'),
                        mb_strimwidth((string) $row->email, 0, 35, '…'),
                        $row->broker_override === null ? $reason : 'marked by admin',
                    ];
                }
            } : null
        );

        if ($list) {
            $this->table(['ID', 'Name', 'Email', 'Why'], $list);
        } elseif (! $quiet) {
            $this->newLine();
        }
        $this->info(($dryRun ? '[dry run] ' : '')."Checked {$checked} leads, {$changed} changed, {$brokers} brokers.");

        return self::SUCCESS;
    }
}
