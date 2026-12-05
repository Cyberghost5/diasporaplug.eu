<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->string('gateway_payment_method_token', 255)->nullable()->after('gateway_customer_id');
            $table->string('gateway_customer_email', 191)->nullable()->after('gateway_payment_method_token');
            $table->string('card_brand', 40)->nullable()->after('gateway_customer_email');
            $table->string('card_last4', 10)->nullable()->after('card_brand');
            $table->decimal('next_charge_amount', 10, 2)->nullable()->after('trial_ends_at');
            $table->timestamp('trial_charged_at')->nullable()->after('next_charge_amount');
        });

        Schema::create('subscription_checkouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('reference', 191)->unique();
            $table->string('tier', 40);
            $table->string('plan_interval', 20);
            $table->string('gateway', 30);
            $table->string('gateway_session_id', 255)->nullable();
            $table->string('gateway_customer_id', 191)->nullable();
            $table->decimal('amount', 10, 2);
            $table->decimal('verification_amount', 10, 2)->default(0);
            $table->string('currency', 10)->default('EUR');
            $table->boolean('is_trial')->default(false);
            $table->unsignedTinyInteger('trial_days')->default(0);
            $table->boolean('redeem_waitlist')->default(false);
            $table->string('status', 30)->default('PENDING')->index();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_checkouts');

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropColumn([
                'gateway_payment_method_token',
                'gateway_customer_email',
                'card_brand',
                'card_last4',
                'next_charge_amount',
                'trial_charged_at',
            ]);
        });
    }
};
