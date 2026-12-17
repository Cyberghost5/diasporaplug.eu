<?php

namespace Tests\Feature;

use App\Models\ArtisanProfile;
use App\Models\Booking;
use App\Models\Category;
use App\Models\PlatformSetting;
use App\Models\Service;
use App\Models\User;
use App\Services\EscrowBookingService;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PhysicalStoreModeTest extends TestCase
{
    use RefreshDatabase;

    public function test_physical_store_categories_are_seeded_and_visible_on_public_pages(): void
    {
        (new CategorySeeder())->run();

        $this->assertDatabaseHas('categories', ['slug' => 'restaurants']);
        $this->assertDatabaseHas('categories', ['slug' => 'grocery']);
        $this->assertDatabaseHas('categories', ['slug' => 'bakeries']);

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Welcome')
                ->where('categories', function ($categories) {
                    $slugs = collect($categories)->pluck('slug');
                    return $slugs->contains('restaurants')
                        && $slugs->contains('grocery')
                        && $slugs->contains('bakeries');
                })
            );

        $this->get('/explore')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Explore')
                ->where('categories', function ($categories) {
                    $slugs = collect($categories)->pluck('slug');
                    return $slugs->contains('restaurants')
                        && $slugs->contains('grocery')
                        && $slugs->contains('bakeries');
                })
            );
    }

    public function test_physical_store_and_hybrid_onboarding_requires_store_address_and_saves_fulfillment_flags(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        (new CategorySeeder())->run();
        $restaurantCategory = Category::where('slug', 'restaurants')->firstOrFail();

        $vendor = User::create([
            'name' => 'Amina Bello',
            'email' => 'amina.jollof@example.com',
            'password' => 'Password123!',
            'role' => 'ARTISAN',
            'preferred_currency' => 'EUR',
            'email_verified_at' => now(),
        ]);

        ArtisanProfile::create([
            'user_id' => $vendor->id,
            'business_name' => 'Mama Jollof Milano',
            'slug' => 'mama-jollof-milano',
            'city' => 'Milan',
            'kyc_status' => 'NOT_SUBMITTED',
        ]);

        // Missing shop address should fail validation for PHYSICAL_STORE
        $failResponse = $this->actingAs($vendor)->post('/artisan/kyc', [
            'business_type' => 'PHYSICAL_STORE',
            'business_name' => 'Mama Jollof Milano',
            'category_id' => $restaurantCategory->id,
            'city' => 'Milan',
            'offers_pickup' => true,
            'offers_delivery' => false,
            'hourly_rate' => 14,
            'bio' => 'Authentic smoky Nigerian Jollof rice and suya in central Milan.',
            'id_doc' => UploadedFile::fake()->create('id.pdf', 200, 'application/pdf'),
            'selfie_doc' => UploadedFile::fake()->image('selfie.png'),
        ]);

        $failResponse->assertSessionHasErrors(['address_line']);

        // Valid PHYSICAL_STORE onboarding with €14 plate price and pickup + delivery
        $okResponse = $this->actingAs($vendor)->post('/artisan/kyc', [
            'business_type' => 'PHYSICAL_STORE',
            'business_name' => 'Mama Jollof Milano',
            'category_id' => $restaurantCategory->id,
            'city' => 'Milan',
            'address_line' => 'Via Paolo Sarpi 42, 20154 Milano',
            'offers_pickup' => true,
            'offers_delivery' => true,
            'hourly_rate' => 14,
            'bio' => 'Authentic smoky Nigerian Jollof rice and suya in central Milan.',
            'id_doc' => UploadedFile::fake()->create('id.pdf', 200, 'application/pdf'),
            'selfie_doc' => UploadedFile::fake()->image('selfie.png'),
        ]);

        $okResponse->assertRedirect(route('artisan.dashboard', absolute: false));

        $profile = $vendor->artisanProfile()->firstOrFail();
        $this->assertEquals('PHYSICAL_STORE', $profile->business_type);
        $this->assertTrue($profile->isPhysicalStore());
        $this->assertEquals('Via Paolo Sarpi 42, 20154 Milano', $profile->address_line);
        $this->assertTrue((bool) $profile->offers_pickup);
        $this->assertTrue((bool) $profile->offers_delivery);
        $this->assertEquals(14, $profile->hourly_rate);
        $this->assertEquals('PENDING', $profile->kyc_status);

        $service = Service::where('artisan_profile_id', $profile->id)->firstOrFail();
        $this->assertEquals('FIXED', $service->pricing_type);
        $this->assertEquals('Signature Store Item / Meal', $service->title);
        $this->assertEquals(14, $service->price_amount);
    }

    public function test_admin_can_configure_separate_physical_store_fee_and_pricing_distinguishes_store_vs_mobile(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin.fees@example.com',
            'password' => 'Password123!',
            'role' => 'ADMIN',
            'preferred_currency' => 'EUR',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($admin)->post('/admin/settings/gateways', [
            'active_payment_gateway' => 'STRIPE',
            'client_booking_fee_percent' => 10,
            'physical_store_fee_percent' => 4,
        ])->assertSessionHas('status');

        $this->assertEquals(10.0, PlatformSetting::getClientBookingFeePercent());
        $this->assertEquals(4.0, PlatformSetting::getPhysicalStoreFeePercent());

        $client = User::create([
            'name' => 'Marco Client',
            'email' => 'marco.client@example.com',
            'password' => 'Password123!',
            'role' => 'CLIENT',
            'preferred_currency' => 'EUR',
            'email_verified_at' => now(),
        ]);

        $storeOwner = User::create([
            'name' => 'Mama Jollof',
            'email' => 'store.owner@example.com',
            'password' => 'Password123!',
            'role' => 'ARTISAN',
            'preferred_currency' => 'EUR',
            'email_verified_at' => now(),
        ]);

        $storeProfile = ArtisanProfile::create([
            'user_id' => $storeOwner->id,
            'business_type' => 'PHYSICAL_STORE',
            'business_name' => 'Mama Jollof Spot',
            'slug' => 'mama-jollof-spot',
            'city' => 'Milan',
            'address_line' => 'Via Padova 88, Milano',
            'offers_pickup' => true,
            'offers_delivery' => true,
            'kyc_status' => 'APPROVED',
            'is_active' => true,
            'hourly_rate' => 15,
        ]);

        $mobileArtisan = User::create([
            'name' => 'Mobile Tailor',
            'email' => 'mobile.tailor@example.com',
            'password' => 'Password123!',
            'role' => 'ARTISAN',
            'preferred_currency' => 'EUR',
            'email_verified_at' => now(),
        ]);

        $mobileProfile = ArtisanProfile::create([
            'user_id' => $mobileArtisan->id,
            'business_type' => 'MOBILE_ARTISAN',
            'business_name' => 'Kofi Mobile Tailoring',
            'slug' => 'kofi-mobile-tailoring',
            'city' => 'Milan',
            'kyc_status' => 'APPROVED',
            'hourly_rate' => 15,
        ]);

        (new CategorySeeder())->run();
        $cat = Category::where('slug', 'restaurants')->firstOrFail();

        $mealService = Service::create([
            'artisan_profile_id' => $storeProfile->id,
            'category_id' => $cat->id,
            'title' => 'Party Jollof & Fried Plantain Box',
            'pricing_type' => 'FIXED',
            'price_amount' => 15,
            'duration_minutes' => 30,
        ]);

        $tailorService = Service::create([
            'artisan_profile_id' => $mobileProfile->id,
            'category_id' => $cat->id,
            'title' => 'In-Home Fitting',
            'pricing_type' => 'FIXED',
            'price_amount' => 15,
            'duration_minutes' => 60,
        ]);

        $escrow = app(EscrowBookingService::class);

        // Quantity 2 meal boxes at €15 = €30 -> 4% fee = €1.20 -> €31.20
        $storePricing = $escrow->calculatePricing($client, $mealService, 2);
        $this->assertTrue($storePricing['is_physical_store']);
        $this->assertEquals(2, $storePricing['quantity']);
        $this->assertEquals(30.0, $storePricing['subtotal']);
        $this->assertEquals(4.0, $storePricing['platform_fee_percent']);
        $this->assertEquals(1.2, $storePricing['platform_fee']);
        $this->assertEquals(31.2, $storePricing['total']);

        // Quantity 2 mobile service at €15 = €30 -> 10% fee = €3.00 -> €33.00
        $mobilePricing = $escrow->calculatePricing($client, $tailorService, 2);
        $this->assertFalse($mobilePricing['is_physical_store']);
        $this->assertEquals(30.0, $mobilePricing['subtotal']);
        $this->assertEquals(10.0, $mobilePricing['platform_fee_percent']);
        $this->assertEquals(3.0, $mobilePricing['platform_fee']);
        $this->assertEquals(33.0, $mobilePricing['total']);

        // Public storefront passes store fee percent & physical store metadata
        $this->get("/artisans/{$storeProfile->slug}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('ArtisanProfile')
                ->where('artisan.business_type', 'PHYSICAL_STORE')
                ->where('artisan.is_physical_store', true)
                ->where('artisan.address_line', 'Via Padova 88, Milano')
                ->where('clientBookingFeePercent', 4)
            );
    }

    public function test_client_can_checkout_pickup_store_order_with_quantity_and_no_home_address(): void
    {
        PlatformSetting::set('stripe_secret_key', 'sk_test_store_123');
        PlatformSetting::set('physical_store_fee_percent', '5');

        Http::fake([
            'https://api.stripe.com/v1/checkout/sessions*' => Http::response([
                'id' => 'cs_store_order_001',
                'url' => 'https://checkout.stripe.com/pay/cs_store_order_001',
                'status' => 'complete',
                'payment_status' => 'paid',
                'amount_total' => 4725,
                'currency' => 'eur',
                'payment_intent' => 'pi_store_order_001',
            ], 200),
        ]);

        $client = User::create([
            'name' => 'Elena Rossi',
            'email' => 'elena.rossi@example.com',
            'password' => 'Password123!',
            'role' => 'CLIENT',
            'preferred_currency' => 'EUR',
            'email_verified_at' => now(),
        ]);

        $vendor = User::create([
            'name' => 'Chef Ada',
            'email' => 'chef.ada@example.com',
            'password' => 'Password123!',
            'role' => 'ARTISAN',
            'preferred_currency' => 'EUR',
            'email_verified_at' => now(),
        ]);

        $storeProfile = ArtisanProfile::create([
            'user_id' => $vendor->id,
            'business_type' => 'PHYSICAL_STORE',
            'business_name' => 'Ada Afro Kitchen',
            'slug' => 'ada-afro-kitchen',
            'city' => 'Rome',
            'country' => 'Italy',
            'address_line' => 'Via Cavour 101, 00184 Roma',
            'offers_pickup' => true,
            'offers_delivery' => false,
            'kyc_status' => 'APPROVED',
            'hourly_rate' => 15,
        ]);

        (new CategorySeeder())->run();
        $cat = Category::where('slug', 'restaurants')->firstOrFail();

        $meal = Service::create([
            'artisan_profile_id' => $storeProfile->id,
            'category_id' => $cat->id,
            'title' => 'Smoky Jollof Rice & Grilled Chicken',
            'pricing_type' => 'FIXED',
            'price_amount' => 15,
            'duration_minutes' => 30,
        ]);

        // Submit PICKUP checkout with quantity=3 and NO client service_address
        $response = $this->actingAs($client)->post('/bookings', [
            'service_id' => $meal->id,
            'scheduled_start_at' => now()->addDays(2)->setTime(13, 0)->toDateTimeString(),
            'fulfillment_type' => 'PICKUP',
            'quantity' => 3,
            'client_notes' => 'Extra spicy pepper sauce on the side.',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $booking = Booking::where('client_id', $client->id)->firstOrFail();
        $this->assertEquals('PICKUP', $booking->fulfillment_type);
        $this->assertEquals(3, $booking->quantity);
        $this->assertEquals('Store Pickup: Via Cavour 101, 00184 Roma, Rome, Italy', $booking->service_address);
        // 3 * €15 = €45 subtotal; 5% of €45 = €2.25 fee; total = €47.25
        $this->assertEquals(45.0, (float) $booking->subtotal_amount);
        $this->assertEquals(2.25, (float) $booking->platform_fee_amount);
        $this->assertEquals(47.25, (float) $booking->total_amount);

        // Hosted gateway returns to /bookings/callback and transitions booking to PENDING_ACCEPTANCE
        $this->actingAs($client)->get(route('bookings.callback', [
            'reference' => $booking->booking_reference,
            'session_id' => 'cs_store_order_001',
        ]))->assertRedirect(route('bookings.show', $booking->booking_reference));

        // Booking detail page & vendor orders expose fulfillment_type and quantity once paid
        $this->actingAs($client)->get("/bookings/{$booking->booking_reference}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Bookings/Show')
                ->where('booking.fulfillment_type', 'PICKUP')
                ->where('booking.quantity', 3)
            );

        $this->actingAs($vendor)->get('/artisan/orders')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Artisan/Orders')
                ->where('orders.0.fulfillment_type', 'PICKUP')
                ->where('orders.0.quantity', 3)
            );
    }

    public function test_physical_store_checkout_prefills_slot_and_allows_omitting_scheduled_start_at(): void
    {
        PlatformSetting::set('stripe_secret_key', 'sk_test_store_quick_123');

        Http::fake([
            'https://api.stripe.com/v1/checkout/sessions*' => Http::response([
                'id' => 'cs_store_quick_001',
                'url' => 'https://checkout.stripe.com/pay/cs_store_quick_001',
                'status' => 'complete',
                'payment_status' => 'paid',
                'amount_total' => 2600,
                'currency' => 'eur',
                'payment_intent' => 'pi_store_quick_001',
            ], 200),
        ]);

        $client = User::create([
            'name' => 'Tunde Ade',
            'email' => 'tunde.ade@example.com',
            'password' => 'Password123!',
            'role' => 'CLIENT',
            'preferred_currency' => 'EUR',
            'email_verified_at' => now(),
        ]);

        $vendor = User::create([
            'name' => 'Mama Chi',
            'email' => 'mama.chi@example.com',
            'password' => 'Password123!',
            'role' => 'ARTISAN',
            'preferred_currency' => 'EUR',
            'email_verified_at' => now(),
        ]);

        $storeProfile = ArtisanProfile::create([
            'user_id' => $vendor->id,
            'business_type' => 'PHYSICAL_STORE',
            'business_name' => 'Mama Chi Afro Market',
            'slug' => 'mama-chi-afro-market',
            'city' => 'Berlin',
            'country' => 'Germany',
            'address_line' => 'Torstrasse 44, Berlin',
            'offers_pickup' => true,
            'offers_delivery' => true,
            'kyc_status' => 'APPROVED',
            'hourly_rate' => 25,
        ]);

        (new CategorySeeder())->run();
        $cat = Category::where('slug', 'grocery')->firstOrFail();

        $item = Service::create([
            'artisan_profile_id' => $storeProfile->id,
            'category_id' => $cat->id,
            'title' => 'Egusi & Stockfish Basket',
            'pricing_type' => 'FIXED',
            'price_amount' => 25,
            'duration_minutes' => 30,
        ]);

        // Direct checkout visit without query params pre-fills a valid date & time
        $this->actingAs($client)
            ->get(route('bookings.checkout', $item->id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Bookings/Checkout')
                ->where('prefill.date', fn ($v) => is_string($v) && strlen($v) === 10)
                ->where('prefill.time', fn ($v) => is_string($v) && strlen($v) === 5)
            );

        // Quick store order without scheduled_start_at auto-resolves a valid open slot
        $response = $this->actingAs($client)->post('/bookings', [
            'service_id' => $item->id,
            'fulfillment_type' => 'PICKUP',
            'quantity' => 1,
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $booking = Booking::where('client_id', $client->id)->firstOrFail();
        $this->assertNotNull($booking->scheduled_start_at);
        $this->assertTrue($booking->scheduled_start_at->isFuture());

        // Mobile artisan booking STILL requires an explicit scheduled_start_at
        $mobileVendor = User::create([
            'name' => 'Mobile Tailor Two',
            'email' => 'mobile.tailor2@example.com',
            'password' => 'Password123!',
            'role' => 'ARTISAN',
            'preferred_currency' => 'EUR',
            'email_verified_at' => now(),
        ]);

        $mobileProfile = ArtisanProfile::create([
            'user_id' => $mobileVendor->id,
            'business_type' => 'MOBILE_ARTISAN',
            'business_name' => 'Tailor Express',
            'slug' => 'tailor-express',
            'city' => 'Berlin',
            'kyc_status' => 'APPROVED',
            'hourly_rate' => 40,
        ]);

        $mobileService = Service::create([
            'artisan_profile_id' => $mobileProfile->id,
            'category_id' => $cat->id,
            'title' => 'Custom Suit Fitting',
            'pricing_type' => 'FIXED',
            'price_amount' => 40,
            'duration_minutes' => 60,
        ]);

        $this->actingAs($client)->post('/bookings', [
            'service_id' => $mobileService->id,
            'service_address' => 'Alexanderplatz 5, Berlin',
        ])->assertSessionHasErrors('scheduled_start_at');
    }

    public function test_physical_stores_skip_hourly_rate_and_expose_prep_time_and_dynamic_starting_price(): void
    {
        Storage::fake('local');
        (new CategorySeeder())->run();
        $restaurantCategory = Category::where('slug', 'restaurants')->firstOrFail();

        $vendor = User::create([
            'name' => 'Mama Put Shop',
            'email' => 'mamaput@example.com',
            'password' => 'Password123!',
            'role' => 'ARTISAN',
            'preferred_currency' => 'EUR',
            'email_verified_at' => now(),
        ]);

        $storeProfile = ArtisanProfile::create([
            'user_id' => $vendor->id,
            'business_name' => 'Mama Put Kitchen',
            'slug' => 'mama-put-kitchen',
            'city' => 'Paris',
            'kyc_status' => 'NOT_SUBMITTED',
        ]);

        // Physical store KYC onboarding works WITHOUT hourly_rate, saving prep_time_minutes instead
        $this->actingAs($vendor)->post('/artisan/kyc', [
            'business_type' => 'PHYSICAL_STORE',
            'business_name' => 'Mama Put Kitchen',
            'category_id' => $restaurantCategory->id,
            'city' => 'Paris',
            'address_line' => '15 Rue Chateau Rouge, Paris',
            'offers_pickup' => true,
            'offers_delivery' => true,
            'prep_time_minutes' => 45,
            'bio' => 'Freshly cooked West African meals ready for pickup and delivery.',
            'id_doc' => UploadedFile::fake()->create('id.pdf', 200, 'application/pdf'),
            'selfie_doc' => UploadedFile::fake()->image('selfie.png'),
        ])->assertRedirect(route('artisan.dashboard', absolute: false));

        $storeProfile->refresh();
        $this->assertEquals('PHYSICAL_STORE', $storeProfile->business_type);
        $this->assertEquals(45, $storeProfile->prep_time_minutes);
        $this->assertEquals(0, (int) $storeProfile->hourly_rate);
        $this->assertSame(0, $storeProfile->services()->count());

        // Physical store can also update business settings without hourly_rate, updating prep_time_minutes
        $this->actingAs($vendor)->post('/artisan/business', [
            'business_name' => 'Mama Put Kitchen',
            'business_type' => 'PHYSICAL_STORE',
            'category_id' => $restaurantCategory->id,
            'bio' => 'Freshly cooked West African meals ready for pickup and delivery.',
            'city' => 'Paris',
            'country' => 'France',
            'address_line' => '15 Rue Chateau Rouge, Paris',
            'offers_pickup' => true,
            'offers_delivery' => false,
            'prep_time_minutes' => 15,
        ])->assertSessionHasNoErrors();

        $storeProfile->refresh();
        $this->assertEquals(15, $storeProfile->prep_time_minutes);

        // Add catalog items and make store public: starting_price resolves from lowest active item
        Service::create([
            'artisan_profile_id' => $storeProfile->id,
            'category_id' => $restaurantCategory->id,
            'title' => 'Small Puff Puff Box',
            'pricing_type' => 'FIXED',
            'price_amount' => 9,
            'duration_minutes' => 15,
            'is_active' => true,
        ]);
        Service::create([
            'artisan_profile_id' => $storeProfile->id,
            'category_id' => $restaurantCategory->id,
            'title' => 'Party Jollof Tray',
            'pricing_type' => 'FIXED',
            'price_amount' => 45,
            'duration_minutes' => 30,
            'is_active' => true,
        ]);
        $storeProfile->update(['kyc_status' => 'APPROVED', 'is_active' => true]);

        auth()->logout();

        $this->get('/explore')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Explore')
                ->where('artisans.0.slug', 'mama-put-kitchen')
                ->where('artisans.0.prep_time_minutes', 15)
                ->where('artisans.0.starting_price', 9)
            );

        $this->get("/artisans/{$storeProfile->slug}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('ArtisanProfile')
                ->where('artisan.prep_time_minutes', 15)
                ->where('artisan.starting_price', 9)
            );

        // Mobile artisans MUST still provide hourly_rate when updating business
        $mobileUser = User::create([
            'name' => 'Kofi Mobile',
            'email' => 'kofi.mobile@example.com',
            'password' => 'Password123!',
            'role' => 'ARTISAN',
            'preferred_currency' => 'EUR',
            'email_verified_at' => now(),
        ]);
        ArtisanProfile::create([
            'user_id' => $mobileUser->id,
            'business_type' => 'MOBILE_ARTISAN',
            'business_name' => 'Kofi Mobile Hair',
            'slug' => 'kofi-mobile-hair',
            'city' => 'Paris',
            'kyc_status' => 'APPROVED',
        ]);

        $this->actingAs($mobileUser)->post('/artisan/business', [
            'business_name' => 'Kofi Mobile Hair',
            'business_type' => 'MOBILE_ARTISAN',
            'category_id' => $restaurantCategory->id,
            'bio' => 'Mobile hairstyling across Paris.',
            'city' => 'Paris',
            'country' => 'France',
        ])->assertSessionHasErrors(['hourly_rate']);
    }

    public function test_vendor_can_save_onboarding_draft_with_first_store_item_and_skip_kyc_to_dashboard(): void
    {
        (new CategorySeeder())->run();
        $restaurantCategory = Category::where('slug', 'restaurants')->firstOrFail();

        $vendor = User::create([
            'name' => 'Suya Express Owner',
            'email' => 'suya.draft@example.com',
            'password' => 'Password123!',
            'role' => 'ARTISAN',
            'preferred_currency' => 'EUR',
            'email_verified_at' => now(),
        ]);

        $profile = ArtisanProfile::create([
            'user_id' => $vendor->id,
            'business_name' => 'Suya Draft',
            'slug' => 'suya-draft',
            'city' => 'Paris',
            'kyc_status' => 'NOT_SUBMITTED',
        ]);

        // Save draft without ID docs or bio: profile & custom first item are saved cleanly while KYC remains NOT_SUBMITTED
        $this->actingAs($vendor)
            ->post('/artisan/onboarding/draft', [
                'business_type' => 'PHYSICAL_STORE',
                'business_name' => 'Abuja Suya Grill',
                'category_id' => $restaurantCategory->id,
                'city' => 'London',
                'address_line' => '18 Peckham Rye, London',
                'offers_pickup' => true,
                'offers_delivery' => true,
                'prep_time_minutes' => 30,
                'first_item_title' => 'Beef Suya Platter',
                'first_item_price' => 17,
            ])
            ->assertRedirect(route('artisan.dashboard', absolute: false));

        $profile->refresh();
        $this->assertEquals('Abuja Suya Grill', $profile->business_name);
        $this->assertEquals('NOT_SUBMITTED', $profile->kyc_status);
        $this->assertFalse((bool) $profile->is_active);
        $this->assertNotEmpty($profile->bio);
        $this->assertEquals(30, $profile->prep_time_minutes);

        $item = Service::where('artisan_profile_id', $profile->id)->firstOrFail();
        $this->assertEquals('Beef Suya Platter', $item->title);
        $this->assertEquals(17, (int) $item->price_amount);
        $this->assertEquals('FIXED', $item->pricing_type);

        // Store stays hidden from public Explore until KYC approved
        $this->assertCount(0, ArtisanProfile::publiclyVisible()->where('id', $profile->id)->get());

        // Visiting onboarding?step=verify opens directly on the ID verification step
        $this->actingAs($vendor)
            ->get('/artisan/onboarding?step=verify')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Artisan/Onboarding')
                ->where('initialVerifyStep', true)
            );
    }
}
