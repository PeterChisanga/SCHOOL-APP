<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;

use App\Http\Controllers\Admin\AdminAttendanceController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\TermDateController;
use App\Http\Controllers\AppShellController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\SchoolController;
use App\Http\Controllers\ExamController;
use App\Http\Controllers\PupilController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\ParentController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ClassController;
use App\Http\Controllers\SubjectController;
use App\Http\Controllers\FeeStructureController;
use App\Http\Controllers\TimetableController;
use App\Http\Controllers\TeacherController;
use App\Http\Controllers\SecretaryController;
use App\Http\Controllers\IncomeController;
use App\Http\Controllers\ResultsController;

use App\Http\Controllers\AssessmentController;
use App\Http\Controllers\MarkScheduleController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\InventoryCategoryController;
use App\Http\Controllers\ParentPaymentController;
use App\Http\Controllers\Admin\AdminPaymentVerificationController;
use App\Http\Controllers\Admin\PaymentDetailController;
use App\Http\Controllers\Platform\DashboardController as PlatformDashboardController;
use App\Http\Controllers\Platform\SchoolController as PlatformSchoolController;
use App\Http\Controllers\Platform\AdminController as PlatformAdminController;
use App\Http\Controllers\Platform\PayoutController as PlatformPayoutController;
use App\Http\Controllers\ReconciliationController;



/*
|--------------------------------------------------------------------------
| Web Routes update
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

// ── Mobile App Entry, Offline Fallbacks & Privacy Policy (controller-backed for route:cache) ──
Route::get('/app', [AppShellController::class, 'entry'])->name('app.entry');
Route::get('/offline', [AppShellController::class, 'offline'])->name('offline.page');
Route::get('/app/online-required', [AppShellController::class, 'onlineRequired'])->name('offline.online-required');
Route::get('/privacy-policy', [AppShellController::class, 'privacyPolicy'])->name('privacy.policy');
Route::get('/account-deletion', [AppShellController::class, 'accountDeletion'])->name('account.deletion');

// ── Tier 1 Strictly-Online Parent Auth & Payment Routes (no-store) ───
Route::middleware(['no.store'])->group(function () {
    Route::get('/parent/otp',         [ParentPaymentController::class, 'otpPage'])->name('parent.otp.page');
    Route::post('/parent/otp/verify', [ParentPaymentController::class, 'verifyOtp'])->name('parent.otp.verify');
    Route::post('/parent/otp/resend', [ParentPaymentController::class, 'resendOtp'])->name('parent.otp.resend');
    Route::get('/parent/logout',      [ParentPaymentController::class, 'logout'])->name('parent.logout');

    Route::get('/parent/payment/status',       [ParentPaymentController::class, 'checkPaymentStatus'])->name('parent.payment.status');
    Route::post('/parent/payment/get-status',  [ParentPaymentController::class, 'getPaymentStatus'])->name('parent.payment.check-status');
    Route::get('/parent/payment/poll-status',  [ParentPaymentController::class, 'pollStatus'])->name('parent.payment.poll');

    // Parent-facing: manual payment (bank transfer / reference / proof upload)
    Route::get('/parent/payment/{paymentId}/manual',  [ParentPaymentController::class, 'showManualPaymentForm'])
        ->name('parent.manual.payment.form');
    Route::post('/parent/payment/{paymentId}/manual', [ParentPaymentController::class, 'submitManualPayment'])
        ->name('parent.manual.payment.submit');
    Route::get('/parent/payment/manual/submitted',    [ParentPaymentController::class, 'manualPaymentSubmitted'])
        ->name('parent.manual.payment.submitted');

    // Parent search & live payment pages (strictly online)
    Route::get('/parent/search',               [ParentPaymentController::class, 'searchPage'])->name('parent.search.page');
    Route::post('/parent/search',              [ParentPaymentController::class, 'searchParent'])->name('parent.search');
    Route::get('/parent/payments/{pupilId}',   [ParentPaymentController::class, 'showPayments'])->name('parent.payments');
    Route::post('/parent/pay/{paymentId}',     [ParentPaymentController::class, 'processPayment'])->name('parent.pay');
    Route::get('/parent/payment/success',      [ParentPaymentController::class, 'paymentSuccess'])->name('parent.payment.success');
    Route::get('/parent/receipt/{reference}',  [ParentPaymentController::class, 'downloadReceipt'])->name('parent.receipt.download');
    Route::get('/payment',                     [ParentPaymentController::class, 'searchPage'])->name('payment.search');
});

// ── School office: review pending manual payments (auth + secretary + no-store) ──
// 'secretary' lets both the school's secretary and its admin in; the controller
// limits every query to the logged-in user's school.
Route::middleware(['auth', 'secretary', 'no.store'])
    ->prefix('admin/payment-verification')
    ->name('admin.payment.verification.')
    ->group(function () {
        Route::get('/', [AdminPaymentVerificationController::class, 'index'])->name('index');
        Route::post('/{transactionId}/approve', [AdminPaymentVerificationController::class, 'approve'])->name('approve');
        Route::post('/{transactionId}/reject', [AdminPaymentVerificationController::class, 'reject'])->name('reject');
    });

// ── Admin: manage school payment details (auth + admin + no-store) ───
Route::middleware(['auth', 'admin', 'no.store'])
    ->prefix('admin/schools/{schoolId}/payment-details')
    ->name('admin.payment.details.')
    ->group(function () {
        Route::get('/', [PaymentDetailController::class, 'show'])->name('show');       // JSON fetch by school_id
        Route::get('/edit', [PaymentDetailController::class, 'edit'])->name('edit');   // form
        Route::post('/', [PaymentDetailController::class, 'upsert'])->name('upsert');  // create or update
    });

// Tier 2 offline-readable parent results & authorized PDF export.
// Results are fee-gated, so these responses must never be cached and
// re-served to another parent on a shared device.
Route::middleware('no.store')->group(function () {
    Route::get('/parent/results/{pupilId}', [ParentPaymentController::class, 'showResults'])->name('parent.results');
    Route::get('/examResults/exportPdf/{pupil}/{term}', [ExamController::class, 'exportPdf'])->name('examResults.exportPdf');
});

// Public payment provider webhook (signature verified in controller)
Route::post('/tumeny/webhook', [ParentPaymentController::class, 'tumenyWebhook'])->name('tumeny.webhook');

Route::get('/', function () {
    return view('welcome');
});
Route::get('/about', function () {
    return view('about');
});
Route::get('/contact', function () {
    return view('contact');
});
Route::get('/products', function () {
    return view('course');
});

// User auth routes (Tier 1 strictly online / no-store)
Route::middleware(['no.store'])->group(function () {
    Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::get('/login', function () {
        return view('users.login');
    })->name('users.login');
    Route::post('/login', [UserController::class, 'login'])->name('login');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', function () {
        // Send each role to its own dashboard (mirrors the login redirect).
        if (Auth::user()->isSuperAdmin()) {
            return redirect()->route('platform.dashboard');
        }

        $dashboardPath = match (Auth::user()->user_type) {
            'admin'     => '/admin/dashboard',
            'secretary' => '/secretary/dashboard',
            'teacher'   => '/teacher/dashboard',
            default     => '/parent/dashboard',
        };

        return redirect($dashboardPath);
    })->name('dashboard');
    Route::get('/users/show', [UserController::class, 'show'])->middleware('no.store')->name('users.show');
    Route::post('/change-password', [UserController::class, 'changePassword'])->middleware('no.store')->name('change-password');
    Route::get('/logout', [UserController::class, 'logout'])->middleware('no.store')->name('logout');

    Route::resource('pupils', PupilController::class);

    Route::get('parents/', [ParentController::class, 'index'])->name('parents.index');
    Route::post('parents/edit/{parent}', [ParentController::class, 'update'])->name('parents.update');
    Route::post('parents/', [ParentController::class, 'store'])->name('parents.store');
    Route::get('parents/create/{pupil}', [ParentController::class, 'create'])->name('parents.create');
    Route::get('parents/edit/{parent}', [ParentController::class, 'edit'])->name('parents.edit');

    // Whole-term results editing (one editable row per subject)
    Route::get('examResults/term/{pupil}/{term}', [ExamController::class, 'editTerm'])->name('examResults.edit-term');
    Route::put('examResults/term/{pupil}/{term}', [ExamController::class, 'updateTerm'])->name('examResults.update-term');
    Route::delete('examResults/term/{pupil}/{term}', [ExamController::class, 'destroyTerm'])->name('examResults.destroy-term');

    Route::resource('examResults', ExamController::class);

    Route::resource('assessments', AssessmentController::class);
    Route::get('mark-schedule', [MarkScheduleController::class, 'index'])->name('markSchedule.index');
    Route::get('mark-schedule/pdf', [MarkScheduleController::class, 'downloadPdf'])->name('markSchedule.pdf');

    Route::resource('subjects', SubjectController::class);
    Route::resource('classes', ClassController::class);
    Route::resource('fees', FeeStructureController::class)->except(['show'])->middleware('no.store');

    // Timetable: one weekly template per term. Teacher routes come first so
    // they are not swallowed by the {class} binding below.
    Route::get('timetable', [TimetableController::class, 'index'])->name('timetable.index');
    Route::get('timetable/mine', [TimetableController::class, 'mine'])->name('timetable.mine');
    Route::get('timetable/print', [TimetableController::class, 'printView'])->name('timetable.print');
    Route::get('timetable/pdf', [TimetableController::class, 'pdf'])->name('timetable.pdf');
    Route::post('timetable/generate', [TimetableController::class, 'generate'])->name('timetable.generate');
    Route::post('timetable/settings', [TimetableController::class, 'settings'])->name('timetable.settings');
    Route::post('timetable/publish', [TimetableController::class, 'publish'])->name('timetable.publish');
    Route::post('timetable/clear', [TimetableController::class, 'clear'])->name('timetable.clear');
    Route::get('timetable/classes', [TimetableController::class, 'classes'])->name('timetable.classes');
    // Dated test & exam schedules (one paper row per class/date/time).
    Route::post('timetable/assessments/generate', [TimetableController::class, 'assessmentsGenerate'])->name('timetable.assessment.generate');
    Route::post('timetable/assessments/publish', [TimetableController::class, 'assessmentsPublish'])->name('timetable.assessment.publish');
    Route::post('timetable/assessments/clear', [TimetableController::class, 'assessmentsClear'])->name('timetable.assessment.clear');
    Route::get('timetable/assessments/grid', [TimetableController::class, 'assessmentSchoolGrid'])->name('timetable.assessment.grid.school');
    Route::get('timetable/class/{class}/assessments/grid', [TimetableController::class, 'assessmentGrid'])->name('timetable.assessment.grid');
    Route::get('timetable/class/{class}/assessments/view', [TimetableController::class, 'assessmentView'])->name('timetable.assessment.view');
    Route::get('timetable/class/{class}/assessments/print', [TimetableController::class, 'assessmentPrint'])->name('timetable.assessment.print');
    Route::get('timetable/class/{class}/assessments/pdf', [TimetableController::class, 'assessmentPdf'])->name('timetable.assessment.pdf');
    Route::get('timetable/class/{class}/assessments', [TimetableController::class, 'assessmentEdit'])->name('timetable.assessment.edit');
    Route::post('timetable/class/{class}/assessments', [TimetableController::class, 'assessmentStore'])->name('timetable.assessment.store');
    Route::put('timetable/class/{class}/assessments/{entry}', [TimetableController::class, 'assessmentUpdate'])->name('timetable.assessment.update');
    Route::delete('timetable/class/{class}/assessments/{entry}', [TimetableController::class, 'assessmentDestroy'])->name('timetable.assessment.destroy');
    Route::get('timetable/class/{class}/view', [TimetableController::class, 'classView'])->name('timetable.class.view');
    Route::get('timetable/class/{class}/print', [TimetableController::class, 'classPrint'])->name('timetable.class.print');
    Route::get('timetable/class/{class}/pdf', [TimetableController::class, 'classPdf'])->name('timetable.class.pdf');
    Route::get('timetable/class/{class}', [TimetableController::class, 'grid'])->name('timetable.grid');
    Route::put('timetable/class/{class}', [TimetableController::class, 'save'])->name('timetable.save');
    Route::get('classes/exportPdf/{class}', [ClassController::class, 'exportPdf'])->name('classes.exportPdf');
    // No index/destroy: a school only sees and edits itself; listing and
    // deleting schools (tenants) belongs to the platform area.
    Route::resource('schools', SchoolController::class)->only(['create', 'store', 'show', 'edit', 'update']);
});

Route::group(['middleware' => 'admin'], function() {
    Route::get('/admin/dashboard', [UserController::class, 'adminDashboard'])->name('admin.dashboard');
    // Route::resource('teachers', TeacherController::class);
    Route::get('teachers', [TeacherController::class, 'index'])->name('teachers.index');
    Route::get('teachers/create', [TeacherController::class, 'create'])->name('teachers.create');
    Route::post('teachers', [TeacherController::class, 'store'])->name('teachers.store');
    Route::get('teachers/{teacher}', [TeacherController::class, 'show'])->name('teachers.show');
    Route::get('teachers/{teacher}/edit', [TeacherController::class, 'edit'])->name('teachers.edit');
    Route::put('teachers/{teacher}', [TeacherController::class, 'update'])->name('teachers.update');
    Route::delete('teachers/{teacher}', [TeacherController::class, 'destroy'])->name('teachers.destroy');

    Route::resource('secretaries', SecretaryController::class);

    Route::middleware(['no.store'])->group(function () {
        Route::resource('expenses', ExpenseController::class);
        // Expense report routes
        Route::post('expenses/export-report',       [ExpenseController::class, 'exportReport'])->name('expenses.exportReport');
        Route::post('expenses/export-report/excel', [ExpenseController::class, 'exportReportExcel'])->name('expenses.exportReport.excel');
        Route::post('expenses/export-report/word',  [ExpenseController::class, 'exportReportWord'])->name('expenses.exportReport.word');

        Route::prefix('payments')->name('payments.')->group(function() {
            Route::get('/select-pupil', [PaymentController::class, 'selectPupil'])->name('select-pupil');
            Route::get('/create/{pupil}', [PaymentController::class, 'create'])->name('create');
            Route::get('/', [PaymentController::class, 'index'])->name('index');
            Route::post('/', [PaymentController::class, 'store'])->name('store');
            Route::get('/{payment}', [PaymentController::class, 'show'])->name('show');
            Route::get('/pay-balance/{payment}', [PaymentController::class, 'createPayBalance'])->name('create-pay-balance');
            Route::post('/pay-balance/{payment}', [PaymentController::class, 'payBalance'])->name('pay-balance');
            Route::get('/export-pdf/{payment}', [PaymentController::class, 'exportPdf'])->name('export-pdf');
            Route::post('/send-balance-sms', [PaymentController::class, 'sendBalanceSms'])->name('send-balance-sms');
        });

        Route::prefix('incomes')->name('incomes.')->group(function() {
            Route::get('/', [IncomeController::class, 'index'])->name('index');
            Route::get('/create', [IncomeController::class, 'create'])->name('create');
            Route::post('/', [IncomeController::class, 'store'])->name('store');
            Route::get('/{income}/edit', [IncomeController::class, 'edit'])->name('edit');
            Route::put('/{income}', [IncomeController::class, 'update'])->name('update');
            Route::delete('/{income}', [IncomeController::class, 'destroy'])->name('destroy');

            // Income report routes
            Route::get('/report', [IncomeController::class, 'report'])->name('report');
            Route::get('/report/excel', [IncomeController::class, 'reportExcel'])->name('report.excel');
            Route::get('/report/word',  [IncomeController::class, 'reportWord'])->name('report.word');
        });

        Route::get('incomes/financial-report', [IncomeController::class, 'financialReport'])->name('financial.report');
        Route::get('incomes/financial-report/excel', [IncomeController::class, 'financialReportExcel'])->name('financial.report.excel');
        Route::get('incomes/financial-report/word',  [IncomeController::class, 'financialReportWord'])->name('financial.report.word');
    });
});


Route::group(['middleware' => 'secretary'], function() {
    Route::get('/secretary/dashboard', [UserController::class, 'secretaryDashboard'])->name('secretary.dashboard');

    Route::middleware(['no.store'])->group(function () {
        Route::prefix('payments')->name('payments.')->group(function() {
            Route::get('/select-pupil', [PaymentController::class, 'selectPupil'])->name('select-pupil');
            Route::get('/create/{pupil}', [PaymentController::class, 'create'])->name('create');
            Route::get('/', [PaymentController::class, 'index'])->name('index');
            Route::post('/', [PaymentController::class, 'store'])->name('store');
            Route::get('/{payment}', [PaymentController::class, 'show'])->name('show');
            Route::get('/pay-balance/{payment}', [PaymentController::class, 'createPayBalance'])->name('create-pay-balance');
            Route::post('/pay-balance/{payment}', [PaymentController::class, 'payBalance'])->name('pay-balance');
            Route::get('/export-pdf/{payment}', [PaymentController::class, 'exportPdf'])->name('export-pdf');
            Route::post('/send-balance-sms', [PaymentController::class, 'sendBalanceSms'])->name('send-balance-sms');
        });

        Route::resource('expenses', ExpenseController::class);
        // Expense report routes
        Route::post('expenses/export-report',       [ExpenseController::class, 'exportReport'])->name('expenses.exportReport');
        Route::post('expenses/export-report/excel', [ExpenseController::class, 'exportReportExcel'])->name('expenses.exportReport.excel');
        Route::post('expenses/export-report/word',  [ExpenseController::class, 'exportReportWord'])->name('expenses.exportReport.word');

        Route::prefix('incomes')->name('incomes.')->group(function() {
            Route::get('/', [IncomeController::class, 'index'])->name('index');
            Route::get('/create', [IncomeController::class, 'create'])->name('create');
            Route::post('/', [IncomeController::class, 'store'])->name('store');
            Route::get('/{income}/edit', [IncomeController::class, 'edit'])->name('edit');
            Route::put('/{income}', [IncomeController::class, 'update'])->name('update');
            Route::delete('/{income}', [IncomeController::class, 'destroy'])->name('destroy');

            // Income report routes
            Route::get('/report', [IncomeController::class, 'report'])->name('report');
            Route::get('/report/excel', [IncomeController::class, 'reportExcel'])->name('report.excel');
            Route::get('/report/word',  [IncomeController::class, 'reportWord'])->name('report.word');
        });

        Route::get('incomes/financial-report', [IncomeController::class, 'financialReport'])->name('financial.report');
        Route::get('incomes/financial-report/excel', [IncomeController::class, 'financialReportExcel'])->name('financial.report.excel');
        Route::get('incomes/financial-report/word',  [IncomeController::class, 'financialReportWord'])->name('financial.report.word');
    });
});

Route::group(['middleware' => 'teacher'], function() {
    Route::get('/teacher/dashboard', [UserController::class, 'teacherDashboard'])->name('teacher.dashboard');

    // Class attendance / register
    Route::prefix('teacher/attendance')->name('attendance.')->group(function () {
        Route::get('/', [AttendanceController::class, 'index'])->name('index');
        Route::get('register', [AttendanceController::class, 'register'])->name('register');
        Route::post('/', [AttendanceController::class, 'store'])->name('store');
        Route::get('stats', [AttendanceController::class, 'summary'])->name('stats');
        Route::get('days', [AttendanceController::class, 'days'])->name('days');
        Route::get('pdf', [AttendanceController::class, 'pdf'])->name('pdf');
        Route::get('pupil/{pupil}', [AttendanceController::class, 'pupilSheet'])->name('pupil');
        Route::get('pupil/{pupil}/pdf', [AttendanceController::class, 'pupilSheetPdf'])->name('pupil.pdf');
    });
});

Route::group(['middleware' => 'admin'], function () {
    // Admin attendance oversight (read-only, whole school)
    Route::prefix('admin/attendance')->name('admin.attendance.')->group(function () {
        Route::get('/', [AdminAttendanceController::class, 'index'])->name('index');
        Route::get('classes/{class}', [AdminAttendanceController::class, 'show'])->name('show');
        Route::get('classes/{class}/pdf', [AdminAttendanceController::class, 'pdf'])->name('pdf');
        Route::get('pupil/{pupil}', [AdminAttendanceController::class, 'pupilSheet'])->name('pupil');
        Route::get('pupil/{pupil}/pdf', [AdminAttendanceController::class, 'pupilSheetPdf'])->name('pupil.pdf');
    });

    // Term date ranges (drive per-pupil attendance sheets)
    Route::get('settings/term-dates', [TermDateController::class, 'index'])->name('term-dates.index');
    Route::put('settings/term-dates', [TermDateController::class, 'update'])->name('term-dates.update');
    // Fees parents paid online (Lenco): what the platform holds for this
    // school and what it has sent on.
    Route::get('admin/online-payments', [ReconciliationController::class, 'index'])->name('reconciliation.index');
});

Route::group(['middleware' => 'parent'], function() {
    Route::get('parent/dashboard', function () {
        return view('not-yet-implemented');
    });
});

Route::group(['middleware' => 'student'], function() {
    Route::get('parent/dashboard', function () {
        return view('not-yet-implemented');
    });
});

Route::middleware(['auth', 'premium'])->group(function () {
    // Route::get('/exam-results/positions', [ExamResultController::class, 'positions'])->name('examResults.positions');
    // Route::get('/expenses/delete/{id}', [ExpenseController::class, 'destroy'])->name('expenses.destroy');

    Route::resource('inventory/categories', InventoryCategoryController::class)
        ->names('inventory.categories');
         // Inventory list & filtering

    // Inventory CRUD
    Route::resource('inventory', InventoryController::class);

    // Stock operations
    Route::post('inventory/{inventory}/add-stock',
        [InventoryController::class, 'addStock'])
        ->name('inventory.addStock');

    Route::post('inventory/{inventory}/remove-stock',
        [InventoryController::class, 'removeStock'])
        ->name('inventory.removeStock');

    Route::get('inventory/{inventory}/activity',
        [InventoryController::class, 'activity'])
        ->name('inventory.activity');

    // Inventory reports
    Route::get('inventory/reports/movement/pdf',
        [InventoryController::class, 'movementReport']
        )->name('inventory.reports.movement.pdf');

    Route::get('inventory/reports/summary/pdf',
        [InventoryController::class, 'summaryReport']
        )->name('inventory.reports.summary.pdf');

});

Route::get('/subscription/upgrade', function () {
    return view('subscription.upgrade');
})->middleware('no.store')->name('subscription.upgrade');

// --- Platform area: the app owner's view across ALL schools (tenants) ---
// Kept apart from /admin/*, which is each school's own admin. Platform admins
// have no school; the first is created with `php artisan platform:make-admin`,
// after that platform admins can add each other under /platform/admins.
Route::middleware(['auth', 'super_admin'])->prefix('platform')->name('platform.')->group(function () {
    Route::get('/', [PlatformDashboardController::class, 'index'])->name('dashboard');
    Route::get('/schools', [PlatformSchoolController::class, 'index'])->name('schools.index');
    Route::get('/schools/{school}', [PlatformSchoolController::class, 'show'])->name('schools.show');

    // Lenco money held for schools, and payouts sending it on.
    Route::get('/payouts', [PlatformPayoutController::class, 'index'])->name('payouts.index');
    Route::get('/payouts/{school}', [PlatformPayoutController::class, 'show'])->name('payouts.show');
    Route::post('/payouts/{school}', [PlatformPayoutController::class, 'store'])->name('payouts.store');

    Route::get('/admins', [PlatformAdminController::class, 'index'])->name('admins.index');
    Route::post('/admins', [PlatformAdminController::class, 'store'])->name('admins.store');
    Route::delete('/admins/{admin}', [PlatformAdminController::class, 'destroy'])->name('admins.destroy');
});


Route::middleware(['auth', 'no.store'])->group(function () {
    Route::post('/results/send-sms', [ResultsController::class, 'sendResults'])->name('results.sendSms');
});

// Local-only SMS diagnostic route (never exposed in production or to unauthenticated users)
if (app()->environment('local')) {
    Route::middleware(['auth', 'admin', 'no.store'])->get('/debug-sms', function () {
        try {
            $sms    = new \App\Services\AfricasTalkingService();
            $result = $sms->sendSms('+260973228432', 'Test OTP: 123456');

            return response()->json([
                'success' => true,
                'result'  => $result,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error'   => $e->getMessage(),
            ], 500);
        }
    });
}

// Lenco webhook (outside auth + CSRF exempt) — handled by ParentPaymentController::paymentWebhook,
// which verifies the signature and credits the payment balance via applyToBalance.
Route::post('/lenco/callback', [ParentPaymentController::class, 'paymentWebhook'])
    ->name('lenco.callback');
