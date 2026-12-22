<?php

namespace Tests\Feature;

use App\Models\ArtisanProfile;
use App\Models\Category;
use App\Models\PlatformSetting;
use App\Models\Service;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MultiCurrencySupportTest extends TestCase
{
    use RefreshDatabase;

    public function test_registered_users_and_guests_stay_in_eur_regardless_of_country(): void
    {
        $this->withHeaders(['CF-IPCountry' => 'NG'])
            ->post('/register', [
                'role' => 'CLIENT',
                'name' => 'Adaeze Guest',
                'email' => 'adaeze.eur@example.com',
                'phone' => '+2348012345678',
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
            ])
            ->assertRedirect(route('dashboard', absolute: false));

        $user = User::where('email', 'adaeze.eur@example.com')->firstOrFail();
        $this->assertSame('EUR', $user->preferred_currency);
        $this->assertFalse((bool) $user->preferred_currency_auto);

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('currency', 'EUR')
                ->where('currencyMeta.baseCurrency', 'EUR')
                ->where('currencyMeta.rate', 1)
            );
    }

    public function test_subscription_and_earnings_pages_hide_paystack_and_lock_eur(): void
    {
        $artisan = User::factory()->create(['role' => 'ARTISAN', 'email_verified_at' => now()]);
        ArtisanProfile::create([
            'user_id' => $artisan->id,
            'business_name' => 'Milan Salon',
            'slug' => 'milan-salon',
            'city' => 'Milan',
            'country' => 'Italy',
            'country_code' => 'IT',
            'kyc_status' => 'APPROVED',
            'is_active' => true,
        ]);

        $this->actingAs($artisan)
            ->get(route('subscription.show'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Subscription/Show')
                ->has('enabledGateways', 2)
                ->where('enabledGateways.0.id', 'STRIPE')
                ->where('enabledGateways.1.id', 'FLUTTERWAVE')
            );

        $this->actingAs($artisan)
            ->post(route('subscription.subscribe'), [
                'tier' => Subscription::TIER_STANDARD_VENDOR,
                'plan_interval' => 'MONTHLY',
                'gateway' => 'PAYSTACK',
                'currency' => 'NGN',
            ])
            ->assertSessionHasErrors(['gateway', 'currency']);

        $this->actingAs($artisan)
            ->get(route('artisan.earnings'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Artisan/Earnings')
                ->where('currency', 'EUR')
                ->where('payoutSettings.payout_currency', 'EUR')
                ->has('enabledGateways', 2)
            );
    }

    public function test_admin_settings_does_not_expose_fx_route_or_ngn_rate(): void
    {
        $admin = User::factory()->create(['role' => 'ADMIN']);

        $this->assertFalse(app('router')->has('admin.settings.live-fx-rate'));

        $this->actingAs($admin)
            ->get(route('admin.settings'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Settings')
                ->has('enabledGatewaysList', 2)
                ->missing('eurToNgnRate')
                ->missing('gateways.paystack')
            );

        $this->assertSame(['EUR'], PlatformSetting::getGatewayCurrencies('STRIPE'));
        $this->assertSame(['EUR'], PlatformSetting::getGatewayCurrencies('FLUTTERWAVE'));
        $this->assertFalse(PlatformSetting::gatewaySupportsCurrency('PAYSTACK', 'EUR'));
    }
}
