<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A correction to a bill, as an entry rather than an edit.
 *
 * A bill's `amount` is never rewritten once the tenant has seen it. An
 * estimate of 1,200 that turns out to be 1,340 produces a +140 adjustment, so
 * the tenant sees the estimate, the correction and the reason for it.
 *
 *   amount > 0  additional charge (we under-estimated)
 *   amount < 0  credit            (we over-estimated)
 */
class BillAdjustment extends Model
{
    use HasFactory;

    public const TYPE_RECONCILIATION = 'reconciliation';
    public const TYPE_CORRECTION     = 'correction';
    public const TYPE_GOODWILL       = 'goodwill';
    public const TYPE_ROUNDING       = 'rounding';

    protected $fillable = [
        'bill_id',
        'type',
        'amount',
        'reason',
        'actual_amount',
        'created_by',
    ];

    protected $casts = [
        'amount'        => 'decimal:2',
        'actual_amount' => 'decimal:2',
    ];

    public function bill()
    {
        return $this->belongsTo(UtilityBillingProof::class, 'bill_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isCredit(): bool
    {
        return (float) $this->amount < 0;
    }

    public function label(): string
    {
        return $this->isCredit() ? 'Credit' : 'Additional charge';
    }
}
