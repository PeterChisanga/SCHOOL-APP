<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PaymentTransaction extends Model
{
    use HasFactory;

    // No school_id: this table has no such column. The school comes from the
    // fee record (payment->school_id); see scopeForSchool().
    protected $fillable = [
        'payment_id',
        'amount',
        'service_charge',
        'mode_of_payment',
        'payment_method',
        'status',
        'date',
        'deposit_slip_id',
        'receipt_number',
        'parent_reference',
        'proof_of_payment_path',
        'verified_by',
        'verified_at',
        'rejection_reason',
    ];

    public function payment()
    {
        return $this->belongsTo(Payment::class);
    }

    /** The platform payout that sent this Lenco payment on to the school, if any. */
    public function payout()
    {
        return $this->belongsTo(SchoolPayout::class, 'school_payout_id');
    }

    /**
     * Parent payments that went through Lenco into the platform's account and
     * must be sent on to the school. Every Lenco collection gets a
     * system-made 'PAY-' receipt number (ParentPaymentController::processPayment);
     * manual bank-proof ones get 'MAN-' and staff-entered ones are numeric.
     * payment_method can't be used: it was added later with a default of
     * 'mobile_money', so old cash/deposit rows carry it too.
     *
     * Includes ones still awaiting confirmation; add ->where('status', 'successful')
     * (see scopeLencoReceived) for money actually received.
     */
    public function scopeLenco($query)
    {
        return $query->where('receipt_number', 'like', 'PAY-%');
    }

    /** Lenco payments the platform has actually received. */
    public function scopeLencoReceived($query)
    {
        return $query->lenco()->where('status', 'successful');
    }

    /** This table has no school_id column: the school comes from the fee record. */
    public function scopeForSchool($query, int $schoolId)
    {
        return $query->whereHas('payment', fn ($q) => $q->where('school_id', $schoolId));
    }

    public function isLenco(): bool
    {
        return str_starts_with((string) $this->receipt_number, 'PAY-');
    }

    /**
     * What the parent actually paid Lenco: the fee (amount, owed to the
     * school) plus the platform's service charge, if any.
     */
    public function getTotalPaidAttribute(): float
    {
        return round((float) $this->amount + (float) $this->service_charge, 2);
    }
}
