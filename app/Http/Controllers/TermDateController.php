<?php

namespace App\Http\Controllers;

use App\Models\TermDate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TermDateController extends Controller
{
    /**
     * Settings -> Term Dates: the date range of each term per year.
     */
    public function index(Request $request)
    {
        $schoolId = (int) Auth::user()->school_id;
        $year     = (int) $request->input('year', now()->year);

        if ($year < 2000 || $year > 2100) {
            $year = (int) now()->year;
        }

        $terms = TermDate::forSchool($schoolId, $year);
        $years = range((int) now()->year + 1, (int) now()->year - 3);

        return view('termDates.index', compact('terms', 'year', 'years'));
    }

    public function update(Request $request)
    {
        $schoolId = (int) Auth::user()->school_id;

        $data = $request->validate([
            'year'        => 'required|integer|min:2000|max:2100',
            'starts_on'   => 'required|array',
            'starts_on.*' => 'required|date',
            'ends_on'     => 'required|array',
            'ends_on.*'   => 'required|date',
        ]);

        $year  = (int) $data['year'];
        $ranges = [];

        foreach (TermDate::TERMS as $term) {
            $start = $data['starts_on'][$term] ?? null;
            $end   = $data['ends_on'][$term] ?? null;

            if (!$start || !$end) {
                return back()->withErrors(['term' => "Term {$term} needs both a start and an end date."])->withInput();
            }

            if ($start > $end) {
                return back()->withErrors(['term' => "Term {$term}: the start date must not be after the end date."])->withInput();
            }

            $ranges[$term] = [$start, $end];
        }

        for ($i = 1; $i < count($ranges); $i++) {
            if ($ranges[$i][1] >= $ranges[$i + 1][0]) {
                return back()->withErrors(['term' => "Terms {$i} and " . ($i + 1) . ' overlap. Adjust the dates so each term ends before the next begins.'])->withInput();
            }
        }

        foreach ($ranges as $term => [$start, $end]) {
            TermDate::updateOrCreate(
                ['school_id' => $schoolId, 'year' => $year, 'term' => $term],
                ['starts_on' => $start, 'ends_on' => $end]
            );
        }

        return redirect()
            ->route('term-dates.index', ['year' => $year])
            ->with('success', "Term dates for {$year} saved.");
    }
}
