<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AdminPaymentVerificationController extends Controller
{
    /**
     * List manual payments awaiting review for the authenticated admin's school.
     */
    public function index(Request $request)
    {
        $user = auth()->user();

        $query = PaymentTransaction::where('payment_method', 'manual')
            ->where('status', 'pending')
            ->with(['payment.pupil.school']);

        $schoolId = ($user && $user->school_id)
            ? $user->school_id
            : ($request->filled('school_id') ? $request->school_id : null);

        if ($schoolId !== null) {
            $query->whereHas('payment', function ($q) use ($schoolId) {
                $q->where('school_id', $schoolId);
            });
        }

        $pendingTransactions = $query->latest()->get();

        return view('admin.paymentVerification.index', compact('pendingTransactions'));
    }

    public function approve($transactionId)
    {
        $user = auth()->user();

        $result = DB::transaction(function () use ($transactionId, $user) {
            $transaction = PaymentTransaction::lockForUpdate()->findOrFail($transactionId);
            $payment = Payment::lockForUpdate()->find($transaction->payment_id);
            $txSchoolId = $payment?->school_id ?? $payment?->pupil?->school_id;

            if ($user && $user->school_id && (int) $txSchoolId !== (int) $user->school_id) {
                abort(403, 'Unauthorized access to another school\'s transaction.');
            }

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

        $user = auth()->user();
        $transaction = PaymentTransaction::with('payment.pupil')->findOrFail($transactionId);
        $txSchoolId = $transaction->payment?->school_id ?? $transaction->payment?->pupil?->school_id;

        if ($user && $user->school_id && (int) $txSchoolId !== (int) $user->school_id) {
            abort(403, 'Unauthorized access to another school\'s transaction.');
        }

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