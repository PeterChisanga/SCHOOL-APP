<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * When the 4% service charge went live: commit c32085c ("Add 4% service
     * charge to instant payments"), made directly on main at
     * 2026-09-25 16:18:53 +02:00. Times in this app are stored in UTC.
     */
    private const CHARGE_STARTED_AT = '2026-09-25 14:18:53';

    /**
     * Parents paying by Lenco are charged the fee plus a 4% service charge,
     * which the platform keeps; `amount` stays the fee the school is owed.
     * Until now the charge wasn't saved anywhere, so the platform couldn't see
     * what it earned. From here on ParentPaymentController::processPayment
     * saves it on every Lenco payment.
     *
     * Existing Lenco payments are filled in with the same formula the code
     * used (4% of the amount, to the ngwee) if made after the charge went
     * live, and 0 before. Non-Lenco payments stay NULL (no charge applies).
     */
    public function up(): void
    {
        Schema::table('payment_transactions', function (Blueprint $table) {
            $table->decimal('service_charge', 10, 2)->nullable()->after('amount');
        });

        DB::table('payment_transactions')
            ->where('receipt_number', 'like', 'PAY-%')
            ->where('created_at', '>=', self::CHARGE_STARTED_AT)
            ->update(['service_charge' => DB::raw('ROUND(amount * 0.04, 2)')]);

        DB::table('payment_transactions')
            ->where('receipt_number', 'like', 'PAY-%')
            ->where(function ($q) {
                $q->where('created_at', '<', self::CHARGE_STARTED_AT)->orWhereNull('created_at');
            })
            ->update(['service_charge' => 0]);
    }

    public function down(): void
    {
        Schema::table('payment_transactions', function (Blueprint $table) {
            $table->dropColumn('service_charge');
        });
    }
};
