<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. platform_settings table
        Schema::create('platform_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value')->nullable();
            $table->string('group', 50)->default('payment');
            $table->string('description', 255)->nullable();
            $table->boolean('is_secret')->default(false);
            $table->timestamps();
        });

        // 2. update transactions table for multi-gateway tracking
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('gateway', 30)->default('STRIPE')->after('currency');
            $table->string('gateway_reference', 191)->nullable()->after('gateway');
            $table->json('gateway_response')->nullable()->after('gateway_reference');
        });

        // 3. update subscriptions table
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->string('gateway', 30)->default('STRIPE')->after('user_id');
            $table->string('gateway_customer_id', 191)->nullable()->after('gateway');
        });
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropColumn(['gateway', 'gateway_customer_id']);
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn(['gateway', 'gateway_reference', 'gateway_response']);
        });

        Schema::dropIfExists('platform_settings');
    }
};
