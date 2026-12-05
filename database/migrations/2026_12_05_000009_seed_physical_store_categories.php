<?php

use App\Models\Category;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        $storeCategories = [
            [
                'name' => 'Restaurants & Food Spots',
                'slug' => 'restaurants',
                'tagline' => 'Eat-in & takeaway Jollof rice, Suya, Pepper Soup & local diaspora kitchens',
                'icon' => 'Utensils',
                'description' => 'Brick-and-mortar African & Caribbean restaurants, takeaways, and food spots offering dine-in, fresh pickup trays, and local delivery.',
                'sort_order' => 11,
                'starting_price' => 15,
                'is_active' => true,
            ],
            [
                'name' => 'African Grocery & Markets',
                'slug' => 'grocery',
                'tagline' => 'Plantain, yam, suya spice, palm oil & specialty diaspora ingredients',
                'icon' => 'Store',
                'description' => 'Physical Afro-Caribbean supermarkets and specialty food stores supplying fresh produce, frozen staples, spices, and pantry essentials.',
                'sort_order' => 12,
                'starting_price' => 10,
                'is_active' => true,
            ],
            [
                'name' => 'Bakeries & Pastries',
                'slug' => 'bakeries',
                'tagline' => 'Meat pies, puff-puff, chin-chin, celebration cakes & small chops',
                'icon' => 'Sparkles',
                'description' => 'Freshly baked West African & Caribbean savory snacks, meat pies, puff-puff trays, and bespoke celebration cakes from local shops.',
                'sort_order' => 13,
                'starting_price' => 12,
                'is_active' => true,
            ],
        ];

        foreach ($storeCategories as $category) {
            Category::updateOrCreate(['slug' => $category['slug']], $category);
        }
    }

    public function down(): void
    {
        Category::whereIn('slug', ['restaurants', 'grocery', 'bakeries'])->delete();
    }
};
