<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * UAE National Day celebration. Intentionally not brand-owned:
 * one row for the CRM, same idea as platform maintenance.
 */
class UaeNationalDaySetting extends Model
{
    public const OVERRIDE_START = 'start';

    public const OVERRIDE_STOP = 'stop';

    protected $fillable = [
        'manual_override',
        'schedule_enabled',
        'season_start',
        'season_end',
        'timezone',
        'show_flags',
        'show_badge',
        'show_decorations',
        'intensity',
        'welcome_message',
        'updated_by',
    ];

    protected $casts = [
        'schedule_enabled' => 'boolean',
        'show_flags' => 'boolean',
        'show_badge' => 'boolean',
        'show_decorations' => 'boolean',
    ];

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
