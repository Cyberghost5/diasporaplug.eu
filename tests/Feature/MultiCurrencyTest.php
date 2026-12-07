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
use App\Services\EscrowBookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MultiCurrencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_location_auto_detects_ngn_for_nigeria_and_eur_for_europe_with_manual_switch(): void
    {
        PlatformSetting::set('eur_to_ngn_rate', '1800', 'currency');

        // Visitor from Nigeria gets NGN automatically
        $this->withHeaders(['CF-IPCountry' => 'NG'])
            ->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('currency', 'NGN')
                ->where('currencyMeta.isAuto', true)
                ->where('currencyMeta.rate', 1800)
            );

        // Visitor from France gets EUR automatically
        $this->withHeaders(['CF-IPCountry' => 'FR'])
            ->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('currency', 'EUR')
                ->where('currencyMeta.isAuto', true)
            );

        // Logged-in user can manually switch currency and reset back to location
        $user = User::factory()->create([
            'preferred_currency' => 'EUR',
            'preferred_currency_auto' => true,
        ]);

        $this->actingAs($user)
            ->post(route('currency.update'), ['currency' => 'NGN'])
            ->assertRedirect();

        $user->refresh();
        $this->assertSame('NGN', $user->preferred_currency);
        $this->assertFalse((bool) $user->preferred_currency_auto);

        // Reset to location from FR resolves back to EUR
        $this->actingAs($user)
            ->withHeaders(['CF-IPCountry' => 'FR'])
            ->post(route('currency.update'), ['currency' => 'auto'])
            ->assertRedirect();

        $user->refresh();
        $this->assertSame('EUR', $user->preferred_currency);
        $this->assertTrue((bool) $user->preferred_currency_auto);
    }

    public function test_admin_can_update_exchange_rate_and_filter_checkout_gateways_by_currency(): void
    {
        $admin = User::factory()->create(['role' => 'ADMIN']);
        $client = User::factory()->create([
            'role' => 'CLIENT',
            'email_verified_at' => now(),
            'preferred_currency' => 'NGN',
            'preferred_currency_auto' => false,
        ]);
        $artisanUser = User::factory()->create(['role' => 'ARTISAN', 'email_verified_at' => now()]);
        $artisanProfile = ArtisanProfile::create([
            'user_id' => $artisanUser->id,
            'business_name' => 'Lagos & Paris Kitchen',
            'slug' => 'lagos-paris-kitchen',
            'city' => 'Paris',
            'country' => 'France',
            'country_code' => 'FR',
            'hourly_rate' => 50,
            'currency' => 'EUR',
            'kyc_status' => 'APPROVED',
            'is_active' => true,
        ]);
        $category = Category::create(['name' => 'Cooks', 'slug' => 'cooks-fx', 'starting_price' => 30]);
        $service = Service::create([
            'artisan_profile_id' => $artisanProfile->id,
            'category_id' => $category->id,
            'title' => 'Jollof Catering Box',
            'pricing_type' => 'FIXED',
            'price_amount' => 50,
            'currency' => 'EUR',
            'duration' => '2 hrs',
            'is_active' => true,
        ]);

        // Admin configures 1 EUR = 1850 NGN and restricts STRIPE to EUR only & PAYSTACK to NGN only
        $this->actingAs($admin)
            ->post(route('admin.settings.gateways'), [
                'active_payment_gateway' => 'STRIPE',
                'client_booking_fee_percent' => 10,
                'physical_store_fee_percent' => 5,
                'eur_to_ngn_rate' => 1850,
                'stripe_enabled' => true,
                'paystack_enabled' => true,
                'flutterwave_enabled' => true,
                'stripe_currencies' => ['EUR'],
                'paystack_currencies' => ['NGN'],
                'flutterwave_currencies' => ['EUR', 'NGN'],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(1850.0, PlatformSetting::getEurToNgnRate());

        // NGN client checkout filters out STRIPE and shows PAYSTACK & FLUTTERWAVE with converted totals
        $this->actingAs($client)
            ->get(route('bookings.checkout', $service->id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('currency', 'NGN')
                ->where('pricing.currency', 'NGN')
                ->where('pricing.subtotal', 92500)
                ->where('pricing.platform_fee', 9250)
                ->where('pricing.total', 101750)
                ->where('pricing.base_total_eur', 55)
                ->where('activeGateway', 'PAYSTACK')
                ->has('enabledGateways', 2)
            );

        // Attempting to force STRIPE while paying in NGN is rejected cleanly
        $this->actingAs($client)
            ->from(route('bookings.checkout', $service->id))
            ->post(route('bookings.store'), [
                'service_id' => $service->id,
                'scheduled_start_at' => now()->addDays(2)->format('Y-m-d H:i:s'),
                'service_address' => '12 Victoria Island',
                'gateway' => 'STRIPE',
                'currency' => 'NGN',
            ])
            ->assertRedirect(route('bookings.checkout', $service->id))
            ->assertSessionHasErrors('gateway');
    }

    public function test_ngn_booking_credits_unified_eur_balance_and_artisan_can_withdraw_in_ngn(): void
    {
        PlatformSetting::set('eur_to_ngn_rate', '1800', 'currency');
        PlatformSetting::set('client_booking_fee_percent', '10', 'pricing');
        PlatformSetting::set('paystack_secret_key', 'sk_test_ngn_flow_123');
        PlatformSetting::set('paystack_currencies', 'EUR,NGN', 'currency');

        Http::fake([
            'https://api.paystack.co/transaction/initialize' => Http::response([
                'status' => true,
                'data' => [
                    'authorization_url' => 'https://checkout.paystack.com/ngn_booking_01',
                    'reference' => 'DP-TESTNGN',
                ],
            ], 200),
            'https://api.paystack.co/transaction/verify/*' => function () {
                $booking = Booking::latest('id')->first();
                return Http::response([
                    'status' => true,
                    'data' => [
                        'status' => 'success',
                        'amount' => (int) round($booking->total_amount * 100),
                        'currency' => 'NGN',
                        'reference' => $booking->booking_reference,
                    ],
                ], 200);
            },
            'https://api.paystack.co/transfer' => Http::response([
                'status' => true,
                'data' => [
                    'transfer_code' => 'TRF_ngn_payout_001',
                    'status' => 'success',
                ],
            ], 200),
        ]);

        $client = User::factory()->create([
            'role' => 'CLIENT',
            'email_verified_at' => now(),
            'preferred_currency' => 'NGN',
            'preferred_currency_auto' => false,
        ]);
        $artisanUser = User::factory()->create([
            'role' => 'ARTISAN',
            'email_verified_at' => now(),
        ]);
        $artisanProfile = ArtisanProfile::create([
            'user_id' => $artisanUser->id,
            'business_name' => 'Aso Oke Tailors',
            'slug' => 'aso-oke-tailors',
            'city' => 'Paris',
            'country' => 'France',
            'country_code' => 'FR',
            'hourly_rate' => 50,
            'currency' => 'EUR',
            'kyc_status' => 'APPROVED',
            'is_active' => true,
            'payout_method' => 'PAYSTACK',
            'payout_currency' => 'NGN',
            'payout_bank_country' => 'NG',
            'paystack_recipient_code' => 'RCP_ngn_artisan_001',
            'payout_bank_code' => '058',
            'payout_account_number' => '0123456789',
            'payout_account_name' => 'Aso Oke Tailors',
        ]);
        $category = Category::create(['name' => 'Tailors', 'slug' => 'tailors-fx', 'starting_price' => 30]);
        $service = Service::create([
            'artisan_profile_id' => $artisanProfile->id,
            'category_id' => $category->id,
            'title' => 'Agbada Suit',
            'pricing_type' => 'FIXED',
            'price_amount' => 50,
            'currency' => 'EUR',
            'duration' => '3 hrs',
            'is_active' => true,
        ]);

        // 1. Client books in NGN (50 EUR -> 90,000 NGN subtotal + 9,000 NGN fee = 99,000 NGN)
        $this->actingAs($client)
            ->post(route('bookings.store'), [
                'service_id' => $service->id,
                'scheduled_start_at' => now()->addDays(3)->format('Y-m-d H:i:s'),
                'service_address' => 'Lagos / Paris',
                'gateway' => 'PAYSTACK',
                'currency' => 'NGN',
            ])
            ->assertRedirect('https://checkout.paystack.com/ngn_booking_01');

        $booking = Booking::latest('id')->firstOrFail();
        $this->assertSame('NGN', $booking->currency);
        $this->assertSame(90000.0, (float) $booking->subtotal_amount);
        $this->assertSame(99000.0, (float) $booking->total_amount);
        $this->assertSame(50.0, (float) $booking->base_subtotal_eur);
        $this->assertSame(55.0, (float) $booking->base_total_eur);

        // 2. Payment verified -> artisan accepts -> client marks completed
        $this->actingAs($client)
            ->get(route('bookings.callback', ['reference' => $booking->booking_reference, 'trxref' => $booking->booking_reference]))
            ->assertRedirect(route('bookings.show', $booking->booking_reference));

        app(EscrowBookingService::class)->artisanRespond($booking->fresh(), 'ACCEPT');
        app(EscrowBookingService::class)->completeBooking($booking->fresh());

        // 3. Artisan's Model A ledger shows €50.00 availableBalance
        $this->actingAs($artisanUser)
            ->get(route('artisan.earnings'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('availableBalance', 50)
                ->where('eurToNgnRate', 1800)
            );

        // 4. Artisan withdraws €50.00 into NGN -> Paystack receives 50 * 1800 = 90,000 NGN
        $this->actingAs($artisanUser)
            ->post(route('artisan.payout.request'), ['gateway' => 'PAYSTACK'])
            ->assertSessionHasNoErrors();

        Http::assertSent(function ($request) {
            return str_ends_with($request->url(), '/transfer')
                && ($request['currency'] ?? null) === 'NGN'
                && (int) ($request['amount'] ?? 0) === 9000000;
        });

        $payoutTx = Transaction::where('artisan_profile_id', $artisanProfile->id)
            ->where('type', 'PAYOUT')
            ->firstOrFail();
        $this->assertSame('NGN', $payoutTx->currency);
        $this->assertSame(90000.0, (float) $payoutTx->amount);
        $this->assertSame(50.0, (float) $payoutTx->base_amount_eur);

        // Remaining balance is now 0
        $this->actingAs($artisanUser)
            ->get(route('artisan.earnings'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('availableBalance', 0)
            );
    }

    public function test_subscription_checkout_converts_plan_price_to_ngn_when_selected(): void
    {
        PlatformSetting::set('eur_to_ngn_rate', '1700', 'currency');
        PlatformSetting::set('paystack_secret_key', 'sk_test_sub_ngn_123');
        PlatformSetting::set('paystack_currencies', 'NGN', 'currency');

        Http::fake([
            'https://api.paystack.co/transaction/initialize' => Http::response([
                'status' => true,
                'data' => [
                    'authorization_url' => 'https://checkout.paystack.com/sub_ngn_01',
                    'reference' => 'paystack_sub_ngn_test',
                ],
            ], 200),
            'https://api.paystack.co/transaction/verify/*' => function () {
                $co = SubscriptionCheckout::latest('id')->first();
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
            'email_verified_at' => now(),
            'preferred_currency' => 'NGN',
            'preferred_currency_auto' => false,
        ]);

        // 26.99 EUR * 1700 = 45,883.00 NGN
        $this->actingAs($artisan)
            ->post(route('subscription.subscribe'), [
                'tier' => Subscription::TIER_STANDARD_VENDOR,
                'plan_interval' => 'ANNUAL',
                'gateway' => 'PAYSTACK',
                'currency' => 'NGN',
            ])
            ->assertRedirect('https://checkout.paystack.com/sub_ngn_01');

        $checkout = SubscriptionCheckout::where('user_id', $artisan->id)->latest('id')->firstOrFail();
        $this->assertSame('NGN', $checkout->currency);
        $this->assertSame(45883.0, (float) $checkout->amount);

        $this->actingAs($artisan)
            ->get(route('subscription.callback', ['reference' => $checkout->reference, 'trxref' => $checkout->reference]))
            ->assertRedirect(route('subscription.show'));

        $sub = $artisan->subscriptions()->firstOrFail();
        $this->assertSame('NGN', $sub->currency);
        $this->assertSame('45883.00', (string) $sub->next_charge_amount);
    }
}
