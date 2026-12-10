<?php

namespace App\Console\Commands;

use App\Services\LeadKanbanHeatCache;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * One-off clean-up: move every lead in Unqualified back to the Lead Pool so the team can
 * work them again. Each lead gets a "Stage Cleanup" history entry
 * (reason: unqualified_cleanup) with its previous stage and unqualified status.
 *
 * Same fields as a manual stage move (stage_id, last_stage_change_at, notified_revert);
 * the responsible person and unqualified status are kept. Not counted as a Lead Pool
 * visit, so the clean-up never triggers the 6th-entry archive. Broker flags stay valid
 * (Lead Pool is a broker stage), so brokers land in the Broker tab.
 */
class ClearUnqualifiedStageCommand extends Command
{
    protected $signature = 'leads:clear-unqualified
        {--brand= : Only this brand_key (e.g. oia, luxvant); default all brands}
        {--chunk=500 : Leads per batch}
        {--dry-run : Count only, change nothing}
        {--force : Do not ask for confirmation}';

    protected $description = 'Move all Unqualified leads back to the Lead Pool and record the clean-up in each lead\'s history';

    public const REASON = 'unqualified_cleanup';

    public function handle(): int
    {
        $fromId = (int) config('lead_merge.unqualified_stage_id', 11);
        $toId = (int) config('lead_merge.lead_pool_stage_id', 10);

        $from = DB::table('stages')->where('id', $fromId)->value('name') ?? 'Unqualified';
        $to = DB::table('stages')->where('id', $toId)->value('name') ?? 'Lead Pool';

        $all = DB::table('leads')
            ->where('stage_id', $fromId)
            ->whereNull('deleted_at');
        if ($brand = $this->option('brand')) {
            $all->where('brand_key', $brand);
        }

        // Merged leads keep their old stage but are hidden everywhere (Lead "notMerged" scope)
        // and follow their primary lead: leave them alone.
        $merged = (clone $all)->whereNotNull('merged_into_lead_id')->count();
        $base = (clone $all)->whereNull('merged_into_lead_id');

        $total = (clone $base)->count();
        $brokers = \App\Services\Leads\BrokerDetector::enabled()
            ? (clone $base)->where('is_broker', true)->count()
            : 0;

        $this->info("{$total} lead(s) in \"{$from}\"".($brand ? " (brand {$brand})" : '').'.');
        $this->line("  · {$brokers} of them are brokers (hidden from the {$from} column, shown in the Lead Pool Broker tab) — they move too and stay in the Broker tab.");
        $this->line("  · {$merged} merged lead(s) skipped (hidden, they follow their primary lead).");

        if ($total > 0) {
            $this->table(['Brand', 'Leads'], (clone $base)
                ->selectRaw("COALESCE(brand_key, '(none)') as b, COUNT(*) as c")
                ->groupBy('b')->get()->map(fn ($r) => [$r->b, $r->c])->all());
            $this->table(['Unqualified status', 'Leads'], (clone $base)
                ->selectRaw("COALESCE(NULLIF(status_lead, ''), '(none)') as s, COUNT(*) as c")
                ->groupBy('s')->orderByDesc('c')->get()->map(fn ($r) => [$r->s, $r->c])->all());
        }

        if ($total === 0 || $this->option('dry-run')) {
            if ($this->option('dry-run')) {
                $this->comment("[dry run] Nothing changed. Would move {$total} lead(s) to \"{$to}\".");
            }

            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->confirm("Move {$total} lead(s) from \"{$from}\" to \"{$to}\"?")) {
            $this->comment('Cancelled.');

            return self::SUCCESS;
        }

        $chunk = max(50, (int) $this->option('chunk'));
        $moved = 0;
        $bar = $this->output->createProgressBar($total);

        // Ids first, then update by id: the stage filter itself changes while we work.
        (clone $base)->orderBy('id')->select(['id', 'status_lead'])
            ->chunkById($chunk, function ($rows) use ($fromId, $toId, $from, $to, &$moved, $bar) {
                DB::transaction(function () use ($rows, $fromId, $toId, $from, $to, &$moved) {
                    $now = now();
                    $ids = $rows->pluck('id')->all();

                    // Re-check the stage: skip a lead someone moved meanwhile.
                    $ids = DB::table('leads')->whereIn('id', $ids)->where('stage_id', $fromId)->pluck('id')->all();
                    if ($ids === []) {
                        return;
                    }

                    DB::table('leads')->whereIn('id', $ids)->update([
                        'stage_id' => $toId,
                        'last_stage_change_at' => $now,
                        'notified_revert' => false,
                        'updated_at' => $now,
                    ]);

                    $status = $rows->pluck('status_lead', 'id');
                    DB::table('lead_histories')->insert(array_map(fn ($id) => [
                        'lead_id' => $id,
                        'user_id' => null,
                        'changes' => json_encode(array_filter([
                            'action' => 'stage_cleanup',
                            'reason' => self::REASON,
                            'old_stage' => $from,
                            'new_stage' => $to,
                            'old_stage_id' => $fromId,
                            'new_stage_id' => $toId,
                            'unqualified_status' => $status[$id] ?: null,
                        ], fn ($v) => $v !== null), JSON_UNESCAPED_UNICODE),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ], $ids));

                    $moved += count($ids);
                });
                $bar->advance($rows->count());
            });

        $bar->finish();
        $this->newLine();

        // Boards and Lead Pool counts refresh on their next load.
        LeadKanbanHeatCache::bump();

        $this->info("Moved {$moved} lead(s) from \"{$from}\" to \"{$to}\".");

        return self::SUCCESS;
    }
}
