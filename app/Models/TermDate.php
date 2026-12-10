<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class TermDate extends Model
{
    protected $table = 'term_dates';

    protected $fillable = [
        'school_id',
        'year',
        'term',
        'starts_on',
        'ends_on',
    ];

    protected $casts = [
        'year'      => 'integer',
        'term'      => 'integer',
        'starts_on' => 'date',
        'ends_on'   => 'date',
    ];

    public const TERMS = [1, 2, 3];

    public function school()
    {
        return $this->belongsTo(School::class);
    }

    /**
     * Default boundaries used when a school has not configured a term yet.
     * Admin-editable on Settings -> Term Dates.
     */
    public static function defaultRange(int $term, int $year): array
    {
        $ranges = [
            1 => ['01-15', '04-15'],
            2 => ['05-15', '08-15'],
            3 => ['09-15', '12-15'],
        ];

        [$start, $end] = $ranges[$term] ?? $ranges[1];

        return [
            'starts_on' => Carbon::createFromFormat('Y-m-d', "{$year}-{$start}")->toDateString(),
            'ends_on'   => Carbon::createFromFormat('Y-m-d', "{$year}-{$end}")->toDateString(),
        ];
    }

    /**
     * All three term rows for a school/year, creating defaults once.
     * Writes are idempotent on the unique (school_id, year, term) index.
     */
    public static function forSchool(int $schoolId, int $year)
    {
        $existing = static::where('school_id', $schoolId)
            ->where('year', $year)
            ->get()
            ->keyBy('term');

        foreach (self::TERMS as $term) {
            if (!$existing->has($term)) {
                $existing->put($term, static::create([
                    'school_id' => $schoolId,
                    'year'      => $year,
                    'term'      => $term,
                ] + self::defaultRange($term, $year)));
            }
        }

        return $existing->sortKeys();
    }

    /**
     * The term whose range contains $date, else the next upcoming term,
     * else the last term of the year.
     */
    public static function forDate(int $schoolId, Carbon $date): ?self
    {
        $terms = static::forSchool($schoolId, (int) $date->year);
        $day = $date->toDateString();

        return $terms->first(fn ($t) => $t->starts_on->toDateString() <= $day && $day <= $t->ends_on->toDateString())
            ?? $terms->first(fn ($t) => $t->starts_on->toDateString() > $day)
            ?? $terms->last();
    }

    public function label(): string
    {
        return 'Term ' . $this->term . ' ' . $this->year;
    }

    public function schoolDays(): array
    {
        $days = [];
        $cursor = $this->starts_on->copy();
        $end = $this->ends_on->copy();

        while ($cursor->lte($end)) {
            if ($cursor->isWeekday()) {
                $days[] = $cursor->toDateString();
            }
            $cursor->addDay();
        }

        return $days;
    }
}
