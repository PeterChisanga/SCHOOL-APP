<?php

namespace App\Http\Controllers;

use App\Models\PaymentTransaction;
use App\Models\SchoolPayout;
use App\Services\LencoReconciliation;
use Illuminate\Support\Facades\Auth;

/**
 * A school's own view of its online (Lenco) fee payments: parents pay into
 * the platform's Lenco account, and the platform sends the money on. Shows
 * the school what the platform has received for it, what has been sent (and
 * any deductions) and what is still to come. Read-only; scoped to the
 * logged-in admin's school.
 */
class ReconciliationController extends Controller
{
    public function index(LencoReconciliation $ledger)
    {
        $schoolId = (int) Auth::user()->school_id;
        abort_unless($schoolId, 404);

        $summary = $ledger->summaryForSchool($schoolId);

        $transactions = PaymentTransaction::lenco()
            ->forSchool($schoolId)
            ->whereIn('status', ['successful', 'pending'])
            ->with(['payment.pupil:id,first_name,last_name', 'payout:id,paid_at,reference'])
            ->orderByDesc('date')->orderByDesc('id')
            ->paginate(50);

        $payouts = SchoolPayout::where('school_id', $schoolId)
            ->withCount('transactions')
            ->latest('paid_at')->latest('id')
            ->get();

        return view('reconciliation.index', compact('summary', 'transactions', 'payouts'));
    }
}
