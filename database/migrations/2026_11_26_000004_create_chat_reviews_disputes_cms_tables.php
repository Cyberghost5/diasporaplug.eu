<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 10. conversations & messages
        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('artisan_profile_id')->constrained('artisan_profiles')->cascadeOnDelete();
            $table->foreignId('booking_id')->nullable()->constrained('bookings')->nullOnDelete();
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained('conversations')->cascadeOnDelete();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->text('body')->nullable();
            $table->string('attachment_url', 500)->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        // 11. reviews
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->nullable()->constrained('bookings')->nullOnDelete();
            $table->foreignId('client_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('artisan_profile_id')->constrained('artisan_profiles')->cascadeOnDelete();
            $table->unsignedTinyInteger('rating'); // 1 to 5
            $table->string('service_title', 150)->nullable();
            $table->text('comment')->nullable();
            $table->text('artisan_reply')->nullable();
            $table->timestamps();
        });

        // 12. disputes
        Schema::create('disputes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('opened_by_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('reason', 150);
            $table->text('description');
            $table->json('evidence_urls')->nullable();
            $table->string('status', 30)->default('OPEN'); // OPEN, UNDER_REVIEW, RESOLVED_REFUND, RESOLVED_RELEASE, RESOLVED_SPLIT
            $table->text('admin_resolution_notes')->nullable();
            $table->foreignId('resolved_by_admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // 13. cms_contents
        Schema::create('cms_contents', function (Blueprint $table) {
            $table->id();
            $table->string('type', 30); // FAQ, BANNER, SETTING
            $table->string('key', 100)->nullable()->unique();
            $table->string('title', 255);
            $table->text('body')->nullable();
            $table->string('image_url', 500)->nullable();
            $table->string('link_url', 500)->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_contents');
        Schema::dropIfExists('disputes');
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('messages');
        Schema::dropIfExists('conversations');
    }
};
