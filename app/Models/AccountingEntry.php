<?php

namespace App\Models;

use App\Support\Brand\Concerns\BrandOwned;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * One line of the accountant's ledger (super_admin Accountant page).
 */
class AccountingEntry extends Model
{
    use BrandOwned, SoftDeletes;

    /** Opens the Accountant page for anyone who is not super_admin. */
    public const PERMISSION = 'view-accountant-page';

    public const TYPE_DEBIT = 'debit';
    public const TYPE_CREDIT = 'credit';

    /** category => [label, default type] */
    public const CATEGORIES = [
        'commission_received' => ['Commission received', self::TYPE_CREDIT],
        'broker_payout' => ['Broker payout', self::TYPE_DEBIT],
        'referral_payout' => ['Referral payout', self::TYPE_DEBIT],
        'expense' => ['Expense', self::TYPE_DEBIT],
        'other' => ['Other', self::TYPE_CREDIT],
    ];

    protected $fillable = [
        'entry_date', 'type', 'category', 'amount', 'deal_id', 'user_id', 'reference', 'note', 'created_by',
    ];

    protected $casts = [
        'entry_date' => 'date:Y-m-d',
        'amount' => 'decimal:2',
        'deal_id' => 'integer',
        'user_id' => 'integer',
    ];

    /** super_admin, or anyone holding view-accountant-page (directly or through a role). */
    public static function canAccess(?User $user): bool
    {
        if (! $user) {
            return false;
        }
        if ($user->hasRole('super_admin')) {
            return true;
        }
        try {
            return $user->hasPermissionTo(self::PERMISSION);
        } catch (\Spatie\Permission\Exceptions\PermissionDoesNotExist) {
            return false; // migration not run yet
        }
    }

    public function deal()
    {
        return $this->belongsTo(Deal::class);
    }

    public function agent()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** +amount for a credit, -amount for a debit. */
    public function signedAmount(): float
    {
        return $this->type === self::TYPE_CREDIT ? (float) $this->amount : -(float) $this->amount;
    }
}
