<?php

namespace App\Http\Controllers;

use App\Models\Pupil;
use App\Jobs\SendResultsSmsJob;
use App\Services\ResultsFormatter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ResultsController extends Controller
{
    public function sendResults(Request $request, ResultsFormatter $formatter)
    {
        if (!in_array(Auth::user()->user_type, ['admin', 'secretary'], true)) {
            abort(403);
        }

        // 1. Validate the selected term input from the modal
        $request->validate([
            'term' => 'required|string',
        ]);

        $term = $request->input('term');
        $schoolId = Auth::user()->school_id;
        $skipped = 0;

        // 2. Filter pupils and eager load examResults only for the selected term.
        //    One aggregate query per chunk supplies the outstanding balance;
        //    pupils who still owe fees are skipped (no SMS at all).
        Pupil::where('school_id', $schoolId)
            ->whereHas('examResults', function ($query) use ($term) {
                $query->where('term', $term);
            })
            ->withSum('payments as outstanding_balance', 'balance')
            ->with([
                'parent',
                'school',
                'examResults' => function ($query) use ($term) {
                    $query->where('term', $term)->with('subject');
                }
            ])
            ->chunk(100, function ($pupils) use ($formatter, $term, &$skipped) {
                foreach ($pupils as $pupil) {
                    if ((float) ($pupil->outstanding_balance ?? 0) > 0) {
                        $skipped++;
                        continue;
                    }

                    $parent = $pupil->parent;

                    if (!$parent || empty($parent->phone)) {
                        continue;
                    }

                    // Pass the pupil (and optionally $term if your formatter accepts it)
                    $message = $formatter->formatResults($pupil, $term);

                    SendResultsSmsJob::dispatch($parent->phone, $message);
                }
            });

        $formattedTerm = ucfirst(str_replace('_', ' ', $term));
        $message = "All student results for {$formattedTerm} have been queued for SMS delivery.";

        if ($skipped > 0) {
            $message = "{$formattedTerm} results queued for SMS delivery. {$skipped} pupil(s) were withheld because their fee balance is not zero.";
        }

        return redirect()->back()->with('success', $message);
    }
}