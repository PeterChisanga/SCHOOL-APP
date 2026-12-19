<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    use HasFactory;

    protected $table = 'attendance';

    public const PRESENT = 'present';
    public const ABSENT  = 'absent';
    public const SICK    = 'sick';
    public const EXCUSED = 'excused';

    public const STATUSES = [self::PRESENT, self::ABSENT, self::SICK, self::EXCUSED];

    public const STATUS_LABELS = [
        self::PRESENT => 'Present',
        self::ABSENT  => 'Absent',
        self::SICK    => 'Sick',
        self::EXCUSED => 'Absent (permission)',
    ];

    public const STATUS_BADGES = [
        self::PRESENT => 'success',
        self::ABSENT  => 'danger',
        self::SICK    => 'warning',
        self::EXCUSED => 'info',
    ];

    protected $fillable = [
        'school_id',
        'class_id',
        'pupil_id',
        'date',
        'status',
        'excuse_note',
        'teacher_id',
    ];

    /**
     * Zero-filled status counts so views never have to guard missing keys.
     */
    public static function blankCounts(): array
    {
        return array_fill_keys(self::STATUSES, 0);
    }

    public static function label(?string $status): string
    {
        return self::STATUS_LABELS[$status] ?? 'Not recorded';
    }

    public static function badge(?string $status): string
    {
        return self::STATUS_BADGES[$status] ?? 'secondary';
    }

    protected $casts = [
        'date' => 'date',
    ];

    public function scopeForTerm($query, $termDate)
    {
        return $query->whereBetween('date', [
            $termDate->starts_on->toDateString(),
            $termDate->ends_on->toDateString(),
        ]);
    }

    public function school()
    {
        return $this->belongsTo(School::class);
    }

    public function class()
    {
        return $this->belongsTo(ClassModel::class, 'class_id');
    }

    public function pupil()
    {
        return $this->belongsTo(Pupil::class);
    }

    public function teacher()
    {
        return $this->belongsTo(Teacher::class);
    }
}
