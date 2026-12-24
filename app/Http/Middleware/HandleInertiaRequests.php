<?php

namespace App\Http\Middleware;

use App\Models\PlatformSetting;
use App\Services\CurrencyService;
use App\Services\LocaleService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $localeMeta = $request->attributes->get('locale_meta') ?? LocaleService::resolve($request);
        $currencyMeta = CurrencyService::resolve($request);

        $user = $request->user();
        if ($user && $user->isAdmin()) {
            $user->loadMissing('adminRole');
        }
        if ($user) {
            $user->loadMissing('affiliate');
        }

        $artisanProfilesList = [];
        $activeArtisanProfile = null;
        if ($user && $user->isArtisan()) {
            $user->loadMissing('artisanProfiles');
            $activeArtisanProfile = $user->activeArtisanProfile();
            $artisanProfilesList = $user->artisanProfiles->map(fn ($p) => [
                'id' => $p->id,
                'business_name' => $p->business_name,
                'slug' => $p->slug,
                'business_type' => $p->business_type ?? 'MOBILE_ARTISAN',
                'is_physical_store' => $p->isPhysicalStore(),
                'city' => $p->city,
                'kyc_status' => $p->kyc_status,
                'is_active' => (bool) $p->is_active,
                'avatar_url' => $p->displayAvatarUrl(),
            ])->values()->all();
        }

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user,
                'artisan_profiles' => $artisanProfilesList,
                'active_artisan_profile_id' => $activeArtisanProfile?->id,
                'can_create_second_profile' => $user ? $user->canCreateSecondProfile() : false,
                'needs_phone_update' => $user ? $user->needsPhoneUpdate() : false,
                'is_affiliate' => $user ? $user->isAffiliate() : false,
                'permissions' => $user && $user->isAdmin() ? $user->getPermissionsList() : [],
                'is_super_admin' => $user ? $user->isSuperAdmin() : false,
                'admin_role_name' => $user && $user->isAdmin() ? ($user->adminRole?->name ?? 'Super Admin') : null,
                'admin_home_route' => $user && $user->isAdmin() ? $user->firstAccessibleAdminRoute() : null,
            ],
            'impersonation' => $user && $request->session()->has('impersonator_id') ? [
                'active' => true,
                'impersonator_name' => $request->session()->get('impersonator_name', 'Admin'),
                'target_name' => $user->name,
                'target_email' => $user->email,
                'target_role' => $user->role,
            ] : null,
            'locale' => $localeMeta['locale'] ?? app()->getLocale(),
            'localeMeta' => [
                'isAuto' => (bool) ($localeMeta['is_auto'] ?? true),
                'source' => $localeMeta['source'] ?? 'default',
                'countryCode' => $localeMeta['country_code'] ?? null,
                'supported' => array_values(LocaleService::SUPPORTED_LOCALES),
            ],
            'currency' => 'EUR',
            'currencyMeta' => [
                'isAuto' => false,
                'source' => 'default',
                'countryCode' => $localeMeta['country_code'] ?? null,
                'rate' => 1.0,
                'baseCurrency' => 'EUR',
                'supported' => array_values(CurrencyService::SUPPORTED_CURRENCIES),
            ],
            'siteContact' => fn () => PlatformSetting::getContactAndSocialSettings(),
        ];
    }
}
