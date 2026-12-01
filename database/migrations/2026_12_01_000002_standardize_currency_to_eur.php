<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->where('preferred_currency', '!=', 'EUR')->update(['preferred_currency' => 'EUR']);
        DB::table('artisan_profiles')->where('currency', '!=', 'EUR')->update(['currency' => 'EUR']);
        DB::table('services')->where('currency', '!=', 'EUR')->update(['currency' => 'EUR']);
        DB::table('bookings')->where('currency', '!=', 'EUR')->update(['currency' => 'EUR']);
        DB::table('transactions')->where('currency', '!=', 'EUR')->update(['currency' => 'EUR']);
        DB::table('subscriptions')->where('region', '!=', 'EUR')->update(['region' => 'EUR']);
    }

    public function down(): void
    {
        // Single currency EUR
    }
};
