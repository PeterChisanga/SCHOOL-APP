<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class School extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'address',
        'email',
        'motto',
        'phone',
        'photo',
        'owner_id',
        'is_premium',
        'subscription_expires_at',
        'periods_per_day',
        'days_per_week',
    ];

    protected $casts = [
        'subscription_expires_at' => 'date',
        'periods_per_day'         => 'integer',
        'days_per_week'           => 'integer',
    ];

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function pupils()
    {
        return $this->hasMany(Pupil::class);
    }

    public function classes()
    {
        // Was SchoolClass::class, which doesn't exist; the class model is ClassModel.
        return $this->hasMany(ClassModel::class);
    }

    public function teachers()
    {
        return $this->hasMany(Teacher::class);
    }

    public function parents()
    {
        return $this->hasMany(ParentModel::class);
    }

    public function paymentDetail()
    {
        return $this->hasOne(PaymentDetail::class);
    }

    public function subjects()
    {
        return $this->hasMany(Subject::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    /** Lenco money the platform has sent on to this school. */
    public function payouts()
    {
        return $this->hasMany(SchoolPayout::class);
    }

    public function expenses()
    {
        return $this->hasMany(Expense::class);
    }

    public function isPremium()
    {
        return $this->is_premium && (!$this->subscription_expires_at || $this->subscription_expires_at > now());
    }

    /**
     * Plan status as the platform sees it: 'premium' (active, same rule as
     * isPremium()), 'expired' (was premium, date passed) or 'free'.
     */
    public function planStatus(): string
    {
        if (!$this->is_premium) {
            return 'free';
        }

        return $this->isPremium() ? 'premium' : 'expired';
    }

    // Query scopes matching planStatus(), for platform lists and counts.

    public function scopeActivePremium($query)
    {
        return $query->where('is_premium', true)->where(function ($q) {
            $q->whereNull('subscription_expires_at')->orWhere('subscription_expires_at', '>', now());
        });
    }

    public function scopeExpiredPremium($query)
    {
        return $query->where('is_premium', true)->where('subscription_expires_at', '<=', now());
    }

    public function scopeFree($query)
    {
        return $query->where('is_premium', false);
    }

    public function scopeExpiringWithin($query, int $days)
    {
        return $query->where('is_premium', true)
            ->whereBetween('subscription_expires_at', [now(), now()->addDays($days)]);
    }
}
