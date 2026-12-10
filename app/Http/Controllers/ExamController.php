<?php

namespace App\Http\Controllers;

use App\Models\ExamResult;
use App\Models\Subject;
use App\Models\ClassModel;
use App\Models\Pupil;
use App\Models\School;
use App\Services\ExamResultArchive;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Barryvdh\DomPDF\Facade\Pdf;


class ExamController extends Controller {

    // public function index(Request $request) {
    //     $schoolId = Auth::user()->school_id;
    //     $classes = ClassModel::where('school_id', $schoolId)->get();
    //     $subjects = Subject::where('school_id', $schoolId)->get();

    //     $query = ExamResult::with(['pupil.class', 'subject'])->whereHas('pupil', function ($query) use ($schoolId) {
    //         $query->where('school_id', $schoolId);
    //     });

    //     if ($request->filled('class_id')) {
    //         $query->whereHas('pupil', function ($q) use ($request) {
    //             $q->where('class_id', $request->class_id);
    //         });
    //     }

    //     if ($request->filled('subject_id')) {
    //         $query->where('subject_id', $request->subject_id);
    //     }

    //     $examResults = $query
    //                 ->orderBy('updated_at', 'desc')
    //                 ->orderBy('created_at', 'desc')
    //                 ->get();

    //     return view('examResults.index', compact('examResults', 'classes', 'subjects'));
    // }

    public function index(Request $request) {
        $schoolId = Auth::user()->school_id;
        $classes  = ClassModel::where('school_id', $schoolId)->get();
        $subjects = Subject::where('school_id', $schoolId)->get();

        $query = ExamResult::with(['pupil.class', 'subject'])
            ->whereHas('pupil', function ($query) use ($schoolId) {
                $query->where('school_id', $schoolId);
            });

        if ($request->filled('class_id')) {
            $query->whereHas('pupil', function ($q) use ($request) {
                $q->where('class_id', $request->class_id);
            });
        }

        if ($request->filled('subject_id')) {
            $query->where('subject_id', $request->subject_id);
        }

        if ($request->filled('term')) {
            $query->where('term', $request->term);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('pupil', function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%");
            });
        }

        $examResults = $query
            ->orderBy('updated_at', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();

        // Group by pupil_id + term so each row = one pupil's full term results
        $groupedResults = $examResults->groupBy(function ($result) {
            return $result->pupil_id . '_' . $result->term;
        });

        // Fetch all assessments for this school, grouped by pupil_id + term
        $assessments = \App\Models\Assessment::with('subject')
            ->whereHas('pupil', function ($q) use ($schoolId) {
                $q->where('school_id', $schoolId);
            })
            ->when($request->filled('class_id'), function ($q) use ($request) {
                $q->whereHas('pupil', function ($q2) use ($request) {
                    $q2->where('class_id', $request->class_id);
                });
            })
            ->when($request->filled('term'), function ($q) use ($request) {
                $q->where('term', $request->term);
            })
            ->get()
            ->groupBy(function ($a) {
                return $a->pupil_id . '_' . $a->term;
            });

        return view('examResults.index', compact(
            'examResults', 'groupedResults', 'assessments', 'classes', 'subjects'
        ));
    }

    // public function create(Request $request) {
    //     $schoolId = Auth::user()->school_id;

    //     $subjects = Subject::where('school_id', $schoolId)->get();
    //     $classes = ClassModel::where('school_id', $schoolId)->get();
    //     $classId = $request->input('class_id');

    //     $pupils = Pupil::where('school_id', $schoolId)
    //                 ->when($classId, function ($query) use ($classId) {
    //                     return $query->where('class_id', $classId);
    //                 })
    //                 ->get();

    //     return view('examResults.create', compact('subjects', 'pupils', 'classes', 'classId'));
    // }

    // public function store(Request $request) {
    //     $this->validate($request, [
    //         'term' => 'required|string|max:255',
    //         'subject_id' => 'required|exists:subjects,id',
    //         'pupil_results.*.mid_term_mark' => 'required|numeric|min:0|max:100',
    //         'pupil_results.*.end_of_term_mark' => 'required|numeric|min:0|max:100',
    //     ]);

    //     $schoolId = Auth::user()->school_id;

    //     foreach ($request->input('pupil_results') as $pupilId => $result) {
    //         $pupil = Pupil::findOrFail($pupilId);
    //         if ($pupil->school_id !== $schoolId) {
    //             return redirect()->route('examResults.index')
    //                 ->with('error', 'You are not authorized to add an exam result for this pupil.');
    //         }

    //         ExamResult::create([
    //             'pupil_id' => $pupilId,
    //             'subject_id' => $request->input('subject_id'),
    //             'term' => $request->input('term'),
    //             'mid_term_mark' => $result['mid_term_mark'],
    //             'end_of_term_mark' => $result['end_of_term_mark'],
    //         ]);
    //     }

    //     return redirect()->route('examResults.index')
    //         ->with('success', 'Exam results recorded successfully!');
    // }

    public function create(Request $request) {
        $schoolId = Auth::user()->school_id;

        $subjects = Subject::where('school_id', $schoolId)->get();
        $classes = ClassModel::where('school_id', $schoolId)->get();
        $pupils = Pupil::where('school_id', $schoolId)->get(); // Fetch all pupils for dropdown
        $classId = $request->input('class_id');
        $pupilId = $request->input('pupil_id');

        // Fetch pupils for the selected class, if any
        $classPupils = $classId
            ? Pupil::where('school_id', $schoolId)->where('class_id', $classId)->get()
            : collect();

        return view('examResults.create', compact('subjects', 'classes', 'pupils', 'classId', 'pupilId', 'classPupils'));
    }

    // public function store(Request $request) {
    //     $schoolId = Auth::user()->school_id;
    //     $isPremium = Auth::user()->isPremium();

    //     $validationRules = [
    //         'subject_id' => 'required|exists:subjects,id',
    //         'term' => 'required|string|max:255',
    //     ];

    //     if ($isPremium) {
    //         $validationRules += [
    //             'mid_term_raw' => 'required|numeric|min:0',
    //             'mid_term_max' => 'required|numeric|min:1',
    //             'end_term_raw' => 'required|numeric|min:0',
    //             'end_term_max' => 'required|numeric|min:1',
    //         ];
    //     } else {
    //         $validationRules += [
    //             'mid_term_mark' => 'required|numeric|min:0|max:100',
    //             'end_of_term_mark' => 'required|numeric|min:0|max:100',
    //         ];
    //     }

    //     $this->validate($request, $validationRules);

    //     if ($request->entry_type == 'single' && !empty($request->single_pupil['pupil_id'])) {
    //         $pupilId = $request->single_pupil['pupil_id'];
    //         $data = $request->single_pupil;

    //         $examResultData = [
    //             'pupil_id' => $pupilId,
    //             'subject_id' => $request->subject_id,
    //             'term' => $request->term,
    //             'comments' => $data['comments'],
    //         ];

    //         if ($isPremium) {
    //             $midTermPercentage = ($data['mid_term_max'] > 0) ? min(($data['mid_term_raw'] / $data['mid_term_max']) * 100, 100) : 0;
    //             $endTermPercentage = ($data['end_term_max'] > 0) ? min(($data['end_term_raw'] / $data['end_term_max']) * 100, 100) : 0;

    //             $examResultData += [
    //                 'mid_term_raw' => $data['mid_term_raw'],
    //                 'mid_term_max' => $data['mid_term_max'],
    //                 'mid_term_mark' => $midTermPercentage,
    //                 'end_term_raw' => $data['end_term_raw'],
    //                 'end_term_max' => $data['end_term_max'],
    //                 'end_of_term_mark' => $endTermPercentage,
    //             ];
    //         } else {
    //             $examResultData += [
    //                 'mid_term_mark' => $data['mid_term_mark'],
    //                 'end_of_term_mark' => $data['end_of_term_mark'],
    //             ];
    //         }

    //         ExamResult::create($examResultData);
    //     } else {
    //         foreach ($request->pupil_results as $pupilId => $result) {
    //             $examResultData = [
    //                 'pupil_id' => $pupilId,
    //                 'subject_id' => $request->subject_id,
    //                 'term' => $request->term,
    //                 'mid_term_mark' => $result['mid_term_mark'],
    //                 'end_of_term_mark' => $result['end_of_term_mark'],
    //                 'comments' => $result['comments'],
    //             ];

    //             ExamResult::create($examResultData);
    //         }
    //     }

    //     return redirect()->route('examResults.index')
    //         ->with('success', 'Exam results saved successfully!');
    // }

    public function store(Request $request) {
        $schoolId = Auth::user()->school_id;
        $isPremium = Auth::user()->isPremium();

        $validationRules = [
            'subject_id' => 'required|exists:subjects,id',
            'term' => 'required|string|max:255',
        ];

        // Marks are optional: a pupil may have only mid-term, only end-of-term,
        // or no marks at all (their row is then skipped).
        $markRule = 'nullable|numeric|min:0|max:100';
        $rawRule  = 'nullable|numeric|min:0';
        $maxRule  = 'nullable|numeric|min:1';

        $single = $request->entry_type == 'single' && !empty($request->single_pupil['pupil_id']);
        $prefix = $single ? 'single_pupil' : 'pupil_results.*';

        if ($isPremium) {
            $validationRules += [
                "{$prefix}.mid_term_raw"  => $rawRule,
                "{$prefix}.mid_term_max"  => $maxRule,
                "{$prefix}.end_term_raw"  => $rawRule,
                "{$prefix}.end_term_max"  => $maxRule,
            ];
        } else {
            $validationRules += [
                "{$prefix}.mid_term_mark"    => $markRule,
                "{$prefix}.end_of_term_mark" => $markRule,
            ];
        }

        $this->validate($request, $validationRules);

        // Normalise a submitted number: blank/null stays null so it can be skipped.
        $num = function ($value) {
            return ($value === null || $value === '') ? null : (float) $value;
        };

        // Build one result row, or null when the pupil has no marks at all.
        $build = function ($pupilId, array $data) use ($request, $isPremium, $num) {
            $row = [
                'pupil_id'   => $pupilId,
                'subject_id' => $request->subject_id,
                'term'       => $request->term,
                'comments'   => $data['comments'] ?? null,
            ];

            if ($isPremium) {
                $midRaw = $num($data['mid_term_raw'] ?? null);
                $midMax = $num($data['mid_term_max'] ?? null);
                $endRaw = $num($data['end_term_raw'] ?? null);
                $endMax = $num($data['end_term_max'] ?? null);

                $midMark = ($midRaw !== null && $midMax !== null && $midMax > 0)
                    ? min(($midRaw / $midMax) * 100, 100) : null;
                $endMark = ($endRaw !== null && $endMax !== null && $endMax > 0)
                    ? min(($endRaw / $endMax) * 100, 100) : null;

                $row += [
                    'mid_term_raw'     => $midRaw,
                    'mid_term_max'     => $midMax,
                    'mid_term_mark'    => $midMark,
                    'end_term_raw'     => $endRaw,
                    'end_term_max'     => $endMax,
                    'end_of_term_mark' => $endMark,
                ];

                $hasMarks = $midRaw !== null || $endRaw !== null;
            } else {
                $midMark = $num($data['mid_term_mark'] ?? null);
                $endMark = $num($data['end_of_term_mark'] ?? null);

                $row += [
                    'mid_term_mark'    => $midMark,
                    'end_of_term_mark' => $endMark,
                ];

                $hasMarks = $midMark !== null || $endMark !== null;
            }

            return $hasMarks ? $row : null;
        };

        $rows = [];

        if ($single) {
            $data = $request->single_pupil;
            $row  = $build($data['pupil_id'], $data);
            if ($row) {
                $rows[] = $row;
            }
        } elseif (!empty($request->pupil_results)) {
            foreach ($request->pupil_results as $pupilId => $result) {
                $row = $build($pupilId, $result);
                if ($row) {
                    $rows[] = $row;
                }
            }
        }

        if (empty($rows)) {
            return redirect()->back()->withErrors(['marks' => 'No marks entered. Please fill in at least one pupil.'])->withInput();
        }

        foreach ($rows as $row) {
            $key = [
                'pupil_id'   => $row['pupil_id'],
                'subject_id' => $row['subject_id'],
                'term'       => $row['term'],
            ];

            // Update only the marks actually submitted this time, so entering
            // a mid-term does not wipe an existing end-of-term mark.
            $patch = [];
            foreach (['mid_term_mark', 'mid_term_raw', 'mid_term_max',
                      'end_of_term_mark', 'end_term_raw', 'end_term_max'] as $field) {
                if (($row[$field] ?? null) !== null) {
                    $patch[$field] = $row[$field];
                }
            }
            if (! empty($row['comments'])) {
                $patch['comments'] = $row['comments'];
            }

            // One result per pupil/subject/term is enforced by a unique index, so
            // this must never blind-insert: two teachers saving the same pupil at
            // the same moment would otherwise collide with a 500.
            try {
                ExamResult::updateOrCreate($key, $patch);
            } catch (QueryException $e) {
                if (! $this->isDuplicateKey($e)) {
                    throw $e;
                }

                ExamResult::where($key)->update($patch);
            }
        }

        return redirect()->route('examResults.index')
            ->with('success', count($rows) . ' exam result(s) saved successfully!');
    }

    public function show(ExamResult $examResult) {
        $schoolId = Auth::user()->school_id;

        if ($examResult->pupil->school_id !== $schoolId) {
            return redirect()->route('examResults.index')
                ->with('error', 'You are not authorized to view this exam result.');
        }

        $terms = $examResult->pupil->examResults->pluck('term')->unique();

        // Fetch assessments grouped by term for this pupil
        $assessmentsByTerm = $examResult->pupil->assessments()
            ->with('subject')
            ->get()
            ->groupBy('term');

        // Calculate position in class for each term (existing logic unchanged)
        $positions = [];
        $classId = $examResult->pupil->class_id;
        foreach ($terms as $term) {
            $classResults = ExamResult::whereHas('pupil', function ($query) use ($classId) {
                $query->where('class_id', $classId);
            })->where('term', $term)->get();

            $pupilTotals = $classResults->groupBy('pupil_id')->map(function ($pupilResults) {
                $total = $pupilResults->sum(function ($result) {
                    $marks = array_filter(
                        [$result->mid_term_mark, $result->end_of_term_mark],
                        fn ($m) => $m !== null
                    );
                    return $marks ? array_sum($marks) / count($marks) : 0;
                });
                return [
                    'pupil_id' => $pupilResults->first()->pupil_id,
                    'total'    => $total,
                ];
            })->sortByDesc('total')->values();

            $currentPosition = 1;
            $previousTotal   = null;
            $skipPositions   = 0;
            foreach ($pupilTotals as $pupilData) {
                if ($previousTotal !== $pupilData['total']) {
                    $currentPosition += $skipPositions;
                    $skipPositions = 1;
                } else {
                    $skipPositions++;
                }
                if ($pupilData['pupil_id'] == $examResult->pupil->id) {
                    $positions[$term] = $currentPosition;
                    break;
                }
                $previousTotal = $pupilData['total'];
            }
            if (!isset($positions[$term])) {
                $positions[$term] = '-';
            }
        }

        return view('examResults.show', compact('examResult', 'terms', 'positions', 'assessmentsByTerm'));
    }

    // public function exportPdf(Pupil $pupil, $term) {
    //     $schoolId = $pupil->school_id;
    //     $school = School::find($schoolId);

    //     if ($pupil->school_id !== $schoolId) {
    //         return redirect()->route('examResults.index')
    //             ->with('error', 'You are not authorized to export this exam result.');
    //     }

    //     // Fetch results for the selected term only
    //     $examResultsForTerm = $pupil->examResults->where('term', $term);

    //     // Calculate position in class for the term
    //     $classId = $pupil->class_id;
    //     $classResults = ExamResult::whereHas('pupil', function ($query) use ($classId) {
    //         $query->where('class_id', $classId);
    //     })->where('term', $term)->get();

    //     $pupilTotals = $classResults->groupBy('pupil_id')->map(function ($pupilResults) {
    //         $total = $pupilResults->sum(function ($result) {
    //             return ($result->mid_term_mark ?? 0) + ($result->end_of_term_mark ?? 0) / 2;
    //         });
    //         return [
    //             'pupil_id' => $pupilResults->first()->pupil_id,
    //             'total' => $total,
    //         ];
    //     })->sortByDesc('total')->values();

    //     $currentPosition = 1;
    //     $previousTotal = null;
    //     $skipPositions = 0;
    //     $position = null;
    //     foreach ($pupilTotals as $index => $pupilData) {
    //         if ($previousTotal !== $pupilData['total']) {
    //             $currentPosition += $skipPositions;
    //             $skipPositions = 1;
    //         } else {
    //             $skipPositions++;
    //         }
    //         if ($pupilData['pupil_id'] == $pupil->id) {
    //             $position = $currentPosition;
    //             break;
    //         }
    //         $previousTotal = $pupilData['total'];
    //     }

    //     // Determine year based on latest result or current year
    //     $year = $examResultsForTerm->isNotEmpty() ? $examResultsForTerm->last()->created_at->format('Y') : now()->format('Y');

    //     // Pass selected term, exam results, school, position, and year to the PDF view
    //     $pdf = PDF::loadView('examResults.pdf', [
    //         'pupil' => $pupil,
    //         'school' => $school,
    //         'examResultsForTerm' => $examResultsForTerm,
    //         'term' => $term,
    //         'position' => $position,
    //         'year' => $year,
    //     ]);

    //     return $pdf->download("exam_results_{$pupil->first_name}_{$term}.pdf");
    // }

    public function exportPdf($pupil, $term) {
        if (!auth()->check() && !session('otp_verified')) {
            abort(403, 'Unauthorized access to exam results.');
        }

        $pupil = $pupil instanceof Pupil ? $pupil : Pupil::findOrFail($pupil);

        $isAuthorizedStaff = auth()->check()
            && (int) auth()->user()->school_id === (int) $pupil->school_id;

        $verifiedPupilIds = array_map(
            'intval',
            (array) session('otp_pupil_ids', array_filter([session('otp_pupil_id')]))
        );
        $isAuthorizedParent = (bool) session('otp_verified')
            && in_array((int) $pupil->id, $verifiedPupilIds, true);

        if (!$isAuthorizedStaff && !$isAuthorizedParent) {
            abort(403, 'Unauthorized access to exam results.');
        }

        // Parents only receive results once the pupil's fee balance is zero.
        // Staff printing on school business are unaffected.
        if ($isAuthorizedParent && !$isAuthorizedStaff && $pupil->outstandingBalance() > 0) {
            abort(403, 'Results are withheld until the outstanding fee balance is cleared.');
        }

        $schoolId = $pupil->school_id;
        $school   = School::find($schoolId);

        // Fetch results for the selected term
        $examResultsForTerm = $pupil->examResults->where('term', $term);

        // Fetch all assessments for this pupil and term
        $assessmentsForTerm = $pupil->assessments()
            ->with('subject')
            ->where('term', $term)
            ->orderBy('assessment_date')
            ->get();

        // Group assessments by subject_id
        $assessmentsBySubject = $assessmentsForTerm->groupBy('subject_id');

        // Collect all unique CA titles for column headers
        $allCaTitles = $assessmentsForTerm->pluck('title')->unique()->values();

        // Calculate position using the new weighted final mark
        $classId      = $pupil->class_id;
        $classResults = ExamResult::whereHas('pupil', function ($query) use ($classId) {
            $query->where('class_id', $classId);
        })->where('term', $term)->get();

        // For each pupil in the class, calculate their weighted final mark total
        $pupilTotals = $classResults->groupBy('pupil_id')->map(function ($pupilResults) use ($assessmentsBySubject) {
            $subjectFinalMarks = collect();

            foreach ($pupilResults as $result) {
                $caPercentages = collect();

                if ($result->mid_term_mark !== null) {
                    $caPercentages->push($result->mid_term_mark);
                }

                $subjectAssessments = \App\Models\Assessment::where('pupil_id', $result->pupil_id)
                    ->where('subject_id', $result->subject_id)
                    ->where('term', $result->term)
                    ->get();

                foreach ($subjectAssessments as $ca) {
                    $caPercentages->push($ca->percentage);
                }

                $caAverage    = $caPercentages->isNotEmpty() ? $caPercentages->avg() : null;
                $caWeighted   = $caAverage !== null ? $caAverage * 0.40 : null;
                $examWeighted = $result->end_of_term_mark !== null ? $result->end_of_term_mark * 0.60 : null;

                if ($caWeighted !== null && $examWeighted !== null) {
                    $subjectFinalMarks->push($caWeighted + $examWeighted);
                }
            }

            return [
                'pupil_id' => $pupilResults->first()->pupil_id,
                'total'    => $subjectFinalMarks->avg() ?? 0,
            ];
        })->sortByDesc('total')->values();

        $currentPosition = 1;
        $previousTotal   = null;
        $skipPositions   = 0;
        $position        = null;
        foreach ($pupilTotals as $pupilData) {
            if ($previousTotal !== $pupilData['total']) {
                $currentPosition += $skipPositions;
                $skipPositions = 1;
            } else {
                $skipPositions++;
            }
            if ($pupilData['pupil_id'] == $pupil->id) {
                $position = $currentPosition;
                break;
            }
            $previousTotal = $pupilData['total'];
        }

        $year = $examResultsForTerm->isNotEmpty()
            ? $examResultsForTerm->last()->created_at->format('Y')
            : now()->format('Y');

        $pdf = PDF::loadView('examResults.pdf', [
            'pupil'               => $pupil,
            'school'              => $school,
            'examResultsForTerm'  => $examResultsForTerm,
            'assessmentsBySubject'=> $assessmentsBySubject,
            'allCaTitles'         => $allCaTitles,
            'term'                => $term,
            'position'            => $position,
            'year'                => $year,
        ]);

        return $pdf->download("exam_results_{$pupil->first_name}_{$term}.pdf");
    }

    // public function edit(ExamResult $examResult) {
    //     $schoolId = Auth::user()->school_id;

    //     if ($examResult->pupil->school_id !== $schoolId) {
    //         return redirect()->route('examResults.index')
    //             ->with('error', 'You are not authorized to edit this exam result.');
    //     }

    //     $subjects = Subject::where('school_id', $schoolId)->get();

    //     return view('examResults.edit', compact('examResult', 'subjects'));
    // }

    // public function update(Request $request, ExamResult $examResult) {
    //     $this->validate($request, [
    //         'term' => 'required|string|max:255',
    //         'subject_id' => 'required|exists:subjects,id',
    //         'mid_term_mark' => 'required|numeric|min:0|max:100',
    //         'end_of_term_mark' => 'required|numeric|min:0|max:100',
    //     ]);

    //     $schoolId = Auth::user()->school_id;

    //     if ($examResult->pupil->school_id !== $schoolId) {
    //         return redirect()->route('examResults.index')
    //             ->with('error', 'You are not authorized to update this exam result.');
    //     }

    //     $examResult->update($request->all());

    //     return redirect()->route('examResults.index')
    //         ->with('success', 'Exam result updated successfully!');
    // }

    public function edit(ExamResult $examResult) {
        $schoolId = Auth::user()->school_id;

        if ($examResult->pupil->school_id !== $schoolId) {
            return redirect()->route('examResults.index')
                ->with('error', 'You are not authorized to edit this exam result.');
        }

        $subjects = Subject::where('school_id', $schoolId)->get();

        return view('examResults.edit', compact('examResult', 'subjects'));
    }

    public function update(Request $request, ExamResult $examResult) {
        $schoolId = Auth::user()->school_id;
        $isPremium = Auth::user()->isPremium();

        if ($examResult->pupil->school_id !== $schoolId) {
            return redirect()->route('examResults.index')
                ->with('error', 'You are not authorized to update this exam result.');
        }

        $validationRules = [
            'subject_id' => 'required|exists:subjects,id',
            'term' => 'required|string|max:255',
        ];

        if ($isPremium) {
            $validationRules += [
                'mid_term_raw' => 'nullable|numeric|min:0',
                'mid_term_max' => 'nullable|numeric|min:1',
                'end_term_raw' => 'nullable|numeric|min:0',
                'end_term_max' => 'nullable|numeric|min:1',
            ];
        } else {
            $validationRules += [
                'mid_term_mark' => 'nullable|numeric|min:0|max:100',
                'end_of_term_mark' => 'nullable|numeric|min:0|max:100',
            ];
        }

        $this->validate($request, $validationRules);

        $conflict = ExamResult::where('pupil_id', $examResult->pupil_id)
            ->where('subject_id', $request->subject_id)
            ->where('term', $request->term)
            ->where('id', '!=', $examResult->id)
            ->exists();

        if ($conflict) {
            return redirect()->back()->withErrors([
                'subject_id' => 'A result for this subject and term already exists for this pupil.',
            ])->withInput();
        }

        $updateData = [
            'subject_id' => $request->subject_id,
            'term' => $request->term,
            'comments' => $request->comments,
        ];

        $num = function ($value) {
            return ($value === null || $value === '') ? null : (float) $value;
        };

        if ($isPremium) {
            $midRaw = $num($request->mid_term_raw);
            $midMax = $num($request->mid_term_max);
            $endRaw = $num($request->end_term_raw);
            $endMax = $num($request->end_term_max);

            if ($midRaw !== null && $midMax !== null && $midRaw > $midMax) {
                return redirect()->back()->withErrors(['mid_term_raw' => 'Mid-term raw mark cannot exceed total mark.']);
            }
            if ($endRaw !== null && $endMax !== null && $endRaw > $endMax) {
                return redirect()->back()->withErrors(['end_term_raw' => 'End-term raw mark cannot exceed total mark.']);
            }

            $midMark = ($midRaw !== null && $midMax !== null && $midMax > 0) ? min(($midRaw / $midMax) * 100, 100) : null;
            $endMark = ($endRaw !== null && $endMax !== null && $endMax > 0) ? min(($endRaw / $endMax) * 100, 100) : null;

            $updateData += [
                'mid_term_raw'     => $midRaw,
                'mid_term_max'     => $midMax,
                'mid_term_mark'    => $midMark,
                'end_term_raw'     => $endRaw,
                'end_term_max'     => $endMax,
                'end_of_term_mark' => $endMark,
            ];
        } else {
            $updateData += [
                'mid_term_mark'    => $num($request->mid_term_mark),
                'end_of_term_mark' => $num($request->end_of_term_mark),
            ];
        }

        $examResult->update($updateData);

        return redirect()->route('examResults.index')
            ->with('success', 'Exam result updated successfully!');
    }

    /**
     * Show one pupil's whole-term results in a single editable table
     * (one row per subject), so re-entry updates instead of duplicating.
     */
    public function editTerm(Pupil $pupil, $term)
    {
        $schoolId = Auth::user()->school_id;

        if ($pupil->school_id !== $schoolId) {
            return redirect()->route('examResults.index')
                ->with('error', 'You are not authorized to edit these results.');
        }

        $subjects = Subject::where('school_id', $schoolId)->orderBy('name')->get();

        $results = $pupil->examResults()
            ->where('term', $term)
            ->get()
            ->keyBy('subject_id');

        return view('examResults.edit-term', compact('pupil', 'term', 'subjects', 'results'));
    }

    /**
     * Save the whole-term edit form. Blanking both halves of a subject
     * removes that result; otherwise the row is created or updated.
     */
    public function updateTerm(Request $request, Pupil $pupil, $term)
    {
        $schoolId = Auth::user()->school_id;

        if ($pupil->school_id !== $schoolId) {
            return redirect()->route('examResults.index')
                ->with('error', 'You are not authorized to update these results.');
        }

        $isPremium = Auth::user()->isPremium();

        $request->validate([
            'results.*.mid_term_mark'    => 'nullable|numeric|min:0|max:100',
            'results.*.end_of_term_mark' => 'nullable|numeric|min:0|max:100',
            'results.*.mid_term_raw'     => 'nullable|numeric|min:0',
            'results.*.mid_term_max'     => 'nullable|numeric|min:1',
            'results.*.end_term_raw'     => 'nullable|numeric|min:0',
            'results.*.end_term_max'     => 'nullable|numeric|min:1',
        ]);

        $num = function ($value) {
            return ($value === null || $value === '') ? null : (float) $value;
        };

        $saved = 0;

        foreach ($request->input('results', []) as $subjectId => $data) {
            $key = ['pupil_id' => $pupil->id, 'subject_id' => $subjectId, 'term' => $term];

            if ($isPremium) {
                $midRaw = $num($data['mid_term_raw'] ?? null);
                $midMax = $num($data['mid_term_max'] ?? null);
                $endRaw = $num($data['end_term_raw'] ?? null);
                $endMax = $num($data['end_term_max'] ?? null);

                $midMark = ($midRaw !== null && $midMax !== null && $midMax > 0)
                    ? min(($midRaw / $midMax) * 100, 100) : null;
                $endMark = ($endRaw !== null && $endMax !== null && $endMax > 0)
                    ? min(($endRaw / $endMax) * 100, 100) : null;

                $hasMarks = $midRaw !== null || $endRaw !== null;
            } else {
                $midRaw = $midMax = $endRaw = $endMax = null;

                $midMark = $num($data['mid_term_mark'] ?? null);
                $endMark = $num($data['end_of_term_mark'] ?? null);

                $hasMarks = $midMark !== null || $endMark !== null;
            }

            $existing = ExamResult::where($key)->first();

            // Both halves cleared -> retire the record (archived, not destroyed).
            if (! $hasMarks) {
                if ($existing) {
                    ExamResultArchive::move([$existing], ExamResultArchive::REASON_MANUAL, Auth::id());
                }
                continue;
            }

            ExamResult::updateOrCreate($key, $key + [
                'mid_term_mark'    => $midMark,
                'end_of_term_mark' => $endMark,
                'mid_term_raw'     => $midRaw,
                'mid_term_max'     => $midMax,
                'end_term_raw'     => $endRaw,
                'end_term_max'     => $endMax,
                'comments'         => $data['comments'] ?? null,
            ]);

            $saved++;
        }

        return redirect()->route('examResults.index')
            ->with('success', ucwords($term) . " results updated successfully ({$saved} subject(s)).");
    }

    /**
     * Delete every result for one pupil in one term (matches what the index's
     * Delete button promises).
     */
    public function destroyTerm(Pupil $pupil, $term)
    {
        $schoolId = Auth::user()->school_id;

        if ($pupil->school_id !== $schoolId) {
            return redirect()->route('examResults.index')
                ->with('error', 'You are not authorized to delete these results.');
        }

        $deleted = ExamResultArchive::moveQuery(
            ExamResult::where('pupil_id', $pupil->id)->where('term', $term),
            ExamResultArchive::REASON_MANUAL,
            Auth::id()
        );

        return redirect()->route('examResults.index')
            ->with('success', "Deleted {$deleted} result(s) for " . ucwords($term) . '.');
    }

    /**
     * SQLSTATE 23000 / MySQL 1062 — a unique index rejected the write because
     * another request created the same result a moment earlier.
     */
    private function isDuplicateKey(QueryException $e): bool
    {
        return $e->getCode() === '23000' || ($e->errorInfo[1] ?? null) === 1062;
    }

    public function destroy(ExamResult $examResult) {
        $schoolId = Auth::user()->school_id;

        if ($examResult->pupil->school_id !== $schoolId) {
            return redirect()->route('examResults.index')
                ->with('error', 'You are not authorized to delete this exam result.');
        }

        ExamResultArchive::move([$examResult], ExamResultArchive::REASON_MANUAL, Auth::id());

        return redirect()->route('examResults.index')
            ->with('success', 'Exam result deleted successfully!');
    }
}
