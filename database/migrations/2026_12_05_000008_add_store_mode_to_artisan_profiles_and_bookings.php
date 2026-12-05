<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('artisan_profiles', function (Blueprint $table) {
            $table->string('business_type', 25)->default('MOBILE_ARTISAN')->after('slug');
            $table->boolean('offers_pickup')->default(false)->after('address_line');
            $table->boolean('offers_delivery')->default(true)->after('offers_pickup');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->string('fulfillment_type', 25)->default('HOME_VISIT')->after('service_address');
            $table->unsignedInteger('quantity')->default(1)->after('fulfillment_type');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['fulfillment_type', 'quantity']);
        });

        Schema::table('artisan_profiles', function (Blueprint $table) {
            $table->dropColumn(['business_type', 'offers_pickup', 'offers_delivery']);
        });
    }
};
