<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 7. subscriptions
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('stripe_subscription_id', 191)->unique();
            $table->string('stripe_price_id', 191)->nullable();
            $table->string('plan_interval', 20)->default('MONTHLY'); // MONTHLY, ANNUAL
            $table->string('status', 30)->default('ACTIVE'); // ACTIVE, PAUSED, PAST_DUE, CANCELED
            $table->timestamp('current_period_start')->nullable();
            $table->timestamp('current_period_end')->nullable();
            $table->timestamp('canceled_at')->nullable();
            $table->timestamps();
        });

        // 8. bookings
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('booking_reference', 30)->unique();
            $table->foreignId('client_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('artisan_profile_id')->constrained('artisan_profiles')->cascadeOnDelete();
            $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
            $table->timestamp('scheduled_start_at')->index();
            $table->timestamp('scheduled_end_at')->nullable();
            $table->string('service_address', 255)->nullable();
            $table->text('client_notes')->nullable();
            $table->string('currency', 10)->default('EUR');
            $table->integer('subtotal_amount'); // in cents/minor units or standard
            $table->integer('platform_fee_amount')->default(0);
            $table->integer('total_amount');
            $table->string('status', 40)->default('PENDING_ACCEPTANCE')->index();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        // 9. transactions
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->nullable()->constrained('bookings')->nullOnDelete();
            $table->foreignId('artisan_profile_id')->nullable()->constrained('artisan_profiles')->nullOnDelete();
            $table->string('type', 30); // ESCROW_HOLD, ESCROW_RELEASE, PAYOUT, REFUND
            $table->integer('amount');
            $table->string('currency', 10)->default('EUR');
            $table->string('stripe_payment_intent_id', 191)->nullable();
            $table->string('stripe_transfer_id', 191)->nullable();
            $table->string('status', 30)->default('PENDING'); // PENDING, SUCCEEDED, FAILED
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('subscriptions');
    }
};
