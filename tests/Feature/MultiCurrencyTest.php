<?php

namespace Tests\Feature;

use App\Models\ArtisanProfile;
use App\Models\Booking;
use App\Models\Category;
use App\Models\PlatformSetting;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\User;
use App\Services\CurrencyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MultiCurrencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_platform_enforces_eur_across_locations_and_currency_updates(): void
    {
        $this->withHeaders(['CF-IPCountry' => 'NG'])
            ->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('currency', 'EUR')
                ->where('currencyMeta.isAuto', false)
                ->where('currencyMeta.rate', 1)
                ->where('currencyMeta.baseCurrency', 'EUR')
                ->has('currencyMeta.supported', 1)
            );

        $this->withHeaders(['CF-IPCountry' => 'FR'])
            ->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('currency', 'EUR')
                ->where('currencyMeta.rate', 1)
            );

        $user = User::factory()->create([
            'preferred_currency' => 'NGN',
            'preferred_currency_auto' => true,
        ]);

        $this->actingAs($user)
            ->post(route('currency.update'), ['currency' => 'NGN'])
            ->assertRedirect();

        $user->refresh();
        $this->assertSame('EUR', $user->preferred_currency);
        $this->assertFalse((bool) $user->preferred_currency_auto);

        $this->assertSame('EUR', CurrencyService::normalizeCurrency('NGN'));
        $this->assertSame(100.0, CurrencyService::convertFromEur(100.0, 'NGN'));
    }

    public function test_checkout_and_subscriptions_expose_only_stripe_and_flutterwave_in_eur(): void
    {
        $admin = User::factory()->create(['role' => 'ADMIN']);
        $client = User::factory()->create([
            'role' => 'CLIENT',
            'email_verified_at' => now(),
            'preferred_currency' => 'EUR',
        ]);
        $artisanUser = User::factory()->create(['role' => 'ARTISAN', 'email_verified_at' => now()]);
        $artisanProfile = ArtisanProfile::create([
            'user_id' => $artisanUser->id,
            'business_name' => 'Paris Kitchen Studio',
            'slug' => 'paris-kitchen-studio',
            'city' => 'Paris',
            'country' => 'France',
            'country_code' => 'FR',
            'hourly_rate' => 50,
            'currency' => 'EUR',
            'kyc_status' => 'APPROVED',
            'is_active' => true,
        ]);
        $category = Category::create(['name' => 'Cooks', 'slug' => 'cooks-eur', 'starting_price' => 30]);
        $service = Service::create([
            'artisan_profile_id' => $artisanProfile->id,
            'category_id' => $category->id,
            'title' => 'Jollof Catering Box',
            'pricing_type' => 'FIXED',
            'price_amount' => 50,
            'currency' => 'EUR',
            'duration' => '60 mins',
            'duration_minutes' => 60,
            'is_active' => true,
        ]);

        // Admin cannot set active gateway to PAYSTACK and settings expose only STRIPE + FLUTTERWAVE
        $this->actingAs($admin)
            ->post(route('admin.settings.gateways'), [
                'active_payment_gateway' => 'PAYSTACK',
            ])
            ->assertSessionHasErrors('active_payment_gateway');

        $this->actingAs($admin)
            ->post(route('admin.settings.gateways'), [
                'active_payment_gateway' => 'FLUTTERWAVE',
                'stripe_enabled' => true,
                'flutterwave_enabled' => true,
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($client)
            ->get(route('bookings.checkout', $service->id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('pricing.currency', 'EUR')
                ->where('pricing.unit_price', 50)
                ->has('enabledGateways', 2)
                ->where('enabledGateways.0.id', 'STRIPE')
                ->where('enabledGateways.1.id', 'FLUTTERWAVE')
            );

        // NGN & PAYSTACK submissions are rejected
        $this->actingAs($client)
            ->post(route('bookings.store'), [
                'service_id' => $service->id,
                'scheduled_start_at' => now()->addDays(2)->setTime(12, 0)->format('Y-m-d H:i:s'),
                'service_address' => '10 Rue Lafayette, Paris',
                'currency' => 'NGN',
            ])
            ->assertSessionHasErrors('currency');

        $this->actingAs($client)
            ->post(route('bookings.store'), [
                'service_id' => $service->id,
                'scheduled_start_at' => now()->addDays(2)->setTime(12, 0)->format('Y-m-d H:i:s'),
                'service_address' => '10 Rue Lafayette, Paris',
                'gateway' => 'PAYSTACK',
                'currency' => 'EUR',
            ])
            ->assertSessionHasErrors('gateway');
    }

    public function test_booking_and_payout_execute_strictly_in_eur(): void
    {
        PlatformSetting::set('stripe_secret_key', 'sk_test_eur_123');
        PlatformSetting::set('stripe_enabled', true);

        Http::fake([
            'https://api.stripe.com/v1/checkout/sessions*' => Http::response([
                'id' => 'cs_eur_001',
                'url' => 'https://checkout.stripe.com/pay/cs_eur_001',
                'status' => 'complete',
                'payment_status' => 'paid',
                'amount_total' => 11000,
                'currency' => 'eur',
                'payment_intent' => 'pi_eur_001',
            ], 200),
            'https://api.stripe.com/v1/transfers*' => Http::response([
                'id' => 'tr_eur_001',
                'amount' => 10000,
            ], 200),
        ]);

        $client = User::factory()->create(['role' => 'CLIENT', 'email_verified_at' => now()]);
        $artisanUser = User::factory()->create(['role' => 'ARTISAN', 'email_verified_at' => now()]);
        $profile = ArtisanProfile::create([
            'user_id' => $artisanUser->id,
            'business_name' => 'Euro Hair Studio',
            'slug' => 'euro-hair-studio',
            'city' => 'Berlin',
            'country' => 'Germany',
            'country_code' => 'DE',
            'hourly_rate' => 100,
            'currency' => 'EUR',
            'kyc_status' => 'APPROVED',
            'is_active' => true,
            'payout_method' => 'STRIPE',
            'stripe_connect_id' => 'acct_test_eu_01',
            'stripe_payouts_enabled' => true,
            'payout_currency' => 'EUR',
        ]);
        $category = Category::create(['name' => 'Barbers', 'slug' => 'barbers-eur', 'starting_price' => 30]);
        $service = Service::create([
            'artisan_profile_id' => $profile->id,
            'category_id' => $category->id,
            'title' => 'Executive Cut',
            'pricing_type' => 'FIXED',
            'price_amount' => 100,
            'currency' => 'EUR',
            'duration' => '60 mins',
            'duration_minutes' => 60,
            'is_active' => true,
        ]);

        $this->actingAs($client)
            ->post(route('bookings.store'), [
                'service_id' => $service->id,
                'scheduled_start_at' => now()->addDays(2)->setTime(12, 0)->format('Y-m-d H:i:s'),
                'service_address' => 'Torstrasse 5, Berlin',
                'gateway' => 'STRIPE',
                'currency' => 'EUR',
            ])
            ->assertRedirect();

        $booking = Booking::where('client_id', $client->id)->firstOrFail();
        $this->assertSame('EUR', $booking->currency);
        $this->assertEquals(1.0, (float) $booking->eur_exchange_rate);
        $this->assertEquals(110.0, (float) $booking->total_amount);

        Transaction::create([
            'booking_id' => $booking->id,
            'artisan_profile_id' => $profile->id,
            'type' => 'ESCROW_RELEASE',
            'amount' => 100,
            'currency' => 'EUR',
            'base_amount_eur' => 100,
            'gateway' => 'STRIPE',
            'status' => 'SUCCEEDED',
        ]);

        $this->actingAs($artisanUser)
            ->post(route('artisan.payout.request'), ['gateway' => 'STRIPE'])
            ->assertRedirect();

        $payoutTx = Transaction::where('artisan_profile_id', $profile->id)
            ->where('type', 'PAYOUT')
            ->firstOrFail();

        $this->assertSame('EUR', $payoutTx->currency);
        $this->assertEquals(100.0, (float) $payoutTx->amount);
        $this->assertEquals(100.0, (float) $payoutTx->base_amount_eur);
    }
}
