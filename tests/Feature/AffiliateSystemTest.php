<?php

namespace Tests\Feature;

use App\Models\AdminRole;
use App\Models\Affiliate;
use App\Models\AffiliateReferral;
use App\Models\ArtisanProfile;
use App\Models\Subscription;
use App\Models\User;
use App\Services\AffiliateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AffiliateSystemTest extends TestCase
{
    use RefreshDatabase;

    public function test_affiliates_cannot_self_register_and_guests_redirect_on_portal(): void
    {
        // Unauthenticated visitors to /affiliate are redirected to login
        $this->get('/affiliate')->assertRedirect(route('login'));

        // Public /register ignores/rejects AFFILIATE role so affiliates can never sign up themselves
        $this->post('/register', [
            'name' => 'Self Promoter',
            'email' => 'selfpromo@example.com',
            'phone' => '+33612345678',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => 'AFFILIATE',
        ])->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'selfpromo@example.com']);
    }

    public function test_admin_creates_affiliate_sets_prices_and_tracks_client_and_artisan_conversions(): void
    {
        $admin = User::factory()->create(['role' => 'ADMIN']);

        // 1. Admin configures global default invite prices in EUR
        $this->actingAs($admin)
            ->post(route('admin.affiliates.settings'), [
                'default_client_commission_eur' => 1.50,
                'default_artisan_commission_eur' => 6.00,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        // 2. Admin creates an affiliate with custom Artisan price override (€8.50) and global default Client price (€1.50)
        $this->actingAs($admin)
            ->post(route('admin.affiliates.store'), [
                'mode' => 'new',
                'name' => 'Nadia Partner',
                'email' => 'nadia.affiliate@example.com',
                'password' => 'PartnerPass123!',
                'code' => 'nadia2026',
                'artisan_commission_eur' => 8.50,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $affiliate = Affiliate::where('code', 'nadia2026')->firstOrFail();
        $this->assertSame('AFFILIATE', $affiliate->user->role);

        // Log out admin so visitor & signup steps run as an unauthenticated guest
        $this->post('/logout');
        $this->app['auth']->forgetGuards();

        // 3. Visitor clicks /affiliate/nadia2026 -> increments clicks_count, queues 30-day cookie & redirects to /register
        $trackResponse = $this->get('/affiliate/nadia2026');
        $trackResponse->assertRedirect(route('register'));
        $trackResponse->assertCookie(AffiliateService::COOKIE_NAME, 'nadia2026');
        $this->assertSame(1, $affiliate->fresh()->clicks_count);

        // 4. Invited Client signs up using cookie/session -> starts PENDING at €1.50
        $this->withCookie(AffiliateService::COOKIE_NAME, 'nadia2026')
            ->post('/register', [
                'name' => 'Invited Client',
                'email' => 'invited.client@example.com',
                'phone' => '+33612345679',
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
                'role' => 'CLIENT',
            ])
            ->assertRedirect();

        $clientUser = User::where('email', 'invited.client@example.com')->firstOrFail();
        $clientReferral = AffiliateReferral::where('referred_user_id', $clientUser->id)->firstOrFail();
        $this->assertSame(AffiliateReferral::STATUS_PENDING, $clientReferral->status);
        $this->assertSame('1.50', $clientReferral->commission_amount_eur);

        // Client verifies email -> commission approved
        $verifyUrl = URL::temporarySignedRoute('verification.verify', now()->addMinutes(30), [
            'id' => $clientUser->id,
            'hash' => sha1($clientUser->getEmailForVerification()),
        ]);
        $this->actingAs($clientUser)->get($verifyUrl)->assertRedirect();

        $clientReferral->refresh();
        $this->assertSame(AffiliateReferral::STATUS_APPROVED, $clientReferral->status);
        $this->assertSame('EMAIL_VERIFIED', $clientReferral->conversion_trigger);

        // Reset auth session cleanly before next signup
        $this->post('/logout');
        $this->app['auth']->forgetGuards();

        // 5. Invited Artisan signs up via /affiliate/nadia2026?role=ARTISAN -> starts PENDING at €8.50
        $this->get('/affiliate/nadia2026?role=ARTISAN')
            ->assertRedirect(route('register', ['role' => 'ARTISAN']));

        $this->withCookie(AffiliateService::COOKIE_NAME, 'nadia2026')
            ->post('/register', [
                'name' => 'Invited Chef',
                'email' => 'invited.chef@example.com',
                'phone' => '+33612345680',
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
                'role' => 'ARTISAN',
                'business_name' => 'Chef Nadia Kitchen',
                'city' => 'Paris',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('artisan.onboarding'));

        $artisanUser = User::where('email', 'invited.chef@example.com')->firstOrFail();
        $artisanReferral = AffiliateReferral::where('referred_user_id', $artisanUser->id)->firstOrFail();
        $this->assertSame(AffiliateReferral::STATUS_PENDING, $artisanReferral->status);
        $this->assertSame('8.50', $artisanReferral->commission_amount_eur);

        // Admin approves artisan KYC -> commission automatically approved
        $this->actingAs($admin)
            ->post(route('admin.kyc.approve', $artisanUser->artisanProfile->id))
            ->assertRedirect();

        $artisanReferral->refresh();
        $this->assertSame(AffiliateReferral::STATUS_APPROVED, $artisanReferral->status);
        $this->assertSame('KYC_APPROVED', $artisanReferral->conversion_trigger);

        // 6. Affiliate logs in and sees dashboard at /affiliate (€10.00 approved balance)
        $this->actingAs($affiliate->user)
            ->get(route('affiliate.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Affiliate/Dashboard')
                ->where('affiliate.code', 'nadia2026')
                ->where('stats.total_referrals', 2)
                ->where('stats.approved_earnings_eur', '10.00')
                ->where('stats.paid_earnings_eur', '0.00')
            );

        // 7. Admin settles all approved commissions as Paid
        $this->actingAs($admin)
            ->post(route('admin.affiliates.settle', $affiliate->id))
            ->assertRedirect();

        $this->actingAs($affiliate->user)
            ->get(route('affiliate.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('stats.approved_earnings_eur', '0.00')
                ->where('stats.paid_earnings_eur', '10.00')
            );
    }

    public function test_admin_can_promote_existing_user_and_self_referral_is_blocked(): void
    {
        $admin = User::factory()->create(['role' => 'ADMIN']);
        $existingClient = User::factory()->create(['role' => 'CLIENT']);

        $this->actingAs($admin)
            ->post(route('admin.affiliates.store'), [
                'mode' => 'promote',
                'user_id' => $existingClient->id,
                'code' => 'claire-vip',
                'client_commission_eur' => 2.00,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $affiliate = Affiliate::where('user_id', $existingClient->id)->firstOrFail();

        // Promoted client retains CLIENT role and can also access /affiliate
        $this->assertSame('CLIENT', $existingClient->fresh()->role);
        $this->actingAs($existingClient)
            ->get(route('affiliate.dashboard'))
            ->assertOk();

        // Non-affiliate user is denied /affiliate
        $regularUser = User::factory()->create(['role' => 'CLIENT']);
        $this->actingAs($regularUser)->get(route('affiliate.dashboard'))->assertForbidden();

        // Self-referral check via AffiliateService
        $request = request();
        $request->cookies->set(AffiliateService::COOKIE_NAME, 'claire-vip');
        $selfReferral = AffiliateService::recordRegistration($existingClient, $request);
        $this->assertNull($selfReferral);
        $this->assertDatabaseMissing('affiliate_referrals', ['referred_user_id' => $existingClient->id]);
    }

    public function test_only_admins_with_manage_affiliates_permission_can_manage_affiliates(): void
    {
        $kycOnlyRole = AdminRole::create([
            'name' => 'KYC Only',
            'slug' => 'kyc-only-aff-test',
            'permissions' => ['manage_kyc'],
            'is_super_admin' => false,
            'is_active' => true,
        ]);

        $kycAdmin = User::factory()->create([
            'role' => 'ADMIN',
            'admin_role_id' => $kycOnlyRole->id,
        ]);

        $this->actingAs($kycAdmin)
            ->get(route('admin.affiliates.index'))
            ->assertForbidden();

        $affiliateAdminRole = AdminRole::create([
            'name' => 'Affiliate Manager',
            'slug' => 'affiliate-manager',
            'permissions' => ['manage_affiliates'],
            'is_super_admin' => false,
            'is_active' => true,
        ]);

        $affiliateAdmin = User::factory()->create([
            'role' => 'ADMIN',
            'admin_role_id' => $affiliateAdminRole->id,
        ]);

        $this->actingAs($affiliateAdmin)
            ->get(route('admin.affiliates.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Affiliates'));
    }
}
