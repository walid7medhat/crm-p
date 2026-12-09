<?php

namespace App\Models;

use App\Support\Brand\Concerns\BrandStampOnly;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OsintSearch extends Model
{
    use BrandStampOnly;

    public const DISCLAIMER = 'These are potential username matches on public websites, not verified identities.';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'platforms_checked' => 'integer',
            'matches_found' => 'integer',
            'not_found' => 'integer',
            'unchecked' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function results(): HasMany
    {
        return $this->hasMany(OsintSearchResult::class)
            ->orderByRaw("case when status = 'found' then 0 else 1 end")
            ->orderBy('platform');
    }

    public function disclaimerText(): string
    {
        if (($this->query_type ?: 'username') === 'email') {
            return 'These show public sites where this email may be registered. They are not verified identities.';
        }

        return self::DISCLAIMER;
    }

    public static function publicMessage(?string $message): ?string
    {
        if ($message === null || $message === '') {
            return null;
        }

        if (preg_match('#[/\\\\]#', $message)) {
            return 'The search could not be completed.';
        }

        return $message;
    }

    /**
     * @return array<string, mixed>
     */
    public function toSummaryArray(): array
    {
        return [
            'id' => $this->id,
            'username' => $this->username,
            'query_type' => $this->query_type ?: 'username',
            'status' => $this->status,
            'error_message' => self::publicMessage($this->error_message),
            'summary' => [
                'platforms_checked' => $this->platforms_checked,
                'matches_found' => $this->matches_found,
                'not_found' => $this->not_found,
                'unchecked' => $this->unchecked,
            ],
            'created_at' => $this->created_at?->toIso8601String(),
            'started_at' => $this->started_at?->toIso8601String(),
            'finished_at' => $this->finished_at?->toIso8601String(),
            'disclaimer' => $this->disclaimerText(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toApiArray(): array
    {
        $payload = $this->toSummaryArray();
        $payload['results'] = $this->relationLoaded('results')
            ? $this->results->map(fn (OsintSearchResult $row) => [
                'platform' => $row->platform,
                'status' => $row->status,
                'url' => $row->profile_url,
            ])->values()->all()
            : [];

        return $payload;
    }
}
