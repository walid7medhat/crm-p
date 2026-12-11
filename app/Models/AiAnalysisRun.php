<?php

namespace App\Models;

use App\Support\Brand\Concerns\BrandStampOnly;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AiAnalysisRun extends Model
{
    use BrandStampOnly;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'sections' => 'array',
            'summary' => 'array',
            'date_from' => 'date',
            'date_to' => 'date',
            'truncated' => 'boolean',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'total_eligible' => 'integer',
            'total_scanned' => 'integer',
            'processed_count' => 'integer',
            'total_matched' => 'integer',
            'total_unmatched' => 'integer',
            'total_review' => 'integer',
            'progress_percent' => 'integer',
            'cursor_lead_id' => 'integer',
            'stage_id' => 'integer',
            'input_tokens' => 'integer',
            'output_tokens' => 'integer',
            'request_count' => 'integer',
            'usage_complete' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function insights(): HasMany
    {
        return $this->hasMany(AiLeadInsight::class);
    }

    public function isOpen(): bool
    {
        return in_array($this->status, ['queued', 'running'], true);
    }

    /**
     * @return array<string, mixed>
     */
    public function toSummaryArray(): array
    {
        $scanned = (int) $this->total_scanned;
        $matched = (int) $this->total_matched;
        $usage = $this->usageSummary();

        return [
            'id' => $this->id,
            'analysis_type' => $this->analysis_type,
            'stage_id' => $this->stage_id,
            'stage_label' => $this->stage_label,
            'branch_key' => $this->branch_key,
            'date_from' => optional($this->date_from)->toDateString(),
            'date_to' => optional($this->date_to)->toDateString(),
            'status' => $this->status,
            'model' => $this->model,
            'prompt_version' => $this->prompt_version,
            'total_eligible' => (int) $this->total_eligible,
            'total_scanned' => $scanned,
            'processed_count' => (int) $this->processed_count,
            'total_matched' => $matched,
            'total_unmatched' => (int) $this->total_unmatched,
            'total_review' => (int) $this->total_review,
            'match_percentage' => $scanned > 0 ? round(($matched / $scanned) * 100, 1) : 0,
            'progress_percent' => (int) $this->progress_percent,
            'truncated' => (bool) $this->truncated,
            'error_message' => $this->error_message,
            'input_tokens' => $usage['input_tokens'],
            'output_tokens' => $usage['output_tokens'],
            'request_count' => $usage['request_count'],
            'usage_complete' => $usage['usage_complete'],
            'estimated_cost_usd' => $usage['estimated_cost_usd'],
            'cost_is_estimate' => $usage['cost_is_estimate'],
            'created_at' => optional($this->created_at)->toIso8601String(),
            'started_at' => optional($this->started_at)->toIso8601String(),
            'finished_at' => optional($this->finished_at)->toIso8601String(),
        ];
    }

    /**
     * Token counts come from the API usage object. A dollar figure is shown only
     * when both rates are configured, and it is labeled as an estimate.
     *
     * @return array{input_tokens: ?int, output_tokens: ?int, request_count: int, usage_complete: bool, estimated_cost_usd: ?float, cost_is_estimate: bool}
     */
    public function usageSummary(): array
    {
        $inputRate = $this->configuredRate(config('ai_intelligence.input_usd_per_million'));
        $outputRate = $this->configuredRate(config('ai_intelligence.output_usd_per_million'));
        $complete = (bool) $this->usage_complete
            && $this->input_tokens !== null
            && $this->output_tokens !== null;
        $estimate = null;
        if ($complete && $inputRate !== null && $outputRate !== null) {
            $estimate = round(
                (((int) $this->input_tokens) / 1000000) * $inputRate
                + (((int) $this->output_tokens) / 1000000) * $outputRate,
                6
            );
        }

        return [
            'input_tokens' => $this->input_tokens === null ? null : (int) $this->input_tokens,
            'output_tokens' => $this->output_tokens === null ? null : (int) $this->output_tokens,
            'request_count' => (int) $this->request_count,
            'usage_complete' => $complete,
            'estimated_cost_usd' => $estimate,
            'cost_is_estimate' => $estimate !== null,
        ];
    }

    private function configuredRate(mixed $value): ?float
    {
        if ($value === null || $value === '' || ! is_numeric($value)) {
            return null;
        }

        return (float) $value;
    }
}
