<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Lenco (mobile money) fees land in the platform's account and are later
     * sent on to each school. A payout now records exactly which parent
     * payments it settled, plus any deduction the platform admin typed in
     * (Lenco charges, commission), so both sides can see per payment what has
     * been sent and what hasn't.
     *
     *   amount       = what was actually sent to the school (net)
     *   gross_amount = sum of the parent payments this payout covers
     *   deduction    = gross_amount - amount
     */
    public function up(): void
    {
        Schema::table('school_payouts', function (Blueprint $table) {
            $table->decimal('gross_amount', 10, 2)->default(0)->after('amount');
            $table->decimal('deduction', 10, 2)->default(0)->after('gross_amount');
            $table->string('deduction_reason')->nullable()->after('deduction');
            $table->string('method')->nullable()->after('deduction_reason');
        });

        Schema::table('payment_transactions', function (Blueprint $table) {
            $table->foreignId('school_payout_id')->nullable()->after('payment_id')
                  ->constrained('school_payouts')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('payment_transactions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('school_payout_id');
        });

        Schema::table('school_payouts', function (Blueprint $table) {
            $table->dropColumn(['gross_amount', 'deduction', 'deduction_reason', 'method']);
        });
    }
};
