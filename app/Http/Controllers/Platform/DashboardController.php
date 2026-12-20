<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\ParentModel;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use App\Models\Pupil;
use App\Models\School;
use App\Models\Teacher;

/**
 * Platform overview across every school (tenant). Only reachable by
 * platform admins (super_admin middleware); nothing here is scoped to a school.
 */
class DashboardController extends Controller
{
    /** Days ahead that count as "expiring soon". */
    public const EXPIRING_DAYS = 14;

    public function index()
    {
        $premium = School::activePremium()->count();
        $expired = School::expiredPremium()->count();
        $total   = School::count();

        $stats = [
            'schools'        => $total,
            'new_this_month' => School::where('created_at', '>=', now()->startOfMonth())->count(),
            'premium'        => $premium,
            'expired'        => $expired,
            'free'           => School::free()->count(),
            'expiring_soon'  => School::expiringWithin(self::EXPIRING_DAYS)->count(),
            'pupils'         => Pupil::count(),
            'teachers'       => Teacher::count(),
            'parents'        => ParentModel::count(),
            'fees_collected' => (float) Payment::sum('amount_paid'),
            'pending_manual' => PaymentTransaction::where('payment_method', 'manual')
                                    ->where('status', 'pending')->count(),
            'lenco_owed'     => (float) PaymentTransaction::lencoReceived()
                                    ->whereNull('school_payout_id')->sum('amount'),
            'lenco_service_charges' => (float) PaymentTransaction::lencoReceived()->sum('service_charge'),
        ];

        $recentSchools = School::with('owner:id,first_name,last_name,phone_number')
            ->withCount('pupils')
            ->latest()
            ->take(6)
            ->get();

        $expiringSchools = School::expiringWithin(self::EXPIRING_DAYS)
            ->with('owner:id,first_name,last_name,phone_number')
            ->orderBy('subscription_expires_at')
            ->take(10)
            ->get();

        return view('platform.dashboard', [
            'stats'           => $stats,
            'recentSchools'   => $recentSchools,
            'expiringSchools' => $expiringSchools,
            'expiringDays'    => self::EXPIRING_DAYS,
        ]);
    }
}
