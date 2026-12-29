<?php

namespace App\Models;

use Database\Factories\UserFactory;
use App\Models\Concerns\HasAvatarUpload;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable implements MustVerifyEmail, HasLocalePreference
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasAvatarUpload;

    public const MAX_PRO_PROFILES = 2;

    public const PHONE_REGEX = '/^\+[1-9]\d{6,14}$/';

    public static function normalizePhone(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        $trimmed = trim($phone);
        if ($trimmed === '') {
            return null;
        }

        $hasPlus = str_starts_with($trimmed, '+');
        $digits = preg_replace('/\D+/', '', $trimmed);

        if ($digits === null || $digits === '') {
            return null;
        }

        return $hasPlus ? ('+' . $digits) : $digits;
    }

    public function hasValidPhoneWithCountryCode(): bool
    {
        $normalized = self::normalizePhone($this->phone);

        return $normalized !== null && preg_match(self::PHONE_REGEX, $normalized) === 1;
    }

    public function needsPhoneUpdate(): bool
    {
        if ($this->isAdmin()) {
            return false;
        }

        return ! $this->hasValidPhoneWithCountryCode();
    }

    public function preferredLocale(): ?string
    {
        return $this->preferred_locale;
    }

    protected $fillable = [
        'uuid',
        'name',
        'email',
        'email_verified_at',
        'password',
        'oauth_provider',
        'oauth_id',
        'role',
        'admin_role_id',
        'avatar_url',
        'phone',
        'preferred_currency',
        'preferred_currency_auto',
        'preferred_locale',
        'stripe_customer_id',
        'is_suspended',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $appends = [
        'has_active_subscription',
        'subscription_tier',
    ];

    public function getHasActiveSubscriptionAttribute(): bool
    {
        return $this->hasActiveSubscription();
    }

    public function getSubscriptionTierAttribute(): string
    {
        $sub = $this->activeSubscription();
        return $sub ? $sub->tier : Subscription::TIER_FREE_ACCESS;
    }

    public function activeSubscription(): ?Subscription
    {
        return $this->subscriptions()
            ->where('status', 'ACTIVE')
            ->where(function ($q) {
                $q->whereNull('current_period_end')
                    ->orWhere('current_period_end', '>=', now());
            })
            ->latest()
            ->first();
    }

    public function hasActiveSubscription(): bool
    {
        return (bool) $this->activeSubscription();
    }

    public function hasProSubscription(): bool
    {
        $sub = $this->activeSubscription();
        return $sub && $sub->tier === Subscription::TIER_PRO_BUSINESS;
    }

    public function hasStandardSubscription(): bool
    {
        $sub = $this->activeSubscription();
        return $sub && $sub->tier === Subscription::TIER_STANDARD_VENDOR;
    }

    public function maxSocialLinks(): int
    {
        if ($this->hasProSubscription()) {
            return 5;
        }

        if ($this->hasStandardSubscription()) {
            return 1;
        }

        return 0;
    }

    protected static function booted(): void
    {
        static::creating(function (User $user) {
            if (empty($user->uuid)) {
                $user->uuid = (string) Str::uuid();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_suspended' => 'boolean',
            'preferred_currency_auto' => 'boolean',
        ];
    }

    public function isClient(): bool
    {
        return $this->role === 'CLIENT';
    }

    public function isArtisan(): bool
    {
        return $this->role === 'ARTISAN';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'ADMIN';
    }

    public function isAffiliate(): bool
    {
        return $this->role === 'AFFILIATE' || $this->hasActiveAffiliate();
    }

    public function hasActiveAffiliate(): bool
    {
        if ($this->relationLoaded('affiliate')) {
            return (bool) ($this->affiliate && $this->affiliate->is_active);
        }

        return $this->affiliate()->where('is_active', true)->exists();
    }

    public function adminRole(): BelongsTo
    {
        return $this->belongsTo(AdminRole::class, 'admin_role_id');
    }

    public function isSuperAdmin(): bool
    {
        if (! $this->isAdmin() || $this->is_suspended) {
            return false;
        }

        if ($this->admin_role_id === null) {
            return true;
        }

        $role = $this->relationLoaded('adminRole') ? $this->adminRole : $this->adminRole()->first();

        return (bool) ($role && $role->is_active && $role->is_super_admin);
    }

    public function hasPermission(string $permission): bool
    {
        if (! $this->isAdmin() || $this->is_suspended) {
            return false;
        }

        // Legacy/default ADMIN without an assigned restricted role has full Super Admin access
        if ($this->admin_role_id === null) {
            return true;
        }

        $role = $this->relationLoaded('adminRole') ? $this->adminRole : $this->adminRole()->first();

        return $role ? $role->grantsPermission($permission) : false;
    }

    public function getPermissionsList(): array
    {
        if (! $this->isAdmin() || $this->is_suspended) {
            return [];
        }

        if ($this->isSuperAdmin()) {
            return AdminRole::allPermissionKeys();
        }

        $role = $this->relationLoaded('adminRole') ? $this->adminRole : $this->adminRole()->first();
        if (! $role || ! $role->is_active) {
            return [];
        }

        return array_values(array_intersect(
            AdminRole::allPermissionKeys(),
            $role->permissions ?? []
        ));
    }

    public function firstAccessibleAdminRoute(): string
    {
        $permissions = $this->getPermissionsList();

        foreach (AdminRole::PERMISSIONS as $key => $meta) {
            if (in_array($key, $permissions, true)) {
                return $meta['route'];
            }
        }

        return 'dashboard';
    }

    public function artisanProfiles(): HasMany
    {
        return $this->hasMany(ArtisanProfile::class)->orderBy('id');
    }

    public function artisanProfile(): HasOne
    {
        return $this->hasOne(ArtisanProfile::class)->oldestOfMany('id');
    }

    public function ownsArtisanProfile(?int $profileId): bool
    {
        if (! $profileId) {
            return false;
        }

        if ($this->relationLoaded('artisanProfiles')) {
            return $this->artisanProfiles->contains('id', $profileId);
        }

        return $this->artisanProfiles()->where('id', $profileId)->exists();
    }

    /**
     * Resolve the currently active business profile (from session when switched, else primary profile).
     */
    public function activeArtisanProfile(): ?ArtisanProfile
    {
        if (! $this->isArtisan()) {
            return $this->artisanProfile;
        }

        $sessionProfileId = request()?->hasSession()
            ? (int) request()->session()->get('active_artisan_profile_id', 0)
            : 0;

        if ($sessionProfileId > 0) {
            $match = $this->relationLoaded('artisanProfiles')
                ? $this->artisanProfiles->firstWhere('id', $sessionProfileId)
                : $this->artisanProfiles()->where('id', $sessionProfileId)->first();

            if ($match) {
                return $match;
            }
        }

        if ($this->relationLoaded('artisanProfiles')) {
            return $this->artisanProfiles->first();
        }

        return $this->artisanProfiles()->orderBy('id')->first();
    }

    public function canCreateSecondProfile(): bool
    {
        if (! $this->isArtisan() || ! $this->hasProSubscription()) {
            return false;
        }

        $count = $this->relationLoaded('artisanProfiles')
            ? $this->artisanProfiles->count()
            : $this->artisanProfiles()->count();

        return $count >= 1 && $count < self::MAX_PRO_PROFILES;
    }

    /**
     * Sync Pro featured status and secondary-profile visibility on subscription tier transitions.
     */
    public function syncSubscriptionProfiles(string $tier): void
    {
        $isPro = $tier === Subscription::TIER_PRO_BUSINESS;

        $this->artisanProfiles()->update([
            'is_featured' => $isPro,
        ]);

        if (! $isPro) {
            $primaryId = $this->artisanProfiles()->orderBy('id')->value('id');
            if ($primaryId) {
                $this->artisanProfiles()
                    ->where('id', '!=', $primaryId)
                    ->update(['is_active' => false]);
            }
        }
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'client_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'client_id');
    }

    public function affiliate(): HasOne
    {
        return $this->hasOne(Affiliate::class);
    }

    public function affiliateReferral(): HasOne
    {
        return $this->hasOne(AffiliateReferral::class, 'referred_user_id');
    }
}
