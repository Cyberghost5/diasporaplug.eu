<?php

namespace Tests\Feature;

use App\Models\ArtisanProfile;
use App\Models\Category;
use App\Models\User;
use App\Models\WaitlistEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuthAndOnboardingTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
    }

    public function test_register_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');
        $response->assertStatus(200);
    }

    public function test_client_can_register(): void
    {
        $response = $this->post('/register', [
            'role' => 'CLIENT',
            'name' => 'Amara Diallo',
            'email' => 'amara@example.com',
            'phone' => '+33612345678',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'preferred_currency' => 'EUR',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));

        $user = User::where('email', 'amara@example.com')->first();
        $this->assertNotNull($user);
        $this->assertEquals('CLIENT', $user->role);
        $this->assertEquals('EUR', $user->preferred_currency);
    }

    public function test_artisan_can_register_and_profile_is_created(): void
    {
        $response = $this->post('/register', [
            'role' => 'ARTISAN',
            'name' => 'Babatunde Adeleke',
            'email' => 'babatunde@example.com',
            'phone' => '+33612345679',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'business_name' => 'Babs Master Cut Barbers',
            'city' => 'Paris',
            'preferred_currency' => 'EUR',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('artisan.onboarding', absolute: false));

        $user = User::where('email', 'babatunde@example.com')->first();
        $this->assertNotNull($user);
        $this->assertEquals('ARTISAN', $user->role);

        $profile = $user->artisanProfile;
        $this->assertNotNull($profile);
        $this->assertEquals('Babs Master Cut Barbers', $profile->business_name);
        $this->assertEquals('Paris', $profile->city);
        $this->assertEquals('NOT_SUBMITTED', $profile->kyc_status);
    }

    public function test_artisan_can_register_with_free_text_country_of_operation(): void
    {
        $response = $this->post('/register', [
            'role' => 'ARTISAN',
            'name' => 'Kemi Oluwole',
            'email' => 'kemi@example.com',
            'phone' => '+31612345678',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'business_name' => 'Kemi Braiding Lounge',
            'country' => 'Netherlands',
            'preferred_currency' => 'EUR',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('artisan.onboarding', absolute: false));

        $user = User::where('email', 'kemi@example.com')->firstOrFail();
        $profile = $user->artisanProfile;

        $this->assertNotNull($profile);
        $this->assertEquals('Netherlands', $profile->country);
        $this->assertEquals('NL', $profile->country_code);
        $this->assertEquals('', $profile->city);
    }

    public function test_waitlist_discount_is_auto_linked_upon_registration(): void
    {
        // 1. Simulate waitlist signup
        WaitlistEntry::create([
            'email' => 'discounted@example.com',
            'city' => 'London',
            'role_interest' => 'CLIENT',
            'referral_code' => 'DP-DISCOUNT',
        ]);

        // 2. User registers with same email (platform enforces single currency EUR)
        $this->post('/register', [
            'role' => 'CLIENT',
            'name' => 'London Member',
            'email' => 'discounted@example.com',
            'phone' => '+447700900077',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $user = User::where('email', 'discounted@example.com')->first();
        $entry = WaitlistEntry::where('email', 'discounted@example.com')->first();

        $this->assertEquals('EUR', $user->preferred_currency);
        $this->assertTrue($entry->discount_redeemed);
        $this->assertEquals($user->id, $entry->redeemed_by_user_id);
    }

    public function test_artisan_can_submit_kyc_documents(): void
    {
        Storage::fake('local');

        $category = Category::create([
            'name' => 'Cooks & Catering',
            'slug' => 'cooks',
            'starting_price' => 35,
        ]);

        $artisanUser = User::create([
            'name' => 'Chef Pierre',
            'email' => 'pierre@example.com',
            'password' => 'Password123!',
            'role' => 'ARTISAN',
            'preferred_currency' => 'EUR',
            'email_verified_at' => now(),
        ]);

        $profile = ArtisanProfile::create([
            'user_id' => $artisanUser->id,
            'business_name' => 'Pierre Catering',
            'slug' => 'pierre-catering',
            'city' => 'Paris',
            'kyc_status' => 'NOT_SUBMITTED',
        ]);

        $idFile = UploadedFile::fake()->create('passport.pdf', 500, 'application/pdf');
        $addressFile = UploadedFile::fake()->image('utility_bill.png');

        $response = $this->actingAs($artisanUser)->post('/artisan/kyc', [
            'business_name' => 'Chef Pierre Afro-French Cuisine',
            'category_id' => $category->id,
            'city' => 'Paris',
            'bio' => 'Expert chef providing West African gourmet catering in Paris.',
            'hourly_rate' => 50,
            'id_doc' => $idFile,
            'selfie_doc' => $addressFile,
        ]);

        $response->assertRedirect(route('artisan.dashboard', absolute: false));

        $profile->refresh();
        $this->assertEquals('PENDING', $profile->kyc_status);
        $this->assertEquals('Chef Pierre Afro-French Cuisine', $profile->business_name);
        $this->assertEquals(50, $profile->hourly_rate);
        $this->assertNotNull($profile->kyc_id_doc_path);
        $this->assertNotNull($profile->kyc_address_doc_path);
        $this->assertStringStartsWith('kyc_private/selfies/', $profile->kyc_address_doc_path);

        Storage::disk('local')->assertExists($profile->kyc_id_doc_path);
        Storage::disk('local')->assertExists($profile->kyc_address_doc_path);
    }

    public function test_registered_user_starts_with_no_default_image_avatar_and_can_upload_on_business_setup(): void
    {
        Storage::fake('public');

        $registerResponse = $this->post('/register', [
            'name' => 'Kemi Adeyemi',
            'email' => 'kemi.noavatar@example.com',
            'phone' => '+33612345680',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => 'ARTISAN',
            'business_name' => 'Kemi Styles',
            'city' => 'Paris',
        ]);

        $registerResponse->assertRedirect(route('artisan.onboarding', absolute: false));
        $artisanUser = User::where('email', 'kemi.noavatar@example.com')->firstOrFail();
        $this->assertNull($artisanUser->avatar_url);

        $artisanUser->markEmailAsVerified();

        $category = Category::create([
            'name' => 'Hair Braiding',
            'slug' => 'hair-braiding-avatar-test',
            'starting_price' => 45,
        ]);

        $avatarFile = UploadedFile::fake()->image('logo.jpg', 250, 250);
        $idFile = UploadedFile::fake()->create('id.pdf', 300, 'application/pdf');
        $selfieFile = UploadedFile::fake()->image('selfie.png');

        $onboardResponse = $this->actingAs($artisanUser)->post('/artisan/kyc', [
            'business_name' => 'Kemi Styles Paris',
            'category_id' => $category->id,
            'city' => 'Paris',
            'bio' => 'Protective braids and silk presses.',
            'hourly_rate' => 45,
            'avatar' => $avatarFile,
            'id_doc' => $idFile,
            'selfie_doc' => $selfieFile,
        ]);

        $onboardResponse->assertRedirect(route('artisan.dashboard', absolute: false));
        $artisanUser->refresh();
        $this->assertNotNull($artisanUser->avatar_url);
        $this->assertStringStartsWith('/storage/avatars/', $artisanUser->avatar_url);
        Storage::disk('public')->assertExists(str_replace('/storage/', '', $artisanUser->avatar_url));
    }

    public function test_artisan_cannot_submit_kyc_for_compliance_without_documents(): void
    {
        $category = Category::create([
            'name' => 'Cooks & Catering',
            'slug' => 'cooks-required-docs',
            'starting_price' => 35,
        ]);

        $artisanUser = User::create([
            'name' => 'Chef Amaka',
            'email' => 'amaka.nodoc@example.com',
            'password' => 'Password123!',
            'role' => 'ARTISAN',
            'preferred_currency' => 'EUR',
            'email_verified_at' => now(),
        ]);

        $profile = ArtisanProfile::create([
            'user_id' => $artisanUser->id,
            'business_name' => 'Amaka Kitchen',
            'slug' => 'amaka-kitchen-nodoc',
            'city' => 'Paris',
            'kyc_status' => 'NOT_SUBMITTED',
        ]);

        $response = $this->actingAs($artisanUser)->post('/artisan/kyc', [
            'business_name' => 'Amaka Kitchen Paris',
            'category_id' => $category->id,
            'city' => 'Paris',
            'bio' => 'Authentic Nigerian and Caribbean catering.',
            'hourly_rate' => 50,
        ]);

        $response->assertSessionHasErrors(['id_doc', 'selfie_doc']);
        $this->assertEquals('NOT_SUBMITTED', $profile->fresh()->kyc_status);
    }

    public function test_artisan_can_manage_services_schedule_and_payout_account(): void
    {
        $category = Category::create([
            'name' => 'Barbers',
            'slug' => 'barbers',
            'starting_price' => 25,
        ]);

        $artisanUser = User::create([
            'name' => 'Master Barber',
            'email' => 'barber.studio@example.com',
            'password' => 'Password123!',
            'role' => 'ARTISAN',
            'preferred_currency' => 'EUR',
            'email_verified_at' => now(),
        ]);

        $profile = ArtisanProfile::create([
            'user_id' => $artisanUser->id,
            'business_name' => 'Crown Cut Studio',
            'slug' => 'crown-cut-studio',
            'city' => 'Paris',
            'kyc_status' => 'APPROVED',
        ]);

        $this->actingAs($artisanUser)->get('/artisan/services')->assertStatus(200);
        $this->actingAs($artisanUser)->post('/artisan/services', [
            'category_id' => $category->id,
            'title' => 'Skin Fade & Beard Sculpt',
            'description' => 'Precision grooming service.',
            'pricing_type' => 'FIXED',
            'price_amount' => 35,
            'duration_minutes' => 45,
        ])->assertRedirect();

        $this->assertDatabaseHas('services', [
            'artisan_profile_id' => $profile->id,
            'title' => 'Skin Fade & Beard Sculpt',
            'price_amount' => 35,
        ]);

        $this->actingAs($artisanUser)->get('/artisan/schedule')->assertStatus(200);
        $this->actingAs($artisanUser)->post('/artisan/schedule', [
            'mode' => 'weekly',
            'day_of_week' => 1,
            'start_time' => '09:00',
            'end_time' => '18:00',
        ])->assertRedirect();

        $this->assertDatabaseHas('availability_schedules', [
            'artisan_profile_id' => $profile->id,
            'day_of_week' => 1,
        ]);

        $this->actingAs($artisanUser)->post('/artisan/payout-settings', [
            'stripe_connect_id' => 'acct_1TestConnectAccount',
        ])->assertRedirect();

        $this->assertSame('acct_1TestConnectAccount', $profile->fresh()->stripe_connect_id);
    }

    public function test_unapproved_artisan_can_prepare_services_and_schedule_while_earnings_remain_locked(): void
    {
        $category = Category::create([
            'name' => 'Barbers',
            'slug' => 'barbers-prep-test',
            'starting_price' => 25,
        ]);

        $artisanUser = User::create([
            'name' => 'Pending Artisan',
            'email' => 'pending.kyc@example.com',
            'password' => 'Password123!',
            'role' => 'ARTISAN',
            'preferred_currency' => 'EUR',
            'email_verified_at' => now(),
        ]);

        $profile = ArtisanProfile::create([
            'user_id' => $artisanUser->id,
            'business_name' => 'Pending Artisan Studio',
            'slug' => 'pending-artisan-studio',
            'city' => 'Paris',
            'kyc_status' => 'NOT_SUBMITTED',
        ]);

        $this->actingAs($artisanUser)->get('/artisan/dashboard')->assertStatus(200);
        $this->actingAs($artisanUser)->get('/artisan/services')->assertStatus(200);
        $this->actingAs($artisanUser)->post('/artisan/services', [
            'category_id' => $category->id,
            'title' => 'Pre-KYC Taper Cut',
            'pricing_type' => 'FIXED',
            'price_amount' => 30,
            'duration_minutes' => 45,
        ])->assertRedirect();

        $this->actingAs($artisanUser)->get('/artisan/schedule')->assertStatus(200);
        $this->actingAs($artisanUser)->post('/artisan/schedule', [
            'mode' => 'weekly',
            'day_of_week' => 2,
            'start_time' => '10:00',
            'end_time' => '17:00',
        ])->assertRedirect();

        $this->assertDatabaseHas('services', [
            'artisan_profile_id' => $profile->id,
            'title' => 'Pre-KYC Taper Cut',
        ]);
        $this->assertDatabaseHas('availability_schedules', [
            'artisan_profile_id' => $profile->id,
            'day_of_week' => 2,
        ]);

        // Payouts & bank earnings remain gated until KYC approval
        $this->actingAs($artisanUser)->get('/artisan/earnings')->assertRedirect(route('artisan.dashboard'));
    }

    public function test_artisan_visiting_dashboard_is_unified_to_artisan_dashboard(): void
    {
        $artisanUser = User::factory()->create([
            'role' => 'ARTISAN',
            'email_verified_at' => now(),
        ]);

        ArtisanProfile::create([
            'user_id' => $artisanUser->id,
            'business_name' => 'Single Dashboard Studio',
            'slug' => 'single-dashboard-studio',
            'city' => 'Paris',
            'kyc_status' => 'APPROVED',
        ]);

        $this->actingAs($artisanUser)
            ->get(route('dashboard'))
            ->assertRedirect(route('artisan.dashboard'));
    }

    public function test_guest_return_redirect_persists_from_login_through_client_registration(): void
    {
        $this->get('/login?redirect=/artisans/jollof-palace')->assertOk();
        $this->get('/register')->assertOk();

        $response = $this->post('/register', [
            'role' => 'CLIENT',
            'name' => 'Kofi Buyer',
            'email' => 'kofi.return@example.com',
            'phone' => '+33698765432',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'preferred_currency' => 'EUR',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect('/artisans/jollof-palace');
    }

    public function test_external_redirect_query_is_ignored_for_open_redirect_safety(): void
    {
        $client = User::factory()->create([
            'role' => 'CLIENT',
            'email' => 'safe.login@example.com',
            'password' => bcrypt('Password123!'),
        ]);

        $this->get('/login?redirect=https://evil.example/phish')->assertOk();

        $response = $this->post('/login', [
            'email' => 'safe.login@example.com',
            'password' => 'Password123!',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }
}
