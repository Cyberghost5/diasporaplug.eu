<?php

namespace Tests\Feature;

use App\Models\ArtisanProfile;
use App\Models\Booking;
use App\Models\Category;
use App\Models\PlatformSetting;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    public function test_admin_can_switch_active_gateway_to_paystack(): void
    {
        $response = $this->actingAs($this->admin)->post('/admin/settings/gateways', [
            'active_payment_gateway' => 'PAYSTACK',
            'paystack_enabled' => true,
            'stripe_enabled' => true,
            'flutterwave_enabled' => true,
            'paystack_public_key' => 'pk_test_paystack_mock_123',
            'paystack_secret_key' => 'sk_test_paystack_mock_456',
        ]);

        $response->assertSessionHas('status');

        $this->assertEquals('PAYSTACK', PlatformSetting::getActiveGateway());
        $this->assertEquals('pk_test_paystack_mock_123', PlatformSetting::get('paystack_public_key'));
        $this->assertEquals('sk_test_paystack_mock_456', PlatformSetting::get('paystack_secret_key'));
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

    public function test_checkout_defaults_to_active_gateway(): void
    {
        PlatformSetting::set('active_payment_gateway', 'PAYSTACK');

        $response = $this->actingAs($this->client)->post('/bookings', [
            'service_id' => $this->service->id,
            'scheduled_start_at' => Carbon::now()->addDays(2)->toDateTimeString(),
            'service_address' => '20 Rue de Belleville, Paris',
        ]);

        $booking = Booking::where('client_id', $this->client->id)->first();
        $this->assertNotNull($booking);

        $transaction = Transaction::where('booking_id', $booking->id)->first();
        $this->assertNotNull($transaction);
        $this->assertEquals('PAYSTACK', $transaction->gateway);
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
        PlatformSetting::set('active_payment_gateway', 'PAYSTACK');

        $this->actingAs($this->client)->post('/bookings', [
            'service_id' => $this->service->id,
            'scheduled_start_at' => Carbon::now()->addDays(2)->toDateTimeString(),
            'service_address' => '20 Rue de Belleville, Paris',
            'gateway' => 'PAYSTACK',
        ]);

        $booking = Booking::where('client_id', $this->client->id)->first();

        // Artisan declines
        $response = $this->actingAs($this->artisanUser)->post("/artisan/orders/{$booking->booking_reference}/respond", [
            'action' => 'DECLINE',
        ]);

        $response->assertSessionHas('status');

        $refundTx = Transaction::where('booking_id', $booking->id)
            ->where('type', 'REFUND')
            ->first();

        $this->assertNotNull($refundTx);
        $this->assertEquals('PAYSTACK', $refundTx->gateway);
        $this->assertEquals('SUCCEEDED', $refundTx->status);
    }
}
