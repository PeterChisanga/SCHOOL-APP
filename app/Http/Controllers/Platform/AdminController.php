<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

/**
 * Platform admins: people who see and manage every school. They belong to no
 * school. A platform admin can add others and remove them (never themselves,
 * and never the last one, so the platform can't be locked out).
 */
class AdminController extends Controller
{
    public function index()
    {
        $admins = User::where('is_super_admin', true)
            ->orderBy('first_name')
            ->get(['id', 'first_name', 'last_name', 'phone_number', 'email', 'created_at']);

        return view('platform.admins.index', compact('admins'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'first_name'   => 'required|string|max:255',
            'last_name'    => 'required|string|max:255',
            'phone_number' => 'required|string|max:20|unique:users,phone_number',
            'email'        => 'nullable|email|max:255|unique:users,email',
            'password'     => 'required|string|min:8|confirmed',
        ], [
            'phone_number.unique' => 'That phone number already has an account. Platform admins need their own number, separate from any school account.',
            'email.unique'        => 'That email already has an account.',
        ]);

        // Same shape as `php artisan platform:make-admin`: no school, and
        // is_super_admin set explicitly because it is never mass-assignable.
        $admin = new User();
        $admin->forceFill([
            'first_name'     => $validated['first_name'],
            'last_name'      => $validated['last_name'],
            'phone_number'   => trim($validated['phone_number']),
            'email'          => $validated['email'] ?? null,
            'password'       => Hash::make($validated['password']),
            'user_type'      => 'super_admin',
            'school_id'      => null,
            'is_super_admin' => true,
        ])->save();

        return redirect()->route('platform.admins.index')
            ->with('success', "{$admin->first_name} {$admin->last_name} can now log in as a platform admin with {$admin->phone_number}.");
    }

    public function destroy(User $admin)
    {
        abort_unless($admin->isSuperAdmin(), 404);

        if ($admin->id === Auth::id()) {
            return back()->with('error', 'You can\'t remove yourself. Ask another platform admin to do it.');
        }

        if (User::where('is_super_admin', true)->count() <= 1) {
            return back()->with('error', 'There must always be at least one platform admin.');
        }

        // Payouts they recorded keep their user id; the payout pages show
        // "Removed admin" for it.
        $name = "{$admin->first_name} {$admin->last_name}";
        $admin->delete();

        return redirect()->route('platform.admins.index')
            ->with('success', "{$name} is no longer a platform admin and can't log in.");
    }
}
