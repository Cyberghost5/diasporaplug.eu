<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 3. artisan_profiles
        Schema::create('artisan_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('business_name', 150);
            $table->string('slug', 160)->unique();
            $table->text('bio')->nullable();
            $table->string('city', 100)->index();
            $table->string('country', 100)->default('France');
            $table->char('country_code', 2)->default('FR')->index();
            $table->string('address_line', 255)->nullable();
            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();
            $table->integer('service_radius_km')->default(25);
            $table->integer('hourly_rate')->default(35); // in dollars/euros
            $table->integer('member_discount_rate')->default(30);
            $table->string('currency', 10)->default('EUR');
            $table->string('response_time', 50)->default('< 30 mins');
            $table->integer('years_active')->default(3);
            $table->json('languages')->nullable();
            $table->string('cover_image', 500)->nullable();
            $table->string('kyc_status', 30)->default('NOT_SUBMITTED')->index(); // NOT_SUBMITTED, PENDING, APPROVED, REJECTED
            $table->string('kyc_id_doc_path', 500)->nullable();
            $table->string('kyc_address_doc_path', 500)->nullable();
            $table->text('kyc_rejection_reason')->nullable();
            $table->string('stripe_connect_id', 191)->nullable();
            $table->boolean('stripe_payouts_enabled')->default(false);
            $table->decimal('average_rating', 3, 2)->default(0.00);
            $table->integer('total_reviews')->default(0);
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 4. services
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('artisan_profile_id')->constrained('artisan_profiles')->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('categories')->cascadeOnDelete();
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->string('pricing_type', 30)->default('FIXED'); // FIXED, HOURLY, STARTING_AT
            $table->integer('price_amount'); // standard unit (EUR/GBP/USD)
            $table->string('currency', 10)->default('EUR');
            $table->string('duration', 50)->default('60 mins');
            $table->integer('duration_minutes')->default(60);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 5. portfolio_items
        Schema::create('portfolio_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('artisan_profile_id')->constrained('artisan_profiles')->cascadeOnDelete();
            $table->string('media_url', 500);
            $table->string('caption', 255)->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        // 6. availability_schedules
        Schema::create('availability_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('artisan_profile_id')->constrained('artisan_profiles')->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week')->nullable(); // 0 Sun - 6 Sat
            $table->date('specific_date')->nullable();
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->boolean('is_blocked')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('availability_schedules');
        Schema::dropIfExists('portfolio_items');
        Schema::dropIfExists('services');
        Schema::dropIfExists('artisan_profiles');
    }
};
