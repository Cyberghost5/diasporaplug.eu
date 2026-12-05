<?php

namespace App\Http\Controllers;

use App\Models\AdminRole;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class AdminRoleController extends Controller
{
    /**
     * Roles, permissions, and Admin team management page.
     */
    public function index(): Response
    {
        $roles = AdminRole::withCount('users')
            ->orderByDesc('is_super_admin')
            ->orderBy('name')
            ->get()
            ->map(fn (AdminRole $r) => [
                'id' => $r->id,
                'name' => $r->name,
                'slug' => $r->slug,
                'description' => $r->description,
                'permissions' => $r->permissions ?? [],
                'is_super_admin' => (bool) $r->is_super_admin,
                'is_active' => (bool) $r->is_active,
                'users_count' => (int) $r->users_count,
                'created_at' => $r->created_at?->format('M j, Y'),
            ])
            ->values();

        $admins = User::with('adminRole')
            ->where('role', 'ADMIN')
            ->latest()
            ->get()
            ->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'phone' => $u->phone,
                'admin_role_id' => $u->admin_role_id,
                'admin_role_name' => $u->adminRole?->name ?? 'Super Admin',
                'is_super_admin' => $u->isSuperAdmin(),
                'is_suspended' => (bool) $u->is_suspended,
                'permissions' => $u->getPermissionsList(),
                'created_at' => $u->created_at?->format('M j, Y'),
            ])
            ->values();

        return Inertia::render('Admin/RolesAndAdmins', [
            'roles' => $roles,
            'admins' => $admins,
            'availablePermissions' => array_values(AdminRole::PERMISSIONS),
        ]);
    }

    /**
     * Create a new custom Admin Role with selected permissions.
     */
    public function storeRole(Request $request): RedirectResponse
    {
        $data = $this->validateRole($request);
        $role = AdminRole::create($data);

        return redirect()->back()->with('status', "Admin role '{$role->name}' created.");
    }

    /**
     * Update an existing Admin Role and its permissions.
     */
    public function updateRole(Request $request, AdminRole $role): RedirectResponse
    {
        $data = $this->validateRole($request, $role);

        // Guard against removing manage_admins from the currently authenticated admin's own role
        $currentUser = Auth::user();
        if (
            $currentUser
            && $currentUser->admin_role_id === $role->id
            && ! $data['is_super_admin']
            && (! $data['is_active'] || ! in_array('manage_admins', $data['permissions'], true))
        ) {
            return redirect()->back()->withErrors([
                'permissions' => 'You cannot deactivate your own role or remove your own Roles & Admin Team access.',
            ]);
        }

        $role->update($data);

        return redirect()->back()->with('status', "Admin role '{$role->name}' updated.");
    }

    /**
     * Delete an unused Admin Role.
     */
    public function deleteRole(AdminRole $role): RedirectResponse
    {
        if ($role->users()->exists()) {
            return redirect()->back()->withErrors([
                'error' => "Cannot delete '{$role->name}' while admin accounts are assigned to it. Reassign those admins first.",
            ]);
        }

        $name = $role->name;
        $role->delete();

        return redirect()->back()->with('status', "Admin role '{$name}' deleted.");
    }

    /**
     * Create a new Admin account assigned to a specific role.
     */
    public function storeAdmin(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:40'],
            'password' => ['required', Password::defaults()],
            'admin_role_id' => ['nullable', 'integer', 'exists:admin_roles,id'],
            'is_suspended' => ['boolean'],
        ]);

        $admin = User::create([
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'phone' => ! empty($validated['phone']) ? trim($validated['phone']) : null,
            'password' => Hash::make($validated['password']),
            'role' => 'ADMIN',
            'admin_role_id' => $validated['admin_role_id'] ?? null,
            'email_verified_at' => now(),
            'preferred_currency' => 'EUR',
            'is_suspended' => (bool) ($validated['is_suspended'] ?? false),
        ]);

        return redirect()->back()->with('status', "Admin account for '{$admin->name}' created.");
    }

    /**
     * Update an existing Admin account's profile, role, password, or active state.
     */
    public function updateAdmin(Request $request, User $user): RedirectResponse
    {
        if (! $user->isAdmin()) {
            abort(404);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'phone' => ['nullable', 'string', 'max:40'],
            'password' => ['nullable', Password::defaults()],
            'admin_role_id' => ['nullable', 'integer', 'exists:admin_roles,id'],
            'is_suspended' => ['boolean'],
        ]);

        if ($user->id === Auth::id()) {
            if (! empty($validated['is_suspended'])) {
                return redirect()->back()->withErrors(['error' => 'You cannot suspend your own admin account.']);
            }

            $newRoleId = $validated['admin_role_id'] ?? null;
            if ($newRoleId !== null) {
                $targetRole = AdminRole::find($newRoleId);
                if (! $targetRole || ! $targetRole->grantsPermission('manage_admins')) {
                    return redirect()->back()->withErrors([
                        'admin_role_id' => 'You cannot assign yourself to a role that lacks Roles & Admin Team access.',
                    ]);
                }
            }
        }

        $updatePayload = [
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'phone' => ! empty($validated['phone']) ? trim($validated['phone']) : null,
            'admin_role_id' => $validated['admin_role_id'] ?? null,
            'is_suspended' => (bool) ($validated['is_suspended'] ?? false),
        ];

        if (! empty($validated['password'])) {
            $updatePayload['password'] = Hash::make($validated['password']);
        }

        $user->update($updatePayload);

        return redirect()->back()->with('status', "Admin '{$user->name}' updated.");
    }

    /**
     * Delete an Admin account.
     */
    public function deleteAdmin(User $user): RedirectResponse
    {
        if (! $user->isAdmin()) {
            abort(404);
        }

        if ($user->id === Auth::id()) {
            return redirect()->back()->withErrors(['error' => 'You cannot delete your own admin account.']);
        }

        $name = $user->name;
        $user->delete();

        return redirect()->back()->with('status', "Admin account '{$name}' removed.");
    }

    protected function validateRole(Request $request, ?AdminRole $existing = null): array
    {
        $validPermissionKeys = AdminRole::allPermissionKeys();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in($validPermissionKeys)],
            'is_super_admin' => ['boolean'],
            'is_active' => ['boolean'],
        ]);

        $baseSlug = Str::slug($validated['name']) ?: 'role-' . Str::random(5);
        $slug = $baseSlug;
        $counter = 2;

        while (
            AdminRole::where('slug', $slug)
                ->when($existing, fn ($q) => $q->where('id', '!=', $existing->id))
                ->exists()
        ) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        $isSuperAdmin = (bool) ($validated['is_super_admin'] ?? false);
        $permissions = $isSuperAdmin
            ? $validPermissionKeys
            : array_values(array_unique($validated['permissions'] ?? []));

        return [
            'name' => trim($validated['name']),
            'slug' => $slug,
            'description' => ! empty($validated['description']) ? trim($validated['description']) : null,
            'permissions' => $permissions,
            'is_super_admin' => $isSuperAdmin,
            'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : true,
        ];
    }
}
