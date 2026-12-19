<?php

namespace App\Models;

use App\Services\ExamResultArchive;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class Pupil extends Model
{
    use HasFactory;

    protected $fillable = [
        'first_name',
        'middle_name',
        'last_name',
        'gender',
        'religion',
        'date_of_birth',
        'admission_date',
        'blood_group',
        'health_conditions',
        'school_id',
        'class_id',
    ];

    protected static function boot() {
        parent::boot();

        static::deleting(function ($pupil) {
            if ($pupil->parent) {
                $pupil->parent->delete();
            }

            // A deleted pupil must not take their marks with them: results go to
            // the archive, where they can still be read with plain SQL.
            ExamResultArchive::move(
                $pupil->examResults()->get(),
                ExamResultArchive::REASON_PUPIL_DELETED,
                Auth::id()
            );

            $pupil->payments()->delete();
        });
    }

    public function parent()
    {
        return $this->hasOne(ParentModel::class);
    }

    public function school()
    {
        return $this->belongsTo(School::class);
    }

    public function class()
    {
        return $this->belongsTo(ClassModel::class, 'class_id');
    }

    public function examResults()
    {
        return $this->hasMany(ExamResult::class);
    }

    public function assessments() {
        return $this->hasMany(Assessment::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * Total outstanding fees for this pupil across every term.
     *
     * `payments.balance` is maintained by PaymentController and the payment
     * webhooks; a tiny epsilon absorbs float noise from those updates.
     */
    public function outstandingBalance(): float
    {
        // Net position across every term: credits (negative balances from
        // over-payment) must offset what is still owed, otherwise a parent who
        // has paid in full but overpaid one term stays locked out of results.
        $raw = $this->payments()->sum('balance');

        return max(0.0, round((float) $raw, 2));
    }

    /**
     * Results are released to a parent only when nothing is owed.
     */
    public function hasClearedFees(): bool
    {
        return $this->outstandingBalance() <= 0.0;
    }

    protected $casts = [
        'date_of_birth' => 'date',
        'admission_date' => 'date',
    ];
}
