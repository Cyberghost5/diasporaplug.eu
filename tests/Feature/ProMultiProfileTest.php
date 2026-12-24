<?php

namespace Tests\Feature;

use App\Models\ArtisanProfile;
use App\Models\Booking;
use App\Models\Category;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Review;
use App\Models\Service;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProMultiProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_active_pro_owners_can_create_up_to_two_business_profiles(): void
    {
        $cat = Category::create([
            'name' => 'Event & Media',
            'slug' => 'event-media',
            'starting_price' => 50,
            'is_active' => true,
        ]);

        // 1. Standard / Free artisan cannot add a second business profile
        $standardOwner = User::factory()->create(['role' => 'ARTISAN', 'email_verified_at' => now()]);
        ArtisanProfile::create([
            'user_id' => $standardOwner->id,
            'business_name' => 'DJ Standard',
            'slug' => 'dj-standard',
            'city' => 'Paris',
            'kyc_status' => 'APPROVED',
            'is_active' => true,
        ]);
        Subscription::create([
            'user_id' => $standardOwner->id,
            'tier' => Subscription::TIER_STANDARD_VENDOR,
            'region' => 'EUR',
            'gateway' => 'STRIPE',
            'stripe_subscription_id' => 'sub_std_multi_1',
            'stripe_price_id' => 'standard_vendor_monthly_eur',
            'plan_interval' => 'MONTHLY',
            'status' => 'ACTIVE',
            'current_period_end' => now()->addMonth(),
        ]);

        $this->actingAs($standardOwner)
            ->post(route('artisan.profiles.store'), [
                'business_name' => 'Blocked Second Biz',
                'business_type' => 'PHYSICAL_STORE',
                'category_id' => $cat->id,
                'city' => 'Paris',
                'address_line' => '10 Rue de Rivoli, Paris',
            ])
            ->assertForbidden();

        // 2. Pro Business owner (DJ) CAN create a second business profile (DJ Academy)
        $proOwner = User::factory()->create(['role' => 'ARTISAN', 'email_verified_at' => now()]);
        $djProfile = ArtisanProfile::create([
            'user_id' => $proOwner->id,
            'business_type' => 'MOBILE_ARTISAN',
            'business_name' => 'DJ Tunji Live',
            'slug' => 'dj-tunji-live',
            'city' => 'Paris',
            'hourly_rate' => 120,
            'kyc_status' => 'APPROVED',
            'kyc_id_doc_path' => 'kyc_private/id_docs/id.pdf',
            'kyc_address_doc_path' => 'kyc_private/selfies/selfie.png',
            'is_featured' => true,
            'is_active' => true,
        ]);
        Subscription::create([
            'user_id' => $proOwner->id,
            'tier' => Subscription::TIER_PRO_BUSINESS,
            'region' => 'EUR',
            'gateway' => 'STRIPE',
            'stripe_subscription_id' => 'sub_pro_multi_1',
            'stripe_price_id' => 'pro_business_monthly_eur',
            'plan_interval' => 'MONTHLY',
            'status' => 'ACTIVE',
            'current_period_end' => now()->addMonth(),
        ]);

        $this->actingAs($proOwner)
            ->get(route('artisan.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.can_create_second_profile', true)
                ->where('profile.is_primary', true)
                ->has('categories', 1)
                ->has('auth.artisan_profiles', 1)
            );

        $this->actingAs($proOwner)
            ->post(route('artisan.profiles.store'), [
                'business_name' => 'Tunji DJ Academy',
                'business_type' => 'PHYSICAL_STORE',
                'category_id' => $cat->id,
                'city' => 'Paris',
                'address_line' => '25 Boulevard Magenta, Paris',
                'offers_pickup' => true,
                'offers_delivery' => false,
                'prep_time_minutes' => 60,
                'first_item_title' => 'Beginner Mixing Course',
                'first_item_price' => 250,
            ])
            ->assertRedirect(route('artisan.dashboard', absolute: false));

        $proOwner->refresh();
        $this->assertSame(2, $proOwner->artisanProfiles()->count());

        $academyProfile = $proOwner->artisanProfiles()->where('business_name', 'Tunji DJ Academy')->firstOrFail();
        $this->assertSame('APPROVED', $academyProfile->kyc_status);
        $this->assertTrue((bool) $academyProfile->is_active);
        $this->assertTrue((bool) $academyProfile->is_featured);
        $this->assertSame('kyc_private/id_docs/id.pdf', $academyProfile->kyc_id_doc_path);

        // Session now switches to 2nd profile and dashboard shows Tunji DJ Academy + reaches max cap of 2
        $this->actingAs($proOwner)
            ->get(route('artisan.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('profile.business_name', 'Tunji DJ Academy')
                ->where('auth.active_artisan_profile_id', $academyProfile->id)
                ->where('auth.can_create_second_profile', false)
                ->has('auth.artisan_profiles', 2)
            );

        // Cannot create a 3rd profile
        $this->actingAs($proOwner)
            ->post(route('artisan.profiles.store'), [
                'business_name' => 'Third Profile Blocked',
                'business_type' => 'MOBILE_ARTISAN',
                'category_id' => $cat->id,
                'city' => 'Lyon',
                'hourly_rate' => 50,
            ])
            ->assertForbidden();
    }

    public function test_pro_owner_can_switch_profiles_keep_separate_logos_and_manage_orders_across_both(): void
    {
        Storage::fake('public');

        $cat = Category::create([
            'name' => 'Event & Media',
            'slug' => 'event-media',
            'starting_price' => 50,
            'is_active' => true,
        ]);

        $owner = User::factory()->create(['role' => 'ARTISAN', 'email_verified_at' => now()]);
        $client = User::factory()->create(['role' => 'CLIENT', 'email_verified_at' => now()]);

        Subscription::create([
            'user_id' => $owner->id,
            'tier' => Subscription::TIER_PRO_BUSINESS,
            'region' => 'EUR',
            'gateway' => 'STRIPE',
            'stripe_subscription_id' => 'sub_pro_multi_2',
            'stripe_price_id' => 'pro_business_annual_eur',
            'plan_interval' => 'ANNUAL',
            'status' => 'ACTIVE',
            'current_period_end' => now()->addYear(),
        ]);

        $dj = ArtisanProfile::create([
            'user_id' => $owner->id,
            'business_name' => 'DJ Fresh',
            'slug' => 'dj-fresh',
            'city' => 'Brussels',
            'kyc_status' => 'APPROVED',
            'is_featured' => true,
            'is_active' => true,
        ]);
        $academy = ArtisanProfile::create([
            'user_id' => $owner->id,
            'business_name' => 'Fresh Beat Academy',
            'slug' => 'fresh-beat-academy',
            'city' => 'Brussels',
            'kyc_status' => 'APPROVED',
            'is_featured' => true,
            'is_active' => true,
        ]);

        $academyService = Service::create([
            'artisan_profile_id' => $academy->id,
            'category_id' => $cat->id,
            'title' => 'Turntable Masterclass',
            'pricing_type' => 'FIXED',
            'price_amount' => 90,
            'duration_minutes' => 60,
            'is_active' => true,
        ]);

        // Upload independent logo specifically onto 2nd profile (Academy)
        $this->actingAs($owner)
            ->post(route('artisan.profiles.switch'), ['profile_id' => $academy->id])
            ->assertRedirect();

        $this->actingAs($owner)
            ->post(route('artisan.business.update'), [
                'business_name' => 'Fresh Beat Academy',
                'business_type' => 'MOBILE_ARTISAN',
                'category_id' => $cat->id,
                'bio' => 'Pro DJ training academy.',
                'city' => 'Brussels',
                'country' => 'Belgium',
                'hourly_rate' => 90,
                'avatar' => UploadedFile::fake()->image('academy-logo.png'),
            ])
            ->assertSessionHasNoErrors();

        $dj->refresh();
        $academy->refresh();
        $this->assertNotNull($academy->avatar_url);
        $this->assertNull($dj->avatar_url);

        // Switch back to DJ Fresh and verify cross-profile review reply & inbox work seamlessly
        $this->actingAs($owner)
            ->post(route('artisan.profiles.switch'), ['profile_id' => $dj->id])
            ->assertRedirect();

        // Cannot switch to another vendor's profile
        $stranger = User::factory()->create(['role' => 'ARTISAN']);
        $strangerProfile = ArtisanProfile::create([
            'user_id' => $stranger->id,
            'business_name' => 'Stranger Biz',
            'slug' => 'stranger-biz',
            'city' => 'Paris',
        ]);
        $this->actingAs($owner)
            ->post(route('artisan.profiles.switch'), ['profile_id' => $strangerProfile->id])
            ->assertForbidden();

        $booking = Booking::create([
            'booking_reference' => 'DP-ACAD01',
            'client_id' => $client->id,
            'artisan_profile_id' => $academy->id,
            'service_id' => $academyService->id,
            'scheduled_start_at' => now()->addDays(2),
            'scheduled_end_at' => now()->addDays(2)->addHour(),
            'service_address' => 'Brussels Center',
            'subtotal_amount' => 90,
            'platform_fee_amount' => 9,
            'total_amount' => 99,
            'status' => 'COMPLETED',
        ]);
        $review = Review::create([
            'booking_id' => $booking->id,
            'client_id' => $client->id,
            'artisan_profile_id' => $academy->id,
            'rating' => 5,
            'comment' => 'Great academy session!',
        ]);
        $convo = Conversation::create([
            'client_id' => $client->id,
            'artisan_profile_id' => $academy->id,
            'booking_id' => $booking->id,
        ]);
        Message::create([
            'conversation_id' => $convo->id,
            'sender_id' => $client->id,
            'body' => 'When is my next class?',
        ]);

        // Even while DJ Fresh is selected, owner can reply to Academy review and view Academy messages
        $this->actingAs($owner)
            ->post(route('reviews.reply', $review->id), ['artisan_reply' => 'See you next Saturday!'])
            ->assertSessionHas('status');

        $this->assertSame('See you next Saturday!', $review->fresh()->artisan_reply);

        $this->actingAs($owner)
            ->get(route('messages.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('conversations', 1)
            );

        // Canceling Pro pauses secondary profile (Academy) while preserving data & primary profile (DJ Fresh)
        $this->actingAs($owner)
            ->post(route('subscription.cancel'))
            ->assertRedirect();

        $dj->refresh();
        $academy->refresh();
        $this->assertTrue((bool) $dj->is_active);
        $this->assertFalse((bool) $dj->is_featured);
        $this->assertFalse((bool) $academy->is_active);
        $this->assertFalse((bool) $academy->is_featured);
    }
}
