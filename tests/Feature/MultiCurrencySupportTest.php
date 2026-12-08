<?php

namespace Tests\Feature;

use App\Models\ArtisanProfile;
use App\Models\Booking;
use App\Models\Category;
use App\Models\PlatformSetting;
use App\Models\Service;
use App\Models\Subscription;
use App\Models\SubscriptionCheckout;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MultiCurrencySupportTest extends TestCase
{
    use RefreshDatabase;

    public function test_location_auto_detects_currency_and_user_can_switch_and_reset(): void
    {
        // Nigeria Geo-IP resolves NGN, while European visitors default to EUR
        $this->withHeaders(['CF-IPCountry' => 'NG'])
            ->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('currency', 'NGN')
                ->where('currencyMeta.isAuto', true)
                ->where('currencyMeta.source', 'geo_ip')
            );

        $this->withHeaders(['CF-IPCountry' => 'FR'])
            ->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('currency', 'EUR')
                ->where('currencyMeta.isAuto', true)
                ->where('currencyMeta.source', 'default')
            );

        // Logged-in user can explicitly select NGN and later reset to location
        $user = User::factory()->create([
            'preferred_currency' => 'EUR',
            'preferred_currency_auto' => true,
        ]);

        $this->actingAs($user)
            ->post(route('currency.update'), ['currency' => 'NGN'])
            ->assertRedirect();

        $user->refresh();
        $this->assertSame('NGN', $user->preferred_currency);
        $this->assertFalse($user->preferred_currency_auto);

        $this->actingAs($user)
            ->withHeaders(['CF-IPCountry' => 'FR'])
            ->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('currency', 'NGN')
                ->where('currencyMeta.isAuto', false)
            );

        // Reset to location ("auto") clears manual override
        $this->actingAs($user)
            ->withHeaders(['CF-IPCountry' => 'FR'])
            ->post(route('currency.update'), ['currency' => 'auto'])
            ->assertRedirect();

        $user->refresh();
        $this->assertSame('EUR', $user->preferred_currency);
        $this->assertTrue($user->preferred_currency_auto);
    }

    public function test_admin_can_configure_eur_to_ngn_rate_and_gateway_currencies(): void
    {
        $admin = User::factory()->create(['role' => 'ADMIN']);

        $this->actingAs($admin)
            ->post(route('admin.settings.gateways'), [
                'active_payment_gateway' => 'STRIPE',
                'eur_to_ngn_rate' => 1800,
                'stripe_enabled' => true,
                'paystack_enabled' => true,
                'flutterwave_enabled' => true,
                'stripe_currencies' => ['EUR'],
                'paystack_currencies' => ['NGN'],
                'flutterwave_currencies' => ['EUR', 'NGN'],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(1800.0, PlatformSetting::getEurToNgnRate());
        $this->assertSame(['EUR'], PlatformSetting::getGatewayCurrencies('STRIPE'));
        $this->assertSame(['NGN'], PlatformSetting::getGatewayCurrencies('PAYSTACK'));
        $this->assertSame(['EUR', 'NGN'], PlatformSetting::getGatewayCurrencies('FLUTTERWAVE'));
    }

    public function test_checkout_filters_gateways_by_currency_and_processes_ngn_escrow_and_model_a_payout(): void
    {
        PlatformSetting::set('eur_to_ngn_rate', '1750', 'currency');
        PlatformSetting::set('client_booking_fee_percent', '10', 'pricing');
        PlatformSetting::set('active_payment_gateway', 'STRIPE', 'payment');
        PlatformSetting::set('stripe_currencies', 'EUR', 'currency');
        PlatformSetting::set('paystack_currencies', 'NGN', 'currency');
        PlatformSetting::set('flutterwave_currencies', 'EUR,NGN', 'currency');
        PlatformSetting::set('paystack_secret_key', 'sk_test_paystack_multi_123');
        PlatformSetting::set('flutterwave_secret_key', 'FLWSECK_TEST_multi_123');

        Http::fake([
            'https://api.paystack.co/transaction/initialize' => Http::response([
                'status' => true,
                'data' => [
                    'authorization_url' => 'https://checkout.paystack.com/ngn-test-001',
                    'reference' => 'DP-TEST',
                ],
            ], 200),
            'https://api.paystack.co/transaction/verify/*' => function ($request) {
                $ref = basename($request->url());

                return Http::response([
                    'status' => true,
                    'data' => [
                        'status' => 'success',
                        'amount' => 7700000, // 77,000 NGN in kobo
                        'currency' => 'NGN',
                        'reference' => $ref,
                    ],
                ], 200);
            },
            'https://api.paystack.co/transfer' => Http::response([
                'status' => true,
                'data' => ['transfer_code' => 'TRF_ngn_payout_001', 'id' => 9911],
            ], 200),
        ]);

        $category = Category::create([
            'name' => 'Catering',
            'slug' => 'catering-multi-test',
            'starting_price' => 30,
        ]);

        $artisanUser = User::factory()->create([
            'role' => 'ARTISAN',
            'email_verified_at' => now(),
        ]);
        $artisanProfile = ArtisanProfile::create([
            'user_id' => $artisanUser->id,
            'business_name' => 'Jollof Express',
            'slug' => 'jollof-express-test',
            'city' => 'Paris',
            'country' => 'France',
            'country_code' => 'FR',
            'hourly_rate' => 40,
            'currency' => 'EUR',
            'kyc_status' => 'APPROVED',
            'is_active' => true,
            'payout_method' => 'PAYSTACK',
            'payout_currency' => 'NGN',
            'paystack_recipient_code' => 'RCP_ngn_artisan_001',
            'payout_bank_code' => '058',
            'payout_account_number' => '0123456789',
        ]);
        $service = Service::create([
            'artisan_profile_id' => $artisanProfile->id,
            'category_id' => $category->id,
            'title' => 'Party Jollof Tray',
            'description' => 'Authentic party jollof tray.',
            'pricing_type' => 'FIXED',
            'price_amount' => 40.00,
            'currency' => 'EUR',
            'duration' => '60 mins',
            'duration_minutes' => 60,
            'is_active' => true,
        ]);

        $client = User::factory()->create([
            'role' => 'CLIENT',
            'preferred_currency' => 'EUR',
            'preferred_currency_auto' => false,
            'email_verified_at' => now(),
        ]);

        // In EUR, only STRIPE and FLUTTERWAVE appear; PAYSTACK is filtered out
        $this->actingAs($client)
            ->get(route('bookings.checkout', $service->id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('pricing.currency', 'EUR')
                ->where('pricing.total', 44)
                ->where('enabledGateways', fn ($gws) => collect($gws)->pluck('id')->all() === ['STRIPE', 'FLUTTERWAVE'])
            );

        // Attempting PAYSTACK with EUR fails cleanly
        $this->actingAs($client)
            ->post(route('bookings.store'), [
                'service_id' => $service->id,
                'scheduled_start_at' => now()->addDays(2)->setTime(11, 0)->toIso8601String(),
                'service_address' => '10 Rue de Rivoli, Paris',
                'gateway' => 'PAYSTACK',
                'currency' => 'EUR',
            ])
            ->assertSessionHasErrors('gateway');

        // Client switches to NGN -> PAYSTACK & FLUTTERWAVE appear (STRIPE excluded) & prices convert (40 * 1750 = 70,000 + 7,000 fee = 77,000)
        $this->actingAs($client)
            ->post(route('currency.update'), ['currency' => 'NGN'])
            ->assertRedirect();

        $this->actingAs($client)
            ->get(route('bookings.checkout', $service->id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('pricing.currency', 'NGN')
                ->where('pricing.subtotal', 70000)
                ->where('pricing.platform_fee', 7000)
                ->where('pricing.total', 77000)
                ->where('pricing.base_total_eur', 44)
                ->where('activeGateway', 'PAYSTACK')
                ->where('enabledGateways', fn ($gws) => collect($gws)->pluck('id')->all() === ['PAYSTACK', 'FLUTTERWAVE'])
            );

        // Client pays with PAYSTACK in NGN
        $this->actingAs($client)
            ->post(route('bookings.store'), [
                'service_id' => $service->id,
                'scheduled_start_at' => now()->addDays(2)->setTime(11, 0)->toIso8601String(),
                'service_address' => '10 Rue de Rivoli, Paris',
                'gateway' => 'PAYSTACK',
                'currency' => 'NGN',
            ])
            ->assertRedirect('https://checkout.paystack.com/ngn-test-001');

        $booking = Booking::where('client_id', $client->id)->latest('id')->firstOrFail();
        $this->assertSame('NGN', $booking->currency);
        $this->assertEquals(77000.0, $booking->total_amount);
        $this->assertEquals(40.0, $booking->base_subtotal_eur);
        $this->assertEquals(44.0, $booking->base_total_eur);

        // Callback confirms NGN payment -> artisan accepts -> client completes
        $this->actingAs($client)
            ->get(route('bookings.callback', ['reference' => $booking->booking_reference, 'trxref' => $booking->booking_reference]))
            ->assertRedirect(route('bookings.show', $booking->booking_reference));

        $this->actingAs($artisanUser)
            ->post(route('artisan.orders.respond', $booking->booking_reference), ['action' => 'ACCEPT'])
            ->assertSessionHasNoErrors();

        $this->actingAs($client)
            ->post(route('bookings.complete', $booking->booking_reference))
            ->assertSessionHasNoErrors();

        // Model A: Artisan dashboard & earnings remain unified in EUR (€40.00 available)
        $this->actingAs($artisanUser)
            ->get(route('artisan.earnings'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('availableBalance', 40)
                ->where('currency', 'EUR')
            );

        // Artisan withdraws €40.00 balance in NGN (₦70,000) via Paystack
        $this->actingAs($artisanUser)
            ->post(route('artisan.payout.request'), ['gateway' => 'PAYSTACK'])
            ->assertSessionHasNoErrors();

        Http::assertSent(function ($request) {
            return str_ends_with($request->url(), '/transfer')
                && $request['currency'] === 'NGN'
                && (int) $request['amount'] === 7000000;
        });

        $payoutTx = Transaction::where('artisan_profile_id', $artisanProfile->id)
            ->where('type', 'PAYOUT')
            ->latest('id')
            ->firstOrFail();

        $this->assertSame('NGN', $payoutTx->currency);
        $this->assertEquals(70000.0, $payoutTx->amount);
        $this->assertEquals(40.0, $payoutTx->base_amount_eur);

        // Balance is now cleanly zeroed out in EUR
        $this->actingAs($artisanUser)
            ->get(route('artisan.earnings'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('availableBalance', 0)
            );
    }

    public function test_vendor_subscription_checkout_converts_and_charges_in_ngn(): void
    {
        PlatformSetting::set('eur_to_ngn_rate', '1750', 'currency');
        PlatformSetting::set('paystack_secret_key', 'sk_test_paystack_sub_ngn');
        PlatformSetting::set('paystack_currencies', 'EUR,NGN', 'currency');

        $capturedInit = null;
        Http::fake([
            'https://api.paystack.co/transaction/initialize' => function ($request) use (&$capturedInit) {
                $capturedInit = $request->data();

                return Http::response([
                    'status' => true,
                    'data' => [
                        'authorization_url' => 'https://checkout.paystack.com/sub-ngn-001',
                        'reference' => $capturedInit['reference'] ?? 'pst_ref',
                    ],
                ], 200);
            },
            'https://api.paystack.co/transaction/verify/*' => function () {
                $co = SubscriptionCheckout::latest('id')->firstOrFail();

                return Http::response([
                    'status' => true,
                    'data' => [
                        'status' => 'success',
                        'amount' => (int) round($co->verification_amount * 100),
                        'currency' => 'NGN',
                        'reference' => $co->reference,
                        'authorization' => [
                            'authorization_code' => 'AUTH_ngn_sub_001',
                            'card_type' => 'visa',
                            'last4' => '4242',
                            'reusable' => true,
                        ],
                    ],
                ], 200);
            },
        ]);

        $artisan = User::factory()->create([
            'role' => 'ARTISAN',
            'preferred_currency' => 'NGN',
            'preferred_currency_auto' => false,
            'email_verified_at' => now(),
        ]);

        $this->actingAs($artisan)
            ->post(route('subscription.subscribe'), [
                'tier' => Subscription::TIER_STANDARD_VENDOR,
                'plan_interval' => 'ANNUAL',
                'gateway' => 'PAYSTACK',
                'currency' => 'NGN',
            ])
            ->assertRedirect('https://checkout.paystack.com/sub-ngn-001');

        // 26.99 EUR * 1750 = 47,232.50 NGN = 4,723,250 kobo
        $checkout = SubscriptionCheckout::where('user_id', $artisan->id)->latest('id')->firstOrFail();
        $this->assertSame('NGN', $checkout->currency);
        $this->assertEquals(47232.5, (float) $checkout->amount);
        $this->assertSame('NGN', $capturedInit['currency'] ?? null);
        $this->assertSame(4723250, $capturedInit['amount'] ?? null);

        $this->actingAs($artisan)
            ->get(route('subscription.callback', ['reference' => $checkout->reference, 'trxref' => $checkout->reference]))
            ->assertRedirect(route('subscription.show'));

        $sub = $artisan->subscriptions()->firstOrFail();
        $this->assertSame('NGN', $sub->currency);
        $this->assertEquals(47232.5, (float) $sub->next_charge_amount);
    }

    public function test_admin_can_fetch_live_eur_ngn_rate_from_free_public_api(): void
    {
        Http::fake([
            'https://open.er-api.com/v6/latest/EUR' => Http::response([
                'result' => 'success',
                'time_last_update_utc' => 'Mon, 07 Dec 2026 00:02:01 +0000',
                'rates' => [
                    'NGN' => 1785.42,
                ],
            ], 200),
        ]);

        $client = User::factory()->create(['role' => 'CLIENT']);
        $this->actingAs($client)
            ->getJson(route('admin.settings.live-fx-rate'))
            ->assertForbidden();

        $admin = User::factory()->create(['role' => 'ADMIN']);
        $this->actingAs($admin)
            ->getJson(route('admin.settings.live-fx-rate'))
            ->assertOk()
            ->assertJson([
                'success' => true,
                'eur_to_ngn' => 1785.42,
                'eur_for_1000_ngn' => 0.56,
                'source' => 'open.er-api.com',
            ]);
    }
}
