<?php

namespace Tests\Feature;

use App\Models\ArtisanProfile;
use App\Models\PlatformSetting;
use App\Models\Subscription;
use App\Models\SubscriptionCheckout;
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

    public function test_subscribing_redirects_to_checkout_without_premature_upgrade_and_activates_only_after_verification(): void
    {
        $artisan = User::factory()->create([
            'role' => 'ARTISAN',
            'email_verified_at' => now(),
        ]);

        $profile = ArtisanProfile::create([
            'user_id' => $artisan->id,
            'business_name' => 'Kemi Atelier',
            'slug' => 'kemi-atelier',
            'city' => 'Paris',
            'kyc_status' => 'APPROVED',
            'is_featured' => false,
        ]);

        Http::fake([
            'https://api.flutterwave.com/v3/payments' => Http::response([
                'status' => 'success',
                'data' => ['link' => 'https://checkout.flutterwave.com/v3/sub001'],
            ], 200),
            'https://api.flutterwave.com/v3/transactions/*/verify*' => function ($request) {
                $checkout = SubscriptionCheckout::where('gateway', 'FLUTTERWAVE')->latest('id')->first();
                return Http::response([
                    'status' => 'success',
                    'data' => [
                        'id' => 778899,
                        'tx_ref' => $checkout->reference,
                        'amount' => 1.00,
                        'currency' => 'EUR',
                        'status' => 'successful',
                        'card' => [
                            'token' => 'flw-t1nf-bound-card-999',
                            'type' => 'MASTERCARD',
                            'last_4digits' => '4444',
                        ],
                        'customer' => [
                            'id' => 9001,
                            'email' => 'kemi@example.com',
                        ],
                    ],
                ], 200);
            },
            'https://api.flutterwave.com/v3/transactions/778899/refund' => Http::response([
                'status' => 'success',
                'data' => ['id' => 554433, 'amount' => 1.00],
            ], 200),
        ]);

        // 1. Initiate checkout -> redirects to Flutterwave; MUST NOT upgrade user yet!
        $initResponse = $this->actingAs($artisan)->post('/subscription', [
            'tier' => Subscription::TIER_PRO_BUSINESS,
            'plan_interval' => 'MONTHLY',
            'gateway' => 'FLUTTERWAVE',
        ]);

        $initResponse->assertRedirect('https://checkout.flutterwave.com/v3/sub001');
        $this->assertDatabaseMissing('subscriptions', ['user_id' => $artisan->id]);
        $this->assertFalse((bool) $profile->fresh()->is_featured);

        $checkout = SubscriptionCheckout::where('user_id', $artisan->id)->firstOrFail();
        $this->assertTrue((bool) $checkout->is_trial);
        $this->assertEquals(1.00, (float) $checkout->verification_amount);
        $this->assertEquals('PENDING', $checkout->status);

        // 2. Canceling checkout -> MUST NOT activate or upgrade user
        $cancelResponse = $this->actingAs($artisan)->get(route('subscription.callback', [
            'reference' => $checkout->reference,
            'status' => 'cancelled',
        ]));

        $cancelResponse->assertRedirect(route('subscription.show'));
        $cancelResponse->assertSessionHasErrors('gateway');
        $this->assertDatabaseMissing('subscriptions', ['user_id' => $artisan->id]);
        $this->assertFalse((bool) $profile->fresh()->is_featured);

        // 3. Re-initiate checkout and complete verified Flutterwave callback
        $this->actingAs($artisan)->post('/subscription', [
            'tier' => Subscription::TIER_PRO_BUSINESS,
            'plan_interval' => 'MONTHLY',
            'gateway' => 'FLUTTERWAVE',
        ])->assertRedirect('https://checkout.flutterwave.com/v3/sub001');

        $secondCheckout = SubscriptionCheckout::where('user_id', $artisan->id)->latest('id')->firstOrFail();

        $callbackResponse = $this->actingAs($artisan)->get(route('subscription.callback', [
            'reference' => $secondCheckout->reference,
            'tx_ref' => $secondCheckout->reference,
            'transaction_id' => '778899',
            'status' => 'successful',
        ]));

        $callbackResponse->assertRedirect(route('subscription.show'));
        $callbackResponse->assertSessionHas('status');

        $sub = $artisan->subscriptions()->firstOrFail();
        $this->assertEquals(Subscription::TIER_PRO_BUSINESS, $sub->tier);
        $this->assertEquals('FLUTTERWAVE', $sub->gateway);
        $this->assertEquals('ACTIVE', $sub->status);
        $this->assertEquals('flw-t1nf-bound-card-999', $sub->gateway_payment_method_token);
        $this->assertEquals('4444', $sub->card_last4);
        $this->assertNotNull($sub->trial_ends_at);
        $this->assertNull($sub->trial_charged_at);
        $this->assertEquals(4.99, (float) $sub->next_charge_amount);
        $this->assertTrue((bool) $profile->fresh()->is_featured);

        // Ensure €1.00 trial verification hold refund ran
        Http::assertSent(fn ($req) => str_contains($req->url(), '/transactions/778899/refund'));
    }

    public function test_stripe_and_paystack_bind_cards_on_trial_and_auto_charge_when_trial_ends(): void
    {
        // A. STRIPE Setup Checkout -> 0 EUR card bind -> auto-charge after 3 days
        $stripeArtisan = User::factory()->create(['role' => 'ARTISAN', 'email_verified_at' => now()]);
        $stripeProfile = ArtisanProfile::create([
            'user_id' => $stripeArtisan->id,
            'business_name' => 'Aso Couture Studio',
            'slug' => 'aso-couture-studio',
            'city' => 'Paris',
            'kyc_status' => 'APPROVED',
        ]);

        // B. PAYSTACK Checkout -> 1 EUR verification refund -> auto-charge after 3 days
        $paystackArtisan = User::factory()->create(['role' => 'ARTISAN', 'email_verified_at' => now()]);
        $paystackProfile = ArtisanProfile::create([
            'user_id' => $paystackArtisan->id,
            'business_name' => 'Lagos Beats EU',
            'slug' => 'lagos-beats-eu',
            'city' => 'London',
            'kyc_status' => 'APPROVED',
        ]);

        Http::fake([
            'https://api.stripe.com/v1/customers' => Http::response(['id' => 'cus_stripe_bind_1'], 200),
            'https://api.stripe.com/v1/checkout/sessions' => Http::response([
                'id' => 'cs_test_setup_001',
                'url' => 'https://checkout.stripe.com/c/pay/cs_test_setup_001',
            ], 200),
            'https://api.stripe.com/v1/checkout/sessions/cs_test_setup_001*' => function () {
                $co = SubscriptionCheckout::where('gateway', 'STRIPE')->latest('id')->first();
                return Http::response([
                    'id' => 'cs_test_setup_001',
                    'status' => 'complete',
                    'customer' => 'cus_stripe_bind_1',
                    'currency' => 'eur',
                    'metadata' => ['reference' => $co->reference],
                    'setup_intent' => [
                        'status' => 'succeeded',
                        'payment_method' => [
                            'id' => 'pm_stripe_bound_001',
                            'card' => ['brand' => 'visa', 'last4' => '4242'],
                        ],
                    ],
                ], 200);
            },
            'https://api.stripe.com/v1/payment_intents' => Http::response([
                'id' => 'pi_offsession_001',
                'status' => 'succeeded',
                'amount' => 299,
            ], 200),

            'https://api.paystack.co/transaction/initialize' => Http::response([
                'status' => true,
                'data' => [
                    'reference' => 'pst_sub_init',
                    'access_code' => 'acc_001',
                    'authorization_url' => 'https://checkout.paystack.com/sub001',
                ],
            ], 200),
            'https://api.paystack.co/transaction/verify/*' => function () {
                $co = SubscriptionCheckout::where('gateway', 'PAYSTACK')->latest('id')->first();
                return Http::response([
                    'status' => true,
                    'data' => [
                        'status' => 'success',
                        'amount' => 100,
                        'currency' => 'EUR',
                        'reference' => $co->reference,
                        'authorization' => [
                            'authorization_code' => 'AUTH_paystack_bound_001',
                            'reusable' => true,
                            'brand' => 'mastercard',
                            'last4' => '5100',
                        ],
                        'customer' => [
                            'customer_code' => 'CUS_pst_001',
                            'email' => 'lagos@example.com',
                        ],
                    ],
                ], 200);
            },
            'https://api.paystack.co/refund' => Http::response([
                'status' => true,
                'data' => ['id' => 1002, 'amount' => 100],
            ], 200),
            'https://api.paystack.co/transaction/charge_authorization' => Http::response([
                'status' => true,
                'data' => [
                    'status' => 'success',
                    'reference' => 'pst_trial_charged_001',
                    'amount' => 499,
                ],
            ], 200),
        ]);

        // Complete Stripe trial bind
        $this->actingAs($stripeArtisan)->post('/subscription', [
            'tier' => Subscription::TIER_STANDARD_VENDOR,
            'plan_interval' => 'MONTHLY',
            'gateway' => 'STRIPE',
        ])->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_setup_001');

        $stripeCo = SubscriptionCheckout::where('user_id', $stripeArtisan->id)->firstOrFail();
        $this->actingAs($stripeArtisan)->get(route('subscription.callback', [
            'reference' => $stripeCo->reference,
            'session_id' => 'cs_test_setup_001',
        ]))->assertRedirect(route('subscription.show'));

        // Complete Paystack trial bind
        $this->actingAs($paystackArtisan)->post('/subscription', [
            'tier' => Subscription::TIER_PRO_BUSINESS,
            'plan_interval' => 'MONTHLY',
            'gateway' => 'PAYSTACK',
        ])->assertRedirect('https://checkout.paystack.com/sub001');

        $paystackCo = SubscriptionCheckout::where('user_id', $paystackArtisan->id)->firstOrFail();
        $this->actingAs($paystackArtisan)->get(route('subscription.callback', [
            'reference' => $paystackCo->reference,
            'trxref' => $paystackCo->reference,
        ]))->assertRedirect(route('subscription.show'));

        $stripeSub = $stripeArtisan->subscriptions()->firstOrFail();
        $paystackSub = $paystackArtisan->subscriptions()->firstOrFail();

        $this->assertEquals('pm_stripe_bound_001', $stripeSub->gateway_payment_method_token);
        $this->assertEquals('AUTH_paystack_bound_001', $paystackSub->gateway_payment_method_token);
        $this->assertNull($stripeSub->trial_charged_at);
        $this->assertNull($paystackSub->trial_charged_at);
        $this->assertFalse((bool) $stripeProfile->fresh()->is_featured);
        $this->assertTrue((bool) $paystackProfile->fresh()->is_featured);

        // Travel past 3-day trial and execute scheduled charge command
        $this->travel(4)->days();

        $this->artisan('subscriptions:charge-due-trials')->assertExitCode(0);

        $this->assertNotNull($stripeSub->fresh()->trial_charged_at);
        $this->assertNotNull($paystackSub->fresh()->trial_charged_at);
        $this->assertEquals('ACTIVE', $stripeSub->fresh()->status);
        $this->assertEquals('ACTIVE', $paystackSub->fresh()->status);

        Http::assertSent(function ($request) {
            if (! str_contains($request->url(), 'api.stripe.com/v1/checkout/sessions') || $request->method() !== 'POST') {
                return false;
            }
            $data = $request->data();
            return ($data['allowed_payment_method_types'][0] ?? $data['allowed_payment_method_types[0]'] ?? null) === 'card'
                && ! array_key_exists('payment_method_types', $data)
                && ! array_key_exists('payment_method_types[0]', $data);
        });
    }

    public function test_failed_trial_end_charge_marks_subscription_past_due_and_disables_featured(): void
    {
        $artisan = User::factory()->create(['role' => 'ARTISAN', 'email_verified_at' => now()]);
        $profile = ArtisanProfile::create([
            'user_id' => $artisan->id,
            'business_name' => 'Adire Fashion Hub',
            'slug' => 'adire-fashion-hub',
            'city' => 'Berlin',
            'kyc_status' => 'APPROVED',
            'is_featured' => true,
        ]);

        $sub = Subscription::create([
            'user_id' => $artisan->id,
            'tier' => Subscription::TIER_PRO_BUSINESS,
            'region' => 'EUR',
            'gateway' => 'FLUTTERWAVE',
            'gateway_payment_method_token' => 'flw-expired-card',
            'gateway_customer_email' => 'adire@example.com',
            'stripe_subscription_id' => 'flw_sub_pastdue_test',
            'plan_interval' => 'MONTHLY',
            'status' => 'ACTIVE',
            'current_period_start' => now()->subDays(4),
            'current_period_end' => now()->addDays(26),
            'trial_ends_at' => now()->subHour(),
            'next_charge_amount' => 4.99,
            'trial_charged_at' => null,
        ]);

        Http::fake([
            'https://api.flutterwave.com/v3/tokenized-charges' => Http::response([
                'status' => 'error',
                'message' => 'Insufficient funds on bound card.',
            ], 400),
        ]);

        $this->artisan('subscriptions:charge-due-trials')->assertExitCode(0);

        $this->assertEquals('PAST_DUE', $sub->fresh()->status);
        $this->assertNull($sub->fresh()->trial_charged_at);
        $this->assertFalse((bool) $profile->fresh()->is_featured);
    }

    public function test_artisan_can_upgrade_after_verified_checkout_and_cancel_subscription(): void
    {
        $artisan = User::factory()->create(['role' => 'ARTISAN', 'email_verified_at' => now()]);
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

        Http::fake([
            'https://api.paystack.co/transaction/initialize' => Http::response([
                'status' => true,
                'data' => [
                    'reference' => 'pst_upgrade_001',
                    'authorization_url' => 'https://checkout.paystack.com/upgrade001',
                ],
            ], 200),
            'https://api.paystack.co/transaction/verify/*' => function () {
                $co = SubscriptionCheckout::where('gateway', 'PAYSTACK')->latest('id')->first();
                return Http::response([
                    'status' => true,
                    'data' => [
                        'status' => 'success',
                        'amount' => 4499,
                        'currency' => 'EUR',
                        'reference' => $co->reference,
                        'authorization' => [
                            'authorization_code' => 'AUTH_annual_001',
                            'reusable' => true,
                            'brand' => 'visa',
                            'last4' => '1111',
                        ],
                        'customer' => ['customer_code' => 'CUS_annual_1', 'email' => 'jollof@example.com'],
                    ],
                ], 200);
            },
        ]);

        $this->actingAs($artisan)->post('/subscription', [
            'tier' => Subscription::TIER_PRO_BUSINESS,
            'plan_interval' => 'ANNUAL',
            'gateway' => 'PAYSTACK',
        ])->assertRedirect('https://checkout.paystack.com/upgrade001');

        $co = SubscriptionCheckout::where('user_id', $artisan->id)->firstOrFail();

        $this->actingAs($artisan)->get(route('subscription.callback', [
            'reference' => $co->reference,
            'trxref' => $co->reference,
        ]))->assertRedirect(route('subscription.show'));

        $this->assertDatabaseHas('subscriptions', [
            'user_id' => $artisan->id,
            'tier' => Subscription::TIER_PRO_BUSINESS,
            'plan_interval' => 'ANNUAL',
            'status' => 'ACTIVE',
        ]);
        $this->assertTrue((bool) $profile->fresh()->is_featured);

        // Cancel anytime
        $this->actingAs($artisan)->post('/subscription/cancel')->assertRedirect();

        $this->assertDatabaseHas('subscriptions', [
            'user_id' => $artisan->id,
            'status' => 'CANCELED',
        ]);
        $this->assertFalse((bool) $profile->fresh()->is_featured);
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
        $this->assertDatabaseMissing('subscriptions', ['user_id' => $client->id]);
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
                        && $pro['is_standard'] === false
                        && $pro['subscription_tier'] === Subscription::TIER_PRO_BUSINESS
                        && $standard !== null
                        && $standard['is_pro'] === false
                        && $standard['is_standard'] === true
                        && $standard['subscription_tier'] === Subscription::TIER_STANDARD_VENDOR;
                })
            );
    }

    public function test_explore_orders_artisans_by_pro_then_standard_then_normal_tier(): void
    {
        $normalUser = User::factory()->create(['role' => 'ARTISAN', 'email_verified_at' => now()]);
        $standardUser = User::factory()->create(['role' => 'ARTISAN', 'email_verified_at' => now()]);
        $proUser = User::factory()->create(['role' => 'ARTISAN', 'email_verified_at' => now()]);

        Subscription::create([
            'user_id' => $standardUser->id,
            'tier' => Subscription::TIER_STANDARD_VENDOR,
            'region' => 'EUR',
            'gateway' => 'STRIPE',
            'stripe_subscription_id' => 'sub_std_order_001',
            'plan_interval' => 'MONTHLY',
            'status' => 'ACTIVE',
            'current_period_start' => now(),
            'current_period_end' => now()->addMonth(),
        ]);

        Subscription::create([
            'user_id' => $proUser->id,
            'tier' => Subscription::TIER_PRO_BUSINESS,
            'region' => 'EUR',
            'gateway' => 'STRIPE',
            'stripe_subscription_id' => 'sub_pro_order_001',
            'plan_interval' => 'MONTHLY',
            'status' => 'ACTIVE',
            'current_period_start' => now(),
            'current_period_end' => now()->addMonth(),
        ]);

        // Deliberately give the Normal (unsubscribed) artisan the highest rating and is_featured = true
        ArtisanProfile::create([
            'user_id' => $normalUser->id,
            'business_name' => 'Zulu Normal Shop',
            'slug' => 'zulu-normal-shop',
            'city' => 'OrderCity',
            'country' => 'France',
            'country_code' => 'FR',
            'currency' => 'EUR',
            'average_rating' => 5.0,
            'total_reviews' => 50,
            'kyc_status' => 'APPROVED',
            'is_featured' => true,
            'is_active' => true,
        ]);

        ArtisanProfile::create([
            'user_id' => $standardUser->id,
            'business_name' => 'Alpha Standard Shop',
            'slug' => 'alpha-standard-shop',
            'city' => 'OrderCity',
            'country' => 'France',
            'country_code' => 'FR',
            'currency' => 'EUR',
            'average_rating' => 3.5,
            'total_reviews' => 2,
            'kyc_status' => 'APPROVED',
            'is_featured' => false,
            'is_active' => true,
        ]);

        ArtisanProfile::create([
            'user_id' => $proUser->id,
            'business_name' => 'Beta Pro Shop',
            'slug' => 'beta-pro-shop',
            'city' => 'OrderCity',
            'country' => 'France',
            'country_code' => 'FR',
            'currency' => 'EUR',
            'average_rating' => 4.0,
            'total_reviews' => 5,
            'kyc_status' => 'APPROVED',
            'is_featured' => true,
            'is_active' => true,
        ]);

        $this->get('/explore?city=OrderCity')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Explore')
                ->where('artisans', function ($artisans) {
                    $slugs = collect($artisans)->pluck('slug')->values()->all();

                    return $slugs === [
                        'beta-pro-shop',
                        'alpha-standard-shop',
                        'zulu-normal-shop',
                    ];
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

        $this->assertDatabaseMissing('subscriptions', ['user_id' => $artisan->id]);
    }

    public function test_due_active_subscriptions_renew_when_current_period_end_passes_across_all_gateways(): void
    {
        PlatformSetting::set('stripe_secret_key', 'sk_test_stripe_renew_123');
        PlatformSetting::set('paystack_secret_key', 'sk_test_paystack_renew_123');
        PlatformSetting::set('flutterwave_secret_key', 'FLWSECK_TEST_renew_123');

        Http::fake([
            'https://api.stripe.com/v1/payment_intents' => Http::response([
                'id' => 'pi_renew_001',
                'status' => 'succeeded',
                'amount' => 299,
            ], 200),
            'https://api.paystack.co/transaction/charge_authorization' => Http::response([
                'status' => true,
                'data' => [
                    'status' => 'success',
                    'reference' => 'pst_renew_001',
                    'amount' => 4499,
                ],
            ], 200),
            'https://api.flutterwave.com/v3/tokenized-charges' => Http::response([
                'status' => 'success',
                'data' => [
                    'id' => 881122,
                    'status' => 'successful',
                    'amount' => 4.99,
                ],
            ], 200),
        ]);

        $stripeUser = User::factory()->create(['role' => 'ARTISAN', 'email_verified_at' => now()]);
        $paystackUser = User::factory()->create(['role' => 'ARTISAN', 'email_verified_at' => now()]);
        $flwUser = User::factory()->create(['role' => 'ARTISAN', 'email_verified_at' => now()]);
        $futureUser = User::factory()->create(['role' => 'ARTISAN', 'email_verified_at' => now()]);
        $canceledUser = User::factory()->create(['role' => 'ARTISAN', 'email_verified_at' => now()]);

        $stripeSub = Subscription::create([
            'user_id' => $stripeUser->id,
            'tier' => Subscription::TIER_STANDARD_VENDOR,
            'region' => 'EUR',
            'gateway' => 'STRIPE',
            'gateway_customer_id' => 'cus_renew_01',
            'gateway_payment_method_token' => 'pm_renew_01',
            'stripe_subscription_id' => 'sub_renew_01',
            'plan_interval' => 'MONTHLY',
            'status' => 'ACTIVE',
            'current_period_start' => now()->subMonth(),
            'current_period_end' => now()->subMinute(),
            'trial_charged_at' => now()->subDays(27),
            'next_charge_amount' => 2.09, // discounted trial should normalize to €2.99 on renewal
        ]);

        $paystackSub = Subscription::create([
            'user_id' => $paystackUser->id,
            'tier' => Subscription::TIER_PRO_BUSINESS,
            'region' => 'EUR',
            'gateway' => 'PAYSTACK',
            'gateway_payment_method_token' => 'AUTH_renew_02',
            'gateway_customer_email' => $paystackUser->email,
            'stripe_subscription_id' => 'sub_renew_02',
            'plan_interval' => 'ANNUAL',
            'status' => 'ACTIVE',
            'current_period_start' => now()->subYear(),
            'current_period_end' => now()->subHours(2),
            'next_charge_amount' => 44.99,
        ]);

        $flwSub = Subscription::create([
            'user_id' => $flwUser->id,
            'tier' => Subscription::TIER_PRO_BUSINESS,
            'region' => 'EUR',
            'gateway' => 'FLUTTERWAVE',
            'gateway_payment_method_token' => 'flw-tok-03',
            'gateway_customer_email' => $flwUser->email,
            'stripe_subscription_id' => 'sub_renew_03',
            'plan_interval' => 'MONTHLY',
            'status' => 'ACTIVE',
            'current_period_start' => now()->subMonth(),
            'current_period_end' => now()->subMinutes(10),
            'next_charge_amount' => 4.99,
        ]);

        $futureEnd = now()->addDays(10);
        $futureSub = Subscription::create([
            'user_id' => $futureUser->id,
            'tier' => Subscription::TIER_STANDARD_VENDOR,
            'region' => 'EUR',
            'gateway' => 'STRIPE',
            'gateway_customer_id' => 'cus_future',
            'gateway_payment_method_token' => 'pm_future',
            'stripe_subscription_id' => 'sub_future_01',
            'plan_interval' => 'MONTHLY',
            'status' => 'ACTIVE',
            'current_period_start' => now()->subDays(20),
            'current_period_end' => $futureEnd,
            'next_charge_amount' => 2.99,
        ]);

        $canceledSub = Subscription::create([
            'user_id' => $canceledUser->id,
            'tier' => Subscription::TIER_STANDARD_VENDOR,
            'region' => 'EUR',
            'gateway' => 'STRIPE',
            'gateway_customer_id' => 'cus_cancel',
            'gateway_payment_method_token' => 'pm_cancel',
            'stripe_subscription_id' => 'sub_cancel_01',
            'plan_interval' => 'MONTHLY',
            'status' => 'CANCELED',
            'current_period_start' => now()->subMonth(),
            'current_period_end' => now()->subDay(),
            'canceled_at' => now()->subDays(5),
            'next_charge_amount' => 2.99,
        ]);

        $this->artisan('subscriptions:renew-due')->assertExitCode(0);

        $stripeSub->refresh();
        $paystackSub->refresh();
        $flwSub->refresh();
        $futureSub->refresh();
        $canceledSub->refresh();

        $this->assertTrue($stripeSub->current_period_end->isAfter(now()->addDays(25)));
        $this->assertEquals('pi_renew_001', $stripeSub->stripe_subscription_id);
        $this->assertEquals(2.99, (float) $stripeSub->next_charge_amount);

        $this->assertTrue($paystackSub->current_period_end->isAfter(now()->addMonths(11)));
        $this->assertEquals('pst_renew_001', $paystackSub->stripe_subscription_id);

        $this->assertTrue($flwSub->current_period_end->isAfter(now()->addDays(25)));
        $this->assertEquals('881122', $flwSub->stripe_subscription_id);

        $this->assertEquals($futureEnd->timestamp, $futureSub->current_period_end->timestamp);
        $this->assertEquals('CANCELED', $canceledSub->status);

        // Idempotent second run should not send any additional gateway charge requests
        Http::assertSentCount(3);
        $this->artisan('subscriptions:renew-due')->assertExitCode(0);
        Http::assertSentCount(3);
    }

    public function test_failed_period_renewal_marks_subscription_past_due_and_disables_featured(): void
    {
        PlatformSetting::set('stripe_secret_key', 'sk_test_stripe_fail_123');

        Http::fake([
            'https://api.stripe.com/v1/payment_intents' => Http::response([
                'error' => ['message' => 'Your card has insufficient funds.'],
            ], 402),
        ]);

        $artisan = User::factory()->create(['role' => 'ARTISAN', 'email_verified_at' => now()]);
        $profile = ArtisanProfile::create([
            'user_id' => $artisan->id,
            'business_name' => 'Kente Bespoke Tailors',
            'slug' => 'kente-bespoke-tailors',
            'city' => 'Amsterdam',
            'kyc_status' => 'APPROVED',
            'is_featured' => true,
        ]);

        $sub = Subscription::create([
            'user_id' => $artisan->id,
            'tier' => Subscription::TIER_PRO_BUSINESS,
            'region' => 'EUR',
            'gateway' => 'STRIPE',
            'gateway_customer_id' => 'cus_fail_01',
            'gateway_payment_method_token' => 'pm_fail_01',
            'stripe_subscription_id' => 'sub_fail_01',
            'plan_interval' => 'MONTHLY',
            'status' => 'ACTIVE',
            'current_period_start' => now()->subMonth(),
            'current_period_end' => now()->subHour(),
            'next_charge_amount' => 4.99,
        ]);

        $this->artisan('subscriptions:renew-due')->assertExitCode(0);

        $this->assertEquals('PAST_DUE', $sub->fresh()->status);
        $this->assertFalse((bool) $profile->fresh()->is_featured);
    }

    public function test_active_subscriber_does_not_default_to_or_resubscribe_to_current_plan(): void
    {
        $artisan = User::factory()->create(['role' => 'ARTISAN', 'email_verified_at' => now()]);

        Subscription::create([
            'user_id' => $artisan->id,
            'tier' => Subscription::TIER_STANDARD_VENDOR,
            'region' => 'EUR',
            'gateway' => 'STRIPE',
            'gateway_customer_id' => 'cus_cur_01',
            'gateway_payment_method_token' => 'pm_cur_01',
            'stripe_subscription_id' => 'sub_cur_01',
            'plan_interval' => 'MONTHLY',
            'status' => 'ACTIVE',
            'current_period_start' => now(),
            'current_period_end' => now()->addMonth(),
            'next_charge_amount' => 2.99,
        ]);

        // Even with ?interval=MONTHLY&tier=STANDARD_VENDOR, show page selects PRO_BUSINESS upgrade option
        $this->actingAs($artisan)
            ->get('/subscription?interval=MONTHLY&tier=STANDARD_VENDOR')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Subscription/Show')
                ->where('initialTier', Subscription::TIER_PRO_BUSINESS)
                ->where('initialInterval', 'MONTHLY')
            );

        // Posting the exact active tier & interval returns validation error without hitting gateway
        $this->actingAs($artisan)
            ->post('/subscription', [
                'tier' => Subscription::TIER_STANDARD_VENDOR,
                'plan_interval' => 'MONTHLY',
                'gateway' => 'STRIPE',
            ])
            ->assertSessionHasErrors('tier');
    }

    public function test_no_waitlist_or_launch_discount_is_applied_to_vendor_subscriptions(): void
    {
        $artisan = User::factory()->create([
            'role' => 'ARTISAN',
            'email' => 'nodiscount@example.com',
            'email_verified_at' => now(),
        ]);

        \App\Models\WaitlistEntry::create([
            'email' => 'nodiscount@example.com',
            'city' => 'Paris, France',
            'role_interest' => 'ARTISAN',
            'referral_code' => 'DP-NODISC',
            'discount_redeemed' => false,
        ]);

        $this->actingAs($artisan)
            ->get('/subscription')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Subscription/Show')
                ->where('hasWaitlistDiscount', false)
                ->where('couponCode', null)
            );

        Http::fake([
            'https://api.paystack.co/transaction/initialize' => Http::response([
                'status' => true,
                'data' => [
                    'reference' => 'pst_full_001',
                    'authorization_url' => 'https://checkout.paystack.com/full001',
                ],
            ], 200),
        ]);

        $this->actingAs($artisan)->post('/subscription', [
            'tier' => Subscription::TIER_PRO_BUSINESS,
            'plan_interval' => 'ANNUAL',
            'gateway' => 'PAYSTACK',
        ])->assertRedirect('https://checkout.paystack.com/full001');

        $checkout = SubscriptionCheckout::where('user_id', $artisan->id)->firstOrFail();
        $this->assertEquals(44.99, (float) $checkout->amount);
        $this->assertFalse((bool) $checkout->redeem_waitlist);
    }
}
