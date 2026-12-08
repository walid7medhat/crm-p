<?php

namespace App\Models;

use App\Services\Leads\BrokerDetector;
use Illuminate\Database\Eloquent\Model;

/** A word or email domain that marks a lead as a broker (managed by super_admin). */
class BrokerKeyword extends Model
{
    public const TYPES = ['word', 'domain'];

    protected $fillable = ['type', 'value', 'created_by'];

    protected static function booted(): void
    {
        static::saved(fn () => BrokerDetector::forgetKeywords());
        static::deleted(fn () => BrokerDetector::forgetKeywords());
    }
}
