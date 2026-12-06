<?php

namespace Tests\Feature;

use App\Models\ArtisanProfile;
use App\Models\Booking;
use App\Models\Category;
use App\Models\PlatformSetting;
use App\Models\Service;
use App\Models\User;
use App\Notifications\BookingAcceptedNotification;
use App\Notifications\BookingCompletedArtisanNotification;
use App\Notifications\BookingCompletedClientNotification;
use App\Notifications\BookingConfirmedClientNotification;
use App\Notifications\BookingDeclinedNotification;
use App\Notifications\NewBookingOrderArtisanNotification;
use App\Notifications\ReviewSubmittedArtisanNotification;
use App\Services\EscrowBookingService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class BookingEmailNotificationsTest extends TestCase
{
    use RefreshDatabase;

    protected User $client;
    protected User $artisanUser;
    protected ArtisanProfile $artisanProfile;
    protected Service $service;

    protected function setUp(): void
    {
        parent::setUp();

        PlatformSetting::set('stripe_secret_key', 'sk_test_email_suite_123');
        PlatformSetting::set('client_booking_fee_percent', '10');

        Http::fake([
            'https://api.stripe.com/v1/checkout/sessions*' => Http::response([
                'id' => 'cs_email_001',
                'url' => 'https://checkout.stripe.com/pay/cs_email_001',
                'status' => 'complete',
                'payment_status' => 'paid',
                'amount_total' => 11000,
                'currency' => 'eur',
                'payment_intent' => 'pi_email_001',
            ], 200),
            'https://api.stripe.com/v1/refunds*' => Http::response([
                'id' => 're_email_001',
                'amount' => 11000,
            ], 200),
        ]);

        $this->client = User::create([
            'name' => 'Amara Client',
            'email' => 'amara.client@example.com',
            'password' => 'Password123!',
            'role' => 'CLIENT',
            'preferred_currency' => 'EUR',
            'email_verified_at' => now(),
        ]);

        $this->artisanUser = User::create([
            'name' => 'Chef Tunde',
            'email' => 'tunde.artisan@example.com',
            'password' => 'Password123!',
            'role' => 'ARTISAN',
            'preferred_currency' => 'EUR',
            'email_verified_at' => now(),
        ]);

        $this->artisanProfile = ArtisanProfile::create([
            'user_id' => $this->artisanUser->id,
            'business_name' => 'Tunde Afro Kitchen',
            'slug' => 'tunde-afro-kitchen',
            'city' => 'Milan',
            'country' => 'Italy',
            'kyc_status' => 'APPROVED',
            'is_active' => true,
            'hourly_rate' => 50,
        ]);

        $category = Category::create([
            'name' => 'Cooks & Catering',
            'slug' => 'cooks-email-test',
            'starting_price' => 25,
        ]);

        $this->service = Service::create([
            'artisan_profile_id' => $this->artisanProfile->id,
            'category_id' => $category->id,
            'title' => 'Party Jollof & Suya Platter',
            'pricing_type' => 'FIXED',
            'price_amount' => 100,
            'duration_minutes' => 60,
            'is_active' => true,
        ]);
    }

    public function test_full_booking_lifecycle_sends_emails_to_client_and_artisan_without_duplicates(): void
    {
        Notification::fake();

        // 1. Client books service & hosted payment callback verifies funds
        $this->actingAs($this->client)->post('/bookings', [
            'service_id' => $this->service->id,
            'scheduled_start_at' => Carbon::now()->addDays(3)->setTime(14, 0)->toDateTimeString(),
            'service_address' => 'Via Torino 20, Milano',
            'client_notes' => 'Please pack extra plantain.',
        ])->assertRedirect();

        $booking = Booking::where('client_id', $this->client->id)->firstOrFail();

        // Before payment verification, no emails sent yet
        Notification::assertNothingSent();

        // Payment callback verifies funds -> emails sent to BOTH Client and Artisan
        $this->actingAs($this->client)->get(route('bookings.callback', [
            'reference' => $booking->booking_reference,
            'session_id' => 'cs_email_001',
        ]))->assertRedirect(route('bookings.show', $booking->booking_reference));

        Notification::assertSentToTimes($this->client, BookingConfirmedClientNotification::class, 1);
        Notification::assertSentToTimes($this->artisanUser, NewBookingOrderArtisanNotification::class, 1);

        Notification::assertSentTo($this->client, BookingConfirmedClientNotification::class, function ($notification) use ($booking) {
            $rendered = $notification->toMail($this->client)->render();
            return str_contains((string) $rendered, $booking->booking_reference)
                && str_contains((string) $rendered, 'Tunde Afro Kitchen')
                && str_contains((string) $rendered, 'Party Jollof &amp; Suya Platter');
        });

        Notification::assertSentTo($this->artisanUser, NewBookingOrderArtisanNotification::class, function ($notification) use ($booking) {
            $rendered = $notification->toMail($this->artisanUser)->render();
            return str_contains((string) $rendered, $booking->booking_reference)
                && str_contains((string) $rendered, 'Amara Client')
                && str_contains((string) $rendered, 'Please pack extra plantain.');
        });

        // Replaying verification (e.g. webhook after redirect) does NOT resend duplicate emails
        app(EscrowBookingService::class)->verifyBookingPayment($booking->fresh(), 'cs_email_001');
        Notification::assertSentToTimes($this->client, BookingConfirmedClientNotification::class, 1);
        Notification::assertSentToTimes($this->artisanUser, NewBookingOrderArtisanNotification::class, 1);

        // 2. Artisan accepts order -> email sent to Client
        $this->actingAs($this->artisanUser)->post(route('artisan.orders.respond', $booking->booking_reference), [
            'action' => 'ACCEPT',
        ])->assertRedirect();

        Notification::assertSentToTimes($this->client, BookingAcceptedNotification::class, 1);
        Notification::assertSentTo($this->client, BookingAcceptedNotification::class, function ($notification) use ($booking) {
            $rendered = $notification->toMail($this->client)->render();
            return str_contains((string) $rendered, $booking->booking_reference)
                && str_contains((string) $rendered, 'Via Torino 20, Milano');
        });

        // Re-accepting idempotently does not duplicate acceptance email
        $this->actingAs($this->artisanUser)->post(route('artisan.orders.respond', $booking->booking_reference), [
            'action' => 'ACCEPT',
        ])->assertRedirect();
        Notification::assertSentToTimes($this->client, BookingAcceptedNotification::class, 1);

        // 3. Job completed -> emails sent to BOTH Client and Artisan
        $this->actingAs($this->client)->post(route('bookings.complete', $booking->booking_reference))
            ->assertRedirect();

        Notification::assertSentToTimes($this->client, BookingCompletedClientNotification::class, 1);
        Notification::assertSentToTimes($this->artisanUser, BookingCompletedArtisanNotification::class, 1);

        Notification::assertSentTo($this->artisanUser, BookingCompletedArtisanNotification::class, function ($notification) use ($booking) {
            $rendered = $notification->toMail($this->artisanUser)->render();
            return str_contains((string) $rendered, $booking->booking_reference)
                && str_contains((string) $rendered, '100.00');
        });

        // Re-submitting complete does not send duplicate emails
        $this->actingAs($this->client)->post(route('bookings.complete', $booking->booking_reference))
            ->assertRedirect();
        Notification::assertSentToTimes($this->client, BookingCompletedClientNotification::class, 1);
        Notification::assertSentToTimes($this->artisanUser, BookingCompletedArtisanNotification::class, 1);

        // 4. Client submits review -> email sent to Artisan
        $this->actingAs($this->client)->post(route('reviews.store', $booking->booking_reference), [
            'rating' => 5,
            'comment' => 'Best smoky Jollof rice in Milan! Fast delivery.',
        ])->assertRedirect();

        Notification::assertSentToTimes($this->artisanUser, ReviewSubmittedArtisanNotification::class, 1);
        Notification::assertSentTo($this->artisanUser, ReviewSubmittedArtisanNotification::class, function ($notification) {
            $rendered = $notification->toMail($this->artisanUser)->render();
            return str_contains((string) $rendered, '5/5')
                && str_contains((string) $rendered, 'Best smoky Jollof rice in Milan!');
        });
    }

    public function test_artisan_declining_order_sends_refund_email_to_client(): void
    {
        Notification::fake();

        $this->actingAs($this->client)->post('/bookings', [
            'service_id' => $this->service->id,
            'scheduled_start_at' => Carbon::now()->addDays(4)->setTime(16, 0)->toDateTimeString(),
            'service_address' => 'Via Dante 5, Milano',
        ])->assertRedirect();

        $booking = Booking::where('client_id', $this->client->id)->firstOrFail();

        $this->actingAs($this->client)->get(route('bookings.callback', [
            'reference' => $booking->booking_reference,
            'session_id' => 'cs_email_001',
        ]))->assertRedirect();

        $this->actingAs($this->artisanUser)->post(route('artisan.orders.respond', $booking->booking_reference), [
            'action' => 'DECLINE',
        ])->assertRedirect();

        Notification::assertSentToTimes($this->client, BookingDeclinedNotification::class, 1);
        Notification::assertSentTo($this->client, BookingDeclinedNotification::class, function ($notification) use ($booking) {
            $rendered = $notification->toMail($this->client)->render();
            return str_contains((string) $rendered, $booking->booking_reference)
                && str_contains((string) $rendered, '110.00');
        });
    }
}
