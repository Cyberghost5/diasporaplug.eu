<?php

namespace Tests\Feature;

use App\Models\ArtisanProfile;
use App\Models\PlatformSetting;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ThreeTierPricingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        PlatformSetting::set('stripe_secret_key', 'sk_test_stripe_configured_123');
        PlatformSetting::set('paystack_secret_key', 'sk_test_paystack_configured_123');
        PlatformSetting::set('flutterwave_secret_key', 'FLWSECK_TEST_configured_123');

        Http::fake([
            'https://api.stripe.com/v1/payment_intents*' => Http::response([
                'id' => 'pi_sub_stripe_001',
                'client_secret' => 'pi_sub_secret_001',
                'status' => 'succeeded',
            ], 200),
            'https://api.paystack.co/transaction/initialize' => Http::response([
                'status' => true,
                'data' => [
                    'reference' => 'pst_sub_001',
                    'access_code' => 'acc_sub_001',
                    'authorization_url' => 'https://checkout.paystack.com/sub001',
                ],
            ], 200),
            'https://api.flutterwave.com/v3/payments' => Http::response([
                'status' => 'success',
                'data' => ['link' => 'https://checkout.flutterwave.com/v3/sub001'],
            ], 200),
        ]);
    }

    public function test_pricing_page_exposes_all_three_tiers_in_eur(): void
    {
        $response = $this->get('/pricing');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Pricing')
            ->has('plans.FREE_ACCESS')
            ->where('plans.FREE_ACCESS.currency', 'EUR')
            ->where('plans.FREE_ACCESS.eur_monthly', 0)
            ->where('plans.STANDARD_VENDOR.currency', 'EUR')
            ->where('plans.STANDARD_VENDOR.eur_monthly', 2.99)
            ->where('plans.STANDARD_VENDOR.eur_annual', 26.99)
            ->where('plans.PRO_BUSINESS.currency', 'EUR')
            ->where('plans.PRO_BUSINESS.eur_monthly', 4.99)
            ->where('plans.PRO_BUSINESS.eur_annual', 44.99)
        );
    }

    public function test_artisan_can_subscribe_to_standard_vendor_monthly_with_three_day_trial(): void
    {
        $artisan = User::factory()->create([
            'role' => 'ARTISAN',
            'email_verified_at' => now(),
        ]);

        $profile = ArtisanProfile::create([
            'user_id' => $artisan->id,
            'business_name' => 'Aso Couture Studio',
            'slug' => 'aso-couture-studio',
            'city' => 'Paris',
            'kyc_status' => 'APPROVED',
            'is_featured' => false,
        ]);

        $response = $this->actingAs($artisan)->post('/subscription', [
            'tier' => Subscription::TIER_STANDARD_VENDOR,
            'plan_interval' => 'MONTHLY',
            'gateway' => 'STRIPE',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('subscriptions', [
            'user_id' => $artisan->id,
            'tier' => Subscription::TIER_STANDARD_VENDOR,
            'plan_interval' => 'MONTHLY',
            'region' => 'EUR',
            'gateway' => 'STRIPE',
            'status' => 'ACTIVE',
        ]);

        $sub = $artisan->subscriptions()->first();
        $this->assertNotNull($sub->trial_ends_at);
        $this->assertFalse((bool) $profile->fresh()->is_featured);
    }

    public function test_artisan_can_upgrade_to_pro_business_and_downgrade_or_cancel(): void
    {
        $artisan = User::factory()->create([
            'role' => 'ARTISAN',
            'email_verified_at' => now(),
        ]);

        $profile = ArtisanProfile::create([
            'user_id' => $artisan->id,
            'business_name' => 'Jollof Express Studio',
            'slug' => 'jollof-express-studio',
            'city' => 'Berlin',
            'country' => 'Germany',
            'country_code' => 'DE',
            'kyc_status' => 'APPROVED',
            'is_featured' => false,
        ]);

        // Upgrade to Pro Business (Paystack, EUR)
        $this->actingAs($artisan)->post('/subscription', [
            'tier' => Subscription::TIER_PRO_BUSINESS,
            'plan_interval' => 'ANNUAL',
            'gateway' => 'PAYSTACK',
        ])->assertRedirect();

        $this->assertDatabaseHas('subscriptions', [
            'user_id' => $artisan->id,
            'tier' => Subscription::TIER_PRO_BUSINESS,
            'plan_interval' => 'ANNUAL',
            'region' => 'EUR',
            'gateway' => 'PAYSTACK',
            'status' => 'ACTIVE',
        ]);
        $this->assertTrue((bool) $profile->fresh()->is_featured);

        // Downgrade to Standard Vendor (Flutterwave, EUR)
        $this->actingAs($artisan)->post('/subscription', [
            'tier' => Subscription::TIER_STANDARD_VENDOR,
            'plan_interval' => 'MONTHLY',
            'gateway' => 'FLUTTERWAVE',
        ])->assertRedirect();

        $this->assertDatabaseHas('subscriptions', [
            'user_id' => $artisan->id,
            'tier' => Subscription::TIER_STANDARD_VENDOR,
            'region' => 'EUR',
            'gateway' => 'FLUTTERWAVE',
            'status' => 'ACTIVE',
        ]);
        $this->assertFalse((bool) $profile->fresh()->is_featured);

        // Cancel anytime
        $this->actingAs($artisan)->post('/subscription/cancel')->assertRedirect();

        $this->assertDatabaseHas('subscriptions', [
            'user_id' => $artisan->id,
            'status' => 'CANCELED',
        ]);
    }

    public function test_normal_client_cannot_subscribe_to_paid_vendor_tier_directly(): void
    {
        $client = User::factory()->create([
            'role' => 'CLIENT',
            'email_verified_at' => now(),
        ]);

        $response = $this->actingAs($client)->post('/subscription', [
            'tier' => Subscription::TIER_STANDARD_VENDOR,
            'plan_interval' => 'MONTHLY',
            'gateway' => 'STRIPE',
        ]);

        $response->assertSessionHasErrors('tier');
        $this->assertDatabaseMissing('subscriptions', [
            'user_id' => $client->id,
        ]);
    }

    public function test_client_cannot_switch_to_vendor_without_permanent_switch_confirmation(): void
    {
        $client = User::factory()->create([
            'role' => 'CLIENT',
            'email_verified_at' => now(),
        ]);

        $response = $this->actingAs($client)->post('/artisan/become-vendor');

        $response->assertSessionHasErrors('confirm_permanent_switch');
        $this->assertEquals('CLIENT', $client->fresh()->role);
        $this->assertNull($client->fresh()->artisanProfile);
    }

    public function test_client_can_upgrade_account_to_vendor_and_begin_onboarding(): void
    {
        $client = User::factory()->create([
            'role' => 'CLIENT',
            'email_verified_at' => now(),
        ]);

        $response = $this->actingAs($client)->post('/artisan/become-vendor', [
            'confirm_permanent_switch' => true,
        ]);

        $response->assertRedirect(route('artisan.onboarding'));
        $this->assertEquals('ARTISAN', $client->fresh()->role);
        $this->assertNotNull($client->fresh()->artisanProfile);
    }

    public function test_directory_marks_only_pro_business_subscribers_as_pro(): void
    {
        $proUser = User::factory()->create(['role' => 'ARTISAN', 'email_verified_at' => now()]);
        $standardUser = User::factory()->create(['role' => 'ARTISAN', 'email_verified_at' => now()]);

        Subscription::create([
            'user_id' => $proUser->id,
            'tier' => Subscription::TIER_PRO_BUSINESS,
            'region' => 'EUR',
            'gateway' => 'STRIPE',
            'stripe_subscription_id' => 'sub_pro_dir_001',
            'plan_interval' => 'MONTHLY',
            'status' => 'ACTIVE',
            'current_period_start' => now(),
            'current_period_end' => now()->addMonth(),
        ]);

        Subscription::create([
            'user_id' => $standardUser->id,
            'tier' => Subscription::TIER_STANDARD_VENDOR,
            'region' => 'EUR',
            'gateway' => 'STRIPE',
            'stripe_subscription_id' => 'sub_std_dir_001',
            'plan_interval' => 'MONTHLY',
            'status' => 'ACTIVE',
            'current_period_start' => now(),
            'current_period_end' => now()->addMonth(),
        ]);

        ArtisanProfile::create([
            'user_id' => $proUser->id,
            'business_name' => 'Pro Atelier Paris',
            'slug' => 'pro-atelier-paris',
            'city' => 'Paris',
            'country' => 'France',
            'country_code' => 'FR',
            'currency' => 'EUR',
            'kyc_status' => 'APPROVED',
            'is_featured' => true,
            'is_active' => true,
        ]);

        // Even if standard artisan was marked featured on KYC approval, is_pro must remain false
        ArtisanProfile::create([
            'user_id' => $standardUser->id,
            'business_name' => 'Regular Shop Berlin',
            'slug' => 'regular-shop-berlin',
            'city' => 'Berlin',
            'country' => 'Germany',
            'country_code' => 'DE',
            'currency' => 'EUR',
            'kyc_status' => 'APPROVED',
            'is_featured' => true,
            'is_active' => true,
        ]);

        $this->get(route('explore'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Explore')
                ->where('artisans', function ($artisans) {
                    $pro = collect($artisans)->firstWhere('slug', 'pro-atelier-paris');
                    $standard = collect($artisans)->firstWhere('slug', 'regular-shop-berlin');

                    return $pro !== null
                        && $pro['is_pro'] === true
                        && $pro['subscription_tier'] === Subscription::TIER_PRO_BUSINESS
                        && $standard !== null
                        && $standard['is_pro'] === false
                        && $standard['subscription_tier'] === Subscription::TIER_STANDARD_VENDOR;
                })
            );
    }

    public function test_paid_subscription_fails_when_gateway_api_keys_are_missing(): void
    {
        PlatformSetting::set('stripe_secret_key', '');
        PlatformSetting::set('paystack_secret_key', '');
        PlatformSetting::set('flutterwave_secret_key', '');
        config()->set('services.stripe.secret', null);
        config()->set('services.paystack.secret_key', null);
        config()->set('services.flutterwave.secret_key', null);

        $artisan = User::factory()->create([
            'role' => 'ARTISAN',
            'email_verified_at' => now(),
        ]);

        foreach (['STRIPE', 'PAYSTACK', 'FLUTTERWAVE'] as $gateway) {
            $response = $this->actingAs($artisan)->post('/subscription', [
                'tier' => Subscription::TIER_STANDARD_VENDOR,
                'plan_interval' => 'MONTHLY',
                'gateway' => $gateway,
            ]);

            $response->assertSessionHasErrors('gateway');
        }

        $this->assertDatabaseMissing('subscriptions', [
            'user_id' => $artisan->id,
        ]);
    }
}
