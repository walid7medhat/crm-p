<?php

namespace App\Services\Leads;

use App\Models\BrokerKeyword;
use App\Models\Lead;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Lead Pool "Broker" flag — Lead Pool, New Lead, Lost and Unqualified leads only.
 *
 * Such a lead is a broker when one of the client-entered fields below contains a word from
 * broker_keywords (whole word, any case) or an email/text with a listed domain.
 * The result is stored in leads.is_broker when the lead is saved, so the pool only
 * reads an indexed column. broker_override (admin's manual choice) always wins.
 */
class BrokerDetector
{
    /** Lead columns checked for broker words / domains. */
    public const FIELDS = [
        'lead_name' => 'name',
        'first_name' => 'name',
        'second_name' => 'name',
        'last_name' => 'name',
        'email' => 'email',
        'secondary_email' => 'secondary email',
        'company_name' => 'company',
        'comment' => 'comment',
        'source_information' => 'more information',
    ];

    /** Lead Pool stage. */
    public const POOL_STAGE_ID = 10;

    /**
     * Stages where leads get the Broker flag: every lead stage. Only Lost / Unqualified
     * brokers leave the board for the Lead Pool Broker tab (parkedStageIds()); in every
     * other stage the flag is a label only and the lead keeps its column.
     *
     * @return int[]
     */
    public static function stageIds(): array
    {
        $fixed = [
            (int) config('lead_merge.lead_pool_stage_id', self::POOL_STAGE_ID),
            (int) config('lead_merge.new_lead_stage_id', 3),
            (int) config('lead_merge.lost_stage_id', 2),
            (int) config('lead_merge.unqualified_stage_id', 11),
        ];
        try {
            $leadStages = Cache::remember('broker.lead_stage_ids.v1', 600, fn () => DB::table('stages')
                ->where('stage_type', 'lead')
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all());
        } catch (\Throwable) {
            $leadStages = [];
        }

        return array_values(array_unique(array_filter(array_merge($fixed, $leadStages))));
    }

    /**
     * Stages whose broker leads leave the Leads board column and show in the Lead Pool
     * "Broker" tab instead (they keep their stage): Lost, Unqualified.
     *
     * @return int[]
     */
    public static function parkedStageIds(): array
    {
        return array_values(array_filter([
            (int) config('lead_merge.lost_stage_id', 2),
            (int) config('lead_merge.unqualified_stage_id', 11),
        ]));
    }

    private const CACHE_KEY = 'broker_keywords.v1';

    /** Long-lived workers re-read the list at most this often (seconds). */
    private const MEMO_TTL = 60;

    private static ?bool $enabled = null;

    private static ?array $memo = null;

    private static int $memoAt = 0;

    /** False until the migration has run, so saving a lead never fails on a missing column. */
    public static function enabled(): bool
    {
        if (self::$enabled === null) {
            try {
                self::$enabled = Schema::hasColumn('leads', 'is_broker') && Schema::hasTable('broker_keywords');
            } catch (\Throwable) {
                self::$enabled = false;
            }
        }

        return self::$enabled;
    }

    public static function forgetKeywords(): void
    {
        Cache::forget(self::CACHE_KEY);
        self::$memo = null;
    }

    /** @return array{pattern: string|null} */
    private static function compiled(): array
    {
        if (self::$memo !== null && time() - self::$memoAt < self::MEMO_TTL) {
            return self::$memo;
        }

        $values = Cache::rememberForever(self::CACHE_KEY, fn () => BrokerKeyword::query()
            ->orderByRaw('CHAR_LENGTH(value) DESC')
            ->pluck('value')
            ->map(fn ($v) => mb_strtolower(trim((string) $v)))
            ->filter()
            ->unique()
            ->values()
            ->all());

        $parts = array_map(
            fn (string $v) => preg_replace('/\\\\?\s+/u', '\s+', preg_quote($v, '/')),
            $values
        );

        self::$memo = [
            // Whole word: no letter/digit right before or after (so "agent" ≠ "agency",
            // while "x@psi.com" and "info@sub.psi.com" still match "psi.com").
            'pattern' => $parts ? '/(?<![\p{L}\p{N}])('.implode('|', $parts).')(?![\p{L}\p{N}])/iu' : null,
        ];
        self::$memoAt = time();

        return self::$memo;
    }

    /**
     * Why these values look like a broker, e.g. 'email: "nationwide.com"', or null.
     *
     * @param  array<string, mixed>|object  $values  lead attributes
     */
    public function reason($values): ?string
    {
        $pattern = self::compiled()['pattern'];
        if (! $pattern) {
            return null;
        }

        $values = (array) $values;
        foreach (self::FIELDS as $column => $label) {
            $text = trim((string) ($values[$column] ?? ''));
            if ($text === '') {
                continue;
            }
            if (preg_match($pattern, $text, $m)) {
                return mb_substr($label.': "'.mb_strtolower($m[1]).'"', 0, 190);
            }
        }

        return null;
    }

    /** Broker flag applies to every lead stage (see stageIds()). */
    public static function inBrokerStage($stageId): bool
    {
        return in_array((int) $stageId, self::stageIds(), true);
    }

    /**
     * Set is_broker / broker_match on an unsaved model (called from Lead::saving).
     * Only re-checks when the stage, a checked field or the override changed.
     * Leads outside the broker stages are never flagged (the override is kept for when it returns).
     */
    public function applyToModel(Lead $lead): void
    {
        if (! self::enabled()) {
            return;
        }

        $dirty = ! $lead->exists
            || $lead->isDirty(['stage_id', 'broker_override'])
            || $lead->isDirty(array_keys(self::FIELDS));
        if (! $dirty) {
            return;
        }

        if (! self::inBrokerStage($lead->stage_id)) {
            $lead->is_broker = false;
            $lead->broker_match = null;

            return;
        }

        try {
            $reason = $this->reason($lead->getAttributes());
        } catch (\Throwable $e) {
            Log::warning('Broker detection failed', ['lead_id' => $lead->id, 'error' => $e->getMessage()]);

            return;
        }

        $override = $lead->broker_override;
        $lead->broker_match = $reason;
        $lead->is_broker = $override === null ? $reason !== null : (bool) $override;
    }

    /**
     * Re-check the broker stages in batches (all brands, merged included) and clear any flag left
     * on leads that left them. Writes only rows whose flag or reason changed.
     * Returns [checked, changed, brokers].
     *
     * @param  \DateTimeInterface|null  $since  only leads created/updated since then
     */
    public function recompute(?\DateTimeInterface $since = null, int $chunk = 1000, bool $dryRun = false, ?callable $progress = null, ?callable $onBroker = null): array
    {
        if (! self::enabled()) {
            return [0, 0, 0];
        }
        self::$memo = null;

        $checked = $changed = $brokers = 0;
        $columns = array_merge(['id', 'is_broker', 'broker_override', 'broker_match'], array_keys(self::FIELDS));

        // Left the broker stages (also by raw updates that skip model events): drop the flag.
        $stale = DB::table('leads')->where('is_broker', true)->whereNotIn('stage_id', self::stageIds());
        $changed += $dryRun ? $stale->count() : $stale->update(['is_broker' => false, 'broker_match' => null]);

        $query = DB::table('leads')->select($columns)
            ->whereIn('stage_id', self::stageIds())
            ->whereNull('deleted_at');
        if ($since) {
            $query->where(fn ($q) => $q->where('created_at', '>=', $since)->orWhere('updated_at', '>=', $since));
        }

        $query->chunkById($chunk, function ($rows) use (&$checked, &$changed, &$brokers, $dryRun, $progress, $onBroker) {
            foreach ($rows as $row) {
                $checked++;
                $reason = $this->reason($row);
                $flag = $row->broker_override === null ? $reason !== null : (bool) $row->broker_override;
                if ($flag) {
                    $brokers++;
                    if ($onBroker) {
                        $onBroker($row, $reason);
                    }
                }
                if ((bool) $row->is_broker === $flag && $row->broker_match === $reason) {
                    continue;
                }
                $changed++;
                if (! $dryRun) {
                    // No updated_at: a flag change is not a lead edit.
                    DB::table('leads')->where('id', $row->id)->update([
                        'is_broker' => $flag,
                        'broker_match' => $reason,
                    ]);
                }
            }
            if ($progress) {
                $progress($checked, $changed);
            }
        });

        if ($changed && ! $dryRun) {
            \App\Services\LeadKanbanHeatCache::bump();
        }

        return [$checked, $changed, $brokers];
    }
}
