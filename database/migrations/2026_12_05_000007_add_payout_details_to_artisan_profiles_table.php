<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('artisan_profiles', function (Blueprint $table) {
            $table->string('payout_method', 20)->nullable()->after('stripe_payouts_enabled');
            $table->string('paystack_recipient_code', 120)->nullable()->after('payout_method');
            $table->string('payout_bank_code', 40)->nullable()->after('paystack_recipient_code');
            $table->string('payout_bank_name', 120)->nullable()->after('payout_bank_code');
            $table->string('payout_account_number', 60)->nullable()->after('payout_bank_name');
            $table->string('payout_account_name', 120)->nullable()->after('payout_account_number');
        });
    }

    public function down(): void
    {
        Schema::table('artisan_profiles', function (Blueprint $table) {
            $table->dropColumn([
                'payout_method',
                'paystack_recipient_code',
                'payout_bank_code',
                'payout_bank_name',
                'payout_account_number',
                'payout_account_name',
            ]);
        });
    }
};
