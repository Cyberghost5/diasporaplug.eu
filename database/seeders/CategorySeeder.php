<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Cooks & Catering',
                'slug' => 'cooks',
                'tagline' => 'Native African & Caribbean Chefs, Jollof, Suya & Events',
                'icon' => 'Utensils',
                'description' => 'Authentic Nigerian, Ghanaian, Senegalese, and Jamaican culinary masters delivering smokey Jollof, Suya, Pepper Soup, and private dinner event catering directly to your European home.',
                'sort_order' => 1,
                'starting_price' => 35,
                'is_active' => true,
            ],
            [
                'name' => 'Master Barbers',
                'slug' => 'barbers',
                'tagline' => 'Precision Afro fades, beard contouring & hot towel trims',
                'icon' => 'Scissors',
                'description' => 'Top-tier barbers skilled in Afro-textured hair, taper fades, beard lineups, wave sculpting, and VIP home visit grooming across European capitals.',
                'sort_order' => 2,
                'starting_price' => 25,
                'is_active' => true,
            ],
            [
                'name' => 'Braiders & Locticians',
                'slug' => 'braiders',
                'tagline' => 'Knotless braids, faux locs, stitch cornrows & wig installs',
                'icon' => 'Sparkles',
                'description' => 'Specialists in painless knotless box braids, Bohemian curls, sisterlocks/microlocs, feed-in cornrows, and frontal lace wig melting.',
                'sort_order' => 3,
                'starting_price' => 45,
                'is_active' => true,
            ],
            [
                'name' => 'Bespoke African Tailors',
                'slug' => 'tailors',
                'tagline' => 'Aso-Ebi, Kente, Senegalese Kaftans & contemporary cuts',
                'icon' => 'Shirt',
                'description' => 'Bespoke pattern makers and couture designers crafting custom Agbadas, wedding Aso-Ebi gowns, Dashikis, and modern European tailored fittings with genuine African fabrics.',
                'sort_order' => 4,
                'starting_price' => 40,
                'is_active' => true,
            ],
            [
                'name' => 'Makeup & Melanin Beauty',
                'slug' => 'makeup-beauty',
                'tagline' => 'Bridal glam, traditional weddings & melanin shade experts',
                'icon' => 'Heart',
                'description' => 'Certified makeup artists specializing in melanin undertones, traditional wedding glam, head-wrap styling (Gele), and editorial beauty.',
                'sort_order' => 5,
                'starting_price' => 50,
                'is_active' => true,
            ],
            [
                'name' => 'DJs, MCs & Event Media',
                'slug' => 'event-media',
                'tagline' => 'Afrobeats & Amapiano DJs, hype MCs & documentary shooters',
                'icon' => 'Music',
                'description' => 'High-energy Afrobeats, Amapiano and Dancehall DJs, bilingual diaspora MCs, and professional wedding videographers capturing life’s milestone moments.',
                'sort_order' => 6,
                'starting_price' => 150,
                'is_active' => true,
            ],
            [
                'name' => 'Express Logistics & Cargo',
                'slug' => 'logistics',
                'tagline' => 'Inter-city European van relocation, luggage & airport freight',
                'icon' => 'Truck',
                'description' => 'Fully insured inter-city van transit between Paris, Brussels, Amsterdam, London, and Frankfurt. Ideal for relocation, student moves, and African food cargo.',
                'sort_order' => 7,
                'starting_price' => 60,
                'is_active' => true,
            ],
            [
                'name' => 'Carpenters & Handymen',
                'slug' => 'carpenters',
                'tagline' => 'Custom woodwork, upholstery, flatpack assembly & repairs',
                'icon' => 'Hammer',
                'description' => 'Master carpenters for bespoke hardwood dining furniture, wardrobe fittings, flatpack assembly, and trusted diaspora home repairs.',
                'sort_order' => 8,
                'starting_price' => 35,
                'is_active' => true,
            ],
            [
                'name' => 'Private Chauffeurs & Drivers',
                'slug' => 'drivers',
                'tagline' => 'VIP executive transit, Paris/London/Berlin airport pick-ups',
                'icon' => 'Car',
                'description' => 'Discreet, professional diaspora drivers for airport executive transfers, wedding parties, and inter-city chauffeur transit.',
                'sort_order' => 9,
                'starting_price' => 30,
                'is_active' => true,
            ],
            [
                'name' => 'Deep Cleaning & Turnover',
                'slug' => 'cleaners',
                'tagline' => 'Post-party, tenancy move-out & regular diaspora homes',
                'icon' => 'Home',
                'description' => 'Thorough, respectful cleaning professionals for post-event cleanups, tenancy handovers, and regular domestic maintenance.',
                'sort_order' => 10,
                'starting_price' => 20,
                'is_active' => true,
            ],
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

        foreach ($categories as $cat) {
            Category::updateOrCreate(['slug' => $cat['slug']], $cat);
        }
    }
}
