<?php

namespace Tests\Feature;

use App\Models\ArtisanProfile;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ThreeTierPricingTest extends TestCase
{
    use RefreshDatabase;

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
            ->where('plans.STANDARD_VENDOR.eur_monthly', 4.99)
            ->where('plans.STANDARD_VENDOR.eur_annual', 44.99)
            ->where('plans.PRO_BUSINESS.currency', 'EUR')
            ->where('plans.PRO_BUSINESS.eur_monthly', 9.99)
            ->where('plans.PRO_BUSINESS.eur_annual', 89.99)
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
}
