<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->decimal('subtotal_amount', 10, 2)->change();
            $table->decimal('platform_fee_amount', 10, 2)->default(0)->change();
            $table->decimal('total_amount', 10, 2)->change();
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->decimal('amount', 10, 2)->change();
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->integer('subtotal_amount')->change();
            $table->integer('platform_fee_amount')->default(0)->change();
            $table->integer('total_amount')->change();
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->integer('amount')->change();
        });
    }
};
