<?php

namespace App\Support;

use App\Models\Assessment;
use App\Models\ExamResult;

class MarkCalculator
{
    /**
     * Percentage for one continuous assessment row (0–100), or null when no mark.
     */
    public static function assessmentPercentage($assessment): ?float
    {
        if (! $assessment) {
            return null;
        }

        if ($assessment->percentage !== null) {
            return (float) $assessment->percentage;
        }

        if ($assessment->raw_mark !== null && (float) $assessment->max_mark > 0) {
            return round(((float) $assessment->raw_mark / (float) $assessment->max_mark) * 100, 1);
        }

        return null;
    }

    /**
     * Average percentage across a pupil's continuous assessments for a subject/term.
     */
    public static function caAverage($assessments): ?float
    {
        $values = collect($assessments)
            ->map(fn ($a) => self::assessmentPercentage($a))
            ->filter(fn ($v) => $v !== null)
            ->values();

        return $values->isEmpty() ? null : round($values->avg(), 1);
    }

    /**
     * Average percentage of mid-term and end-of-term exam marks (whichever exist).
     */
    public static function examAverage(?ExamResult $exam): ?float
    {
        if (! $exam) {
            return null;
        }

        $values = array_filter(
            [$exam->mid_term_mark, $exam->end_of_term_mark],
            fn ($m) => $m !== null && $m !== ''
        );

        return $values ? round(array_sum(array_map('floatval', $values)) / count($values), 1) : null;
    }

    /**
     * Overall subject mark: average of the available CA average and exam average.
     */
    public static function overall(?float $ca, ?float $exam): ?float
    {
        $values = array_filter([$ca, $exam], fn ($v) => $v !== null);

        return $values ? round(array_sum($values) / count($values), 1) : null;
    }

    public static function grade(?float $average): string
    {
        if ($average === null) {
            return '-';
        }

        return match (true) {
            $average >= 75 => 'A',
            $average >= 60 => 'B',
            $average >= 50 => 'C',
            $average >= 45 => 'D',
            $average >= 40 => 'E',
            default => 'F',
        };
    }

    public static function remark(?string $grade): string
    {
        return match ($grade) {
            'A' => 'Excellent',
            'B' => 'Very Good',
            'C' => 'Good',
            'D' => 'Satisfactory',
            'E' => 'Pass',
            default => $grade === '-' ? '-' : 'Fail',
        };
    }

    /**
     * Full stat bundle for one pupil/subject/term.
     */
    public static function stat($assessments, ?ExamResult $exam): array
    {
        $ca   = self::caAverage($assessments);
        $examAvg = self::examAverage($exam);
        $avg  = self::overall($ca, $examAvg);
        $grade = self::grade($avg);

        return [
            'ca'     => $ca,
            'mid'    => $exam?->mid_term_mark !== null ? (float) $exam->mid_term_mark : null,
            'end'    => $exam?->end_of_term_mark !== null ? (float) $exam->end_of_term_mark : null,
            'exam'   => $examAvg,
            'avg'    => $avg,
            'grade'  => $grade,
            'remark' => self::remark($grade),
        ];
    }
}
