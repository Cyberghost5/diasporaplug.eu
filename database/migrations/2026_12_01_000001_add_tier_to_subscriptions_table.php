<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->string('tier', 40)->default('STANDARD_VENDOR')->after('user_id'); // FREE_ACCESS, STANDARD_VENDOR, PRO_BUSINESS
            $table->string('region', 20)->default('EUROPE_GLOBAL')->after('tier'); // EUROPE_GLOBAL, NIGERIA
            $table->timestamp('trial_ends_at')->nullable()->after('current_period_end');
        });
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropColumn(['tier', 'region', 'trial_ends_at']);
        });
    }
};
