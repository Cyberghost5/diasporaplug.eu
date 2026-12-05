<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class AdminRole extends Model
{
    use HasFactory;

    public const PERMISSIONS = [
        'view_dashboard' => [
            'key' => 'view_dashboard',
            'label' => 'Executive Overview',
            'description' => 'View platform KPIs, MRR analytics, recent bookings, and transaction summaries.',
            'route' => 'admin.dashboard',
        ],
        'manage_kyc' => [
            'key' => 'manage_kyc',
            'label' => 'KYC Compliance Verification',
            'description' => 'Inspect/download artisan identity documents and approve or reject KYC submissions.',
            'route' => 'admin.kyc',
        ],
        'manage_disputes' => [
            'key' => 'manage_disputes',
            'label' => 'Disputes & Payment Protection',
            'description' => 'Review booking disputes and arbitrate refunds, protected payment releases, or splits.',
            'route' => 'admin.disputes',
        ],
        'manage_users' => [
            'key' => 'manage_users',
            'label' => 'User Directory & Moderation',
            'description' => 'View users, inspect individual user billing/transactions, and suspend or re-activate accounts.',
            'route' => 'admin.users',
        ],
        'manage_categories' => [
            'key' => 'manage_categories',
            'label' => 'Artisan Categories',
            'description' => 'Create, edit, activate/hide, and delete marketplace artisan service categories.',
            'route' => 'admin.categories',
        ],
        'manage_affiliates' => [
            'key' => 'manage_affiliates',
            'label' => 'Affiliate Program',
            'description' => 'Create affiliate partners, configure EUR invite prices, review conversions, and settle payouts.',
            'route' => 'admin.affiliates.index',
        ],
        'manage_settings' => [
            'key' => 'manage_settings',
            'label' => 'Payment Gateways & Settings',
            'description' => 'Configure Stripe, Paystack, and Flutterwave keys and active gateway toggles.',
            'route' => 'admin.settings',
        ],
        'manage_cms' => [
            'key' => 'manage_cms',
            'label' => 'CMS & Policies',
            'description' => 'Manage platform FAQs, banners, and CMS content blocks.',
            'route' => 'admin.cms',
        ],
        'manage_admins' => [
            'key' => 'manage_admins',
            'label' => 'Roles & Admin Team',
            'description' => 'Create admin roles, assign granular permissions, and create or manage admin accounts.',
            'route' => 'admin.roles.index',
        ],
    ];

    protected $fillable = [
        'name',
        'slug',
        'description',
        'permissions',
        'is_super_admin',
        'is_active',
    ];

    protected $casts = [
        'permissions' => 'array',
        'is_super_admin' => 'boolean',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (AdminRole $role) {
            if (empty($role->slug) && ! empty($role->name)) {
                $role->slug = Str::slug($role->name);
            }
        });
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'admin_role_id');
    }

    public static function allPermissionKeys(): array
    {
        return array_keys(self::PERMISSIONS);
    }

    public function grantsPermission(string $permission): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->is_super_admin) {
            return true;
        }

        $perms = $this->permissions ?? [];

        return in_array('*', $perms, true) || in_array($permission, $perms, true);
    }
}
