<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('artisan_profiles', function (Blueprint $table) {
            $table->boolean('is_active')->default(false)->change();
        });

        DB::table('artisan_profiles')
            ->where('kyc_status', '!=', 'APPROVED')
            ->update(['is_active' => false]);
    }

    public function down(): void
    {
        Schema::table('artisan_profiles', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->change();
        });
    }
};
