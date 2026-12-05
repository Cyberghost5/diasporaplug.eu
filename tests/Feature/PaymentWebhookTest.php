<?php

namespace Tests\Feature;

use App\Models\ArtisanProfile;
use App\Models\Booking;
use App\Models\Category;
use App\Models\PlatformSetting;
use App\Models\Service;
use App\Models\Subscription;
use App\Models\SubscriptionCheckout;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PaymentWebhookTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $client;
    protected User $artisanUser;
    protected ArtisanProfile $artisanProfile;
    protected Service $service;

    protected function setUp(): void
    {
        parent::setUp();

        PlatformSetting::set('stripe_secret_key', 'sk_test_stripe_wh_123');
        PlatformSetting::set('stripe_webhook_secret', 'whsec_test_stripe_secret_123');
        PlatformSetting::set('paystack_secret_key', 'sk_test_paystack_wh_123');
        PlatformSetting::set('flutterwave_secret_key', 'FLWSECK_TEST_wh_123');
        PlatformSetting::set('flutterwave_webhook_hash', 'flw_wh_secret_hash_123');

        $this->admin = User::factory()->create([
            'role' => 'ADMIN',
            'email_verified_at' => now(),
        ]);

        $this->client = User::factory()->create([
            'role' => 'CLIENT',
            'email_verified_at' => now(),
        ]);

        $this->artisanUser = User::factory()->create([
            'role' => 'ARTISAN',
            'email_verified_at' => now(),
        ]);

        $this->artisanProfile = ArtisanProfile::create([
            'user_id' => $this->artisanUser->id,
            'business_name' => 'Webhook Chef Studio',
            'slug' => 'webhook-chef-studio',
            'city' => 'Paris',
            'country' => 'France',
            'kyc_status' => 'APPROVED',
            'hourly_rate' => 50,
            'member_discount_rate' => 45,
            'stripe_connect_id' => 'acct_wh_test_01',
        ]);

        $category = Category::create([
            'name' => 'Cooks & Catering',
            'slug' => 'cooks',
            'is_active' => true,
        ]);

        $this->service = Service::create([
            'artisan_profile_id' => $this->artisanProfile->id,
            'category_id' => $category->id,
            'title' => 'Private Suya Tasting',
            'price_amount' => 100,
            'currency' => 'EUR',
            'duration' => '2 hours',
            'duration_minutes' => 120,
        ]);
    }

    protected function createPendingBooking(string $reference, string $gateway, float $total = 110.0): Booking
    {
        $booking = Booking::create([
            'booking_reference' => $reference,
            'client_id' => $this->client->id,
            'artisan_profile_id' => $this->artisanProfile->id,
            'service_id' => $this->service->id,
            'scheduled_start_at' => Carbon::now()->addDays(2),
            'scheduled_end_at' => Carbon::now()->addDays(2)->addHours(2),
            'service_address' => '15 Rue de Belleville, Paris',
            'subtotal_amount' => 100,
            'platform_fee_amount' => $total - 100,
            'total_amount' => $total,
            'currency' => 'EUR',
            'status' => 'PENDING_PAYMENT',
        ]);

        Transaction::create([
            'booking_id' => $booking->id,
            'artisan_profile_id' => $this->artisanProfile->id,
            'type' => 'ESCROW_HOLD',
            'amount' => $total,
            'currency' => 'EUR',
            'gateway' => $gateway,
            'gateway_reference' => $reference,
            'status' => 'PENDING',
        ]);

        return $booking;
    }

    protected function signStripePayload(string $payload, string $secret = 'whsec_test_stripe_secret_123'): string
    {
        $timestamp = time();
        $sig = hash_hmac('sha256', $timestamp . '.' . $payload, $secret);
        return "t={$timestamp},v1={$sig}";
    }

    public function test_webhooks_reject_invalid_signatures(): void
    {
        $this->postJson(route('webhooks.stripe'), ['type' => 'checkout.session.completed'], [
            'Stripe-Signature' => 't=123,v1=bad',
        ])->assertStatus(401);

        $this->postJson(route('webhooks.paystack'), ['event' => 'charge.success'], [
            'x-paystack-signature' => 'invalid_sig',
        ])->assertStatus(401);

        $this->postJson(route('webhooks.flutterwave'), ['event' => 'charge.completed'], [
            'verif-hash' => 'wrong_hash',
        ])->assertStatus(401);
    }

    public function test_stripe_webhook_confirms_booking_idempotently_and_updates_connect_account(): void
    {
        Http::fake([
            'https://api.stripe.com/v1/checkout/sessions/cs_wh_001*' => Http::response([
                'id' => 'cs_wh_001',
                'status' => 'complete',
                'payment_status' => 'paid',
                'amount_total' => 11000,
                'currency' => 'eur',
                'payment_intent' => 'pi_wh_001',
            ], 200),
        ]);

        $booking = $this->createPendingBooking('DP-STRWH01', 'STRIPE', 110.0);

        $payload = json_encode([
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'id' => 'cs_wh_001',
                    'metadata' => ['reference' => 'DP-STRWH01'],
                ],
            ],
        ]);

        $this->call('POST', route('webhooks.stripe'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => $this->signStripePayload($payload),
        ], $payload)->assertStatus(200);

        // Second delivery must stay idempotent
        $this->call('POST', route('webhooks.stripe'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => $this->signStripePayload($payload),
        ], $payload)->assertStatus(200);

        $booking->refresh();
        $this->assertEquals('PENDING_ACCEPTANCE', $booking->status);
        $this->assertEquals(1, Transaction::where('booking_id', $booking->id)->where('status', 'SUCCEEDED')->count());

        // Express Connect account.updated webhook
        $accountPayload = json_encode([
            'type' => 'account.updated',
            'data' => [
                'object' => [
                    'id' => 'acct_wh_test_01',
                    'payouts_enabled' => true,
                    'details_submitted' => true,
                ],
            ],
        ]);

        $this->call('POST', route('webhooks.stripe'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => $this->signStripePayload($accountPayload),
        ], $accountPayload)->assertStatus(200);

        $this->artisanProfile->refresh();
        $this->assertTrue($this->artisanProfile->stripe_payouts_enabled);
    }

    public function test_paystack_webhook_activates_pending_subscription_checkout(): void
    {
        Http::fake([
            'https://api.paystack.co/transaction/verify/sub_pst_wh_001' => Http::response([
                'status' => true,
                'data' => [
                    'status' => 'success',
                    'reference' => 'sub_pst_wh_001',
                    'amount' => 100,
                    'currency' => 'EUR',
                    'authorization' => [
                        'authorization_code' => 'AUTH_wh_999',
                        'reusable' => true,
                        'brand' => 'visa',
                        'last4' => '4081',
                    ],
                    'customer' => [
                        'customer_code' => 'CUS_wh_999',
                        'email' => $this->artisanUser->email,
                    ],
                ],
            ], 200),
            'https://api.paystack.co/refund' => Http::response([
                'status' => true,
                'data' => ['id' => 777, 'amount' => 100],
            ], 200),
        ]);

        $checkout = SubscriptionCheckout::create([
            'reference' => 'sub_pst_wh_001',
            'user_id' => $this->artisanUser->id,
            'tier' => Subscription::TIER_PRO_BUSINESS,
            'plan_interval' => 'MONTHLY',
            'gateway' => 'PAYSTACK',
            'is_trial' => true,
            'trial_days' => 3,
            'amount' => 4.99,
            'verification_amount' => 1.00,
            'currency' => 'EUR',
            'status' => 'PENDING',
        ]);

        $payload = json_encode([
            'event' => 'charge.success',
            'data' => [
                'reference' => 'sub_pst_wh_001',
            ],
        ]);
        $signature = hash_hmac('sha512', $payload, 'sk_test_paystack_wh_123');

        $this->call('POST', route('webhooks.paystack'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_PAYSTACK_SIGNATURE' => $signature,
        ], $payload)->assertStatus(200);

        $checkout->refresh();
        $this->assertEquals('COMPLETED', $checkout->status);
        $this->assertDatabaseHas('subscriptions', [
            'user_id' => $this->artisanUser->id,
            'tier' => Subscription::TIER_PRO_BUSINESS,
            'gateway' => 'PAYSTACK',
            'gateway_payment_method_token' => 'AUTH_wh_999',
            'status' => 'ACTIVE',
        ]);
    }

    public function test_flutterwave_webhook_verifies_and_confirms_booking(): void
    {
        Http::fake([
            'https://api.flutterwave.com/v3/transactions/998877/verify*' => Http::response([
                'status' => 'success',
                'data' => [
                    'id' => 998877,
                    'tx_ref' => 'DP-FLWWH01',
                    'status' => 'successful',
                    'amount' => 110,
                    'currency' => 'EUR',
                ],
            ], 200),
        ]);

        $booking = $this->createPendingBooking('DP-FLWWH01', 'FLUTTERWAVE', 110.0);

        $payload = json_encode([
            'event' => 'charge.completed',
            'data' => [
                'id' => 998877,
                'tx_ref' => 'DP-FLWWH01',
                'status' => 'successful',
            ],
        ]);

        $this->call('POST', route('webhooks.flutterwave'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_VERIF_HASH' => 'flw_wh_secret_hash_123',
        ], $payload)->assertStatus(200);

        $booking->refresh();
        $this->assertEquals('PENDING_ACCEPTANCE', $booking->status);
        $this->assertEquals('SUCCEEDED', $booking->transactions()->first()->status);
    }

    public function test_admin_settings_exposes_webhook_urls_and_saves_flutterwave_hash(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.settings.gateways'), [
                'active_payment_gateway' => 'STRIPE',
                'flutterwave_webhook_hash' => 'new_flw_hash_secret_789',
            ])
            ->assertRedirect();

        $this->assertEquals('new_flw_hash_secret_789', PlatformSetting::get('flutterwave_webhook_hash'));

        $this->actingAs($this->admin)
            ->get(route('admin.settings'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Settings')
                ->where('gateways.stripe.webhook_url', route('webhooks.stripe'))
                ->where('gateways.paystack.webhook_url', route('webhooks.paystack'))
                ->where('gateways.flutterwave.webhook_url', route('webhooks.flutterwave'))
            );
    }
}
