<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. waitlist_entries
        Schema::create('waitlist_entries', function (Blueprint $table) {
            $table->id();
            $table->string('email', 191)->unique();
            $table->string('city', 100)->nullable();
            $table->string('role_interest', 30)->default('CLIENT'); // CLIENT or ARTISAN
            $table->string('referral_source', 100)->nullable();
            $table->string('referral_code', 50)->nullable();
            $table->boolean('discount_redeemed')->default(false);
            $table->foreignId('redeemed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // 2. categories
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 120)->unique();
            $table->string('tagline', 255)->nullable();
            $table->string('icon', 100)->default('Sparkles');
            $table->text('description')->nullable();
            $table->integer('sort_order')->default(0);
            $table->integer('starting_price')->default(25);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
        Schema::dropIfExists('waitlist_entries');
    }
};
