<?php

namespace Tests\Feature;

use App\Models\ArtisanProfile;
use App\Models\Booking;
use App\Models\Category;
use App\Models\PlatformSetting;
use App\Models\PortfolioItem;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ArtisanStorefrontAndPayoutTest extends TestCase
{
    use RefreshDatabase;

    protected User $client;
    protected User $artisanUser;
    protected ArtisanProfile $artisanProfile;
    protected Category $category;
    protected Service $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = User::factory()->create([
            'name' => 'Amaka Client',
            'role' => 'CLIENT',
            'email_verified_at' => now(),
        ]);

        $this->artisanUser = User::factory()->create([
            'name' => 'Kwame Artisan',
            'role' => 'ARTISAN',
            'email_verified_at' => now(),
        ]);

        $this->artisanProfile = ArtisanProfile::create([
            'user_id' => $this->artisanUser->id,
            'business_name' => 'Kwame Authentic Grill',
            'slug' => 'kwame-authentic-grill',
            'city' => 'London',
            'country' => 'United Kingdom',
            'country_code' => 'GB',
            'kyc_status' => 'APPROVED',
            'hourly_rate' => 60,
            'member_discount_rate' => 50,
            'currency' => 'EUR',
        ]);

        $this->category = Category::create([
            'name' => 'Cooks & Catering',
            'slug' => 'cooks',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $this->service = Service::create([
            'artisan_profile_id' => $this->artisanProfile->id,
            'category_id' => $this->category->id,
            'title' => 'Private Chef Tasting',
            'price_amount' => 120,
            'currency' => 'EUR',
            'duration' => '2 hours',
            'duration_minutes' => 120,
            'pricing_type' => 'FIXED',
        ]);
    }

    public function test_client_dashboard_shows_only_paid_bookings_and_real_stats(): void
    {
        Booking::create([
            'booking_reference' => 'DP-UNPAID01',
            'client_id' => $this->client->id,
            'artisan_profile_id' => $this->artisanProfile->id,
            'service_id' => $this->service->id,
            'scheduled_start_at' => Carbon::now()->addDays(3),
            'scheduled_end_at' => Carbon::now()->addDays(3)->addHours(2),
            'service_address' => '10 Downing Street',
            'subtotal_amount' => 120,
            'platform_fee_amount' => 12,
            'total_amount' => 132,
            'currency' => 'EUR',
            'status' => 'PENDING_PAYMENT',
        ]);

        Booking::create([
            'booking_reference' => 'DP-PAID0001',
            'client_id' => $this->client->id,
            'artisan_profile_id' => $this->artisanProfile->id,
            'service_id' => $this->service->id,
            'scheduled_start_at' => Carbon::now()->addDays(4),
            'scheduled_end_at' => Carbon::now()->addDays(4)->addHours(2),
            'service_address' => '12 Baker Street',
            'subtotal_amount' => 120,
            'platform_fee_amount' => 12,
            'total_amount' => 132,
            'currency' => 'EUR',
            'status' => 'PENDING_ACCEPTANCE',
        ]);

        $this->actingAs($this->client)
            ->get('/dashboard')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('stats.total_bookings', 1)
                ->where('stats.active_escrow_count', 1)
                ->has('bookings', 1)
                ->where('bookings.0.reference', 'DP-PAID0001')
                ->has('categories', 1)
            );
    }

    public function test_artisan_can_upload_and_remove_cover_and_portfolio_photos(): void
    {
        Storage::fake('public');

        $coverRes = $this->actingAs($this->artisanUser)->post(route('artisan.storefront.cover'), [
            'cover_image' => UploadedFile::fake()->image('storefront-cover.jpg', 1200, 600),
        ]);

        $coverRes->assertRedirect();
        $this->artisanProfile->refresh();
        $this->assertNotNull($this->artisanProfile->cover_image);
        $this->assertStringStartsWith('/storage/storefronts/', $this->artisanProfile->cover_image);

        // Public fallback media route serves uploaded cover photo
        $this->get($this->artisanProfile->cover_image)->assertStatus(200);

        $portfolioRes = $this->actingAs($this->artisanUser)->post(route('artisan.portfolio.store'), [
            'image' => UploadedFile::fake()->image('jollof.png', 800, 800),
            'caption' => 'Signature Smoky Jollof',
        ]);

        $portfolioRes->assertRedirect();
        $item = PortfolioItem::where('artisan_profile_id', $this->artisanProfile->id)->first();
        $this->assertNotNull($item);
        $this->assertEquals('Signature Smoky Jollof', $item->caption);

        $this->get($item->media_url)->assertStatus(200);

        // Delete portfolio & cover
        $this->actingAs($this->artisanUser)->delete(route('artisan.portfolio.delete', $item->id))->assertRedirect();
        $this->assertDatabaseMissing('portfolio_items', ['id' => $item->id]);

        $this->actingAs($this->artisanUser)->delete(route('artisan.storefront.cover.delete'))->assertRedirect();
        $this->artisanProfile->refresh();
        $this->assertNull($this->artisanProfile->cover_image);
    }

    public function test_artisan_can_onboard_stripe_express_payout_account(): void
    {
        PlatformSetting::set('stripe_secret_key', 'sk_test_stripe_payout_123');

        Http::fake([
            'https://api.stripe.com/v1/accounts' => Http::response([
                'id' => 'acct_express_999',
                'payouts_enabled' => false,
            ], 200),
            'https://api.stripe.com/v1/account_links' => Http::response([
                'url' => 'https://connect.stripe.com/setup/e/acct_express_999',
            ], 200),
            'https://api.stripe.com/v1/accounts/acct_express_999' => Http::response([
                'id' => 'acct_express_999',
                'payouts_enabled' => true,
                'charges_enabled' => true,
                'details_submitted' => true,
            ], 200),
        ]);

        $connectRes = $this->actingAs($this->artisanUser)->post(route('artisan.payout.stripe.connect'));
        $connectRes->assertRedirect('https://connect.stripe.com/setup/e/acct_express_999');

        $this->artisanProfile->refresh();
        $this->assertEquals('acct_express_999', $this->artisanProfile->stripe_connect_id);

        $returnRes = $this->actingAs($this->artisanUser)->get(route('artisan.payout.stripe.return'));
        $returnRes->assertRedirect(route('artisan.earnings'));

        $this->artisanProfile->refresh();
        $this->assertTrue($this->artisanProfile->stripe_payouts_enabled);
        $this->assertEquals('STRIPE', $this->artisanProfile->payout_method);
    }

    public function test_artisan_can_register_paystack_recipient_and_withdraw_payout(): void
    {
        PlatformSetting::set('paystack_secret_key', 'sk_test_paystack_payout_123');
        PlatformSetting::set('active_payment_gateway', 'PAYSTACK');

        Http::fake([
            'https://api.paystack.co/bank*' => Http::response([
                'status' => true,
                'data' => [
                    ['name' => 'Guaranty Trust Bank', 'code' => '058'],
                ],
            ], 200),
            'https://api.paystack.co/transferrecipient' => Http::response([
                'status' => true,
                'data' => [
                    'recipient_code' => 'RCP_test_artisan_058',
                    'details' => [
                        'account_name' => 'KWAME AUTHENTIC GRILL',
                        'bank_name' => 'Guaranty Trust Bank',
                    ],
                ],
            ], 200),
            'https://api.paystack.co/transfer' => Http::response([
                'status' => true,
                'data' => [
                    'transfer_code' => 'TRF_test_001',
                    'amount' => 9500,
                ],
            ], 200),
        ]);

        $banksRes = $this->actingAs($this->artisanUser)->getJson(route('artisan.payout.banks', [
            'gateway' => 'PAYSTACK',
            'currency' => 'NGN',
        ]));
        $banksRes->assertStatus(200)->assertJsonPath('banks.0.code', '058');

        $saveRes = $this->actingAs($this->artisanUser)->post(route('artisan.payout.settings'), [
            'payout_method' => 'PAYSTACK',
            'bank_code' => '058',
            'bank_name' => 'Guaranty Trust Bank',
            'account_number' => '0123456789',
            'account_name' => 'Kwame Authentic Grill',
            'bank_currency' => 'NGN',
        ]);
        $saveRes->assertRedirect();

        $this->artisanProfile->refresh();
        $this->assertEquals('PAYSTACK', $this->artisanProfile->payout_method);
        $this->assertEquals('RCP_test_artisan_058', $this->artisanProfile->paystack_recipient_code);

        Transaction::create([
            'artisan_profile_id' => $this->artisanProfile->id,
            'type' => 'ESCROW_RELEASE',
            'amount' => 95,
            'currency' => 'EUR',
            'gateway' => 'PAYSTACK',
            'status' => 'SUCCEEDED',
        ]);

        $withdrawRes = $this->actingAs($this->artisanUser)->post(route('artisan.payout.request'), [
            'gateway' => 'PAYSTACK',
        ]);
        $withdrawRes->assertRedirect();

        $this->assertDatabaseHas('transactions', [
            'artisan_profile_id' => $this->artisanProfile->id,
            'type' => 'PAYOUT',
            'gateway' => 'PAYSTACK',
            'gateway_reference' => 'TRF_test_001',
            'currency' => 'NGN',
            'amount' => 166250,
            'base_amount_eur' => 95,
            'status' => 'SUCCEEDED',
        ]);
    }

    public function test_artisan_can_configure_flutterwave_eur_sepa_iban_and_withdraw_eur_payout(): void
    {
        PlatformSetting::set('flutterwave_secret_key', 'FLWSECK_TEST-eur-payout-123');
        PlatformSetting::set('active_payment_gateway', 'FLUTTERWAVE');

        Http::fake([
            'https://api.flutterwave.com/v3/transfers' => Http::response([
                'status' => 'success',
                'data' => [
                    'id' => 778899,
                    'reference' => 'tr_flw_eur_001',
                    'amount' => 120,
                    'currency' => 'EUR',
                ],
            ], 200),
        ]);

        // EU/EUR bank lookup signals manual IBAN entry cleanly
        $this->actingAs($this->artisanUser)
            ->getJson(route('artisan.payout.banks', [
                'gateway' => 'FLUTTERWAVE',
                'country' => 'EU',
                'currency' => 'EUR',
            ]))
            ->assertOk()
            ->assertJson([
                'banks' => [],
                'manual_iban' => true,
            ]);

        // Invalid IBAN fails cleanly
        $this->actingAs($this->artisanUser)
            ->post(route('artisan.payout.settings'), [
                'payout_method' => 'FLUTTERWAVE',
                'bank_country' => 'EU',
                'bank_currency' => 'EUR',
                'bank_name' => 'Intesa Sanpaolo',
                'bank_code' => 'BCITITMMXXX',
                'account_number' => 'INVALID123',
                'account_name' => 'Kwame Authentic Grill',
            ])
            ->assertSessionHasErrors('account_number');

        // Valid European IBAN & SWIFT/BIC saves normalized details
        $this->actingAs($this->artisanUser)
            ->post(route('artisan.payout.settings'), [
                'payout_method' => 'FLUTTERWAVE',
                'bank_country' => 'EU',
                'bank_currency' => 'EUR',
                'bank_name' => 'Intesa Sanpaolo',
                'bank_code' => 'bcititmmxxx',
                'account_number' => 'it60 x054 2811 1010 0000 0123 456',
                'account_name' => 'Kwame Authentic Grill',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->artisanProfile->refresh();
        $this->assertEquals('FLUTTERWAVE', $this->artisanProfile->payout_method);
        $this->assertEquals('EUR', $this->artisanProfile->payout_currency);
        $this->assertEquals('IT', $this->artisanProfile->payout_bank_country);
        $this->assertEquals('BCITITMMXXX', $this->artisanProfile->payout_bank_code);
        $this->assertEquals('IT60X0542811101000000123456', $this->artisanProfile->payout_account_number);

        Transaction::create([
            'artisan_profile_id' => $this->artisanProfile->id,
            'type' => 'ESCROW_RELEASE',
            'amount' => 120,
            'currency' => 'EUR',
            'gateway' => 'FLUTTERWAVE',
            'status' => 'SUCCEEDED',
        ]);

        $this->actingAs($this->artisanUser)
            ->post(route('artisan.payout.request'), [
                'gateway' => 'FLUTTERWAVE',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        Http::assertSent(function ($request) {
            $data = $request->data();
            return str_contains($request->url(), '/v3/transfers')
                && ($data['currency'] ?? null) === 'EUR'
                && ($data['debit_currency'] ?? null) === 'EUR'
                && ($data['account_bank'] ?? null) === 'BCITITMMXXX'
                && ($data['account_number'] ?? null) === 'IT60X0542811101000000123456'
                && ($data['beneficiary_name'] ?? null) === 'Kwame Authentic Grill'
                && ! empty($data['meta'][0]['SwiftCode']);
        });

        $this->assertDatabaseHas('transactions', [
            'artisan_profile_id' => $this->artisanProfile->id,
            'type' => 'PAYOUT',
            'gateway' => 'FLUTTERWAVE',
            'gateway_reference' => '778899',
            'currency' => 'EUR',
            'amount' => 120,
            'status' => 'SUCCEEDED',
        ]);
    }
}
