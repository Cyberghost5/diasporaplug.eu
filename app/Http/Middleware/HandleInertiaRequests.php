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

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user,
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
            'currency' => $currencyMeta['currency'],
            'currencyMeta' => [
                'isAuto' => (bool) ($currencyMeta['is_auto'] ?? true),
                'source' => $currencyMeta['source'] ?? 'default',
                'countryCode' => $currencyMeta['country_code'] ?? null,
                'rate' => (float) ($currencyMeta['rate'] ?? CurrencyService::getEurToNgnRate()),
                'baseCurrency' => CurrencyService::BASE_CURRENCY,
                'supported' => array_values(CurrencyService::SUPPORTED_CURRENCIES),
            ],
            'siteContact' => fn () => PlatformSetting::getContactAndSocialSettings(),
        ];
    }
}
