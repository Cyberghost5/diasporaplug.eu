<?php

namespace Tests\Feature;

use App\Models\ArtisanProfile;
use App\Models\Booking;
use App\Models\Category;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Review;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MessagingAndReviewTest extends TestCase
{
    use RefreshDatabase;

    protected User $client;
    protected User $artisanUser;
    protected ArtisanProfile $artisanProfile;
    protected Booking $booking;

    protected function setUp(): void
    {
        parent::setUp();

        $category = Category::create([
            'name' => 'Hair Braiding',
            'slug' => 'hair-braiding',
            'icon' => 'Sparkles',
        ]);

        $this->client = User::factory()->create([
            'role' => 'CLIENT',
        ]);

        $this->artisanUser = User::factory()->create([
            'role' => 'ARTISAN',
        ]);

        $this->artisanProfile = ArtisanProfile::create([
            'user_id' => $this->artisanUser->id,
            'business_name' => 'Afro Chic Braids',
            'slug' => 'afro-chic-braids',
            'city' => 'Paris',
            'country' => 'France',
            'hourly_rate' => 50.00,
            'kyc_status' => 'APPROVED',
            'kyc_verified_at' => now(),
        ]);

        $service = Service::create([
            'artisan_profile_id' => $this->artisanProfile->id,
            'category_id' => $category->id,
            'title' => 'Goddess Braids',
            'slug' => 'goddess-braids',
            'price_amount' => 120,
            'duration' => '3 hours',
        ]);

        $this->booking = Booking::create([
            'booking_reference' => 'BK-TEST-MSG',
            'client_id' => $this->client->id,
            'artisan_profile_id' => $this->artisanProfile->id,
            'service_id' => $service->id,
            'scheduled_start_at' => now()->addDays(2),
            'service_address' => '15 Rue de Rivoli, Paris',
            'currency' => 'EUR',
            'subtotal_amount' => 120.00,
            'platform_fee_amount' => 12.00,
            'total_amount' => 132.00,
            'status' => 'CONFIRMED',
        ]);
    }

    public function test_client_can_view_messages_page(): void
    {
        $response = $this->actingAs($this->client)->get('/messages');

        $response->assertStatus(200);
    }

    public function test_client_with_conversation_loads_messages_without_invalid_artisan_avatar_column(): void
    {
        $this->artisanUser->update(['avatar_url' => 'https://example.com/artisan-avatar.jpg']);

        Conversation::create([
            'client_id' => $this->client->id,
            'artisan_profile_id' => $this->artisanProfile->id,
            'booking_id' => $this->booking->id,
            'last_message_at' => now(),
        ]);

        $response = $this->actingAs($this->client)->get('/messages');

        $response->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->component('Messages/Index')
                ->where('conversations.0.partner_avatar', 'https://example.com/artisan-avatar.jpg')
            );
    }

    public function test_client_can_start_conversation_with_artisan(): void
    {
        $response = $this->actingAs($this->client)->post('/messages/start', [
            'artisan_profile_id' => $this->artisanProfile->id,
            'booking_reference' => $this->booking->booking_reference,
            'initial_message' => 'Hello! Looking forward to my goddess braids appointment.',
        ]);

        $this->assertDatabaseHas('conversations', [
            'client_id' => $this->client->id,
            'artisan_profile_id' => $this->artisanProfile->id,
            'booking_id' => $this->booking->id,
        ]);

        $this->assertDatabaseHas('messages', [
            'sender_id' => $this->client->id,
            'body' => 'Hello! Looking forward to my goddess braids appointment.',
        ]);

        $response->assertRedirect();
    }

    public function test_free_access_client_can_direct_message_artisan_without_booking(): void
    {
        $response = $this->actingAs($this->client)->post('/messages/start', [
            'artisan_profile_id' => $this->artisanProfile->id,
            'initial_message' => 'Hi, are you available?',
        ]);

        $this->assertDatabaseHas('conversations', [
            'client_id' => $this->client->id,
            'artisan_profile_id' => $this->artisanProfile->id,
            'booking_id' => null,
        ]);

        $this->assertDatabaseHas('messages', [
            'sender_id' => $this->client->id,
            'body' => 'Hi, are you available?',
        ]);

        $response->assertRedirect();
    }

    public function test_both_client_and_artisan_can_send_messages(): void
    {
        $conversation = Conversation::create([
            'client_id' => $this->client->id,
            'artisan_profile_id' => $this->artisanProfile->id,
            'booking_id' => $this->booking->id,
            'last_message_at' => now(),
        ]);

        // Client sends message
        $responseClient = $this->actingAs($this->client)->post("/messages/{$conversation->id}", [
            'body' => 'Should I bring hair extensions?',
        ]);
        $responseClient->assertRedirect();

        // Artisan replies
        $responseArtisan = $this->actingAs($this->artisanUser)->post("/messages/{$conversation->id}", [
            'body' => 'No need! Extensions are provided in the package.',
        ]);
        $responseArtisan->assertRedirect();

        $this->assertCount(2, $conversation->fresh()->messages);
    }

    public function test_unauthorized_user_cannot_message_in_foreign_conversation(): void
    {
        $stranger = User::factory()->create(['role' => 'CLIENT']);

        $conversation = Conversation::create([
            'client_id' => $this->client->id,
            'artisan_profile_id' => $this->artisanProfile->id,
        ]);

        $response = $this->actingAs($stranger)->post("/messages/{$conversation->id}", [
            'body' => 'Intruder message',
        ]);

        $response->assertStatus(403);
    }

    public function test_client_cannot_review_uncompleted_booking(): void
    {
        // Booking is CONFIRMED, not COMPLETED
        $response = $this->actingAs($this->client)->post("/bookings/{$this->booking->booking_reference}/reviews", [
            'rating' => 5,
            'comment' => 'Amazing service!',
        ]);

        $response->assertSessionHasErrors(['review']);
        $this->assertDatabaseEmpty('reviews');
    }

    public function test_client_can_review_completed_booking_and_rating_aggregates(): void
    {
        $this->booking->update(['status' => 'COMPLETED', 'completed_at' => now()]);

        $response = $this->actingAs($this->client)->post("/bookings/{$this->booking->booking_reference}/reviews", [
            'rating' => 5,
            'comment' => 'Incredible artistry! The goddess braids look flawless and lasted weeks.',
        ]);

        $response->assertSessionHas('status');

        $this->assertDatabaseHas('reviews', [
            'booking_id' => $this->booking->id,
            'client_id' => $this->client->id,
            'artisan_profile_id' => $this->artisanProfile->id,
            'rating' => 5,
        ]);

        $this->artisanProfile->refresh();
        $this->assertEquals(5.00, (float) $this->artisanProfile->average_rating);
        $this->assertEquals(1, $this->artisanProfile->total_reviews);
    }

    public function test_client_cannot_submit_duplicate_review_for_same_booking(): void
    {
        $this->booking->update(['status' => 'COMPLETED', 'completed_at' => now()]);

        Review::create([
            'booking_id' => $this->booking->id,
            'client_id' => $this->client->id,
            'artisan_profile_id' => $this->artisanProfile->id,
            'rating' => 5,
            'comment' => 'First review comment',
        ]);

        $response = $this->actingAs($this->client)->post("/bookings/{$this->booking->booking_reference}/reviews", [
            'rating' => 4,
            'comment' => 'Second attempt review',
        ]);

        $response->assertSessionHasErrors(['review']);
        $this->assertCount(1, Review::where('booking_id', $this->booking->id)->get());
    }

    public function test_artisan_can_reply_to_client_review(): void
    {
        $review = Review::create([
            'booking_id' => $this->booking->id,
            'client_id' => $this->client->id,
            'artisan_profile_id' => $this->artisanProfile->id,
            'rating' => 5,
            'comment' => 'Loved the hairstyle!',
        ]);

        $response = $this->actingAs($this->artisanUser)->post("/reviews/{$review->id}/reply", [
            'artisan_reply' => 'Thank you so much! It was a pleasure hosting you.',
        ]);

        $response->assertSessionHas('status');

        $review->refresh();
        $this->assertEquals('Thank you so much! It was a pleasure hosting you.', $review->artisan_reply);
    }

    public function test_unauthorized_user_cannot_reply_to_review(): void
    {
        $stranger = User::factory()->create(['role' => 'CLIENT']);

        $review = Review::create([
            'booking_id' => $this->booking->id,
            'client_id' => $this->client->id,
            'artisan_profile_id' => $this->artisanProfile->id,
            'rating' => 5,
            'comment' => 'Loved the hairstyle!',
        ]);

        $response = $this->actingAs($stranger)->post("/reviews/{$review->id}/reply", [
            'artisan_reply' => 'Unauthorized reply attempt',
        ]);

        $response->assertStatus(403);
    }

    public function test_artisan_can_start_chat_with_client_from_booking_order(): void
    {
        $response = $this->actingAs($this->artisanUser)->post(route('messages.start'), [
            'booking_reference' => $this->booking->booking_reference,
        ]);

        $conversation = Conversation::where('client_id', $this->client->id)
            ->where('artisan_profile_id', $this->artisanProfile->id)
            ->first();

        $this->assertNotNull($conversation);
        $this->assertEquals($this->booking->id, $conversation->booking_id);
        $response->assertRedirect(route('messages.index', ['conversation_id' => $conversation->id]));

        // Stranger cannot start chat on someone else's booking reference
        $stranger = User::factory()->create(['role' => 'CLIENT']);
        $this->actingAs($stranger)->post(route('messages.start'), [
            'booking_reference' => $this->booking->booking_reference,
        ])->assertStatus(403);
    }
}
