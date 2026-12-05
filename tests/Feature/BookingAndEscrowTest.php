<?php

namespace Tests\Feature;

use App\Models\ArtisanProfile;
use App\Models\Booking;
use App\Models\Category;
use App\Models\PlatformSetting;
use App\Models\Service;
use App\Models\Subscription;
use App\Models\Transaction;
use App\Models\User;
use App\Services\EscrowBookingService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BookingAndEscrowTest extends TestCase
{
    use RefreshDatabase;

    protected User $client;
    protected User $artisanUser;
    protected ArtisanProfile $artisanProfile;
    protected Category $category;
    protected Service $service;
    protected EscrowBookingService $escrowService;

    protected function setUp(): void
    {
        parent::setUp();

        PlatformSetting::set('stripe_secret_key', 'sk_test_stripe_configured_123');
        Http::fake([
            'https://api.stripe.com/v1/payment_intents*' => Http::response([
                'id' => 'pi_escrow_001',
                'client_secret' => 'pi_escrow_001_secret',
                'status' => 'succeeded',
            ], 200),
            'https://api.stripe.com/v1/refunds*' => Http::response([
                'id' => 're_escrow_001',
                'amount' => 11000,
            ], 200),
            'https://api.stripe.com/v1/transfers*' => Http::response([
                'id' => 'tr_escrow_001',
                'amount' => 10000,
            ], 200),
        ]);

        $this->escrowService = app(EscrowBookingService::class);

        // 1. Client user
        $this->client = User::create([
            'name' => 'Kemi Adebayo',
            'email' => 'kemi@example.com',
            'password' => 'password123',
            'role' => 'CLIENT',
            'preferred_currency' => 'EUR',
            'email_verified_at' => now(),
        ]);

        // 2. Artisan user & profile
        $this->artisanUser = User::create([
            'name' => 'Chef Kofi',
            'email' => 'chef.kofi@example.com',
            'password' => 'password123',
            'role' => 'ARTISAN',
            'preferred_currency' => 'EUR',
            'email_verified_at' => now(),
        ]);

        $this->artisanProfile = ArtisanProfile::create([
            'user_id' => $this->artisanUser->id,
            'business_name' => 'Chef Kofi Catering',
            'slug' => 'chef-kofi-catering',
            'city' => 'Paris',
            'country' => 'France',
            'kyc_status' => 'APPROVED',
            'hourly_rate' => 50,
            'member_discount_rate' => 42,
            'stripe_connect_id' => 'acct_test_kofi_01',
        ]);

        $this->category = Category::create([
            'name' => 'Cooks & Catering',
            'slug' => 'cooks',
            'starting_price' => 35,
        ]);

        $this->service = Service::create([
            'artisan_profile_id' => $this->artisanProfile->id,
            'category_id' => $this->category->id,
            'title' => 'In-Home Jollof & Suya Dinner Party',
            'price_amount' => 100,
            'currency' => 'EUR',
            'duration' => '2 hours',
            'duration_minutes' => 120,
            'pricing_type' => 'FIXED',
        ]);
    }

    public function test_pricing_calculation_for_non_subscriber_includes_10_percent_fee(): void
    {
        $pricing = $this->escrowService->calculatePricing($this->client, $this->service);

        $this->assertFalse($pricing['is_subscriber']);
        $this->assertEquals(100, $pricing['subtotal']);
        $this->assertEquals(10, $pricing['platform_fee']); // 10%
        $this->assertEquals(110, $pricing['total']);
    }

    public function test_pricing_calculation_for_founding_subscriber_has_zero_fee_and_discount(): void
    {
        Subscription::create([
            'user_id' => $this->client->id,
            'stripe_subscription_id' => 'sub_test_123',
            'plan_interval' => 'ANNUAL',
            'status' => 'ACTIVE',
        ]);

        $pricing = $this->escrowService->calculatePricing($this->client, $this->service);

        $this->assertTrue($pricing['is_subscriber']);
        $this->assertEquals(85, $pricing['subtotal']); // 15% off base
        $this->assertEquals(0, $pricing['platform_fee']); // 0% fee
        $this->assertEquals(85, $pricing['total']);
    }

    public function test_client_can_create_booking_and_escrow_hold_is_recorded(): void
    {
        $response = $this->actingAs($this->client)->post('/bookings', [
            'service_id' => $this->service->id,
            'scheduled_start_at' => Carbon::now()->addDays(2)->toDateTimeString(),
            'service_address' => '15 Rue de Belleville, Paris',
            'client_notes' => 'Please arrive 15 minutes early.',
        ]);

        $booking = Booking::where('client_id', $this->client->id)->first();
        $this->assertNotNull($booking);
        $this->assertEquals('PENDING_ACCEPTANCE', $booking->status);
        $this->assertEquals(110, $booking->total_amount);

        // Verify Escrow Hold Transaction
        $transaction = Transaction::where('booking_id', $booking->id)->first();
        $this->assertNotNull($transaction);
        $this->assertEquals('ESCROW_HOLD', $transaction->type);
        $this->assertEquals(110, $transaction->amount);
        $this->assertEquals('SUCCEEDED', $transaction->status);

        $response->assertRedirect(route('bookings.show', $booking->booking_reference));
    }

    public function test_artisan_can_accept_incoming_order(): void
    {
        $booking = $this->escrowService->createBooking($this->client, [
            'service_id' => $this->service->id,
            'scheduled_start_at' => Carbon::now()->addDays(2)->toDateTimeString(),
            'service_address' => '15 Rue de Belleville, Paris',
        ]);

        $response = $this->actingAs($this->artisanUser)->post(route('artisan.orders.respond', $booking->booking_reference), [
            'action' => 'ACCEPT',
        ]);

        $booking->refresh();
        $this->assertEquals('CONFIRMED', $booking->status);
    }

    public function test_artisan_decline_triggers_full_refund(): void
    {
        $booking = $this->escrowService->createBooking($this->client, [
            'service_id' => $this->service->id,
            'scheduled_start_at' => Carbon::now()->addDays(2)->toDateTimeString(),
            'service_address' => '15 Rue de Belleville, Paris',
        ]);

        $this->actingAs($this->artisanUser)->post(route('artisan.orders.respond', $booking->booking_reference), [
            'action' => 'DECLINE',
        ]);

        $booking->refresh();
        $this->assertEquals('CANCELED', $booking->status);

        // Verify Refund transaction
        $refund = Transaction::where('booking_id', $booking->id)->where('type', 'REFUND')->first();
        $this->assertNotNull($refund);
        $this->assertEquals($booking->total_amount, $refund->amount);
    }

    public function test_client_confirming_delivery_releases_escrow_to_artisan(): void
    {
        $booking = $this->escrowService->createBooking($this->client, [
            'service_id' => $this->service->id,
            'scheduled_start_at' => Carbon::now()->addDays(2)->toDateTimeString(),
            'service_address' => '15 Rue de Belleville, Paris',
        ]);

        $this->escrowService->artisanRespond($booking, 'ACCEPT');

        $response = $this->actingAs($this->client)->post(route('bookings.complete', $booking->booking_reference));

        $booking->refresh();
        $this->assertEquals('COMPLETED', $booking->status);
        $this->assertNotNull($booking->completed_at);

        // Verify Escrow Release transaction
        $release = Transaction::where('booking_id', $booking->id)->where('type', 'ESCROW_RELEASE')->first();
        $this->assertNotNull($release);
        $this->assertEquals($booking->subtotal_amount, $release->amount);
    }

    public function test_client_can_open_dispute_and_freeze_escrow(): void
    {
        $booking = $this->escrowService->createBooking($this->client, [
            'service_id' => $this->service->id,
            'scheduled_start_at' => Carbon::now()->addDays(2)->toDateTimeString(),
            'service_address' => '15 Rue de Belleville, Paris',
        ]);

        $this->escrowService->artisanRespond($booking, 'ACCEPT');

        $response = $this->actingAs($this->client)->post(route('bookings.dispute', $booking->booking_reference), [
            'reason' => 'Artisan No-Show',
            'description' => 'The artisan did not arrive at the agreed address.',
        ]);

        $booking->refresh();
        $this->assertEquals('DISPUTED', $booking->status);
        $this->assertNotNull($booking->dispute);
        $this->assertEquals('Artisan No-Show', $booking->dispute->reason);
    }

    public function test_escrow_auto_release_scheduled_command(): void
    {
        // 1. Create a booking 50 hours ago
        $booking = $this->escrowService->createBooking($this->client, [
            'service_id' => $this->service->id,
            'scheduled_start_at' => Carbon::now()->subHours(50)->toDateTimeString(),
            'service_address' => '15 Rue de Belleville, Paris',
        ]);

        $this->escrowService->artisanRespond($booking, 'ACCEPT');

        // 2. Run auto-release command
        $this->artisan('escrow:auto-release')->assertSuccessful();

        $booking->refresh();
        $this->assertEquals('COMPLETED', $booking->status);
    }

    public function test_artisan_can_withdraw_available_balance(): void
    {
        // Create released funds of €85
        Transaction::create([
            'artisan_profile_id' => $this->artisanProfile->id,
            'type' => 'ESCROW_RELEASE',
            'amount' => 85,
            'currency' => 'EUR',
            'status' => 'SUCCEEDED',
        ]);

        $response = $this->actingAs($this->artisanUser)->post('/artisan/payout');

        $payout = Transaction::where('artisan_profile_id', $this->artisanProfile->id)
            ->where('type', 'PAYOUT')
            ->first();

        $this->assertNotNull($payout);
        $this->assertEquals(85, $payout->amount);
    }

    public function test_artisan_can_report_issue_or_dispute_on_order(): void
    {
        $booking = $this->escrowService->createBooking($this->client, [
            'service_id' => $this->service->id,
            'scheduled_start_at' => Carbon::now()->addDays(2)->toDateTimeString(),
            'service_address' => '15 Rue de Belleville, Paris',
        ]);

        $this->escrowService->artisanRespond($booking, 'ACCEPT');

        $response = $this->actingAs($this->artisanUser)->post(route('bookings.dispute', $booking->booking_reference), [
            'reason' => 'Client No-Show / Unresponsive',
            'description' => 'The client was unreachable at the agreed service location for 45 minutes.',
        ]);

        $response->assertRedirect();
        $booking->refresh();
        $this->assertEquals('DISPUTED', $booking->status);
        $this->assertNotNull($booking->dispute);
        $this->assertEquals($this->artisanUser->id, $booking->dispute->opened_by_user_id);
    }

    public function test_unrelated_user_cannot_open_dispute_on_booking(): void
    {
        $booking = $this->escrowService->createBooking($this->client, [
            'service_id' => $this->service->id,
            'scheduled_start_at' => Carbon::now()->addDays(2)->toDateTimeString(),
            'service_address' => '15 Rue de Belleville, Paris',
        ]);

        $stranger = User::create([
            'name' => 'Stranger',
            'email' => 'stranger@example.com',
            'password' => 'password123',
            'role' => 'CLIENT',
            'email_verified_at' => now(),
        ]);

        $response = $this->actingAs($stranger)->post(route('bookings.dispute', $booking->booking_reference), [
            'reason' => 'Other Booking Issue',
            'description' => 'Unauthorized dispute submission test.',
        ]);

        $response->assertStatus(403);
    }
}
