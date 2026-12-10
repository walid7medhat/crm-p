<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OsintSearchResult extends Model
{
    protected $guarded = [];

    public function search(): BelongsTo
    {
        return $this->belongsTo(OsintSearch::class, 'osint_search_id');
    }
}
