<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Super Admin Account
        User::updateOrCreate(
            ['email' => 'admin@diasporaplug.eu'],
            [
                'name' => 'Adebisi Covenant',
                'password' => Hash::make('AdminPass2026!'),
                'role' => 'ADMIN',
                'preferred_currency' => 'EUR',
            ]
        );

        // 2. Categories
        $this->call(CategorySeeder::class);

        // 3. Artisans, Services, Portfolios & Reviews
        $this->call(ArtisanSeeder::class);
    }
}
