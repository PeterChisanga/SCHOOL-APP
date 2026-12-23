<?php

namespace App\Services;

use Illuminate\Support\Facades\Mail;
use App\Mail\SchoolWelcome;
use App\Mail\SchoolRegistered;
use App\Models\School;
use App\Models\SchoolPayout;
use Illuminate\Support\Facades\Log;

/**
 * All platform email goes through here.
 *
 * Every failure is caught and logged rather than thrown, so a broken SMTP
 * setup never blocks a registration or a payment webhook. The price is that a
 * failure is invisible in the UI — that is what `php artisan mail:diagnose`
 * exists for, and why each log line names the recipient, the exception class
 * and the message.
 */
class NotificationService
{
    /**
     * Send the welcome email when a new school is registered.
     */
    public function sendWelcomeEmail($schoolName, $adminName, $adminEmail, $adminPhone)
    {
        try {
            Mail::to($adminEmail)->send(new SchoolWelcome(
                $schoolName,
                $adminName,
                $adminEmail,
                $adminPhone
            ));
        } catch (\Throwable $e) {
            Log::error("Failed to send school welcome email to {$adminEmail}: " . get_class($e) . ': ' . $e->getMessage());
        }
    }

    /**
     * Alert the platform owner when a new school is registered.
     */
    public function notifyKapiniOfNewSchool($schoolName, $adminName, $adminEmail, $adminPhone)
    {
        $to = config('mail.notify_address');

        try {
            Mail::to($to)->send(new SchoolRegistered(
                $schoolName,
                $adminName,
                $adminEmail,
                $adminPhone
            ));
        } catch (\Throwable $e) {
            Log::error("Failed to send school-registration alert to {$to}: " . get_class($e) . ': ' . $e->getMessage());
        }
    }

    /**
     * Notify a school that a parent's mobile money payment succeeded.
     */
    public function notifySchoolOfPayment($schoolEmail, $schoolName, $pupilName, $amount, $reference)
    {
        try {
            Mail::raw(
                "Payment received: K{$amount} from {$pupilName} for {$schoolName}. Ref: {$reference}.",
                function ($message) use ($schoolEmail, $schoolName) {
                    $message->to($schoolEmail)
                            ->subject("Payment Received - {$schoolName}");
                }
            );
        } catch (\Throwable $e) {
            Log::error("Failed to send school payment-received alert to {$schoolEmail}: " . get_class($e) . ': ' . $e->getMessage());
        }
    }

    /**
     * Alert the platform owner when a parent's mobile money payment succeeds, for reconciliation.
     */
    public function notifyKapiniOfPayment($schoolName, $pupilName, $amount, $reference)
    {
        $to = config('mail.notify_address');

        try {
            Mail::raw(
                "Payment received: K{$amount} from {$pupilName} ({$schoolName}). Ref: {$reference}.",
                function ($message) use ($to, $schoolName) {
                    $message->to($to)
                            ->subject("Payment Received - {$schoolName}");
                }
            );
        } catch (\Throwable $e) {
            Log::error("Failed to send payment-received alert to {$to}: " . get_class($e) . ': ' . $e->getMessage());
        }
    }

    /**
     * Tell a school the platform has sent it the fees parents paid online
     * (Lenco). Goes to the school owner, or the school's own email if the
     * owner has none.
     */
    public function notifySchoolOfPayout(School $school, SchoolPayout $payout)
    {
        $to = optional($school->owner)->email ?: $school->email;

        if (!$to) {
            Log::info("Payout {$payout->id}: school {$school->id} has no email, payout notice not sent.");
            return;
        }

        $count = $payout->transactions()->count();
        $lines = [
            "Hello {$school->name},",
            '',
            'E-School has sent you the school fees parents paid online (mobile money through Lenco).',
            '',
            'Amount sent: K' . number_format($payout->amount, 2),
            'Parent payments covered: ' . $count . ' (K' . number_format($payout->gross_amount, 2) . ')',
        ];

        if ($payout->deduction > 0) {
            $lines[] = 'Deducted: K' . number_format($payout->deduction, 2)
                . ($payout->deduction_reason ? " ({$payout->deduction_reason})" : '');
        }

        $lines[] = 'Sent by: ' . $payout->method_label . ' on ' . $payout->paid_at->format('d M Y');
        $lines[] = 'Reference: ' . ($payout->reference ?: '—');
        $lines[] = '';
        $lines[] = 'Log in to E-School and open "Online payments" to see each payment.';

        try {
            Mail::raw(implode("\n", $lines), function ($message) use ($to, $school, $payout) {
                $message->to($to)
                        ->subject('E-School payout: K' . number_format($payout->amount, 2) . " sent to {$school->name}");
            });
        } catch (\Throwable $e) {
            Log::error("Failed to send payout notice for payout {$payout->id} to {$to}: " . get_class($e) . ': ' . $e->getMessage());
        }
    }
}
