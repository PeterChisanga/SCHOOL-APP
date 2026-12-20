<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use App\Models\School;
use App\Services\LencoReconciliation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Every school (tenant) on the platform. Platform admins only; read-only for
 * now (subscriptions, suspending and editing come in later phases).
 */
class SchoolController extends Controller
{
    private const PLANS = ['premium', 'expired', 'free'];

    public function index(Request $request)
    {
        $search = trim((string) $request->input('q', ''));
        $plan   = in_array($request->input('plan'), self::PLANS, true) ? $request->input('plan') : null;

        $schools = School::query()
            ->with('owner:id,first_name,last_name,phone_number,email')
            ->withCount(['pupils', 'teachers'])
            ->when($search !== '', function ($query) use ($search) {
                $like = '%' . addcslashes($search, '%_\\') . '%';

                $query->where(function ($q) use ($like) {
                    $q->where('name', 'like', $like)
                      ->orWhere('phone', 'like', $like)
                      ->orWhere('email', 'like', $like)
                      ->orWhereHas('owner', function ($owner) use ($like) {
                          $owner->where(function ($o) use ($like) {
                              $o->where('first_name', 'like', $like)
                                ->orWhere('last_name', 'like', $like)
                                ->orWhere('phone_number', 'like', $like)
                                ->orWhere('email', 'like', $like);
                          });
                      });
                });
            })
            ->when($plan === 'premium', fn ($q) => $q->activePremium())
            ->when($plan === 'expired', fn ($q) => $q->expiredPremium())
            ->when($plan === 'free', fn ($q) => $q->free())
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('platform.schools.index', compact('schools', 'search', 'plan'));
    }

    public function show(School $school, LencoReconciliation $ledger)
    {
        $school->load(['owner', 'paymentDetail'])
            ->loadCount(['pupils', 'teachers', 'classes', 'parents', 'users']);

        // Staff accounts of this school (owner first). Parents use the
        // phone + OTP portal and are not users.
        $staff = $school->users()
            ->orderByRaw('id = ? desc', [$school->owner_id])
            ->orderBy('user_type')
            ->orderBy('first_name')
            ->get(['id', 'first_name', 'last_name', 'phone_number', 'email', 'user_type', 'created_at']);

        $fees = Payment::where('school_id', $school->id)
            ->selectRaw('COALESCE(SUM(amount), 0) as billed')
            ->selectRaw('COALESCE(SUM(amount_paid), 0) as collected')
            ->selectRaw('COALESCE(SUM(balance), 0) as outstanding')
            ->first();

        $pendingManual = PaymentTransaction::where('payment_method', 'manual')
            ->where('status', 'pending')
            ->whereHas('payment', fn ($q) => $q->where('school_id', $school->id))
            ->count();

        $lenco = $ledger->summaryForSchool($school->id);
        $usage = $this->usage($school);

        return view('platform.schools.show', compact('school', 'staff', 'fees', 'pendingManual', 'lenco', 'usage'));
    }

    /**
     * What this school actually does in the app, feature by feature: how many
     * records and when it was last used. Tells the platform which schools are
     * active and which features they've never touched.
     *
     * @return array<int, array{feature: string, icon: string, count: int, detail: ?string, last: ?string}>
     */
    private function usage(School $school): array
    {
        $id = $school->id;

        $row = fn (string $feature, string $icon, $stats, ?string $detail = null) => [
            'feature' => $feature,
            'icon'    => $icon,
            'count'   => (int) ($stats->c ?? 0),
            'detail'  => $detail,
            'last'    => $stats->last ?? null,
        ];

        $byPupil = fn (string $table, string $dateColumn) => DB::table($table)
            ->join('pupils', 'pupils.id', '=', "{$table}.pupil_id")
            ->where('pupils.school_id', $id)
            ->selectRaw("COUNT(*) as c, MAX({$table}.{$dateColumn}) as last")
            ->first();

        $bySchool = fn (string $table, string $dateColumn, string $count = 'COUNT(*)') => DB::table($table)
            ->where('school_id', $id)
            ->selectRaw("{$count} as c, MAX({$dateColumn}) as last")
            ->first();

        $moneyBySchool = fn (string $table) => DB::table($table)
            ->where('school_id', $id)
            ->selectRaw('COUNT(*) as c, MAX(date) as last, SUM(amount) as total')
            ->first();

        // Money received, split by how it came in (see PaymentTransaction::scopeLenco).
        $received = DB::table('payment_transactions as pt')
            ->join('payments as p', 'p.id', '=', 'pt.payment_id')
            ->where('p.school_id', $id)
            ->whereIn('pt.status', ['successful', 'completed', 'verified'])
            ->selectRaw("CASE WHEN pt.receipt_number LIKE 'PAY-%' THEN 'lenco'
                              WHEN pt.mode_of_payment = 'Tumeny' THEN 'tumeny'
                              WHEN pt.payment_method = 'manual' THEN 'manual'
                              ELSE 'staff' END as source")
            ->selectRaw('COUNT(*) as c, SUM(pt.amount) as total, MAX(pt.date) as last')
            ->groupBy('source')
            ->get()
            ->keyBy('source');

        $money  = fn (string $source) => $received->get($source);
        $kwacha = fn ($stats) => ($stats && $stats->c) ? 'K' . number_format((float) $stats->total, 2) : null;

        $expenses = $moneyBySchool('expenses');
        $incomes  = $moneyBySchool('incomes');

        return [
            $row('Pupils enrolled', 'fa-user-graduate', $bySchool('pupils', 'created_at')),
            $row('Classes', 'fa-door-open', $bySchool('classes', 'created_at')),
            $row('Subjects', 'fa-book', $bySchool('subjects', 'created_at')),
            $row('Teachers', 'fa-chalkboard-teacher', $bySchool('teachers', 'created_at')),
            $row('Secretaries', 'fa-user-tie', $bySchool('secretaries', 'created_at')),
            $row('Parents linked to pupils', 'fa-users', $bySchool('parents', 'created_at')),
            $row('Exam results entered', 'fa-file-alt', $byPupil('exam_results', 'created_at')),
            $row('Assessments recorded', 'fa-tasks', $byPupil('assessments', 'assessment_date')),
            $row('Attendance (days marked)', 'fa-clipboard-check', $bySchool('attendance', 'date', 'COUNT(DISTINCT date)')),
            $row('Fee records', 'fa-file-invoice-dollar', $bySchool('payments', 'created_at')),
            $row('Fees paid online (Lenco)', 'fa-mobile-alt', $money('lenco'), $kwacha($money('lenco'))),
            $row('Fees paid online (Tumeny, old gateway)', 'fa-mobile', $money('tumeny'), $kwacha($money('tumeny'))),
            $row('Fees paid by bank proof (approved)', 'fa-university', $money('manual'), $kwacha($money('manual'))),
            $row('Fees entered by staff', 'fa-cash-register', $money('staff'), $kwacha($money('staff'))),
            $row('Expenses', 'fa-money-bill-wave', $expenses, $kwacha($expenses)),
            $row('Other income', 'fa-chart-line', $incomes, $kwacha($incomes)),
            $row('Inventory items (premium)', 'fa-warehouse', $bySchool('inventories', 'date_added')),
        ];
    }
}
