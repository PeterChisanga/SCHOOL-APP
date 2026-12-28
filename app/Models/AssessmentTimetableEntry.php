<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssessmentTimetableEntry extends Model
{
    public const KIND_TEST = 'test';
    public const KIND_EXAM = 'exam';

    public const KINDS = [
        self::KIND_TEST => 'Test',
        self::KIND_EXAM => 'Exam',
    ];

    protected $fillable = [
        'school_id',
        'class_id',
        'term',
        'kind',
        'subject_id',
        'teacher_id',
        'assessment_date',
        'start_time',
        'duration_minutes',
        'venue',
        'published_at',
    ];

    protected $casts = [
        'assessment_date'  => 'date',
        'duration_minutes' => 'integer',
        'published_at'     => 'datetime',
    ];

    public function school()
    {
        return $this->belongsTo(School::class);
    }

    public function class()
    {
        return $this->belongsTo(ClassModel::class, 'class_id');
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function teacher()
    {
        return $this->belongsTo(Teacher::class);
    }

    public function scopePublished($query)
    {
        return $query->whereNotNull('published_at');
    }

    public static function kindLabel(string $kind): string
    {
        return self::KINDS[$kind] ?? ucfirst($kind);
    }

    /** 'HH:MM' regardless of whether the driver returns 'HH:MM' or 'HH:MM:SS'. */
    public function startLabel(): string
    {
        return substr((string) $this->start_time, 0, 5);
    }

    public function endLabel(): string
    {
        $minutes = self::toMinutes((string) $this->start_time) + (int) $this->duration_minutes;

        return self::fromMinutes($minutes);
    }

    public static function toMinutes(string $time): int
    {
        [$hours, $minutes] = array_pad(explode(':', $time), 2, '0');

        return ((int) $hours) * 60 + ((int) $minutes);
    }

    public static function fromMinutes(int $minutes): string
    {
        $minutes = max(0, min(24 * 60 - 1, $minutes));

        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }
}
