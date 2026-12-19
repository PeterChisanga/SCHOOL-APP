<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;

class AppShellController extends Controller
{
    public function entry()
    {
        if (Auth::check()) {
            $dashboardPath = match (Auth::user()->user_type) {
                'admin'     => '/admin/dashboard',
                'secretary' => '/secretary/dashboard',
                'teacher'   => '/teacher/dashboard',
                default     => '/parent/dashboard',
            };

            return redirect($dashboardPath);
        }

        if (session('otp_verified') && session('otp_pupil_id')) {
            return redirect()->route('parent.results', session('otp_pupil_id'));
        }

        return view('app.launcher');
    }

    public function offline()
    {
        return view('app.offline', ['mode' => 'offline']);
    }

    public function onlineRequired()
    {
        return view('app.offline', ['mode' => 'online-required']);
    }

    public function privacyPolicy()
    {
        return view('app.privacy-policy');
    }

    public function accountDeletion()
    {
        return view('app.account-deletion');
    }
}
