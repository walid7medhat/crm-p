<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiLeadInsight extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'evidence' => 'array',
            'keywords' => 'array',
            'match_reasons' => 'array',
            'reused' => 'boolean',
            'confidence' => 'integer',
            'lead_id' => 'integer',
        ];
    }

    public function run(): BelongsTo
    {
        return $this->belongsTo(AiAnalysisRun::class, 'ai_analysis_run_id');
    }

    /**
     * @return array<string, mixed>
     */
    public function toResultArray(): array
    {
        return [
            'id' => $this->id,
            'lead_id' => (int) $this->lead_id,
            'lead_name' => $this->lead_name,
            'lead_number' => $this->lead_number,
            'stage_name' => $this->stage_name,
            'branch_label' => $this->branch_label,
            'classification' => $this->classification,
            'confidence' => (int) $this->confidence,
            'reason' => $this->reason,
            'evidence' => $this->evidence ?? [],
            'keywords' => $this->keywords ?? [],
            'match_reasons' => $this->match_reasons ?? [],
            'reused' => (bool) $this->reused,
            'lead_url' => '/?lead='.$this->lead_id,
        ];
    }
}
