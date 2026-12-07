<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('preferred_currency_auto')->default(true)->after('preferred_currency');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->decimal('eur_exchange_rate', 12, 4)->default(1.0000)->after('currency');
            $table->decimal('base_subtotal_eur', 12, 2)->nullable()->after('total_amount');
            $table->decimal('base_platform_fee_eur', 12, 2)->nullable()->after('base_subtotal_eur');
            $table->decimal('base_total_eur', 12, 2)->nullable()->after('base_platform_fee_eur');
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->decimal('base_amount_eur', 12, 2)->nullable()->after('currency');
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->string('currency', 10)->default('EUR')->after('region');
        });

        // Backfill historical EUR rows safely
        DB::table('bookings')->whereNull('base_total_eur')->update([
            'eur_exchange_rate' => 1.0000,
            'base_subtotal_eur' => DB::raw('subtotal_amount'),
            'base_platform_fee_eur' => DB::raw('platform_fee_amount'),
            'base_total_eur' => DB::raw('total_amount'),
        ]);

        DB::table('transactions')->whereNull('base_amount_eur')->update([
            'base_amount_eur' => DB::raw('amount'),
        ]);
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropColumn('currency');
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn('base_amount_eur');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn([
                'eur_exchange_rate',
                'base_subtotal_eur',
                'base_platform_fee_eur',
                'base_total_eur',
            ]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('preferred_currency_auto');
        });
    }
};
