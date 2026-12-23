<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\PaymentTransaction;
use App\Models\School;
use App\Models\SchoolPayout;
use App\Services\LencoReconciliation;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * Lenco reconciliation: fees parents paid through Lenco land in the
 * platform's account, and the platform admin sends them on to each school.
 * Shows per school what was collected, what has been sent and what is still
 * owed, payment by payment, and records payouts.
 */
class PayoutController extends Controller
{
    public function __construct(private LencoReconciliation $ledger)
    {
    }

    public function index(Request $request)
    {
        $showAll   = $request->boolean('all');
        $summaries = $this->ledger->summaries();

        $schools = School::query()
            ->when(!$showAll, fn ($q) => $q->whereIn('id', $summaries->keys()))
            ->with('paymentDetail')
            ->orderBy('name')
            ->get()
            ->map(fn ($school) => [
                'school'  => $school,
                'summary' => $summaries->get($school->id, $this->ledger->emptySummary()),
            ])
            // Schools still owed money first, biggest first.
            ->sortByDesc(fn ($row) => $row['summary']['owed'])
            ->values();

        $totals = [
            'collected'  => $summaries->sum('collected'),
            'service_charges' => $summaries->sum('service_charges'),
            'sent_net'   => $summaries->sum('sent_net'),
            'deducted'   => $summaries->sum('deducted'),
            'owed'       => $summaries->sum('owed'),
            'owed_count' => $summaries->sum('owed_count'),
            'pending'    => $summaries->sum('pending'),
            'owed_schools' => $summaries->filter(fn ($s) => $s['owed'] > 0)->count(),
        ];

        $recentPayouts = SchoolPayout::with(['school:id,name', 'paidBy:id,first_name,last_name'])
            ->latest('paid_at')->latest('id')
            ->take(8)
            ->get();

        return view('platform.payouts.index', compact('schools', 'totals', 'recentPayouts', 'showAll'));
    }

    public function show(School $school)
    {
        $school->load(['owner:id,first_name,last_name,phone_number,email', 'paymentDetail']);

        $summary = $this->ledger->summaryForSchool($school->id);

        // Every Lenco payment for this school, newest first: received ones
        // show whether they've been sent; pending ones are still with Lenco.
        $transactions = PaymentTransaction::lenco()
            ->forSchool($school->id)
            ->whereIn('status', ['successful', 'pending'])
            ->with(['payment.pupil:id,first_name,last_name', 'payout:id,paid_at,reference'])
            ->orderByDesc('date')->orderByDesc('id')
            ->get();

        $unsent = $transactions->filter(fn ($t) => $t->status === 'successful' && !$t->school_payout_id);

        $payouts = $school->payouts()
            ->with('paidBy:id,first_name,last_name')
            ->withCount('transactions')
            ->latest('paid_at')->latest('id')
            ->get();

        return view('platform.payouts.show', [
            'school'       => $school,
            'summary'      => $summary,
            'transactions' => $transactions,
            'unsent'       => $unsent,
            'payouts'      => $payouts,
            'methods'      => SchoolPayout::METHODS,
        ]);
    }

    public function store(Request $request, School $school)
    {
        $validated = $request->validate([
            'transactions'     => 'required|array|min:1',
            'transactions.*'   => 'integer|distinct',
            'deduction'        => 'nullable|numeric|min:0',
            'deduction_reason' => 'nullable|string|max:255|required_unless:deduction,null,0,0.0,0.00',
            'method'           => ['required', Rule::in(array_keys(SchoolPayout::METHODS))],
            'reference'        => 'required|string|max:150',
            'paid_at'          => 'required|date|before_or_equal:today',
            'notes'            => 'nullable|string|max:255',
        ], [
            'transactions.required'            => 'Tick at least one payment to send.',
            'deduction_reason.required_unless' => 'Say what the deduction is for (e.g. Lenco charges).',
            'reference.required'               => 'Enter the bank or mobile money transfer reference, so this payout can be matched to your statement.',
            'paid_at.before_or_equal'          => 'The date sent can\'t be in the future.',
        ]);

        $payout = $this->ledger->recordPayout($school, $validated['transactions'], $validated, Auth::user());

        (new NotificationService())->notifySchoolOfPayout($school, $payout);

        return redirect()
            ->route('platform.payouts.show', $school)
            ->with('success', 'Payout of K' . number_format($payout->amount, 2) . ' to ' . $school->name
                . ' recorded for ' . $payout->transactions()->count() . ' payment(s).');
    }
}
