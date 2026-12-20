<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Money the platform sent on to a school for fees parents paid through Lenco
 * (which lands in the platform's account). Each payout settles specific
 * parent payments (PaymentTransaction::school_payout_id).
 *
 *   gross_amount = sum of the parent payments it covers
 *   deduction    = what the platform kept (Lenco charges, commission), typed in by hand
 *   amount       = what was actually sent to the school
 */
class SchoolPayout extends Model
{
    use HasFactory;

    public const METHODS = [
        'bank_transfer' => 'Bank transfer',
        'mobile_money'  => 'Mobile money',
        'other'         => 'Other',
    ];

    protected $fillable = [
        'school_id',
        'amount',
        'gross_amount',
        'deduction',
        'deduction_reason',
        'method',
        'reference',
        'notes',
        'paid_by',
        'paid_at',
    ];

    protected $casts = [
        'paid_at'      => 'date',
        'amount'       => 'decimal:2',
        'gross_amount' => 'decimal:2',
        'deduction'    => 'decimal:2',
    ];

    public function school()
    {
        return $this->belongsTo(School::class);
    }

    /** Platform admin who recorded it (may since have been removed). */
    public function paidBy()
    {
        return $this->belongsTo(User::class, 'paid_by')
            ->withDefault(['first_name' => 'Removed', 'last_name' => 'admin']);
    }

    /** The parent payments this payout settled. */
    public function transactions()
    {
        return $this->hasMany(PaymentTransaction::class);
    }

    public function getMethodLabelAttribute(): string
    {
        return self::METHODS[$this->method] ?? '—';
    }
}
