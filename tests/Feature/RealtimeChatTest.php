<?php

namespace Tests\Feature;

use App\Models\ArtisanProfile;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RealtimeChatTest extends TestCase
{
    use RefreshDatabase;

    public function test_poll_returns_only_new_messages_marks_them_read_and_syncs_read_receipts(): void
    {
        $client = User::factory()->create(['role' => 'CLIENT']);
        $artisanUser = User::factory()->create(['role' => 'ARTISAN']);
        $artisan = ArtisanProfile::create([
            'user_id' => $artisanUser->id,
            'business_name' => 'Amina Tailoring',
            'slug' => 'amina-tailoring-' . uniqid(),
            'city' => 'Paris',
            'country' => 'France',
            'country_code' => 'FR',
            'currency' => 'EUR',
            'kyc_status' => 'APPROVED',
        ]);

        $conversation = Conversation::create([
            'client_id' => $client->id,
            'artisan_profile_id' => $artisan->id,
            'last_message_at' => now(),
        ]);

        $m1 = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $client->id,
            'body' => 'Hello Amina, are you available on Friday?',
        ]);

        $m2 = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $artisanUser->id,
            'body' => 'Yes! 2 PM works great for me.',
        ]);

        // Client polls after m1.id and receives m2 immediately and marks it read
        $pollResponse = $this->actingAs($client)
            ->getJson(route('messages.poll', [
                'conversation_id' => $conversation->id,
                'after_id' => $m1->id,
            ]));

        $pollResponse->assertOk()
            ->assertJsonCount(1, 'new_messages')
            ->assertJsonPath('new_messages.0.id', $m2->id)
            ->assertJsonPath('new_messages.0.body', 'Yes! 2 PM works great for me.')
            ->assertJsonPath('conversations.0.unread_count', 0);

        $this->assertNotNull($m2->fresh()->read_at);

        // Artisan polls after m2.id -> no duplicate messages, and read receipt for m2 is reported
        $artisanPoll = $this->actingAs($artisanUser)
            ->getJson(route('messages.poll', [
                'conversation_id' => $conversation->id,
                'after_id' => $m2->id,
            ]));

        $artisanPoll->assertOk()
            ->assertJsonCount(0, 'new_messages');
        $this->assertContains($m2->id, $artisanPoll->json('read_message_ids'));
    }

    public function test_json_send_message_returns_created_message_without_refresh(): void
    {
        $client = User::factory()->create(['role' => 'CLIENT']);
        $artisanUser = User::factory()->create(['role' => 'ARTISAN']);
        $artisan = ArtisanProfile::create([
            'user_id' => $artisanUser->id,
            'business_name' => 'Chef Kojo',
            'slug' => 'chef-kojo-' . uniqid(),
            'city' => 'Berlin',
            'country' => 'Germany',
            'country_code' => 'DE',
            'currency' => 'EUR',
            'kyc_status' => 'APPROVED',
        ]);

        $conversation = Conversation::create([
            'client_id' => $client->id,
            'artisan_profile_id' => $artisan->id,
            'last_message_at' => now(),
        ]);

        $response = $this->actingAs($client)
            ->postJson(route('messages.store', $conversation->id), [
                'body' => 'Instant message without reload',
            ]);

        $response->assertCreated()
            ->assertJsonPath('message.body', 'Instant message without reload')
            ->assertJsonPath('message.is_me', true);

        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'sender_id' => $client->id,
            'body' => 'Instant message without reload',
        ]);
    }

    public function test_unauthorized_user_cannot_poll_or_send_in_another_conversation(): void
    {
        $client = User::factory()->create(['role' => 'CLIENT']);
        $artisanUser = User::factory()->create(['role' => 'ARTISAN']);
        $intruder = User::factory()->create(['role' => 'CLIENT']);

        $artisan = ArtisanProfile::create([
            'user_id' => $artisanUser->id,
            'business_name' => 'Amsterdam Braids',
            'slug' => 'amsterdam-braids-' . uniqid(),
            'city' => 'Amsterdam',
            'country' => 'Netherlands',
            'country_code' => 'NL',
            'currency' => 'EUR',
            'kyc_status' => 'APPROVED',
        ]);

        $conversation = Conversation::create([
            'client_id' => $client->id,
            'artisan_profile_id' => $artisan->id,
            'last_message_at' => now(),
        ]);

        $this->actingAs($intruder)
            ->getJson(route('messages.poll', ['conversation_id' => $conversation->id, 'after_id' => 0]))
            ->assertForbidden();

        $this->actingAs($intruder)
            ->postJson(route('messages.store', $conversation->id), ['body' => 'Hello'])
            ->assertForbidden();
    }
}
