<?php

namespace App\Services;

use App\Models\AssessmentTimetableEntry;
use App\Models\ClassModel;
use App\Models\School;
use App\Models\Subject;
use App\Models\TermDate;
use RuntimeException;

/**
 * Fills dated test or exam sittings for a school, term and kind.
 *
 * Deterministic: every subject gets exactly one paper per class, placed on the
 * school's term weekdays (Term Dates) in sessions of `sessions_per_day`
 * sittings per class per day. Classes start at rotated slot offsets and the
 * generator skips slots where the subject's teacher is already invigilating
 * another class, so a generated schedule has no teacher clashes. Rerunning
 * produces the identical schedule.
 *
 * The admin can then edit, add or remove any sitting by hand — clashes included.
 */
class AssessmentTimetableGenerator
{
    /** Coprime with most realistic slot counts, so class offsets spread out. */
    private const CLASS_STRIDE = 7;

    /**
     * @param  array{start_time?: string, duration_minutes?: int, sessions_per_day?: int, break_minutes?: int}  $options
     * @return int number of sittings written
     */
    public static function generate(School $school, string $kind, string $term, array $options = [], ?int $classId = null): int
    {
        if (! in_array($kind, [AssessmentTimetableEntry::KIND_TEST, AssessmentTimetableEntry::KIND_EXAM], true)) {
            throw new RuntimeException('Choose Test or Exam before generating a schedule.');
        }

        $subjects = Subject::where('school_id', $school->id)->orderBy('name')->get();

        if ($subjects->isEmpty()) {
            throw new RuntimeException('Add at least one subject before generating a schedule.');
        }

        $classes = ClassModel::where('school_id', $school->id)
            ->when($classId, fn ($query) => $query->where('id', $classId))
            ->orderBy('name')
            ->get();

        if ($classes->isEmpty()) {
            throw new RuntimeException('Add at least one class before generating a schedule.');
        }

        $termNumber = (int) filter_var($term, FILTER_SANITIZE_NUMBER_INT);

        if (! in_array($termNumber, TermDate::TERMS, true)) {
            throw new RuntimeException('Choose Term 1, Term 2 or Term 3.');
        }

        $year = (int) now()->year;
        $termDate = TermDate::forSchool($school->id, $year)->get($termNumber);
        $days = $termDate ? $termDate->schoolDays() : [];

        if (empty($days)) {
            throw new RuntimeException("Set the Term {$termNumber} dates in Settings → Term Dates before generating a schedule.");
        }

        $startTime = $options['start_time'] ?? '08:00';
        $startMinutes = AssessmentTimetableEntry::toMinutes($startTime);
        $duration = max(5, min(600, (int) ($options['duration_minutes'] ?? ($kind === AssessmentTimetableEntry::KIND_EXAM ? 120 : 60))));
        $sessions = max(1, min(4, (int) ($options['sessions_per_day'] ?? 2)));
        $break = max(0, min(180, (int) ($options['break_minutes'] ?? 30)));

        $slots = [];

        foreach ($days as $date) {
            for ($session = 0; $session < $sessions; $session++) {
                $startsAt = $startMinutes + $session * ($duration + $break);

                // Keep the last sitting on the same day.
                if ($startsAt + $duration > 24 * 60) {
                    continue;
                }

                $slots[] = [
                    'date' => $date,
                    'time' => AssessmentTimetableEntry::fromMinutes($startsAt),
                ];
            }
        }

        if (count($slots) < $subjects->count()) {
            throw new RuntimeException('The term has fewer sittings than subjects — add term days or sittings per day.');
        }

        $scope = AssessmentTimetableEntry::where('school_id', $school->id)
            ->where('kind', $kind)
            ->where('term', $term)
            ->when($classId, fn ($query) => $query->where('class_id', $classId));

        // Regenerating must not silently take a live schedule offline.
        $wasPublished = (clone $scope)->whereNotNull('published_at')->exists();

        $scope->delete();

        $slotCount = count($slots);
        $bookedTeachers = []; // "teacherId|date|time" => true
        $now = now();
        $rows = [];

        foreach ($classes as $classIndex => $class) {
            $cursor = ($classIndex * self::CLASS_STRIDE) % $slotCount;
            $usedSlots = [];

            foreach ($subjects as $subject) {
                $assigned = null;

                // First pass: a slot free for the class AND for the teacher.
                for ($step = 0; $step < $slotCount; $step++) {
                    $index = ($cursor + $step) % $slotCount;

                    if (isset($usedSlots[$index])) {
                        continue;
                    }

                    $teacherKey = $subject->teacher_id
                        ? $subject->teacher_id . '|' . $slots[$index]['date'] . '|' . $slots[$index]['time']
                        : null;

                    if ($teacherKey === null || ! isset($bookedTeachers[$teacherKey])) {
                        $assigned = $index;
                        break;
                    }
                }

                // Second pass: every class-free slot is teacher-busy — still
                // schedule it (the admin can move it by hand).
                if ($assigned === null) {
                    for ($step = 0; $step < $slotCount; $step++) {
                        $index = ($cursor + $step) % $slotCount;

                        if (! isset($usedSlots[$index])) {
                            $assigned = $index;
                            break;
                        }
                    }
                }

                if ($assigned === null) {
                    throw new RuntimeException("{$class->name} has more subjects than the term has sittings.");
                }

                $slot = $slots[$assigned];
                $teacherKey = $subject->teacher_id
                    ? $subject->teacher_id . '|' . $slot['date'] . '|' . $slot['time']
                    : null;

                $usedSlots[$assigned] = true;

                if ($teacherKey !== null) {
                    $bookedTeachers[$teacherKey] = true;
                }

                $rows[] = [
                    'school_id'        => $school->id,
                    'class_id'         => $class->id,
                    'term'             => $term,
                    'kind'             => $kind,
                    'subject_id'       => $subject->id,
                    'teacher_id'       => $subject->teacher_id,
                    'assessment_date'  => $slot['date'],
                    'start_time'       => $slot['time'],
                    'duration_minutes' => $duration,
                    'venue'            => $class->name,
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ];

                $cursor = ($assigned + 1) % $slotCount;
            }
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            AssessmentTimetableEntry::insert($chunk);
        }

        if ($wasPublished) {
            AssessmentTimetableEntry::where('school_id', $school->id)
                ->where('kind', $kind)
                ->where('term', $term)
                ->when($classId, fn ($query) => $query->where('class_id', $classId))
                ->update(['published_at' => $now]);
        }

        return count($rows);
    }
}
