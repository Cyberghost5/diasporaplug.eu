<?php

namespace Tests\Feature;

use App\Models\ArtisanProfile;
use App\Models\Booking;
use App\Models\Category;
use App\Models\CmsContent;
use App\Models\Dispute;
use App\Models\Service;
use App\Models\Subscription;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\ArtisanKycApprovedNotification;
use App\Notifications\ArtisanKycRejectedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AdminConsoleTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;
    protected User $clientUser;
    protected User $artisanUser;
    protected ArtisanProfile $artisanProfile;

    protected function setUp(): void
    {
        parent::setUp();

        Category::create([
            'name' => 'African Catering',
            'slug' => 'african-catering',
            'icon' => 'Utensils',
        ]);

        $this->adminUser = User::factory()->create([
            'email' => 'admin@diasporaplug.eu',
            'role' => 'ADMIN',
        ]);

        $this->clientUser = User::factory()->create([
            'role' => 'CLIENT',
        ]);

        $this->artisanUser = User::factory()->create([
            'role' => 'ARTISAN',
        ]);

        $this->artisanProfile = ArtisanProfile::create([
            'user_id' => $this->artisanUser->id,
            'business_name' => 'Dakar Delights Catering',
            'slug' => 'dakar-delights-catering',
            'city' => 'Brussels',
            'country' => 'Belgium',
            'hourly_rate' => 65.00,
            'kyc_status' => 'PENDING',
        ]);
    }

    public function test_non_admin_cannot_access_admin_dashboard(): void
    {
        $response = $this->actingAs($this->clientUser)->get('/admin/dashboard');

        $response->assertStatus(403);
    }

    public function test_admin_can_access_dashboard_and_see_metrics(): void
    {
        // Add active subscriber
        Subscription::create([
            'user_id' => $this->clientUser->id,
            'stripe_subscription_id' => 'sub_test_123',
            'tier' => 'FOUNDING_MEMBER',
            'status' => 'ACTIVE',
            'current_period_end' => now()->addMonth(),
        ]);

        $response = $this->actingAs($this->adminUser)->get('/admin/dashboard');

        $response->assertStatus(200);
    }

    public function test_admin_can_view_kyc_queue(): void
    {
        $response = $this->actingAs($this->adminUser)->get('/admin/kyc');

        $response->assertStatus(200);
    }

    public function test_admin_can_approve_artisan_kyc(): void
    {
        Notification::fake();

        $response = $this->actingAs($this->adminUser)->post("/admin/kyc/{$this->artisanProfile->id}/approve");

        $response->assertSessionHas('status');

        $this->artisanProfile->refresh();
        $this->assertEquals('APPROVED', $this->artisanProfile->kyc_status);
        $this->assertTrue((bool) $this->artisanProfile->is_featured);

        Notification::assertSentTo(
            $this->artisanUser,
            ArtisanKycApprovedNotification::class,
            fn (ArtisanKycApprovedNotification $notification) => $notification->artisan->id === $this->artisanProfile->id
        );
    }

    public function test_admin_can_reject_artisan_kyc(): void
    {
        Notification::fake();

        $reason = 'Blurry passport document and unverified proof of address.';
        $response = $this->actingAs($this->adminUser)->post("/admin/kyc/{$this->artisanProfile->id}/reject", [
            'reason' => $reason,
        ]);

        $response->assertSessionHas('status');

        $this->artisanProfile->refresh();
        $this->assertEquals('REJECTED', $this->artisanProfile->kyc_status);
        $this->assertEquals($reason, $this->artisanProfile->kyc_rejection_reason);

        Notification::assertSentTo(
            $this->artisanUser,
            ArtisanKycRejectedNotification::class,
            fn (ArtisanKycRejectedNotification $notification) =>
                $notification->artisan->id === $this->artisanProfile->id
                && $notification->reason === $reason
        );
    }

    public function test_admin_can_arbitrate_dispute_and_refund_client(): void
    {
        $booking = Booking::create([
            'booking_reference' => 'BK-DISP-REFUND',
            'client_id' => $this->clientUser->id,
            'artisan_profile_id' => $this->artisanProfile->id,
            'scheduled_start_at' => now()->addDay(),
            'service_address' => 'Avenue Louise, Brussels',
            'currency' => 'EUR',
            'subtotal_amount' => 200.00,
            'platform_fee_amount' => 20.00,
            'total_amount' => 220.00,
            'status' => 'DISPUTED',
        ]);

        $dispute = Dispute::create([
            'booking_id' => $booking->id,
            'opened_by_user_id' => $this->clientUser->id,
            'reason' => 'Artisan No-Show',
            'description' => 'The caterer never arrived for our scheduled dinner party.',
            'status' => 'OPEN',
        ]);

        $response = $this->actingAs($this->adminUser)->post("/admin/disputes/{$dispute->id}/resolve", [
            'resolution' => 'REFUND_CLIENT',
            'admin_notes' => 'Confirmed with artisan. 100% full refund approved.',
        ]);

        $response->assertSessionHas('status');

        $dispute->refresh();
        $booking->refresh();

        $this->assertEquals('RESOLVED_REFUND', $dispute->status);
        $this->assertEquals('REFUNDED', $booking->status);
        $this->assertDatabaseHas('transactions', [
            'booking_id' => $booking->id,
            'type' => 'REFUND',
            'amount' => 220.00,
        ]);
    }

    public function test_admin_can_arbitrate_dispute_and_release_to_artisan(): void
    {
        $booking = Booking::create([
            'booking_reference' => 'BK-DISP-REL',
            'client_id' => $this->clientUser->id,
            'artisan_profile_id' => $this->artisanProfile->id,
            'scheduled_start_at' => now()->addDay(),
            'service_address' => 'Grand Place, Brussels',
            'currency' => 'EUR',
            'subtotal_amount' => 150.00,
            'platform_fee_amount' => 15.00,
            'total_amount' => 165.00,
            'status' => 'DISPUTED',
        ]);

        $dispute = Dispute::create([
            'booking_id' => $booking->id,
            'opened_by_user_id' => $this->clientUser->id,
            'reason' => 'Subjective Dissatisfaction',
            'description' => 'Food was slightly spicy.',
            'status' => 'OPEN',
        ]);

        $response = $this->actingAs($this->adminUser)->post("/admin/disputes/{$dispute->id}/resolve", [
            'resolution' => 'RELEASE_ARTISAN',
            'admin_notes' => 'Authentic spice level is customary and specified in menu. Releasing escrow.',
        ]);

        $response->assertSessionHas('status');

        $dispute->refresh();
        $booking->refresh();

        $this->assertEquals('RESOLVED_RELEASE', $dispute->status);
        $this->assertEquals('COMPLETED', $booking->status);
        $this->assertDatabaseHas('transactions', [
            'booking_id' => $booking->id,
            'type' => 'ESCROW_RELEASE',
            'amount' => 150.00,
        ]);
    }

    public function test_admin_can_toggle_user_suspension(): void
    {
        $this->assertFalse((bool) $this->clientUser->is_suspended);

        // Suspend
        $response = $this->actingAs($this->adminUser)->post("/admin/users/{$this->clientUser->id}/toggle-suspension");
        $response->assertSessionHas('status');
        $this->assertTrue((bool) $this->clientUser->fresh()->is_suspended);

        // Re-activate
        $response2 = $this->actingAs($this->adminUser)->post("/admin/users/{$this->clientUser->id}/toggle-suspension");
        $response2->assertSessionHas('status');
        $this->assertFalse((bool) $this->clientUser->fresh()->is_suspended);
    }

    public function test_admin_cannot_suspend_themselves(): void
    {
        $response = $this->actingAs($this->adminUser)->post("/admin/users/{$this->adminUser->id}/toggle-suspension");
        $response->assertSessionHasErrors(['error']);
        $this->assertFalse((bool) $this->adminUser->fresh()->is_suspended);
    }

    public function test_admin_can_create_update_and_delete_cms_content(): void
    {
        // Create
        $responseCreate = $this->actingAs($this->adminUser)->post('/admin/cms', [
            'type' => 'FAQ',
            'title' => 'How does escrow protection work?',
            'body' => 'Funds are securely deposited in Stripe escrow and released upon client confirmation.',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $responseCreate->assertSessionHas('status');
        $this->assertDatabaseHas('cms_contents', [
            'title' => 'How does escrow protection work?',
            'type' => 'FAQ',
        ]);

        $cms = CmsContent::first();

        // Update
        $responseUpdate = $this->actingAs($this->adminUser)->post('/admin/cms', [
            'id' => $cms->id,
            'type' => 'FAQ',
            'title' => 'How does escrow guarantee work on DiasporaPlug?',
            'body' => 'Updated body text.',
            'sort_order' => 2,
            'is_active' => true,
        ]);
        $responseUpdate->assertSessionHas('status');
        $this->assertEquals('How does escrow guarantee work on DiasporaPlug?', $cms->fresh()->title);

        // Delete
        $responseDelete = $this->actingAs($this->adminUser)->delete("/admin/cms/{$cms->id}");
        $responseDelete->assertSessionHas('status');
        $this->assertDatabaseMissing('cms_contents', ['id' => $cms->id]);
    }

    public function test_admin_can_toggle_artisan_explore_directory_visibility(): void
    {
        $this->artisanProfile->update(['kyc_status' => 'APPROVED', 'is_active' => true]);

        // Hide via KYC Queue directory toggle
        $responseHide = $this->actingAs($this->adminUser)->post("/admin/kyc/{$this->artisanProfile->id}/toggle-directory");
        $responseHide->assertSessionHas('status');
        $this->assertFalse((bool) $this->artisanProfile->fresh()->is_active);

        $this->get('/explore')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->where('artisans', fn ($artisans) => collect($artisans)->where('id', $this->artisanProfile->id)->isEmpty())
            );

        // Re-allow via User Details directory toggle
        $responseShow = $this->actingAs($this->adminUser)->post("/admin/users/{$this->artisanUser->id}/toggle-directory");
        $responseShow->assertSessionHas('status');
        $this->assertTrue((bool) $this->artisanProfile->fresh()->is_active);

        $this->get('/explore')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->where('artisans', fn ($artisans) => collect($artisans)->where('id', $this->artisanProfile->id)->isNotEmpty())
            );
    }

    public function test_new_artisans_are_hidden_from_explore_by_default_even_after_kyc_until_admin_allows_them(): void
    {
        // 1. Registered artisan starts hidden by default (is_active = false)
        $this->post('/register', [
            'role' => 'ARTISAN',
            'name' => 'Default Hidden Artisan',
            'email' => 'hidden.default@example.com',
            'phone' => '+393201234567',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'business_name' => 'Hidden By Default Studio',
            'city' => 'Milan',
            'preferred_currency' => 'EUR',
        ])->assertRedirect(route('artisan.onboarding', absolute: false));

        $newUser = User::where('email', 'hidden.default@example.com')->firstOrFail();
        $newProfile = $newUser->artisanProfile()->firstOrFail();
        $this->assertFalse((bool) $newProfile->is_active);

        $this->post('/logout');

        // 2. Client upgrading via becomeVendor also starts hidden (is_active = false)
        $upgradedUser = User::create([
            'name' => 'Upgraded Vendor',
            'email' => 'upgraded.hidden@example.com',
            'password' => 'Password123!',
            'role' => 'CLIENT',
            'preferred_currency' => 'EUR',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($upgradedUser)->post('/artisan/become-vendor', [
            'confirm_permanent_switch' => '1',
        ])->assertRedirect(route('artisan.onboarding', absolute: false));

        $upgradedProfile = $upgradedUser->artisanProfile()->firstOrFail();
        $this->assertFalse((bool) $upgradedProfile->is_active);

        // 3. Even after Admin approves KYC, artisan remains hidden from Explore & public storefront
        $this->actingAs($this->adminUser)
            ->post("/admin/kyc/{$newProfile->id}/approve")
            ->assertSessionHas('status');

        $newProfile->refresh();
        $this->assertEquals('APPROVED', $newProfile->kyc_status);
        $this->assertFalse((bool) $newProfile->is_active);

        $this->post('/logout');

        $this->get('/explore')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('artisans', fn ($artisans) => collect($artisans)->where('id', $newProfile->id)->isEmpty())
            );

        $this->get("/artisans/{$newProfile->slug}")->assertStatus(404);

        // 4. Once Admin explicitly allows them on Explore, they become publicly visible
        $this->actingAs($this->adminUser)
            ->post("/admin/kyc/{$newProfile->id}/toggle-directory")
            ->assertSessionHas('status');

        $this->assertTrue((bool) $newProfile->fresh()->is_active);

        $this->post('/logout');

        $this->get('/explore')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('artisans', fn ($artisans) => collect($artisans)->where('id', $newProfile->id)->isNotEmpty())
            );

        $this->get("/artisans/{$newProfile->slug}")->assertOk();
    }
}
