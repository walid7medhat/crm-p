<?php

namespace App\Models;

use App\Support\Brand\Concerns\BrandStampOnly;
use Illuminate\Database\Eloquent\Model;

class AiAskMessage extends Model
{
    use BrandStampOnly;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'leads' => 'array',
            'people' => 'array',
            'suggestions' => 'array',
            'records' => 'array',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toChatArray(): array
    {
        return [
            'id' => $this->id,
            'role' => $this->role,
            'body' => $this->body,
            'leads' => $this->leads ?: [],
            'people' => $this->people ?: [],
            'suggestions' => $this->suggestions ?: [],
            'records' => $this->records ?: [],
            'created_at' => optional($this->created_at)->toIso8601String(),
        ];
    }
}
