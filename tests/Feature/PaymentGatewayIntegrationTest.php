<?php

namespace Tests\Feature;

use App\Exceptions\PaymentGatewayException;
use App\Models\ArtisanProfile;
use App\Models\Booking;
use App\Models\Category;
use App\Models\PlatformSetting;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Payment\PaymentManager;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaymentGatewayIntegrationTest extends TestCase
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

        PlatformSetting::set('stripe_secret_key', 'sk_test_stripe_configured_123');
        PlatformSetting::set('paystack_secret_key', 'sk_test_paystack_configured_123');
        PlatformSetting::set('flutterwave_secret_key', 'FLWSECK_TEST_configured_123');

        Http::fake([
            'https://api.stripe.com/v1/checkout/sessions*' => Http::response([
                'id' => 'cs_test_stripe_001',
                'url' => 'https://checkout.stripe.com/pay/cs_test_stripe_001',
                'status' => 'complete',
                'payment_status' => 'paid',
                'amount_total' => 8800,
                'currency' => 'eur',
                'payment_intent' => 'pi_test_stripe_001',
            ], 200),
            'https://api.stripe.com/v1/refunds*' => Http::response([
                'id' => 're_test_stripe_001',
                'amount' => 8800,
            ], 200),
            'https://api.paystack.co/transaction/initialize' => Http::response([
                'status' => true,
                'data' => [
                    'reference' => 'pst_test_001',
                    'access_code' => 'acc_test_001',
                    'authorization_url' => 'https://checkout.paystack.com/test001',
                ],
            ], 200),
            'https://api.paystack.co/transaction/verify/*' => function ($request) {
                $parts = explode('/', parse_url($request->url(), PHP_URL_PATH));
                $ref = end($parts);
                return Http::response([
                    'status' => true,
                    'data' => [
                        'status' => 'success',
                        'reference' => $ref,
                        'amount' => 8800,
                        'currency' => 'EUR',
                    ],
                ], 200);
            },
            'https://api.paystack.co/refund' => Http::response([
                'status' => true,
                'data' => ['id' => 98765, 'amount' => 8800],
            ], 200),
            'https://api.flutterwave.com/v3/payments' => Http::response([
                'status' => 'success',
                'data' => ['link' => 'https://checkout.flutterwave.com/v3/test001'],
            ], 200),
            'https://api.flutterwave.com/v3/transactions/*/verify*' => function ($request) {
                $booking = Booking::latest('id')->first();
                return Http::response([
                    'status' => 'success',
                    'data' => [
                        'status' => 'successful',
                        'tx_ref' => $booking?->booking_reference,
                        'amount' => 88,
                        'currency' => 'EUR',
                        'id' => 123456,
                    ],
                ], 200);
            },
            'https://api.flutterwave.com/v3/transactions/*/refund' => Http::response([
                'status' => 'success',
                'data' => ['id' => 98765, 'amount_refunded' => 88],
            ], 200),
        ]);

        $category = Category::create([
            'name' => 'African Catering',
            'slug' => 'african-catering',
            'icon' => 'Utensils',
        ]);

        $this->admin = User::factory()->create([
            'email' => 'admin@diasporaplug.eu',
            'role' => 'ADMIN',
        ]);

        $this->client = User::factory()->create([
            'role' => 'CLIENT',
        ]);

        $this->artisanUser = User::factory()->create([
            'role' => 'ARTISAN',
        ]);

        $this->artisanProfile = ArtisanProfile::create([
            'user_id' => $this->artisanUser->id,
            'business_name' => 'Mama Put Paris',
            'slug' => 'mama-put-paris',
            'city' => 'Paris',
            'country' => 'France',
            'hourly_rate' => 45.00,
            'kyc_status' => 'APPROVED',
        ]);

        $this->service = Service::create([
            'artisan_profile_id' => $this->artisanProfile->id,
            'category_id' => $category->id,
            'title' => 'Egusi & Pounded Yam Buffet',
            'slug' => 'egusi-buffet',
            'price_amount' => 80,
            'duration' => '2 hours',
        ]);
    }

    public function test_admin_can_view_payment_settings_page(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/settings');

        $response->assertStatus(200);
    }

    public function test_admin_can_switch_active_gateway_between_stripe_and_flutterwave_and_hides_paystack(): void
    {
        $this->actingAs($this->admin)->post('/admin/settings/gateways', [
            'active_payment_gateway' => 'PAYSTACK',
        ])->assertSessionHasErrors('active_payment_gateway');

        $response = $this->actingAs($this->admin)->post('/admin/settings/gateways', [
            'active_payment_gateway' => 'FLUTTERWAVE',
            'stripe_enabled' => true,
            'flutterwave_enabled' => true,
        ]);

        $response->assertSessionHas('status');
        $this->assertEquals('FLUTTERWAVE', PlatformSetting::getActiveGateway());
    }

    public function test_admin_can_switch_active_gateway_to_flutterwave(): void
    {
        $response = $this->actingAs($this->admin)->post('/admin/settings/gateways', [
            'active_payment_gateway' => 'FLUTTERWAVE',
            'flutterwave_enabled' => true,
            'flutterwave_public_key' => 'FLWPUBK_TEST-12345',
            'flutterwave_secret_key' => 'FLWSECK_TEST-67890',
        ]);

        $response->assertSessionHas('status');

        $this->assertEquals('FLUTTERWAVE', PlatformSetting::getActiveGateway());
        $this->assertEquals('FLWPUBK_TEST-12345', PlatformSetting::get('flutterwave_public_key'));
        $this->assertEquals('FLWSECK_TEST-67890', PlatformSetting::get('flutterwave_secret_key'));
    }

    public function test_admin_can_configure_client_booking_fee_percent_and_checkout_applies_it(): void
    {
        // 1. Set client booking fee to 0%
        $this->actingAs($this->admin)->post('/admin/settings/gateways', [
            'active_payment_gateway' => 'STRIPE',
            'client_booking_fee_percent' => 0,
        ])->assertSessionHas('status');

        $this->assertEquals(0.0, PlatformSetting::getClientBookingFeePercent());

        $escrowService = app(\App\Services\EscrowBookingService::class);
        $zeroFeePricing = $escrowService->calculatePricing($this->client, $this->service);
        $this->assertEquals(0, $zeroFeePricing['platform_fee']);
        $this->assertEquals(80, $zeroFeePricing['total']);

        // 2. Set client booking fee to 5%
        $this->actingAs($this->admin)->post('/admin/settings/gateways', [
            'active_payment_gateway' => 'STRIPE',
            'client_booking_fee_percent' => 5,
        ])->assertSessionHas('status');

        $this->assertEquals(5.0, PlatformSetting::getClientBookingFeePercent());

        $fiveFeePricing = $escrowService->calculatePricing($this->client, $this->service);
        $this->assertEquals(4, $fiveFeePricing['platform_fee']); // 5% of 80 = 4
        $this->assertEquals(84, $fiveFeePricing['total']);

        // 3. Fractional booking fee preserves 2-decimal precision (e.g. 5% of €35 = €1.75)
        $oddPriceService = Service::create([
            'artisan_profile_id' => $this->artisanProfile->id,
            'category_id' => $this->service->category_id,
            'title' => 'Express Braids',
            'slug' => 'express-braids',
            'price_amount' => 35,
            'duration' => '1 hour',
        ]);

        $fractionalPricing = $escrowService->calculatePricing($this->client, $oddPriceService);
        $this->assertEquals(1.75, $fractionalPricing['platform_fee']);
        $this->assertEquals(36.75, $fractionalPricing['total']);
    }

    public function test_checkout_defaults_to_active_gateway(): void
    {
        PlatformSetting::set('active_payment_gateway', 'FLUTTERWAVE');

        $response = $this->actingAs($this->client)->post('/bookings', [
            'service_id' => $this->service->id,
            'scheduled_start_at' => Carbon::now()->addDays(2)->toDateTimeString(),
            'service_address' => '20 Rue de Belleville, Paris',
        ]);

        $booking = Booking::where('client_id', $this->client->id)->first();
        $this->assertNotNull($booking);

        $transaction = Transaction::where('booking_id', $booking->id)->first();
        $this->assertNotNull($transaction);
        $this->assertEquals('FLUTTERWAVE', $transaction->gateway);
        $this->assertNotNull($transaction->gateway_reference);
    }

    public function test_client_can_explicitly_select_flutterwave_at_checkout(): void
    {
        $response = $this->actingAs($this->client)->post('/bookings', [
            'service_id' => $this->service->id,
            'scheduled_start_at' => Carbon::now()->addDays(2)->toDateTimeString(),
            'service_address' => '20 Rue de Belleville, Paris',
            'gateway' => 'FLUTTERWAVE',
        ]);

        $booking = Booking::where('client_id', $this->client->id)->first();
        $this->assertNotNull($booking);

        $transaction = Transaction::where('booking_id', $booking->id)->first();
        $this->assertNotNull($transaction);
        $this->assertEquals('FLUTTERWAVE', $transaction->gateway);
    }

    public function test_client_can_explicitly_select_stripe_at_checkout(): void
    {
        PlatformSetting::set('active_payment_gateway', 'FLUTTERWAVE');

        $response = $this->actingAs($this->client)->post('/bookings', [
            'service_id' => $this->service->id,
            'scheduled_start_at' => Carbon::now()->addDays(2)->toDateTimeString(),
            'service_address' => '20 Rue de Belleville, Paris',
            'gateway' => 'STRIPE',
        ]);

        $booking = Booking::where('client_id', $this->client->id)->first();
        $this->assertNotNull($booking);

        $transaction = Transaction::where('booking_id', $booking->id)->first();
        $this->assertNotNull($transaction);
        $this->assertEquals('STRIPE', $transaction->gateway);
    }

    public function test_decline_refund_uses_same_gateway_as_original_transaction(): void
    {
        PlatformSetting::set('active_payment_gateway', 'FLUTTERWAVE');

        $this->actingAs($this->client)->post('/bookings', [
            'service_id' => $this->service->id,
            'scheduled_start_at' => Carbon::now()->addDays(2)->toDateTimeString(),
            'service_address' => '20 Rue de Belleville, Paris',
            'gateway' => 'FLUTTERWAVE',
        ]);

        $booking = Booking::where('client_id', $this->client->id)->first();
        $this->actingAs($this->client)->get(route('bookings.callback', [
            'reference' => $booking->booking_reference,
            'transaction_id' => 123456,
        ]));

        $booking->refresh();
        $this->assertEquals('PENDING_ACCEPTANCE', $booking->status);

        // Artisan declines
        $response = $this->actingAs($this->artisanUser)->post("/artisan/orders/{$booking->booking_reference}/respond", [
            'action' => 'DECLINE',
        ]);

        $response->assertSessionHas('status');

        $refundTx = Transaction::where('booking_id', $booking->id)
            ->where('type', 'REFUND')
            ->first();

        $this->assertNotNull($refundTx);
        $this->assertEquals('FLUTTERWAVE', $refundTx->gateway);
        $this->assertEquals('SUCCEEDED', $refundTx->status);
    }

    public function test_missing_api_keys_throw_exception_and_block_checkout_across_all_gateways(): void
    {
        PlatformSetting::set('stripe_secret_key', '');
        PlatformSetting::set('paystack_secret_key', '');
        PlatformSetting::set('flutterwave_secret_key', '');
        config()->set('services.stripe.secret', null);
        config()->set('services.paystack.secret_key', null);
        config()->set('services.flutterwave.secret_key', null);

        $manager = app(PaymentManager::class);

        foreach (['STRIPE', 'PAYSTACK', 'FLUTTERWAVE'] as $gateway) {
            try {
                $manager->initializePayment([
                    'amount' => 50,
                    'currency' => 'EUR',
                    'email' => $this->client->email,
                ], $gateway);
                $this->fail("Expected PaymentGatewayException for {$gateway} when API key is missing.");
            } catch (PaymentGatewayException $e) {
                $this->assertStringContainsString('API keys are not configured', $e->getMessage());
            }

            $response = $this->actingAs($this->client)->post('/bookings', [
                'service_id' => $this->service->id,
                'scheduled_start_at' => Carbon::now()->addDays(2)->toDateTimeString(),
                'service_address' => '20 Rue de Belleville, Paris',
                'gateway' => $gateway,
            ]);

            $response->assertSessionHasErrors('gateway');
        }

        // Placeholder keys must also be rejected cleanly
        PlatformSetting::set('stripe_secret_key', 'sk_test_placeholder_key');

        $placeholderResponse = $this->actingAs($this->client)->post('/bookings', [
            'service_id' => $this->service->id,
            'scheduled_start_at' => Carbon::now()->addDays(2)->toDateTimeString(),
            'service_address' => '20 Rue de Belleville, Paris',
            'gateway' => 'STRIPE',
        ]);

        $placeholderResponse->assertSessionHasErrors('gateway');
        $this->assertDatabaseCount('bookings', 0);
        $this->assertDatabaseCount('transactions', 0);
    }
}
