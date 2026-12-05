<?php

namespace Tests\Feature;

use App\Models\ArtisanProfile;
use App\Models\Booking;
use App\Models\Service;
use App\Models\Subscription;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminUserDetailsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_individual_user_details_with_subscriptions_expiration_and_transactions(): void
    {
        $admin = User::factory()->create(['role' => 'ADMIN']);
        $artisanUser = User::factory()->create([
            'role' => 'ARTISAN',
            'name' => 'Amara Okafor',
            'email' => 'amara@example.com',
            'preferred_locale' => 'fr',
        ]);
        $clientUser = User::factory()->create([
            'role' => 'CLIENT',
            'name' => 'Claire Martin',
        ]);

        $categoryId = DB::table('categories')->insertGetId([
            'name' => 'Tailoring',
            'slug' => 'tailoring',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $artisanProfile = ArtisanProfile::create([
            'user_id' => $artisanUser->id,
            'business_name' => 'Amara Couture Paris',
            'slug' => 'amara-couture-paris',
            'city' => 'Paris',
            'country' => 'France',
            'country_code' => 'FR',
            'currency' => 'EUR',
            'kyc_status' => 'APPROVED',
        ]);

        $service = Service::create([
            'artisan_profile_id' => $artisanProfile->id,
            'category_id' => $categoryId,
            'title' => 'Bespoke Suit Fitting',
            'description' => 'Tailored custom suit',
            'pricing_type' => 'FIXED',
            'price_amount' => 180,
            'currency' => 'EUR',
            'is_active' => true,
        ]);

        $expiresAt = now()->addDays(18);
        $subscription = Subscription::create([
            'user_id' => $artisanUser->id,
            'tier' => Subscription::TIER_PRO_BUSINESS,
            'region' => 'EUROPE_GLOBAL',
            'gateway' => 'STRIPE',
            'stripe_subscription_id' => 'sub_test_amara_001',
            'plan_interval' => 'MONTHLY',
            'status' => 'ACTIVE',
            'current_period_start' => now()->subDays(12),
            'current_period_end' => $expiresAt,
        ]);

        $booking = Booking::create([
            'booking_reference' => 'DP-998877',
            'client_id' => $clientUser->id,
            'artisan_profile_id' => $artisanProfile->id,
            'service_id' => $service->id,
            'scheduled_start_at' => now()->addDays(2),
            'currency' => 'EUR',
            'subtotal_amount' => 180,
            'platform_fee_amount' => 18,
            'total_amount' => 198,
            'status' => 'CONFIRMED',
        ]);

        $transaction = Transaction::create([
            'booking_id' => $booking->id,
            'artisan_profile_id' => $artisanProfile->id,
            'type' => 'ESCROW_HOLD',
            'amount' => 198,
            'currency' => 'EUR',
            'gateway' => 'STRIPE',
            'gateway_reference' => 'pi_test_998877',
            'status' => 'SUCCEEDED',
        ]);

        // Users directory renders tier & expiration info
        $this->actingAs($admin)
            ->get(route('admin.users', ['search' => 'amara@example.com']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Users')
                ->where('users.data.0.id', $artisanUser->id)
                ->where('users.data.0.subscription_tier_name', 'Pro Business')
                ->where('users.data.0.subscription_expires_at', $expiresAt->format('M j, Y'))
            );

        // Individual User Details page loads subscriptions, expiration, transactions, bookings, and KYC info
        $this->actingAs($admin)
            ->get(route('admin.users.show', $artisanUser->id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/UserShow')
                ->where('user.id', $artisanUser->id)
                ->where('user.email', 'amara@example.com')
                ->where('user.artisan_profile.business_name', 'Amara Couture Paris')
                ->where('activeSubscription.id', $subscription->id)
                ->where('activeSubscription.tier_name', 'Pro Business')
                ->where('activeSubscription.current_period_end_date', $expiresAt->format('M j, Y'))
                ->where('subscriptions.0.stripe_subscription_id', 'sub_test_amara_001')
                ->where('transactions.0.id', $transaction->id)
                ->where('transactions.0.amount', 198)
                ->where('transactions.0.booking_reference', 'DP-998877')
                ->where('bookings.0.reference', 'DP-998877')
                ->where('stats.transactions_count', 1)
                ->where('stats.subscriptions_count', 1)
                ->where('stats.bookings_count', 1)
            );
    }

    public function test_non_admin_cannot_view_admin_user_details_page(): void
    {
        $client = User::factory()->create(['role' => 'CLIENT']);
        $target = User::factory()->create(['role' => 'CLIENT']);

        $this->actingAs($client)
            ->get(route('admin.users.show', $target->id))
            ->assertForbidden();
    }
}
