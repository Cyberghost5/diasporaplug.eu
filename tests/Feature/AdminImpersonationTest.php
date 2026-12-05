<?php

namespace Tests\Feature;

use App\Models\AdminRole;
use App\Models\Affiliate;
use App\Models\ArtisanProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminImpersonationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_impersonate_client_and_exit_back_to_admin(): void
    {
        $admin = User::create([
            'name' => 'Super Admin',
            'email' => 'super.admin@example.com',
            'password' => 'Password123!',
            'role' => 'ADMIN',
            'preferred_currency' => 'EUR',
            'email_verified_at' => now(),
        ]);

        $client = User::create([
            'name' => 'Chinedu Okafor',
            'email' => 'chinedu.client@example.com',
            'password' => 'Password123!',
            'role' => 'CLIENT',
            'preferred_currency' => 'EUR',
            'email_verified_at' => now(),
        ]);

        // Start impersonation
        $startRes = $this->actingAs($admin)->post(route('admin.users.impersonate', $client->id));
        $startRes->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($client);
        $this->assertEquals($admin->id, session('impersonator_id'));

        // Inertia shares active impersonation context on user dashboard
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('impersonation.active', true)
                ->where('impersonation.impersonator_name', 'Super Admin')
                ->where('impersonation.target_name', 'Chinedu Okafor')
                ->where('impersonation.target_role', 'CLIENT')
            );

        // Impersonated user still cannot access Admin routes
        $this->get(route('admin.users'))->assertForbidden();

        // Exit impersonation returns cleanly to admin user detail page
        $stopRes = $this->post(route('impersonation.stop'));
        $stopRes->assertRedirect(route('admin.users.show', $client->id));

        $this->assertAuthenticatedAs($admin);
        $this->assertNull(session('impersonator_id'));

        $this->get(route('admin.users.show', $client->id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('impersonation', null)
            );
    }

    public function test_impersonation_redirects_to_artisan_and_affiliate_dashboards_and_works_for_unverified_users(): void
    {
        $admin = User::create([
            'name' => 'Ops Admin',
            'email' => 'ops.admin@example.com',
            'password' => 'Password123!',
            'role' => 'ADMIN',
            'preferred_currency' => 'EUR',
            'email_verified_at' => now(),
        ]);

        $artisan = User::create([
            'name' => 'Unverified Tailor',
            'email' => 'unverified.tailor@example.com',
            'password' => 'Password123!',
            'role' => 'ARTISAN',
            'preferred_currency' => 'EUR',
            'email_verified_at' => null,
        ]);

        ArtisanProfile::create([
            'user_id' => $artisan->id,
            'business_name' => 'Tailor Co',
            'slug' => 'tailor-co',
            'city' => 'Paris',
            'kyc_status' => 'NOT_SUBMITTED',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.users.impersonate', $artisan->id))
            ->assertRedirect(route('artisan.dashboard'));

        $this->assertAuthenticatedAs($artisan);

        // Even while unverified, admin can exit impersonation cleanly
        $this->post(route('impersonation.stop'))
            ->assertRedirect(route('admin.users.show', $artisan->id));

        $this->assertAuthenticatedAs($admin);

        // Affiliate impersonation redirects to affiliate portal
        $affiliateUser = User::create([
            'name' => 'Partner One',
            'email' => 'partner.one@example.com',
            'password' => 'Password123!',
            'role' => 'AFFILIATE',
            'preferred_currency' => 'EUR',
            'email_verified_at' => now(),
        ]);

        Affiliate::create([
            'user_id' => $affiliateUser->id,
            'code' => 'DPPARTNER1',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.users.impersonate', $affiliateUser->id))
            ->assertRedirect(route('affiliate.dashboard'));

        $this->assertAuthenticatedAs($affiliateUser);
    }

    public function test_security_restrictions_prevent_admin_impersonation_and_unauthorized_access(): void
    {
        $superAdmin = User::create([
            'name' => 'Super Admin',
            'email' => 'root.admin@example.com',
            'password' => 'Password123!',
            'role' => 'ADMIN',
            'preferred_currency' => 'EUR',
            'email_verified_at' => now(),
        ]);

        $otherAdmin = User::create([
            'name' => 'Other Admin',
            'email' => 'other.admin@example.com',
            'password' => 'Password123!',
            'role' => 'ADMIN',
            'preferred_currency' => 'EUR',
            'email_verified_at' => now(),
        ]);

        $limitedRole = AdminRole::create([
            'name' => 'Read Only',
            'slug' => 'read-only-imp-test',
            'permissions' => ['view_dashboard'],
            'is_active' => true,
        ]);

        $limitedAdmin = User::create([
            'name' => 'Limited Admin',
            'email' => 'limited.admin@example.com',
            'password' => 'Password123!',
            'role' => 'ADMIN',
            'admin_role_id' => $limitedRole->id,
            'preferred_currency' => 'EUR',
            'email_verified_at' => now(),
        ]);

        $client = User::create([
            'name' => 'Target Client',
            'email' => 'target.client@example.com',
            'password' => 'Password123!',
            'role' => 'CLIENT',
            'preferred_currency' => 'EUR',
            'email_verified_at' => now(),
        ]);

        // Non-admin user gets 403
        $this->actingAs($client)
            ->post(route('admin.users.impersonate', $client->id))
            ->assertForbidden();

        // Admin without manage_users permission gets 403
        $this->actingAs($limitedAdmin)
            ->post(route('admin.users.impersonate', $client->id))
            ->assertForbidden();

        // Cannot impersonate self
        $this->actingAs($superAdmin)
            ->post(route('admin.users.impersonate', $superAdmin->id))
            ->assertSessionHasErrors('error');
        $this->assertAuthenticatedAs($superAdmin);

        // Cannot impersonate another admin
        $this->actingAs($superAdmin)
            ->post(route('admin.users.impersonate', $otherAdmin->id))
            ->assertSessionHasErrors('error');
        $this->assertAuthenticatedAs($superAdmin);

        // If admin gets suspended mid-impersonation, stopping impersonation logs out rather than restoring suspended admin
        $this->actingAs($superAdmin)
            ->post(route('admin.users.impersonate', $client->id))
            ->assertRedirect(route('dashboard'));

        $superAdmin->update(['is_suspended' => true]);

        $this->post(route('impersonation.stop'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
