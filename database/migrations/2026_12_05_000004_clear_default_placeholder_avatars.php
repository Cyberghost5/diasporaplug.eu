<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')
            ->where('avatar_url', 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=200&q=80')
            ->update(['avatar_url' => null]);
    }

    public function down(): void
    {
        // Irreversible cleanup of deprecated placeholder avatar URLs.
    }
};
