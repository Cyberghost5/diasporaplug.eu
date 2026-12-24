<?php

namespace Tests\Feature;

use App\Models\ArtisanProfile;
use App\Models\AvailabilitySchedule;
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
            'https://api.stripe.com/v1/checkout/sessions*' => Http::response([
                'id' => 'cs_escrow_001',
                'url' => 'https://checkout.stripe.com/pay/cs_escrow_001',
                'status' => 'complete',
                'payment_status' => 'paid',
                'amount_total' => 11000,
                'currency' => 'eur',
                'payment_intent' => 'pi_escrow_001',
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

    public function test_pricing_calculation_for_subscriber_applies_full_price_and_admin_configured_fee(): void
    {
        PlatformSetting::set('client_booking_fee_percent', '12.5');

        Subscription::create([
            'user_id' => $this->client->id,
            'tier' => Subscription::TIER_PRO_BUSINESS,
            'stripe_subscription_id' => 'sub_test_123',
            'plan_interval' => 'ANNUAL',
            'status' => 'ACTIVE',
        ]);

        $pricing = $this->escrowService->calculatePricing($this->client, $this->service);

        $this->assertFalse($pricing['is_subscriber']);
        $this->assertEquals(100, $pricing['subtotal']);
        $this->assertEquals(12.5, $pricing['platform_fee']);
        $this->assertEquals(12.5, $pricing['platform_fee_percent']);
        $this->assertEquals(112.5, $pricing['total']);
        $this->assertEquals(0, $pricing['savings']);
    }

    protected function createPaidBooking(?Carbon $scheduledAt = null): Booking
    {
        $booking = $this->escrowService->createBooking($this->client, [
            'service_id' => $this->service->id,
            'scheduled_start_at' => ($scheduledAt ?? Carbon::now()->addDays(2))->toDateTimeString(),
            'service_address' => '15 Rue de Belleville, Paris',
        ]);

        $this->assertTrue($this->escrowService->verifyBookingPayment($booking, 'cs_escrow_001'));

        return $booking->fresh();
    }

    public function test_client_can_create_booking_and_escrow_hold_is_verified_on_callback(): void
    {
        $response = $this->actingAs($this->client)->post('/bookings', [
            'service_id' => $this->service->id,
            'scheduled_start_at' => Carbon::now()->addDays(2)->toDateTimeString(),
            'service_address' => '15 Rue de Belleville, Paris',
            'client_notes' => 'Please arrive 15 minutes early.',
        ]);

        $response->assertRedirect('https://checkout.stripe.com/pay/cs_escrow_001');

        $booking = Booking::where('client_id', $this->client->id)->first();
        $this->assertNotNull($booking);
        $this->assertEquals('PENDING_PAYMENT', $booking->status);
        $this->assertEquals(110, $booking->total_amount);

        // Pending payment booking is hidden until gateway callback verifies funds
        $transaction = Transaction::where('booking_id', $booking->id)->first();
        $this->assertNotNull($transaction);
        $this->assertEquals('ESCROW_HOLD', $transaction->type);
        $this->assertEquals('PENDING', $transaction->status);

        // Hosted gateway returns to /bookings/callback
        $callbackResponse = $this->actingAs($this->client)->get(route('bookings.callback', [
            'reference' => $booking->booking_reference,
            'session_id' => 'cs_escrow_001',
        ]));

        $callbackResponse->assertRedirect(route('bookings.show', $booking->booking_reference));

        $booking->refresh();
        $transaction->refresh();
        $this->assertEquals('PENDING_ACCEPTANCE', $booking->status);
        $this->assertEquals('SUCCEEDED', $transaction->status);
    }

    public function test_cancelled_booking_callback_does_not_activate_escrow(): void
    {
        $this->actingAs($this->client)->post('/bookings', [
            'service_id' => $this->service->id,
            'scheduled_start_at' => Carbon::now()->addDays(2)->toDateTimeString(),
            'service_address' => '15 Rue de Belleville, Paris',
        ]);

        $booking = Booking::where('client_id', $this->client->id)->firstOrFail();

        $callback = $this->actingAs($this->client)->get(route('bookings.callback', [
            'reference' => $booking->booking_reference,
            'cancelled' => 1,
        ]));

        $callback->assertRedirect(route('bookings.checkout', $this->service->id));
        $callback->assertSessionHasErrors('gateway');

        $booking->refresh();
        $this->assertEquals('PAYMENT_FAILED', $booking->status);
        $this->assertEquals('FAILED', $booking->transactions()->first()->status);
    }

    public function test_booking_enforces_artisan_availability_schedule(): void
    {
        $blockedDate = Carbon::now()->addDays(4)->startOfDay();
        $openDay = Carbon::now()->addDays(5)->setTime(11, 0);

        AvailabilitySchedule::create([
            'artisan_profile_id' => $this->artisanProfile->id,
            'specific_date' => $blockedDate->toDateString(),
            'is_blocked' => true,
        ]);

        AvailabilitySchedule::create([
            'artisan_profile_id' => $this->artisanProfile->id,
            'day_of_week' => $openDay->dayOfWeek,
            'start_time' => '09:00',
            'end_time' => '17:00',
            'is_blocked' => false,
        ]);

        // Blocked date fails
        $blockedRes = $this->actingAs($this->client)->post('/bookings', [
            'service_id' => $this->service->id,
            'scheduled_start_at' => $blockedDate->copy()->setTime(12, 0)->toDateTimeString(),
            'service_address' => '15 Rue de Belleville, Paris',
        ]);
        $blockedRes->assertSessionHasErrors('scheduled_start_at');

        // Outside working hours fails
        $lateRes = $this->actingAs($this->client)->post('/bookings', [
            'service_id' => $this->service->id,
            'scheduled_start_at' => $openDay->copy()->setTime(20, 0)->toDateTimeString(),
            'service_address' => '15 Rue de Belleville, Paris',
        ]);
        $lateRes->assertSessionHasErrors('scheduled_start_at');

        // Valid open window succeeds
        $okRes = $this->actingAs($this->client)->post('/bookings', [
            'service_id' => $this->service->id,
            'scheduled_start_at' => $openDay->toDateTimeString(),
            'service_address' => '15 Rue de Belleville, Paris',
        ]);
        $okRes->assertSessionHasNoErrors();
    }

    public function test_artisan_can_accept_incoming_order(): void
    {
        $booking = $this->createPaidBooking();

        $response = $this->actingAs($this->artisanUser)->post(route('artisan.orders.respond', $booking->booking_reference), [
            'action' => 'ACCEPT',
        ]);

        $booking->refresh();
        $this->assertEquals('CONFIRMED', $booking->status);
    }

    public function test_artisan_decline_triggers_full_refund(): void
    {
        $booking = $this->createPaidBooking();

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
        $booking = $this->createPaidBooking();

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

    public function test_client_can_confirm_completion_even_without_artisan_payout_account_linked(): void
    {
        $this->artisanProfile->update(['stripe_connect_id' => null]);

        $booking = $this->createPaidBooking();
        $this->escrowService->artisanRespond($booking, 'ACCEPT');

        $response = $this->actingAs($this->client)->post(route('bookings.complete', $booking->booking_reference));

        $response->assertRedirect();
        $response->assertSessionHas('status');

        $booking->refresh();
        $this->assertEquals('COMPLETED', $booking->status);
        $this->assertEquals(1, Transaction::where('booking_id', $booking->id)->where('type', 'ESCROW_RELEASE')->count());

        // Second completion POST is idempotent (no duplicate release row)
        $this->actingAs($this->client)->post(route('bookings.complete', $booking->booking_reference))
            ->assertRedirect();
        $this->assertEquals(1, Transaction::where('booking_id', $booking->id)->where('type', 'ESCROW_RELEASE')->count());
    }

    public function test_client_can_open_dispute_and_freeze_escrow(): void
    {
        $booking = $this->createPaidBooking();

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
        // 1. Create a verified paid booking 50 hours ago
        $booking = $this->createPaidBooking(Carbon::now()->subHours(50));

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
        $booking = $this->createPaidBooking();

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
        $booking = $this->createPaidBooking();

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

    public function test_unverified_customer_can_open_checkout_and_message_artisan_without_verification_wall(): void
    {
        $unverifiedClient = User::create([
            'name' => 'Quick Buyer',
            'email' => 'quick.buyer@example.com',
            'password' => 'password123',
            'role' => 'CLIENT',
            'email_verified_at' => null,
        ]);

        $this->actingAs($unverifiedClient)
            ->get(route('bookings.checkout', $this->service->id))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Bookings/Checkout'));

        $this->actingAs($unverifiedClient)
            ->post(route('messages.start'), [
                'artisan_profile_id' => $this->artisanProfile->id,
            ])
            ->assertRedirect();
    }
}
