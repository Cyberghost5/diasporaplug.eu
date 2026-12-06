<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('artisan_profiles', function (Blueprint $table) {
            if (! Schema::hasColumn('artisan_profiles', 'payout_currency')) {
                $table->string('payout_currency', 3)->nullable()->after('payout_method');
            }
            if (! Schema::hasColumn('artisan_profiles', 'payout_bank_country')) {
                $table->string('payout_bank_country', 2)->nullable()->after('payout_currency');
            }
        });
    }

    public function down(): void
    {
        Schema::table('artisan_profiles', function (Blueprint $table) {
            $drop = array_values(array_filter([
                Schema::hasColumn('artisan_profiles', 'payout_currency') ? 'payout_currency' : null,
                Schema::hasColumn('artisan_profiles', 'payout_bank_country') ? 'payout_bank_country' : null,
            ]));
            if (! empty($drop)) {
                $table->dropColumn($drop);
            }
        });
    }
};
