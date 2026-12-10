<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\ClassModel;
use App\Models\Pupil;
use App\Models\School;
use App\Models\Teacher;
use App\Services\AttendanceSheet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use PDF;

class AttendanceController extends Controller
{
    /**
     * Attendance screen: heading for the teacher's class, a "Take New
     * Attendance" action, and a summary of previous registers below.
     */
    public function index()
    {
        $class = $this->myClass();

        $recent = collect();

        if ($class) {
            $recent = Attendance::where('class_id', $class->id)
                ->orderByDesc('date')
                ->limit(2000)
                ->get(['date', 'status'])
                ->groupBy(fn ($row) => $row->date->toDateString())
                ->take(10)
                ->map(function ($day) {
                    $counts = Attendance::blankCounts();

                    foreach ($day as $row) {
                        if (array_key_exists($row->status, $counts)) {
                            $counts[$row->status]++;
                        }
                    }

                    return $counts;
                });
        }

        return view('attendance.index', compact('class', 'recent'));
    }

    /**
     * Date selector (defaults to today). If a register already exists for the
     * chosen date it is loaded and can be edited.
     */
    public function register(Request $request)
    {
        $class = $this->myClass();

        $date = $request->input('date', now()->toDateString());

        $pupils = collect();
        $existing = [];
        $notes = [];
        $savedForDate = false;

        if ($class && $this->validDate($date)) {
            $pupils = $class->pupils()
                ->orderBy('first_name')
                ->orderBy('last_name')
                ->get();

            $existing = Attendance::where('class_id', $class->id)
                ->where('date', $date)
                ->pluck('status', 'pupil_id')
                ->toArray();

            $notes = Attendance::where('class_id', $class->id)
                ->where('date', $date)
                ->pluck('excuse_note', 'pupil_id')
                ->toArray();

            $savedForDate = !empty($existing);
        }

        return view('attendance.register', compact('class', 'date', 'pupils', 'existing', 'notes', 'savedForDate'));
    }

    /**
     * Save (or update) the register for the class teacher's class on one date.
     */
    public function store(Request $request)
    {
        $class = $this->myClass();

        if (!$class) {
            return back()->with('error', 'You are not set as the Class Teacher of any class yet.');
        }

        $data = $request->validate([
            'date'             => 'required|date',
            'status'           => 'required|array',
            'status.*'         => 'in:' . implode(',', Attendance::STATUSES),
            'excuse_note'      => 'nullable|array',
            'excuse_note.*'    => 'nullable|string|max:255',
        ]);

        if (!$this->validDate($data['date'])) {
            return back()->with('error', 'Attendance can only be taken for today or an earlier date.');
        }

        $teacher = $this->currentTeacher();

        // Source of truth is the current class roster, not what was posted.
        $roster = $class->pupils()
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();

        // "Absent with permission" must say who gave it / why.
        $missingReasons = [];
        foreach ($roster as $pupil) {
            $status = $data['status'][$pupil->id] ?? Attendance::ABSENT;
            $note   = trim((string) ($data['excuse_note'][$pupil->id] ?? ''));

            if ($status === Attendance::EXCUSED && $note === '') {
                $missingReasons[] = $pupil->first_name . ' ' . $pupil->last_name;
            }
        }

        if (!empty($missingReasons)) {
            return back()
                ->withErrors(['excuse_note' => 'Give a reason (who granted permission) for: ' . implode(', ', $missingReasons) . '.'])
                ->withInput();
        }

        $rows = [];
        foreach ($roster as $pupil) {
            $status = $data['status'][$pupil->id] ?? Attendance::ABSENT;
            $note   = $status === Attendance::EXCUSED
                ? trim((string) ($data['excuse_note'][$pupil->id] ?? ''))
                : null;

            $rows[] = [
                'school_id' => $class->school_id,
                'class_id'  => $class->id,
                'pupil_id'  => $pupil->id,
                'date'      => $data['date'],
                'status'    => $status,
                'excuse_note' => $note,
                'teacher_id'=> $teacher->id,
                'created_at'=> now(),
                'updated_at'=> now(),
            ];
        }

        Attendance::upsert($rows, ['pupil_id', 'date'], ['class_id', 'status', 'excuse_note', 'teacher_id', 'updated_at']);

        $totals = Attendance::blankCounts();
        foreach ($rows as $row) {
            $totals[$row['status']]++;
        }

        return redirect()
            ->route('attendance.register', ['date' => $data['date']])
            ->with('success', sprintf(
                'Register saved for %s — %d present, %d absent, %d sick, %d absent with permission.',
                $data['date'], $totals['present'], $totals['absent'], $totals['sick'], $totals['excused']
            ));
    }

    /**
     * Printable daily attendance sheet for the class teacher's own class.
     */
    public function pdf(Request $request)
    {
        $class = $this->myClass();

        if (!$class) {
            return redirect()->route('attendance.index')->with('error', 'You are not set as the Class Teacher of any class yet.');
        }

        $date = $request->input('date', now()->toDateString());

        if (!$this->validDate($date)) {
            return redirect()->route('attendance.index')->with('error', 'Please pick today or an earlier date.');
        }

        $school = School::find(Auth::user()->school_id);
        $pupils = $class->pupils()
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();
        $existing = Attendance::where('class_id', $class->id)
            ->where('date', $date)
            ->pluck('status', 'pupil_id')
            ->toArray();
        $notes = Attendance::where('class_id', $class->id)
            ->where('date', $date)
            ->pluck('excuse_note', 'pupil_id')
            ->toArray();
        $teacher = $this->currentTeacher();

        $pdf = PDF::loadView('attendance.pdf', compact('school', 'class', 'date', 'pupils', 'existing', 'notes', 'teacher'));

        return $pdf->download('attendance_' . str_replace(' ', '_', $class->name) . '_' . $date . '.pdf');
    }

    /**
     * Overall attendance summary per pupil over a date range (a term or the year).
     */
    public function summary(Request $request)
    {
        $class = $this->myClass();

        $from = $request->input('from', now()->startOfYear()->toDateString());
        $to   = $request->input('to', now()->toDateString());

        $pupils = collect();
        $stats = collect();
        $daysRecorded = 0;

        if ($class && $from <= $to) {
            $pupils = $class->pupils()->orderBy('first_name')->orderBy('last_name')->get();

            $stats = Attendance::where('class_id', $class->id)
                ->whereBetween('date', [$from, $to])
                ->selectRaw("pupil_id, COUNT(*) as total,
                    SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present,
                    SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent,
                    SUM(CASE WHEN status = 'sick' THEN 1 ELSE 0 END) as sick,
                    SUM(CASE WHEN status = 'excused' THEN 1 ELSE 0 END) as excused")
                ->groupBy('pupil_id')
                ->get()
                ->keyBy('pupil_id');

            $daysRecorded = Attendance::where('class_id', $class->id)
                ->whereBetween('date', [$from, $to])
                ->distinct()
                ->count('date');
        }

        return view('attendance.stats', compact('class', 'from', 'to', 'pupils', 'stats', 'daysRecorded'));
    }

    /**
     * Attendance broken down day by day (who was present / absent each day).
     */
    public function days(Request $request)
    {
        $class = $this->myClass();

        $from = $request->input('from', now()->startOfMonth()->toDateString());
        $to   = $request->input('to', now()->toDateString());

        $days = collect();
        $rosterCount = 0;

        if ($class && $from <= $to) {
            $rosterCount = $class->pupils()->count();

            $days = Attendance::where('class_id', $class->id)
                ->whereBetween('date', [$from, $to])
                ->with('pupil')
                ->orderByDesc('date')
                ->get()
                ->groupBy(fn ($row) => $row->date->toDateString());
        }

        return view('attendance.days', compact('class', 'from', 'to', 'days', 'rosterCount'));
    }

    /**
     * One pupil's attendance sheet for a term (class teacher only, own class).
     */
    public function pupilSheet(Request $request, Pupil $pupil, AttendanceSheet $sheet)
    {
        $class = $this->myClass();

        if (!$class || (int) $pupil->class_id !== (int) $class->id || (int) $pupil->school_id !== (int) $class->school_id) {
            abort(403, 'You can only view attendance sheets for pupils in your own class.');
        }

        $selector = $sheet->resolve($class->school_id, $request->input('year'), $request->input('term'));
        $data     = $sheet->build($pupil, $selector['term']);

        return view('attendance.pupil-sheet', [
            'pupil'    => $pupil,
            'class'    => $class,
            'selector' => $selector,
        ] + $data);
    }

    /**
     * Printable version of the pupil term sheet.
     */
    public function pupilSheetPdf(Request $request, Pupil $pupil, AttendanceSheet $sheet)
    {
        $class = $this->myClass();

        if (!$class || (int) $pupil->class_id !== (int) $class->id || (int) $pupil->school_id !== (int) $class->school_id) {
            abort(403, 'You can only export attendance sheets for pupils in your own class.');
        }

        $school   = School::find(Auth::user()->school_id);
        $selector = $sheet->resolve($class->school_id, $request->input('year'), $request->input('term'));
        $data     = $sheet->build($pupil, $selector['term']);

        $pdf = PDF::loadView('attendance.pupil-sheet-pdf', [
            'school'   => $school,
            'pupil'    => $pupil,
            'class'    => $class,
            'selector' => $selector,
        ] + $data);

        return $pdf->download('attendance_' . $pupil->id . '_term_' . $selector['term']->term . '_' . $selector['term']->year . '.pdf');
    }

    /**
     * The class this teacher is the Class Teacher of.
     * Falls back to a single legacy pivot assignment for existing data.
     */
    private function myClass(): ?ClassModel
    {
        $teacher = $this->currentTeacher();

        if ($teacher->class_id) {
            return $teacher->class;
        }

        $assigned = $teacher->classes()->limit(2)->get();
        if ($assigned->count() === 1) {
            return $assigned->first();
        }

        return null;
    }

    private function currentTeacher(): Teacher
    {
        return Teacher::where('user_id', Auth::id())->firstOrFail();
    }

    private function validDate(string $date): bool
    {
        return $date <= now()->format('Y-m-d');
    }
}
