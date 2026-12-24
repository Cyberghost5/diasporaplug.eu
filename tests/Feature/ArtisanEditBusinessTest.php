<?php

namespace Tests\Feature;

use App\Models\ArtisanProfile;
use App\Models\Category;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ArtisanEditBusinessTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_artisan_users_cannot_access_edit_business_page(): void
    {
        $client = User::factory()->create([
            'role' => 'CLIENT',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($client)
            ->get(route('artisan.business.edit'))
            ->assertRedirect(route('dashboard'));
    }

    public function test_artisan_can_view_edit_business_page_regardless_of_kyc_status(): void
    {
        $artisanUser = User::factory()->create([
            'role' => 'ARTISAN',
            'email_verified_at' => now(),
        ]);

        $profile = ArtisanProfile::create([
            'user_id' => $artisanUser->id,
            'business_name' => 'Kofi Heritage Cuts',
            'slug' => 'kofi-heritage-cuts',
            'business_type' => 'MOBILE_ARTISAN',
            'bio' => 'Traditional fades and modern styling.',
            'city' => 'Paris',
            'country' => 'France',
            'country_code' => 'FR',
            'service_radius_km' => 25,
            'hourly_rate' => 40,
            'member_discount_rate' => 34,
            'currency' => 'EUR',
            'response_time' => '< 15 mins',
            'years_active' => 6,
            'languages' => ['English', 'French'],
            'kyc_status' => 'PENDING',
        ]);

        $this->actingAs($artisanUser)
            ->get(route('artisan.business.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Artisan/EditBusiness')
                ->where('profile.id', $profile->id)
                ->where('profile.business_name', 'Kofi Heritage Cuts')
                ->where('profile.city', 'Paris')
                ->where('profile.country', 'France')
                ->where('profile.country_code', 'FR')
            );
    }

    public function test_artisan_can_update_business_details_logo_cover_location_and_country(): void
    {
        Storage::fake('public');

        $artisanUser = User::factory()->create([
            'role' => 'ARTISAN',
            'email_verified_at' => now(),
        ]);

        $profile = ArtisanProfile::create([
            'user_id' => $artisanUser->id,
            'business_name' => 'Initial Studio',
            'slug' => 'initial-studio',
            'business_type' => 'MOBILE_ARTISAN',
            'bio' => 'Initial short bio.',
            'city' => 'Berlin',
            'country' => 'Germany',
            'country_code' => 'DE',
            'service_radius_km' => 15,
            'hourly_rate' => 50,
            'member_discount_rate' => 42,
            'currency' => 'EUR',
            'kyc_status' => 'APPROVED',
        ]);

        $logo = UploadedFile::fake()->image('logo.png', 300, 300);
        $cover = UploadedFile::fake()->image('cover.jpg', 1200, 600);

        $this->actingAs($artisanUser)
            ->post(route('artisan.business.update'), [
                'business_name' => 'Mama Zola Afro Market & Kitchen',
                'business_type' => 'HYBRID',
                'bio' => 'Fresh diaspora groceries, spice blends, and catering across Amsterdam.',
                'country' => 'Netherlands',
                'country_code' => 'NL',
                'city' => 'Amsterdam',
                'address_line' => 'Bijlmerplein 412, 1102 DK',
                'offers_pickup' => true,
                'offers_delivery' => true,
                'service_radius_km' => 40,
                'hourly_rate' => 80,
                'years_active' => 9,
                'response_time' => '< 20 mins',
                'languages' => 'English, Dutch, Twi',
                'avatar' => $logo,
                'cover_image' => $cover,
            ])
            ->assertRedirect(route('artisan.business.edit'))
            ->assertSessionHas('status', 'Business page details updated!');

        $profile->refresh();
        $artisanUser->refresh();

        $this->assertSame('Mama Zola Afro Market & Kitchen', $profile->business_name);
        $this->assertSame('HYBRID', $profile->business_type);
        $this->assertSame('Fresh diaspora groceries, spice blends, and catering across Amsterdam.', $profile->bio);
        $this->assertSame('Netherlands', $profile->country);
        $this->assertSame('NL', $profile->country_code);
        $this->assertSame('Amsterdam', $profile->city);
        $this->assertSame('Bijlmerplein 412, 1102 DK', $profile->address_line);
        $this->assertTrue((bool) $profile->offers_pickup);
        $this->assertTrue((bool) $profile->offers_delivery);
        $this->assertSame(40, (int) $profile->service_radius_km);
        $this->assertSame(80, (int) $profile->hourly_rate);
        $this->assertSame(80, (int) $profile->member_discount_rate);
        $this->assertSame(9, (int) $profile->years_active);
        $this->assertSame('< 20 mins', $profile->response_time);
        $this->assertSame(['English', 'Dutch', 'Twi'], $profile->languages);

        $this->assertNotNull($artisanUser->avatar_url);
        $this->assertStringStartsWith('/storage/avatars/', $artisanUser->avatar_url);
        Storage::disk('public')->assertExists(str_replace('/storage/', '', $artisanUser->avatar_url));

        $this->assertNotNull($profile->cover_image);
        $this->assertStringStartsWith('/storage/storefronts/', $profile->cover_image);
        Storage::disk('public')->assertExists(str_replace('/storage/', '', $profile->cover_image));

        $oldAvatar = str_replace('/storage/', '', $artisanUser->avatar_url);
        $oldCover = str_replace('/storage/', '', $profile->cover_image);

        // Removing logo and cover image deletes stored files and clears columns
        $this->actingAs($artisanUser)
            ->post(route('artisan.business.update'), [
                'business_name' => 'Mama Zola Afro Market & Kitchen',
                'business_type' => 'HYBRID',
                'bio' => 'Fresh diaspora groceries, spice blends, and catering across Amsterdam.',
                'country' => 'Netherlands',
                'country_code' => 'NL',
                'city' => 'Amsterdam',
                'address_line' => 'Bijlmerplein 412, 1102 DK',
                'offers_pickup' => true,
                'offers_delivery' => false,
                'service_radius_km' => 40,
                'hourly_rate' => 80,
                'remove_avatar' => true,
                'remove_cover' => true,
            ])
            ->assertRedirect(route('artisan.business.edit'));

        $profile->refresh();
        $artisanUser->refresh();

        $this->assertNull($artisanUser->avatar_url);
        $this->assertNull($profile->cover_image);
        Storage::disk('public')->assertMissing($oldAvatar);
        Storage::disk('public')->assertMissing($oldCover);
    }

    public function test_physical_store_or_hybrid_requires_address_line(): void
    {
        $artisanUser = User::factory()->create([
            'role' => 'ARTISAN',
            'email_verified_at' => now(),
        ]);

        ArtisanProfile::create([
            'user_id' => $artisanUser->id,
            'business_name' => 'Accra Spice Corner',
            'slug' => 'accra-spice-corner',
            'business_type' => 'MOBILE_ARTISAN',
            'bio' => 'Authentic West African spices.',
            'city' => 'Brussels',
            'country' => 'Belgium',
            'country_code' => 'BE',
            'hourly_rate' => 35,
            'member_discount_rate' => 30,
            'currency' => 'EUR',
            'kyc_status' => 'APPROVED',
        ]);

        $this->actingAs($artisanUser)
            ->post(route('artisan.business.update'), [
                'business_name' => 'Accra Spice Corner',
                'business_type' => 'PHYSICAL_STORE',
                'bio' => 'Authentic West African spices.',
                'country' => 'Belgium',
                'country_code' => 'BE',
                'city' => 'Brussels',
                'address_line' => '',
                'hourly_rate' => 35,
            ])
            ->assertSessionHasErrors('address_line');
    }

    public function test_category_seeder_seeds_all_30_workforce_categories_idempotently(): void
    {
        $this->seed(CategorySeeder::class);
        $this->seed(CategorySeeder::class);

        $this->assertSame(30, Category::count());
        $this->assertDatabaseHas('categories', ['slug' => 'cooks']);
        $this->assertDatabaseHas('categories', ['slug' => 'plumbers-hvac']);
        $this->assertDatabaseHas('categories', ['slug' => 'it-software']);
        $this->assertDatabaseHas('categories', ['slug' => 'legal-immigration']);
        $this->assertDatabaseHas('categories', ['slug' => 'security-stewards']);
    }

    public function test_artisan_can_view_and_update_business_category_with_and_without_services(): void
    {
        $this->seed(CategorySeeder::class);

        $firstCategory = Category::where('slug', 'plumbers-hvac')->firstOrFail();
        $secondCategory = Category::where('slug', 'electricians')->firstOrFail();

        $artisanUser = User::factory()->create([
            'role' => 'ARTISAN',
            'email_verified_at' => now(),
        ]);

        $profile = ArtisanProfile::create([
            'user_id' => $artisanUser->id,
            'business_name' => 'Tunde Home Trades',
            'slug' => 'tunde-home-trades',
            'business_type' => 'MOBILE_ARTISAN',
            'bio' => 'Reliable plumbing and electrical work.',
            'city' => 'Paris',
            'country' => 'France',
            'country_code' => 'FR',
            'service_radius_km' => 25,
            'hourly_rate' => 55,
            'member_discount_rate' => 45,
            'currency' => 'EUR',
            'kyc_status' => 'APPROVED',
        ]);

        // 0 services initially: falls back to first category ordered by sort_order, and returns full category list
        $this->actingAs($artisanUser)
            ->get(route('artisan.business.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Artisan/EditBusiness')
                ->has('categories', 30)
                ->where('profile.category_id', Category::orderBy('sort_order')->value('id'))
            );

        // Updating category with 0 services creates a service linked to the chosen category
        $this->actingAs($artisanUser)
            ->post(route('artisan.business.update'), [
                'business_name' => 'Tunde Home Trades',
                'business_type' => 'MOBILE_ARTISAN',
                'category_id' => $firstCategory->id,
                'bio' => 'Reliable plumbing and electrical work.',
                'country' => 'France',
                'country_code' => 'FR',
                'city' => 'Paris',
                'service_radius_km' => 25,
                'hourly_rate' => 55,
            ])
            ->assertRedirect(route('artisan.business.edit'));

        $this->assertDatabaseHas('services', [
            'artisan_profile_id' => $profile->id,
            'category_id' => $firstCategory->id,
        ]);

        // Updating category when services already exist updates primary category services to the new category
        $this->actingAs($artisanUser)
            ->post(route('artisan.business.update'), [
                'business_name' => 'Tunde Home Trades',
                'business_type' => 'MOBILE_ARTISAN',
                'category_id' => $secondCategory->id,
                'bio' => 'Reliable plumbing and electrical work.',
                'country' => 'France',
                'country_code' => 'FR',
                'city' => 'Paris',
                'service_radius_km' => 25,
                'hourly_rate' => 55,
            ])
            ->assertRedirect(route('artisan.business.edit'));

        $this->assertSame(
            $secondCategory->id,
            Service::where('artisan_profile_id', $profile->id)->oldest('id')->value('category_id')
        );

        $this->actingAs($artisanUser)
            ->get(route('artisan.business.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('profile.category_id', $secondCategory->id)
                ->has('portfolioItems')
            );
    }

    public function test_artisan_can_save_full_mon_sun_weekly_schedule_batch(): void
    {
        $artisanUser = User::factory()->create([
            'role' => 'ARTISAN',
            'email_verified_at' => now(),
        ]);

        $profile = ArtisanProfile::create([
            'user_id' => $artisanUser->id,
            'business_name' => 'Weekly Grid Kitchen',
            'slug' => 'weekly-grid-kitchen',
            'bio' => 'Fresh catering.',
            'city' => 'Paris',
            'country' => 'France',
            'hourly_rate' => 40,
            'member_discount_rate' => 40,
            'currency' => 'EUR',
            'kyc_status' => 'APPROVED',
        ]);

        $daysPayload = [
            ['day_of_week' => 1, 'is_open' => true, 'start_time' => '09:00', 'end_time' => '18:00'],
            ['day_of_week' => 2, 'is_open' => true, 'start_time' => '09:00', 'end_time' => '18:00'],
            ['day_of_week' => 0, 'is_open' => false, 'start_time' => '09:00', 'end_time' => '18:00'],
        ];

        $this->actingAs($artisanUser)
            ->post(route('artisan.schedule.save'), [
                'mode' => 'weekly_batch',
                'days' => $daysPayload,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('availability_schedules', [
            'artisan_profile_id' => $profile->id,
            'day_of_week' => 1,
            'is_blocked' => false,
        ]);

        $this->assertDatabaseHas('availability_schedules', [
            'artisan_profile_id' => $profile->id,
            'day_of_week' => 0,
            'is_blocked' => true,
        ]);
    }
}
