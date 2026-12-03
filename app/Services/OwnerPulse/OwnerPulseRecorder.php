<?php

namespace App\Services\OwnerPulse;

use App\Models\Lead;
use App\Models\LeadHistory;
use App\Models\OwnerPulseAcknowledgement;
use App\Models\OwnerPulseEvent;
use App\Models\Stage;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Projects existing lead history into the activity update.
 * Does not change how leads, stages, or deals are saved.
 */
class OwnerPulseRecorder
{
    /** Contact outcomes that already exist on leads. Unknown values are omitted. */
    private const OUTCOMES = [
        'answered' => 'Answered',
        'no_answer' => 'No Answer',
        'no_answer_multiple_calls' => 'No Answer — Multiple Calls',
        'canceled' => 'Canceled',
        'wrong_person' => 'Wrong Person',
        'contacted' => 'Contacted',
    ];

    /** @var array<string, Stage|null> */
    private array $stagesByName = [];

    /**
     * One pass over the leads the owner can already see, so the first briefing
     * is not empty. Later movement still comes from lead history.
     */
    public function syncCurrentPipeline(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        $brand = app(\App\Support\Brand\BrandContext::class)->key();
        $lock = 'owner_pulse.pipeline_synced.'.$brand;
        if (! Cache::add($lock, 1, now()->addHours(12))) {
            return;
        }

        try {
            $this->writeCurrentPipeline();
        } catch (\Throwable $e) {
            Cache::forget($lock);
            Log::warning('Activity update could not sync the current pipeline', [
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function writeCurrentPipeline(): void
    {
        Lead::query()
            ->withoutGlobalScope('branchView')
            ->with('stage:id,name')
            ->orderBy('id')
            ->chunkById(200, function ($leads) {
                $existing = OwnerPulseEvent::query()
                    ->whereIn('lead_id', $leads->pluck('id'))
                    ->get(['lead_id', 'category'])
                    ->mapWithKeys(fn (OwnerPulseEvent $event) => [$event->lead_id.'|'.$event->category => true]);

                foreach ($leads as $lead) {
                    $category = $this->bucket((int) $lead->stage_id, $lead->stage?->name);
                    if (! in_array($category, ['new', 'contacted', 'qualified', 'converted'], true)) {
                        continue;
                    }
                    if ($existing->has($lead->id.'|'.$category)) {
                        continue;
                    }

                    OwnerPulseEvent::query()->create([
                        'lead_history_id' => null,
                        'lead_id' => $lead->id,
                        'category' => $category,
                        'occurred_at' => $lead->updated_at ?? $lead->created_at ?? now(),
                        'contact_outcome' => $category === 'contacted'
                            ? $this->outcomeLabel($lead->interaction_result)
                            : null,
                        'deal_id' => $category === 'converted' ? $lead->converted_to_deal_id : null,
                    ]);
                }
            });
    }

    public function record(LeadHistory $history): void
    {
        try {
            $this->write($history);
        } catch (\Throwable $e) {
            Log::warning('Activity update could not record a lead event', [
                'lead_history_id' => $history->id,
                'lead_id' => $history->lead_id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function write(LeadHistory $history): void
    {
        if (! $history->lead_id || $history->deal_id) {
            return;
        }

        $changes = is_array($history->changes) ? $history->changes : [];
        $action = (string) ($changes['action'] ?? '');
        $category = $this->category($history, $changes, $action);
        if ($category === null) {
            return;
        }

        if ($category === 'new' && OwnerPulseEvent::query()
            ->where('lead_id', $history->lead_id)
            ->where('category', 'new')
            ->exists()) {
            return;
        }

        $lead = Lead::withoutGlobalScopes()->find($history->lead_id);
        $outcome = $category === 'contacted' ? $this->contactOutcome($changes, $lead) : null;

        if ($action === 'updated' && $category === 'contacted') {
            $recent = OwnerPulseEvent::query()
                ->where('lead_id', $history->lead_id)
                ->where('category', 'contacted')
                ->where('occurred_at', '>=', ($history->created_at ?? now())->copy()->subMinutes(2))
                ->latest('id')
                ->first();

            if ($recent && $this->stillPending($recent)) {
                if ($outcome) {
                    $recent->forceFill(['contact_outcome' => $outcome])->save();
                }

                return;
            }
        }

        if (OwnerPulseEvent::query()->where('lead_history_id', $history->id)->exists()) {
            return;
        }

        try {
            OwnerPulseEvent::query()->create([
                'lead_history_id' => $history->id,
                'lead_id' => $history->lead_id,
                'category' => $category,
                'occurred_at' => $history->created_at ?? now(),
                'contact_outcome' => $outcome,
                'deal_id' => $category === 'converted' ? $lead?->converted_to_deal_id : null,
            ]);
        } catch (QueryException $e) {
            if (! str_contains(strtolower($e->getMessage()), 'duplicate')) {
                throw $e;
            }
        }
    }

    private function stillPending(OwnerPulseEvent $event): bool
    {
        $ownerId = (int) config('owner_pulse.owner_user_id');
        $through = $ownerId > 0
            ? (int) OwnerPulseAcknowledgement::query()->where('user_id', $ownerId)->value('through_event_id')
            : 0;

        return (int) $event->id > $through;
    }

    private function category(LeadHistory $history, array $changes, string $action): ?string
    {
        if ($action === 'created') {
            return 'new';
        }

        if ($action === 'stage_changed') {
            return $this->bucket(
                isset($changes['new_stage_id']) ? (int) $changes['new_stage_id'] : null,
                isset($changes['new_stage']) ? (string) $changes['new_stage'] : null
            );
        }

        if ($action === 'updated' && isset($changes['fields']['interaction_result'])) {
            $lead = Lead::withoutGlobalScopes()->with('stage:id,name')->find($history->lead_id);
            $stage = $lead?->stage;
            if (! $stage) {
                return null;
            }

            return $this->bucket((int) $stage->id, $stage->name) === 'contacted' ? 'contacted' : null;
        }

        return null;
    }

    private function bucket(?int $stageId, ?string $name): ?string
    {
        if ($stageId && in_array($stageId, Lead::convertedStageIds(), true)) {
            return 'converted';
        }

        $fromName = $this->bucketFromName($name);
        if ($fromName) {
            return $fromName;
        }

        if ($name) {
            $stage = $this->stageNamed($name);
            if ($stage) {
                if (in_array((int) $stage->id, Lead::convertedStageIds(), true)) {
                    return 'converted';
                }

                return $this->bucketFromName($stage->name);
            }
        }

        if ($stageId) {
            $stage = Stage::query()->find($stageId);

            return $stage ? $this->bucketFromName($stage->name) : null;
        }

        return null;
    }

    private function bucketFromName(?string $name): ?string
    {
        $key = preg_replace('/[^a-z0-9]+/', '', strtolower((string) $name));
        if ($key === '' || str_contains($key, 'unqualif')) {
            return null;
        }
        if (str_contains($key, 'convert')) {
            return 'converted';
        }
        if (str_starts_with($key, 'qualified')) {
            return 'qualified';
        }
        if ($key === 'contacted' || $key === 'contact') {
            return 'contacted';
        }
        if ($key === 'new' || $key === 'newlead') {
            return 'new';
        }

        return null;
    }

    private function stageNamed(string $name): ?Stage
    {
        $key = strtolower(trim($name));
        if ($key === '') {
            return null;
        }
        if (! array_key_exists($key, $this->stagesByName)) {
            $this->stagesByName[$key] = Stage::query()
                ->where('stage_type', 'lead')
                ->whereRaw('LOWER(name) = ?', [$key])
                ->first();
        }

        return $this->stagesByName[$key];
    }

    private function contactOutcome(array $changes, ?Lead $lead): ?string
    {
        $raw = $changes['fields']['interaction_result']['new'] ?? $lead?->interaction_result;

        return $this->outcomeLabel(is_scalar($raw) ? (string) $raw : null);
    }

    public function outcomeLabel(?string $raw): ?string
    {
        $key = strtolower(trim((string) $raw));
        if ($key === '') {
            return null;
        }

        return self::OUTCOMES[$key] ?? null;
    }
}
