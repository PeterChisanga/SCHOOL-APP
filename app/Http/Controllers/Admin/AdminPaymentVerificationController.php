<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AdminPaymentVerificationController extends Controller
{
    /**
     * Tenant scope: only transactions whose fee record (payments.school_id)
     * belongs to the logged-in user's school. Another school's transaction
     * is simply not found (404).
     */
    private function ownSchoolTransactions()
    {
        $schoolId = Auth::user()->school_id;

        return PaymentTransaction::whereHas('payment', function ($q) use ($schoolId) {
            $q->where('school_id', $schoolId);
        });
    }

    /**
     * List the school's manual payments awaiting review.
     */
    public function index(Request $request)
    {
        $pendingTransactions = $this->ownSchoolTransactions()
            ->where('payment_method', 'manual')
            ->where('status', 'pending')
            ->with(['payment.pupil.school'])
            ->latest()
            ->get();

        return view('admin.paymentVerification.index', compact('pendingTransactions'));
    }

    public function approve($transactionId)
    {
        // Locked so two people can't approve the same payment at once, and
        // scoped to the user's own school (another school's is a 404).
        $result = DB::transaction(function () use ($transactionId) {
            $transaction = $this->ownSchoolTransactions()->lockForUpdate()->findOrFail($transactionId);
            $payment = Payment::lockForUpdate()->find($transaction->payment_id);

            if ($transaction->status !== 'pending') {
                return ['ok' => false, 'message' => 'This transaction has already been processed.'];
            }

            if ($payment && $payment->amount_paid < $payment->amount) {
                $payment->amount_paid += $transaction->amount;
                $payment->balance      = max(0, $payment->amount - $payment->amount_paid);
                $payment->save();
            }

            $transaction->update([
                'status'      => 'verified',
                'verified_by' => auth()->id(),
                'verified_at' => now(),
            ]);

            Log::info('Manual payment approved', [
                'transaction_id' => $transaction->id,
                'verified_by'    => auth()->id(),
            ]);

            return ['ok' => true];
        });

        if (!$result['ok']) {
            return back()->with('error', $result['message']);
        }

        return back()->with('success', 'Payment approved and applied to the balance.');
    }

    public function reject(Request $request, $transactionId)
    {
        $request->validate(['rejection_reason' => 'required|string|max:255']);

        $transaction = $this->ownSchoolTransactions()->findOrFail($transactionId);

        if ($transaction->status !== 'pending') {
            return back()->with('error', 'This transaction has already been processed.');
        }

        $transaction->update([
            'status'           => 'rejected',
            'verified_by'      => auth()->id(),
            'verified_at'      => now(),
            'rejection_reason' => $request->rejection_reason,
        ]);

        Log::info('Manual payment rejected', [
            'transaction_id' => $transaction->id,
            'verified_by'    => auth()->id(),
        ]);

        return back()->with('success', 'Payment rejected.');
    }
}