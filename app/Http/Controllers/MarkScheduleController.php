<?php

namespace App\Http\Controllers;

use App\Models\Assessment;
use App\Models\ClassModel;
use App\Models\ExamResult;
use App\Models\Pupil;
use App\Models\School;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TermDate;
use App\Models\TimetableEntry;
use App\Support\MarkCalculator;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class MarkScheduleController extends Controller
{
    public const TERMS = ['term 1', 'term 2', 'term 3'];

    public function index(Request $request)
    {
        return view('markSchedule.index', $this->buildData($request));
    }

    public function downloadPdf(Request $request)
    {
        $data = $this->buildData($request);

        if (! $data['class']) {
            abort(404, 'No class selected.');
        }

        $pdf = Pdf::loadView('markSchedule.pdf', $data);
        if (! $data['subject']) {
            $pdf->setPaper('a4', 'landscape');
        }

        $slug = Str::slug($data['class']->name . '_' . $data['term'] . '_mark_schedule');

        return $pdf->download($slug . '.pdf');
    }

    private function buildData(Request $request): array
    {
        $user = Auth::user();
        if (! in_array($user->user_type, ['teacher', 'admin', 'secretary'], true)) {
            abort(403, 'Mark schedule is not available for this account.');
        }

        $schoolId = (int) $user->school_id;
        $school   = School::find($schoolId);

        $term = strtolower(trim((string) $request->input('term', '')));
        if (! in_array($term, self::TERMS, true)) {
            $term = $this->currentTerm($schoolId);
        }

        $allClasses = ClassModel::where('school_id', $schoolId)->orderBy('name')->get();
        if (in_array($user->user_type, ['admin', 'secretary'], true)) {
            $classes = $allClasses;
        } else {
            $teacher = Teacher::where('user_id', $user->id)->first();
            $classes = collect();
            if ($teacher) {
                $linked = \DB::table('class_teacher')->where('teacher_id', $teacher->id)->pluck('class_id')->all();
                $taught = TimetableEntry::where('teacher_id', $teacher->id)->distinct()->pluck('class_id')->all();
                $classes = $allClasses->filter(fn ($class) => (int) $teacher->class_id === (int) $class->id
                    || in_array($class->id, $linked)
                    || in_array($class->id, $taught))->values();
            }
        }

        $allSubjects = Subject::where('school_id', $schoolId)->orderBy('name')->get();

        $classId = (int) $request->input('class_id');
        $class   = $classes->firstWhere('id', $classId) ?: $classes->first();

        // Subjects are school-wide; a class only takes the subjects that appear
        // in its own assessment/exam results or on its timetable.
        $classSubjects = collect();
        if ($class) {
            $classSubjectIds = Assessment::whereHas('pupil', fn ($q) => $q->where('class_id', $class->id))
                ->distinct()->pluck('subject_id')
                ->merge(ExamResult::whereHas('pupil', fn ($q) => $q->where('class_id', $class->id))
                    ->distinct()->pluck('subject_id'))
                ->merge(TimetableEntry::where('class_id', $class->id)
                    ->whereNotNull('subject_id')->distinct()->pluck('subject_id'))
                ->unique()
                ->values();

            $classSubjects = $allSubjects->whereIn('id', $classSubjectIds)->values();
        }

        $subjectOptions = $class ? $classSubjects : $allSubjects;
        $subjectId      = (int) $request->input('subject_id');
        $subject        = $subjectOptions->firstWhere('id', $subjectId);

        $pupils            = collect();
        $matrix            = [];
        $detail            = [];
        $assessmentColumns = collect();
        $summary = [
            'pupils'      => 0,
            'subjects'    => 0,
            'assessments' => 0,
            'exams'       => 0,
        ];

        if ($class) {
            $pupils = Pupil::where('school_id', $schoolId)
                ->where('class_id', $class->id)
                ->orderBy('last_name')
                ->orderBy('first_name')
                ->get();

            $pupilIds = $pupils->pluck('id')->all();

            $assessments = Assessment::with('subject')
                ->whereRaw('LOWER(term) = ?', [$term])
                ->whereIn('pupil_id', $pupilIds)
                ->when($subject, fn ($q) => $q->where('subject_id', $subject->id))
                ->orderBy('assessment_date')
                ->get();

            $exams = ExamResult::with('subject')
                ->whereRaw('LOWER(term) = ?', [$term])
                ->whereIn('pupil_id', $pupilIds)
                ->when($subject, fn ($q) => $q->where('subject_id', $subject->id))
                ->get();

            $assessmentsByPupil = $assessments->groupBy('pupil_id');
            $examsByPupil       = $exams->groupBy('pupil_id');

            $summary = [
                'pupils'      => $pupils->count(),
                'subjects'    => $assessments->pluck('subject_id')->merge($exams->pluck('subject_id'))->unique()->count(),
                'assessments' => $assessments->count(),
                'exams'       => $exams->count(),
            ];

            if ($subject) {
                // One column per distinct assessment paper (title + date) for the subject.
                $assessmentColumns = $assessments
                    ->groupBy(fn ($a) => $a->title . '|' . optional($a->assessment_date)->toDateString())
                    ->map(fn ($group) => [
                        'key'   => $group->first()->title . '|' . optional($group->first()->assessment_date)->toDateString(),
                        'title' => $group->first()->title,
                        'date'  => $group->first()->assessment_date,
                    ])
                    ->sortBy(fn ($col) => $col['date']?->timestamp ?? 0)
                    ->values();

                foreach ($pupils as $pupil) {
                    $pupilAssessments = $assessmentsByPupil->get($pupil->id, collect());
                    $exam = $examsByPupil->get($pupil->id, collect())->firstWhere('subject_id', $subject->id);

                    $cells = [];
                    foreach ($assessmentColumns as $col) {
                        $match = $pupilAssessments->first(function ($a) use ($subject, $col) {
                            return (int) $a->subject_id === (int) $subject->id
                                && $a->title === $col['title']
                                && optional($a->assessment_date)->toDateString() === optional($col['date'])->toDateString();
                        });
                        $cells[$col['key']] = $match;
                    }

                    $detail[$pupil->id] = [
                        'cells' => $cells,
                        'exam'  => $exam,
                        'stat'  => MarkCalculator::stat(
                            $pupilAssessments->where('subject_id', $subject->id)->values(),
                            $exam
                        ),
                    ];
                }
            } else {
                foreach ($pupils as $pupil) {
                    $pupilAssessments = $assessmentsByPupil->get($pupil->id, collect());
                    $pupilExams       = $examsByPupil->get($pupil->id, collect());

                    $row = ['subjects' => []];
                    $avgs = [];
                    foreach ($classSubjects as $subj) {
                        $stat = MarkCalculator::stat(
                            $pupilAssessments->where('subject_id', $subj->id)->values(),
                            $pupilExams->firstWhere('subject_id', $subj->id)
                        );
                        $row['subjects'][$subj->id] = $stat;
                        if ($stat['avg'] !== null) {
                            $avgs[] = $stat['avg'];
                        }
                    }

                    $row['average'] = $avgs ? round(array_sum($avgs) / count($avgs), 1) : null;
                    $row['grade']   = MarkCalculator::grade($row['average']);
                    $matrix[$pupil->id] = $row;
                }
            }
        }

        return [
            'school'            => $school,
            'term'              => $term,
            'terms'             => self::TERMS,
            'classes'           => $classes,
            'class'             => $class,
            'subjects'          => $subjectOptions,
            'subject'           => $subject,
            'pupils'            => $pupils,
            'matrix'            => $matrix,
            'detail'            => $detail,
            'assessmentColumns' => $assessmentColumns,
            'summary'           => $summary,
        ];
    }

    private function currentTerm(int $schoolId): string
    {
        $termDate = TermDate::forDate($schoolId, now());

        return 'term ' . ($termDate?->term ?? 1);
    }
}
