<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            DB::table('users')->where('preferred_currency', '!=', 'EUR')->update([
                'preferred_currency' => 'EUR',
            ]);
            if (Schema::hasColumn('users', 'preferred_currency_auto')) {
                DB::table('users')->update([
                    'preferred_currency_auto' => false,
                ]);
            }
        }

        if (Schema::hasTable('artisan_profiles')) {
            DB::table('artisan_profiles')->where('currency', '!=', 'EUR')->update([
                'currency' => 'EUR',
            ]);
            DB::table('artisan_profiles')->where('payout_currency', '!=', 'EUR')->update([
                'payout_currency' => 'EUR',
            ]);
            DB::table('artisan_profiles')->where('payout_method', 'PAYSTACK')->update([
                'payout_method' => 'STRIPE',
            ]);
        }

        if (Schema::hasTable('platform_settings')) {
            DB::table('platform_settings')
                ->where('key', 'active_payment_gateway')
                ->where('value', 'PAYSTACK')
                ->update(['value' => 'STRIPE']);
        }
    }

    public function down(): void
    {
        // Historical EUR normalization is intentionally non-destructive.
    }
};
