<?php

namespace App\Services;

use App\Models\PaymentTransaction;
use App\Models\School;
use App\Models\SchoolPayout;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * What the platform owes each school for fees parents paid through Lenco.
 *
 * Lenco collections land in the platform's single Lenco account (one API key
 * for every school, see LencoService). The platform admin later sends the
 * money on to the school and records it as a SchoolPayout, which ticks off
 * the exact parent payments it covered. So for every school:
 *
 *   collected       = Lenco payments received (status 'successful'): the fees
 *   service_charges = the 4% parents paid on top, kept by the platform
 *   sent            = those already covered by a payout (school_payout_id set)
 *   owed            = those not covered yet
 *
 * Shared by the platform area and the school's own balance page so both
 * always show the same numbers.
 */
class LencoReconciliation
{
    /** Totals for one school. */
    public function summaryForSchool(int $schoolId): array
    {
        return $this->summaries([$schoolId])->get($schoolId, $this->emptySummary());
    }

    /**
     * Totals keyed by school id. Pass ids to limit it, or null for every
     * school with any Lenco payment or payout.
     */
    public function summaries(?array $schoolIds = null): Collection
    {
        $received = DB::table('payment_transactions as pt')
            ->join('payments as p', 'p.id', '=', 'pt.payment_id')
            ->where('pt.receipt_number', 'like', 'PAY-%')
            ->whereIn('pt.status', ['successful', 'pending'])
            ->when($schoolIds !== null, fn ($q) => $q->whereIn('p.school_id', $schoolIds))
            ->groupBy('p.school_id')
            ->select('p.school_id')
            ->selectRaw("SUM(CASE WHEN pt.status = 'successful' THEN pt.amount ELSE 0 END) as collected")
            ->selectRaw("SUM(CASE WHEN pt.status = 'successful' THEN COALESCE(pt.service_charge, 0) ELSE 0 END) as service_charges")
            ->selectRaw("SUM(CASE WHEN pt.status = 'successful' AND pt.school_payout_id IS NULL THEN pt.amount ELSE 0 END) as owed")
            ->selectRaw("SUM(CASE WHEN pt.status = 'successful' AND pt.school_payout_id IS NULL THEN 1 ELSE 0 END) as owed_count")
            ->selectRaw("SUM(CASE WHEN pt.status = 'pending' THEN pt.amount ELSE 0 END) as pending")
            ->selectRaw("SUM(CASE WHEN pt.status = 'pending' THEN 1 ELSE 0 END) as pending_count")
            ->get()
            ->keyBy('school_id');

        $payouts = SchoolPayout::query()
            ->when($schoolIds !== null, fn ($q) => $q->whereIn('school_id', $schoolIds))
            ->groupBy('school_id')
            ->select('school_id')
            ->selectRaw('SUM(gross_amount) as sent_gross')
            ->selectRaw('SUM(deduction) as deducted')
            ->selectRaw('SUM(amount) as sent_net')
            ->selectRaw('COUNT(*) as payouts_count')
            ->selectRaw('MAX(paid_at) as last_paid_at')
            ->get()
            ->keyBy('school_id');

        return $received->keys()->merge($payouts->keys())->unique()
            ->mapWithKeys(function ($schoolId) use ($received, $payouts) {
                $r = $received->get($schoolId);
                $p = $payouts->get($schoolId);

                return [(int) $schoolId => [
                    'collected'     => (float) ($r->collected ?? 0),
                    'service_charges' => (float) ($r->service_charges ?? 0),
                    'owed'          => (float) ($r->owed ?? 0),
                    'owed_count'    => (int) ($r->owed_count ?? 0),
                    'pending'       => (float) ($r->pending ?? 0),
                    'pending_count' => (int) ($r->pending_count ?? 0),
                    'sent_gross'    => (float) ($p->sent_gross ?? 0),
                    'deducted'      => (float) ($p->deducted ?? 0),
                    'sent_net'      => (float) ($p->sent_net ?? 0),
                    'payouts_count' => (int) ($p->payouts_count ?? 0),
                    'last_paid_at'  => $p->last_paid_at ?? null,
                ]];
            });
    }

    public function emptySummary(): array
    {
        return [
            'collected' => 0.0, 'service_charges' => 0.0, 'owed' => 0.0, 'owed_count' => 0,
            'pending' => 0.0, 'pending_count' => 0,
            'sent_gross' => 0.0, 'deducted' => 0.0, 'sent_net' => 0.0,
            'payouts_count' => 0, 'last_paid_at' => null,
        ];
    }

    /**
     * Record money sent to a school for the given parent payments. The gross
     * is worked out here from the payments themselves, never taken from the
     * form. Each payment can only ever be settled once: they're locked and
     * re-checked inside the transaction, so two admins paying out at the same
     * time can't both settle it.
     *
     * @param  int[]  $transactionIds
     * @param  array  $details  deduction, deduction_reason, method, reference, notes, paid_at
     */
    public function recordPayout(School $school, array $transactionIds, array $details, User $by): SchoolPayout
    {
        $transactionIds = array_values(array_unique(array_map('intval', $transactionIds)));

        return DB::transaction(function () use ($school, $transactionIds, $details, $by) {
            $transactions = PaymentTransaction::lencoReceived()
                ->forSchool($school->id)
                ->whereNull('school_payout_id')
                ->whereIn('id', $transactionIds)
                ->lockForUpdate()
                ->get();

            if ($transactions->isEmpty() || $transactions->count() !== count($transactionIds)) {
                throw ValidationException::withMessages([
                    'transactions' => 'Some of the selected payments have already been sent or are not this school\'s. Reload the page and try again.',
                ]);
            }

            $gross     = round((float) $transactions->sum('amount'), 2);
            $deduction = round((float) ($details['deduction'] ?? 0), 2);

            if ($deduction > $gross) {
                throw ValidationException::withMessages([
                    'deduction' => 'The deduction can\'t be more than the K' . number_format($gross, 2) . ' being paid out.',
                ]);
            }

            $payout = SchoolPayout::create([
                'school_id'        => $school->id,
                'gross_amount'     => $gross,
                'deduction'        => $deduction,
                'amount'           => round($gross - $deduction, 2),
                'deduction_reason' => $deduction > 0 ? ($details['deduction_reason'] ?? null) : null,
                'method'           => $details['method'] ?? null,
                'reference'        => $details['reference'] ?? null,
                'notes'            => $details['notes'] ?? null,
                'paid_by'          => $by->id,
                'paid_at'          => $details['paid_at'],
            ]);

            PaymentTransaction::whereIn('id', $transactions->pluck('id'))
                ->update(['school_payout_id' => $payout->id]);

            return $payout;
        });
    }
}
