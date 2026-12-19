<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Pupil;
use App\Models\TermDate;
use Carbon\Carbon;

class AttendanceSheet
{
    /**
     * Term selector payload: the requested term, all terms for the year,
     * and the years a school can realistically have data for.
     */
    public function resolve(int $schoolId, $year = null, $term = null, ?Carbon $today = null): array
    {
        $today  = $today ?: now();
        $year   = (int) ($year ?: $today->year);
        $terms  = TermDate::forSchool($schoolId, $year);

        $selected = ($term && $terms->has((int) $term))
            ? $terms->get((int) $term)
            : TermDate::forDate($schoolId, $today);

        $years = range((int) $today->year, (int) $today->year - 2);

        return [
            'term'     => $selected,
            'terms'    => $terms,
            'years'    => $years,
            'year'     => $year,
            'selected' => (int) $selected->term,
        ];
    }

    /**
     * One pupil's attendance for a term.
     *
     * Returns every school day in the term (so unrecorded days are visible
     * as "—" rather than silently omitted) plus zero-filled status totals.
     */
    public function build(Pupil $pupil, TermDate $term): array
    {
        $from = $term->starts_on->toDateString();
        $to   = $term->ends_on->toDateString();

        $records = Attendance::where('pupil_id', $pupil->id)
            ->whereBetween('date', [$from, $to])
            ->get()
            ->keyBy(fn ($a) => $a->date->toDateString());

        $counts = Attendance::blankCounts();
        foreach ($records as $record) {
            if (array_key_exists($record->status, $counts)) {
                $counts[$record->status]++;
            }
        }

        $days = [];
        foreach ($term->schoolDays() as $day) {
            $record = $records->get($day);

            $days[] = [
                'date'   => $day,
                'status' => $record->status ?? null,
                'note'   => $record->excuse_note ?? null,
            ];
        }

        $recorded    = count($records);
        $schoolDays  = count($days);
        $rate        = $recorded > 0
            ? round($counts[Attendance::PRESENT] / $recorded * 100)
            : null;

        return [
            'days'       => $days,
            'counts'     => $counts,
            'recorded'   => $recorded,
            'schoolDays' => $schoolDays,
            'rate'       => $rate,
        ];
    }
}
