<?php

namespace Tests\Feature;

use Database\Seeders\CategorySeeder;
use Database\Seeders\ArtisanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Inertia\Testing\AssertableInertia as Assert;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CategorySeeder::class);
        $this->seed(ArtisanSeeder::class);
    }

    public function test_homepage_can_be_rendered(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Welcome')
            ->has('categories')
            ->has('featuredArtisans')
            ->has('waitlistCount')
        );
    }

    public function test_explore_page_can_be_rendered(): void
    {
        $response = $this->get('/explore');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Explore')
            ->has('categories')
            ->has('artisans')
        );
    }

    public function test_explore_with_filters(): void
    {
        $response = $this->get('/explore?category=cooks&city=Paris');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Explore')
            ->where('currentFilter.category', 'cooks')
            ->where('currentFilter.city', 'Paris')
        );
    }

    public function test_artisan_profile_can_be_rendered(): void
    {
        \App\Models\PlatformSetting::set('client_booking_fee_percent', '12');

        $profile = \App\Models\ArtisanProfile::where('slug', 'kofi-mensah-chef')->firstOrFail();

        $response = $this->get('/artisans/kofi-mensah-chef');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('ArtisanProfile')
            ->has('artisan')
            ->where('artisan.user_id', $profile->user_id)
            ->has('reviews')
            ->where('clientBookingFeePercent', 12)
            ->where('isBookingFeeWaived', false)
        );
    }

    public function test_pricing_page_can_be_rendered(): void
    {
        $response = $this->get('/pricing');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Pricing')
        );
    }

    public function test_how_it_works_page_can_be_rendered(): void
    {
        $response = $this->get('/how-it-works');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('HowItWorks')
        );
    }

    public function test_legal_pages_can_be_rendered(): void
    {
        $this->get('/privacy')->assertStatus(200);
        $this->get('/terms')->assertStatus(200);
        $this->get('/cookies')->assertStatus(200);
    }

    public function test_become_an_artisan_application_page_can_be_rendered(): void
    {
        $response = $this->get('/become-an-artisan');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Artisan/Apply')
            ->has('categories')
        );
    }

    public function test_waitlist_submission_api(): void
    {
        $response = $this->postJson('/waitlist', [
            'email' => 'waitlist_api_test@example.com',
            'city' => 'Amsterdam',
            'role_interest' => 'CLIENT',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'coupon' => null,
        ]);

        $this->assertDatabaseHas('waitlist_entries', [
            'email' => 'waitlist_api_test@example.com',
            'city' => 'Amsterdam',
        ]);
    }

    public function test_unverified_kyc_artisans_never_show_in_explore_or_public_profile(): void
    {
        foreach (['NOT_SUBMITTED', 'PENDING', 'REJECTED'] as $status) {
            $user = \App\Models\User::factory()->create([
                'name' => "Unverified {$status}",
                'role' => 'ARTISAN',
            ]);
            $profile = \App\Models\ArtisanProfile::create([
                'user_id' => $user->id,
                'business_name' => "Hidden {$status} Studio",
                'slug' => 'hidden-' . strtolower($status) . '-' . uniqid(),
                'city' => 'Paris',
                'country' => 'France',
                'country_code' => 'FR',
                'currency' => 'EUR',
                'kyc_status' => $status,
                'is_active' => true,
                'is_featured' => true,
            ]);

            $this->get('/explore')
                ->assertStatus(200)
                ->assertInertia(fn (Assert $page) => $page
                    ->where('artisans', fn ($artisans) => collect($artisans)->where('id', $profile->id)->isEmpty())
                );

            $this->get('/')
                ->assertStatus(200)
                ->assertInertia(fn (Assert $page) => $page
                    ->where('featuredArtisans', fn ($artisans) => collect($artisans)->where('id', $profile->id)->isEmpty())
                );

            $this->get("/artisans/{$profile->slug}")->assertStatus(404);
        }
    }

    public function test_admin_disallowed_or_suspended_artisan_is_hidden_from_explore_and_public_profile(): void
    {
        $hiddenProfile = \App\Models\ArtisanProfile::where('slug', 'kofi-mensah-chef')->firstOrFail();
        $hiddenProfile->update(['is_active' => false]);

        $this->get('/explore')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->where('artisans', fn ($artisans) => collect($artisans)->where('id', $hiddenProfile->id)->isEmpty())
            );

        $this->get("/artisans/{$hiddenProfile->slug}")->assertStatus(404);

        // Re-enable directory visibility, but suspend user account -> still hidden
        $hiddenProfile->update(['is_active' => true]);
        $hiddenProfile->user->update(['is_suspended' => true]);

        $this->get('/explore')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->where('artisans', fn ($artisans) => collect($artisans)->where('id', $hiddenProfile->id)->isEmpty())
            );

        $this->get("/artisans/{$hiddenProfile->slug}")->assertStatus(404);
    }

    public function test_homepage_uses_real_live_counts_without_mock_inflation(): void
    {
        $realTotal = \App\Models\User::count() + \App\Models\WaitlistEntry::count();
        $emptyCat = \App\Models\Category::where('is_active', true)
            ->whereDoesntHave('services')
            ->first();

        $this->get('/')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Welcome')
                ->where('waitlistCount', $realTotal)
                ->when($emptyCat !== null, fn ($p) => $p->where(
                    'categories',
                    fn ($cats) => (collect($cats)->firstWhere('id', $emptyCat->id)['artisan_count'] ?? null) === 0
                ))
            );

        $waitlistRes = $this->postJson('/waitlist', [
            'email' => 'real_counter_test@example.com',
            'city' => 'Berlin',
            'role_interest' => 'CLIENT',
        ]);

        $waitlistRes->assertStatus(200)
            ->assertJson([
                'success' => true,
                'queue_position' => \App\Models\WaitlistEntry::count(),
            ]);
    }

    public function test_artisan_does_not_see_own_profile_on_explore_and_cannot_book_self_but_can_book_other_artisans(): void
    {
        \App\Models\PlatformSetting::set('stripe_secret_key', 'sk_test_self_booking_guard_123');
        \Illuminate\Support\Facades\Http::fake([
            'https://api.stripe.com/v1/checkout/sessions*' => \Illuminate\Support\Facades\Http::response([
                'id' => 'cs_other_artisan_001',
                'url' => 'https://checkout.stripe.com/pay/cs_other_artisan_001',
            ], 200),
        ]);

        $ownProfile = \App\Models\ArtisanProfile::where('slug', 'kofi-mensah-chef')->firstOrFail();
        $ownUser = $ownProfile->user;
        $ownUser->forceFill(['email_verified_at' => now()])->save();
        $ownService = $ownProfile->services()->firstOrFail();

        $otherProfile = \App\Models\ArtisanProfile::where('id', '!=', $ownProfile->id)
            ->publiclyVisible()
            ->whereHas('services')
            ->firstOrFail();
        $otherService = $otherProfile->services()->firstOrFail();

        // 1. Artisan browsing Explore does NOT see own profile, DOES see other artisans
        $this->actingAs($ownUser)
            ->get('/explore')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('artisans', fn ($artisans) =>
                    collect($artisans)->where('id', $ownProfile->id)->isEmpty()
                    && collect($artisans)->where('id', $otherProfile->id)->isNotEmpty()
                )
            );

        // 2. Trying to visit checkout or POST booking for own service is blocked
        $this->actingAs($ownUser)
            ->get(route('bookings.checkout', $ownService->id))
            ->assertRedirect(route('artisan.dashboard'))
            ->assertSessionHasErrors('error');

        $this->actingAs($ownUser)
            ->post('/bookings', [
                'service_id' => $ownService->id,
                'scheduled_start_at' => now()->addDays(2)->setTime(12, 0)->toDateTimeString(),
                'service_address' => '10 Rue de Rivoli, Paris',
            ])
            ->assertSessionHasErrors('service_id');

        $this->assertDatabaseMissing('bookings', [
            'client_id' => $ownUser->id,
            'artisan_profile_id' => $ownProfile->id,
        ]);

        // 3. Booking ANOTHER artisan works cleanly
        $this->actingAs($ownUser)
            ->get(route('bookings.checkout', $otherService->id))
            ->assertOk();

        $this->actingAs($ownUser)
            ->post('/bookings', [
                'service_id' => $otherService->id,
                'scheduled_start_at' => now()->addDays(2)->setTime(12, 0)->toDateTimeString(),
                'service_address' => '10 Rue de Rivoli, Paris',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertDatabaseHas('bookings', [
            'client_id' => $ownUser->id,
            'artisan_profile_id' => $otherProfile->id,
        ]);
    }

    public function test_storefront_never_slashes_artisan_rate_or_waives_admin_booking_fee(): void
    {
        \App\Models\PlatformSetting::set('client_booking_fee_percent', '7.5');

        $subscriber = \App\Models\User::factory()->create([
            'role' => 'CLIENT',
            'email_verified_at' => now(),
        ]);
        \App\Models\Subscription::create([
            'user_id' => $subscriber->id,
            'tier' => \App\Models\Subscription::TIER_PRO_BUSINESS,
            'stripe_subscription_id' => 'sub_public_01',
            'plan_interval' => 'MONTHLY',
            'status' => 'ACTIVE',
        ]);

        $profile = \App\Models\ArtisanProfile::where('slug', 'kofi-mensah-chef')->firstOrFail();
        $profile->update([
            'hourly_rate' => 75,
            'member_discount_rate' => 52,
        ]);

        $this->actingAs($subscriber)
            ->get('/artisans/kofi-mensah-chef')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('ArtisanProfile')
                ->where('artisan.hourly_rate', 75)
                ->where('artisan.member_discount_rate', 75)
                ->where('clientBookingFeePercent', 7.5)
                ->where('isBookingFeeWaived', false)
            );
    }

    public function test_explore_filters_by_country_fulfillment_and_tier_params(): void
    {
        $italyUser = \App\Models\User::factory()->create(['role' => 'ARTISAN', 'email_verified_at' => now()]);
        $franceUser = \App\Models\User::factory()->create(['role' => 'ARTISAN', 'email_verified_at' => now()]);

        \App\Models\Subscription::create([
            'user_id' => $italyUser->id,
            'tier' => \App\Models\Subscription::TIER_STANDARD_VENDOR,
            'region' => 'EUR',
            'currency' => 'EUR',
            'gateway' => 'STRIPE',
            'stripe_subscription_id' => 'sub_std_explore_001',
            'plan_interval' => 'MONTHLY',
            'status' => 'ACTIVE',
            'current_period_start' => now()->subDay(),
            'current_period_end' => now()->addMonth(),
        ]);

        \App\Models\Subscription::create([
            'user_id' => $franceUser->id,
            'tier' => \App\Models\Subscription::TIER_PRO_BUSINESS,
            'region' => 'EUR',
            'currency' => 'EUR',
            'gateway' => 'STRIPE',
            'stripe_subscription_id' => 'sub_pro_explore_001',
            'plan_interval' => 'MONTHLY',
            'status' => 'ACTIVE',
            'current_period_start' => now()->subDay(),
            'current_period_end' => now()->addMonth(),
        ]);

        \App\Models\ArtisanProfile::create([
            'user_id' => $italyUser->id,
            'business_name' => 'Genova Spice Store',
            'slug' => 'genova-spice-store',
            'business_type' => 'PHYSICAL_STORE',
            'address_line' => 'Via Roma 10',
            'offers_pickup' => true,
            'offers_delivery' => false,
            'city' => 'Genova',
            'country' => 'Italy',
            'country_code' => 'IT',
            'kyc_status' => 'APPROVED',
            'is_active' => true,
        ]);

        \App\Models\ArtisanProfile::create([
            'user_id' => $franceUser->id,
            'business_name' => 'Paris Mobile Chef',
            'slug' => 'paris-mobile-chef',
            'business_type' => 'MOBILE_ARTISAN',
            'offers_pickup' => false,
            'offers_delivery' => true,
            'city' => 'Paris',
            'country' => 'France',
            'country_code' => 'FR',
            'kyc_status' => 'APPROVED',
            'is_active' => true,
        ]);

        $this->get('/explore?country=Italy&fulfillment=pickup&tier=standard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Explore')
                ->where('currentFilter.country', 'Italy')
                ->where('currentFilter.fulfillment', 'pickup')
                ->where('currentFilter.tier', 'standard')
                ->where('artisans', fn ($artisans) =>
                    collect($artisans)->pluck('slug')->contains('genova-spice-store')
                    && ! collect($artisans)->pluck('slug')->contains('paris-mobile-chef')
                )
            );

        $this->get('/explore?fulfillment=delivery&tier=pro')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Explore')
                ->where('currentFilter.fulfillment', 'delivery')
                ->where('currentFilter.tier', 'pro')
                ->where('artisans', fn ($artisans) =>
                    collect($artisans)->pluck('slug')->contains('paris-mobile-chef')
                    && ! collect($artisans)->pluck('slug')->contains('genova-spice-store')
                )
            );
    }

    public function test_explore_resolves_map_coordinates_when_latitude_and_longitude_are_null(): void
    {
        $fallbackUser = \App\Models\User::factory()->create(['role' => 'ARTISAN', 'email_verified_at' => now()]);
        $exactUser = \App\Models\User::factory()->create(['role' => 'ARTISAN', 'email_verified_at' => now()]);

        \App\Models\ArtisanProfile::create([
            'user_id' => $fallbackUser->id,
            'business_name' => 'Genova Fallback Craft',
            'slug' => 'genova-fallback-craft',
            'city' => 'Genova',
            'country' => 'Italy',
            'country_code' => 'IT',
            'latitude' => null,
            'longitude' => null,
            'kyc_status' => 'APPROVED',
            'is_active' => true,
        ]);

        \App\Models\ArtisanProfile::create([
            'user_id' => $exactUser->id,
            'business_name' => 'Abuja Exact Store',
            'slug' => 'abuja-exact-store',
            'city' => 'Abuja',
            'country' => 'Nigeria',
            'country_code' => 'NG',
            'latitude' => 9.0765,
            'longitude' => 7.3986,
            'kyc_status' => 'APPROVED',
            'is_active' => true,
        ]);

        $this->get('/explore')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Explore')
                ->where('artisans', function ($artisans) {
                    $fallback = collect($artisans)->firstWhere('slug', 'genova-fallback-craft');
                    $exact = collect($artisans)->firstWhere('slug', 'abuja-exact-store');

                    return $fallback !== null
                        && abs((float) $fallback['latitude'] - 44.4056) < 0.05
                        && abs((float) $fallback['longitude'] - 8.9463) < 0.05
                        && $fallback['coordinates_approximate'] === true
                        && $exact !== null
                        && abs((float) $exact['latitude'] - 9.0765) < 0.001
                        && abs((float) $exact['longitude'] - 7.3986) < 0.001
                        && $exact['coordinates_approximate'] === false;
                })
            );
    }
}
