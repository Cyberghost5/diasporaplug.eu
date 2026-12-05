<?php

namespace Database\Seeders;

use App\Models\ArtisanProfile;
use App\Models\Category;
use App\Models\PortfolioItem;
use App\Models\Review;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ArtisanSeeder extends Seeder
{
    public function run(): void
    {
        $categories = Category::all()->keyBy('slug');

        $demoArtisans = [
            [
                'user' => [
                    'name' => 'Kofi Mensah',
                    'email' => 'kofi@diasporaplug.eu',
                    'role' => 'ARTISAN',
                    'preferred_currency' => 'EUR',
                    'avatar_url' => 'https://images.unsplash.com/photo-1583394293214-28ded15ee548?auto=format&fit=crop&w=400&q=80',
                ],
                'profile' => [
                    'business_name' => 'Chef Kofi Authentic Afro-Fusion',
                    'slug' => 'kofi-mensah-chef',
                    'category_slug' => 'cooks',
                    'city' => 'Paris',
                    'country' => 'France',
                    'country_code' => 'FR',
                    'address_line' => '18th Arrondissement, Paris',
                    'latitude' => 48.8924,
                    'longitude' => 2.3444,
                    'hourly_rate' => 45,
                    'member_discount_rate' => 38,
                    'currency' => 'EUR',
                    'response_time' => '< 15 mins',
                    'years_active' => 7,
                    'languages' => ['English', 'French', 'Twi'],
                    'cover_image' => 'https://images.unsplash.com/photo-1555396273-367ea4eb4db5?auto=format&fit=crop&w=1200&q=80',
                    'bio' => "Award-winning Ghanaian-trained culinary specialist based in Paris (18th Arrondissement). Bringing authentic Smokey Party Jollof, Waakye, Egusi, Fried Plantains and curated dinner events directly to diaspora households and celebrations across Île-de-France.",
                    'kyc_status' => 'APPROVED',
                    'average_rating' => 4.98,
                    'total_reviews' => 142,
                    'is_featured' => true,
                ],
                'services' => [
                    ['title' => 'Private In-Home Chef (3-Course Meal)', 'duration' => '3 hours', 'price_amount' => 140, 'pricing_type' => 'FIXED'],
                    ['title' => 'Smokey Party Jollof & Suya Tray (15-20 guests)', 'duration' => 'Delivered hot', 'price_amount' => 180, 'pricing_type' => 'FIXED'],
                    ['title' => 'Weekly Meal Prep Package (5 Healthy Native Dishes)', 'duration' => 'Weekly', 'price_amount' => 120, 'pricing_type' => 'FIXED'],
                ],
                'portfolio' => [
                    'https://images.unsplash.com/photo-1504674900247-0877df9cc836?auto=format&fit=crop&w=600&q=80',
                    'https://images.unsplash.com/photo-1544025162-d76694265947?auto=format&fit=crop&w=600&q=80',
                    'https://images.unsplash.com/photo-1565299624946-b28f40a0ae38?auto=format&fit=crop&w=600&q=80',
                ],
            ],
            [
                'user' => [
                    'name' => 'Chioma Okafor',
                    'email' => 'chioma@diasporaplug.eu',
                    'role' => 'ARTISAN',
                    'preferred_currency' => 'EUR',
                    'avatar_url' => 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=400&q=80',
                ],
                'profile' => [
                    'business_name' => 'Chioma Atelier & Couture',
                    'slug' => 'chioma-okafor-bespoke',
                    'category_slug' => 'tailors',
                    'city' => 'Berlin',
                    'country' => 'Germany',
                    'country_code' => 'DE',
                    'address_line' => 'Kreuzberg, Berlin',
                    'latitude' => 52.4986,
                    'longitude' => 13.3918,
                    'hourly_rate' => 35,
                    'member_discount_rate' => 30,
                    'currency' => 'EUR',
                    'response_time' => '< 30 mins',
                    'years_active' => 6,
                    'languages' => ['English', 'German', 'Igbo'],
                    'cover_image' => 'https://images.unsplash.com/photo-1558769132-cb1aea458c5e?auto=format&fit=crop&w=1200&q=80',
                    'bio' => "Master pattern maker and bespoke tailor in Kreuzberg, Berlin. Specializing in high-end Nigerian Aso-Ebi, bespoke Agbada with computer embroidery, Ghana Kente gowns, and contemporary European adjustments for African fabrics.",
                    'kyc_status' => 'APPROVED',
                    'average_rating' => 4.96,
                    'total_reviews' => 89,
                    'is_featured' => true,
                ],
                'services' => [
                    ['title' => 'Custom 3-Piece Agbada with Monogram', 'duration' => '7-10 Days', 'price_amount' => 220, 'pricing_type' => 'FIXED'],
                    ['title' => 'Aso-Ebi Wedding Dress Sculpting & Fitting', 'duration' => '5-7 Days', 'price_amount' => 160, 'pricing_type' => 'FIXED'],
                    ['title' => 'Express Same-Day Native Alterations', 'duration' => '2 hours', 'price_amount' => 45, 'pricing_type' => 'FIXED'],
                ],
                'portfolio' => [
                    'https://images.unsplash.com/photo-1558769132-cb1aea458c5e?auto=format&fit=crop&w=600&q=80',
                    'https://images.unsplash.com/photo-1512436991641-6745cdb1723f?auto=format&fit=crop&w=600&q=80',
                ],
            ],
            [
                'user' => [
                    'name' => 'Tariq Al-Mansoor',
                    'email' => 'tariq@diasporaplug.eu',
                    'role' => 'ARTISAN',
                    'preferred_currency' => 'EUR',
                    'avatar_url' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&w=400&q=80',
                ],
                'profile' => [
                    'business_name' => 'Crown & Blade Afro Barbershop',
                    'slug' => 'tariq-king-barber',
                    'category_slug' => 'barbers',
                    'city' => 'Amsterdam',
                    'country' => 'Netherlands',
                    'country_code' => 'NL',
                    'address_line' => 'Zuidoost, Amsterdam',
                    'latitude' => 52.3112,
                    'longitude' => 4.9703,
                    'hourly_rate' => 30,
                    'member_discount_rate' => 25,
                    'currency' => 'EUR',
                    'response_time' => '< 10 mins',
                    'years_active' => 9,
                    'languages' => ['English', 'Dutch', 'Arabic'],
                    'cover_image' => 'https://images.unsplash.com/photo-1503951914875-452162b0f3f1?auto=format&fit=crop&w=1200&q=80',
                    'bio' => "Amsterdam-Zuidoost’s premier Afro hair artist. Known for pinpoint taper fades, crisp beard detailing with straight razor, wave maintenance, and hot eucalyptus towel therapy. House call appointments available.",
                    'kyc_status' => 'APPROVED',
                    'average_rating' => 4.99,
                    'total_reviews' => 210,
                    'is_featured' => true,
                ],
                'services' => [
                    ['title' => 'Signature Skin Fade & Hot Towel Beard Sculpt', 'duration' => '45 mins', 'price_amount' => 35, 'pricing_type' => 'FIXED'],
                    ['title' => 'VIP Home Call Grooming Experience', 'duration' => '60 mins', 'price_amount' => 70, 'pricing_type' => 'FIXED'],
                ],
                'portfolio' => [
                    'https://images.unsplash.com/photo-1503951914875-452162b0f3f1?auto=format&fit=crop&w=600&q=80',
                ],
            ],
            [
                'user' => [
                    'name' => 'Amina Toure',
                    'email' => 'amina@diasporaplug.eu',
                    'role' => 'ARTISAN',
                    'preferred_currency' => 'EUR',
                    'avatar_url' => 'https://images.unsplash.com/photo-1531746020798-e6953c6e8e04?auto=format&fit=crop&w=400&q=80',
                ],
                'profile' => [
                    'business_name' => 'Amina Natural Crown & Braids',
                    'slug' => 'amina-knotless-studio',
                    'category_slug' => 'braiders',
                    'city' => 'Brussels',
                    'country' => 'Belgium',
                    'country_code' => 'BE',
                    'address_line' => 'Matongé, Brussels',
                    'latitude' => 50.8384,
                    'longitude' => 4.3644,
                    'hourly_rate' => 40,
                    'member_discount_rate' => 34,
                    'currency' => 'EUR',
                    'response_time' => '< 20 mins',
                    'years_active' => 8,
                    'languages' => ['English', 'French', 'Lingala'],
                    'cover_image' => 'https://images.unsplash.com/photo-1522337360788-8b13dee7a37e?auto=format&fit=crop&w=1200&q=80',
                    'bio' => "Matongé Brussels’ most trusted braider and loctician. Painless knotless box braids, bohemian curly goddess locs, microlocs maintenance, and custom lace wig melt installations.",
                    'kyc_status' => 'APPROVED',
                    'average_rating' => 4.95,
                    'total_reviews' => 178,
                    'is_featured' => true,
                ],
                'services' => [
                    ['title' => 'Mid-Back Painless Knotless Braids (Hair Included)', 'duration' => '4.5 hours', 'price_amount' => 130, 'pricing_type' => 'FIXED'],
                    ['title' => 'Goddess / Boho Distressed Faux Locs', 'duration' => '5 hours', 'price_amount' => 160, 'pricing_type' => 'FIXED'],
                ],
                'portfolio' => [
                    'https://images.unsplash.com/photo-1522337360788-8b13dee7a37e?auto=format&fit=crop&w=600&q=80',
                ],
            ],
            [
                'user' => [
                    'name' => 'Emeka Eze',
                    'email' => 'emeka@diasporaplug.eu',
                    'role' => 'ARTISAN',
                    'preferred_currency' => 'EUR',
                    'avatar_url' => 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?auto=format&fit=crop&w=400&q=80',
                ],
                'profile' => [
                    'business_name' => 'Diaspora Express Van & Cargo',
                    'slug' => 'emeka-euro-van-logistics',
                    'category_slug' => 'logistics',
                    'city' => 'Paris',
                    'country' => 'France',
                    'country_code' => 'FR',
                    'address_line' => 'Saint-Denis, Paris',
                    'latitude' => 48.9362,
                    'longitude' => 2.3574,
                    'hourly_rate' => 50,
                    'member_discount_rate' => 42,
                    'currency' => 'EUR',
                    'response_time' => '< 15 mins',
                    'years_active' => 5,
                    'languages' => ['English', 'French', 'Igbo'],
                    'cover_image' => 'https://images.unsplash.com/photo-1586528116311-ad8dd3c8310d?auto=format&fit=crop&w=1200&q=80',
                    'bio' => "Fully insured inter-city express van service connecting Paris, Brussels, Amsterdam, and Frankfurt. Ideal for relocation, student moves, student barrel delivery, and furniture transportation with 2 helpers.",
                    'kyc_status' => 'APPROVED',
                    'average_rating' => 4.97,
                    'total_reviews' => 96,
                    'is_featured' => false,
                ],
                'services' => [
                    ['title' => 'Paris to Brussels Express Van Run (Dedicated)', 'duration' => 'Same-Day', 'price_amount' => 240, 'pricing_type' => 'FIXED'],
                ],
                'portfolio' => [
                    'https://images.unsplash.com/photo-1586528116311-ad8dd3c8310d?auto=format&fit=crop&w=600&q=80',
                ],
            ],
            [
                'user' => [
                    'name' => 'Adebayo Ogunleye',
                    'email' => 'adebayo@diasporaplug.eu',
                    'role' => 'ARTISAN',
                    'preferred_currency' => 'EUR',
                    'avatar_url' => 'https://images.unsplash.com/photo-1472099645785-5658abf4ff4e?auto=format&fit=crop&w=400&q=80',
                ],
                'profile' => [
                    'business_name' => 'Ade Custom Wood & Living',
                    'slug' => 'ade-bespoke-woodcraft',
                    'category_slug' => 'carpenters',
                    'city' => 'London',
                    'country' => 'United Kingdom',
                    'country_code' => 'GB',
                    'address_line' => 'Peckham, London',
                    'latitude' => 51.4742,
                    'longitude' => -0.0690,
                    'hourly_rate' => 38,
                    'member_discount_rate' => 32,
                    'currency' => 'EUR',
                    'response_time' => '< 45 mins',
                    'years_active' => 11,
                    'languages' => ['English', 'Yoruba'],
                    'cover_image' => 'https://images.unsplash.com/photo-1540555700478-4be289fbecef?auto=format&fit=crop&w=1200&q=80',
                    'bio' => "South London carpenter specializing in solid hardwood dining tables, media units, wardrobe fit-outs, and flatpack furniture perfection. Dedicated to punctuality and neat craftsmanship.",
                    'kyc_status' => 'APPROVED',
                    'average_rating' => 4.94,
                    'total_reviews' => 64,
                    'is_featured' => false,
                ],
                'services' => [
                    ['title' => 'Fitted Alcove Wardrobe / Bookcase Installation', 'duration' => '1 Day', 'price_amount' => 350, 'pricing_type' => 'FIXED'],
                ],
                'portfolio' => [
                    'https://images.unsplash.com/photo-1540555700478-4be289fbecef?auto=format&fit=crop&w=600&q=80',
                ],
            ],
        ];

        // Seed a demo client for leaving reviews
        $client = User::updateOrCreate(
            ['email' => 'client@diasporaplug.eu'],
            [
                'name' => 'Folake Adeyemi',
                'password' => Hash::make('password123'),
                'role' => 'CLIENT',
                'preferred_currency' => 'EUR',
                'avatar_url' => 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=150&q=80',
            ]
        );

        foreach ($demoArtisans as $item) {
            $user = User::updateOrCreate(
                ['email' => $item['user']['email']],
                array_merge($item['user'], ['password' => Hash::make('password123')])
            );

            $profileData = $item['profile'];
            $catSlug = $profileData['category_slug'];
            unset($profileData['category_slug']);
            $profileData['is_active'] = $profileData['is_active'] ?? true;

            $profile = ArtisanProfile::updateOrCreate(
                ['user_id' => $user->id],
                $profileData
            );

            // Seed services
            $category = $categories[$catSlug] ?? $categories->first();
            foreach ($item['services'] as $svc) {
                Service::updateOrCreate(
                    [
                        'artisan_profile_id' => $profile->id,
                        'title' => $svc['title'],
                    ],
                    array_merge($svc, [
                        'category_id' => $category->id,
                        'currency' => $profile->currency,
                    ])
                );
            }

            // Seed portfolio
            foreach ($item['portfolio'] as $idx => $url) {
                PortfolioItem::updateOrCreate(
                    [
                        'artisan_profile_id' => $profile->id,
                        'media_url' => $url,
                    ],
                    [
                        'caption' => 'Portfolio piece by ' . $profile->business_name,
                        'sort_order' => $idx,
                    ]
                );
            }

            // Seed review
            Review::updateOrCreate(
                [
                    'artisan_profile_id' => $profile->id,
                    'client_id' => $client->id,
                ],
                [
                    'rating' => 5,
                    'service_title' => $item['services'][0]['title'] ?? 'Custom Service',
                    'comment' => 'Outstanding quality and true authentic cultural connection. DiasporaPlug EU payment protection made checkout seamless and safe.',
                    'artisan_reply' => 'Thank you for your warm words! It was a delight.',
                ]
            );
        }
    }
}
