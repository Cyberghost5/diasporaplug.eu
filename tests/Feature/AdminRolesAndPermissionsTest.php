<?php

namespace Tests\Feature;

use App\Models\AdminRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminRolesAndPermissionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_create_scoped_roles_and_assign_different_admins(): void
    {
        $superAdmin = User::factory()->create(['role' => 'ADMIN']);

        // 1. Super Admin creates a KYC Compliance Officer role (only manage_kyc)
        $this->actingAs($superAdmin)
            ->post(route('admin.roles.store'), [
                'name' => 'KYC Compliance Officer',
                'description' => 'Handles only artisan KYC document review',
                'permissions' => ['manage_kyc'],
                'is_super_admin' => false,
                'is_active' => true,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $kycRole = AdminRole::where('slug', 'kyc-compliance-officer')->firstOrFail();

        // 2. Super Admin creates a Catalog Manager role (only manage_categories & manage_cms)
        $this->actingAs($superAdmin)
            ->post(route('admin.roles.store'), [
                'name' => 'Catalog Manager',
                'permissions' => ['manage_categories', 'manage_cms'],
                'is_super_admin' => false,
                'is_active' => true,
            ])
            ->assertRedirect();

        $catalogRole = AdminRole::where('slug', 'catalog-manager')->firstOrFail();

        // 3. Super Admin creates two scoped admin accounts
        $this->actingAs($superAdmin)
            ->post(route('admin.admins.store'), [
                'name' => 'Kemi Compliance',
                'email' => 'kyc.admin@example.com',
                'password' => 'StrongPass123!',
                'admin_role_id' => $kycRole->id,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->actingAs($superAdmin)
            ->post(route('admin.admins.store'), [
                'name' => 'Leo Content',
                'email' => 'catalog.admin@example.com',
                'password' => 'StrongPass123!',
                'admin_role_id' => $catalogRole->id,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $kycAdmin = User::where('email', 'kyc.admin@example.com')->firstOrFail();
        $catalogAdmin = User::where('email', 'catalog.admin@example.com')->firstOrFail();

        // 4. Verify KYC Officer can access KYC Queue but gets 403 on Users, Categories, Settings, Disputes, Roles
        $this->actingAs($kycAdmin)
            ->get(route('admin.kyc'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.admin_role_name', 'KYC Compliance Officer')
                ->where('auth.permissions', ['manage_kyc'])
                ->where('auth.admin_home_route', 'admin.kyc')
            );

        $this->actingAs($kycAdmin)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($kycAdmin)->get(route('admin.users'))->assertForbidden();
        $this->actingAs($kycAdmin)->get(route('admin.categories'))->assertForbidden();
        $this->actingAs($kycAdmin)->get(route('admin.disputes'))->assertForbidden();
        $this->actingAs($kycAdmin)->get(route('admin.settings'))->assertForbidden();
        $this->actingAs($kycAdmin)->get(route('admin.roles.index'))->assertForbidden();

        // 5. Verify Catalog Manager can access Categories & CMS, but gets 403 on KYC & Settings
        $this->actingAs($catalogAdmin)->get(route('admin.categories'))->assertOk();
        $this->actingAs($catalogAdmin)->get(route('admin.cms'))->assertOk();
        $this->actingAs($catalogAdmin)->get(route('admin.kyc'))->assertForbidden();
        $this->actingAs($catalogAdmin)->get(route('admin.settings'))->assertForbidden();
    }

    public function test_role_updates_and_deactivation_immediately_update_admin_access(): void
    {
        $superAdmin = User::factory()->create(['role' => 'ADMIN']);

        $role = AdminRole::create([
            'name' => 'Support Lead',
            'slug' => 'support-lead',
            'permissions' => ['manage_users'],
            'is_super_admin' => false,
            'is_active' => true,
        ]);

        $admin = User::factory()->create([
            'role' => 'ADMIN',
            'admin_role_id' => $role->id,
        ]);

        $this->actingAs($admin)->get(route('admin.users'))->assertOk();
        $this->actingAs($admin)->get(route('admin.disputes'))->assertForbidden();

        // Grant manage_disputes to Support Lead
        $this->actingAs($superAdmin)
            ->put(route('admin.roles.update', $role->id), [
                'name' => 'Support Lead',
                'permissions' => ['manage_users', 'manage_disputes'],
                'is_super_admin' => false,
                'is_active' => true,
            ])
            ->assertRedirect();

        $this->actingAs($admin->fresh())->get(route('admin.disputes'))->assertOk();

        // Deactivate the role -> admin loses access immediately
        $this->actingAs($superAdmin)
            ->put(route('admin.roles.update', $role->id), [
                'name' => 'Support Lead',
                'permissions' => ['manage_users', 'manage_disputes'],
                'is_super_admin' => false,
                'is_active' => false,
            ])
            ->assertRedirect();

        $this->actingAs($admin->fresh())->get(route('admin.users'))->assertForbidden();
    }

    public function test_role_with_assigned_admins_cannot_be_deleted_to_prevent_privilege_escalation(): void
    {
        $superAdmin = User::factory()->create(['role' => 'ADMIN']);
        $role = AdminRole::create([
            'name' => 'Limited Admin',
            'slug' => 'limited-admin',
            'permissions' => ['manage_cms'],
            'is_super_admin' => false,
            'is_active' => true,
        ]);

        $limitedAdmin = User::factory()->create([
            'role' => 'ADMIN',
            'admin_role_id' => $role->id,
        ]);

        $this->actingAs($superAdmin)
            ->delete(route('admin.roles.delete', $role->id))
            ->assertSessionHasErrors('error');

        $this->assertDatabaseHas('admin_roles', ['id' => $role->id]);

        // Deleting the admin account allows deleting the unused role
        $this->actingAs($superAdmin)
            ->delete(route('admin.admins.delete', $limitedAdmin->id))
            ->assertRedirect();

        $this->actingAs($superAdmin)
            ->delete(route('admin.roles.delete', $role->id))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('admin_roles', ['id' => $role->id]);
    }
}
