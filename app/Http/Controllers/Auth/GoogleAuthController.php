<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ArtisanProfile;
use App\Models\User;
use App\Models\WaitlistEntry;
use App\Services\AffiliateService;
use App\Services\CurrencyService;
use App\Services\LocaleService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleAuthController extends Controller
{
    /**
     * Redirect the user to Google's OAuth 2.0 consent screen.
     */
    public function redirect(Request $request): RedirectResponse
    {
        if (empty(config('services.google.client_id')) || empty(config('services.google.client_secret'))) {
            return redirect()->route('login')->withErrors([
                'email' => 'Google Sign-In is not configured yet. Please add GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET to your environment.',
            ]);
        }

        // Preserve role & optional business/city/locale context from the Sign Up page
        $role = $request->query('role') === 'ARTISAN' ? 'ARTISAN' : 'CLIENT';
        $requestedLocale = $request->query('preferred_locale');
        $validLocale = is_string($requestedLocale) && array_key_exists($requestedLocale, LocaleService::SUPPORTED_LOCALES)
            ? $requestedLocale
            : null;

        session([
            'google_oauth_role' => $role,
            'google_oauth_business_name' => $request->query('business_name'),
            'google_oauth_country' => $request->query('country'),
            'google_oauth_city' => $request->query('city'),
            'google_oauth_preferred_locale' => $validLocale,
        ]);

        return Socialite::driver('google')->redirect();
    }

    /**
     * Handle Google OAuth 2.0 callback for both Sign In and Sign Up.
     */
    public function callback(Request $request): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            return redirect()->route('login')->withErrors([
                'email' => 'Google authentication was canceled or failed. Please try again.',
            ]);
        }

        $email = strtolower((string) $googleUser->getEmail());
        if (empty($email)) {
            return redirect()->route('login')->withErrors([
                'email' => 'Google did not provide a valid email address for your account.',
            ]);
        }

        $user = User::where(function ($query) use ($googleUser, $email) {
            $query->where(function ($q) use ($googleUser) {
                $q->where('oauth_provider', 'GOOGLE')
                    ->where('oauth_id', $googleUser->getId());
            })->orWhere('email', $email);
        })->first();

        if ($user) {
            if ($user->is_suspended) {
                return redirect()->route('login')->withErrors([
                    'email' => 'Your account has been suspended. Please contact support.',
                ]);
            }

            $hasCustomLocalAvatar = str_starts_with((string) $user->avatar_url, '/storage/avatars/');

            $user->update([
                'oauth_provider' => 'GOOGLE',
                'oauth_id' => $googleUser->getId(),
                'avatar_url' => $hasCustomLocalAvatar ? $user->avatar_url : ($googleUser->getAvatar() ?: $user->avatar_url),
                'email_verified_at' => $user->email_verified_at ?? now(),
            ]);
        } else {
            $role = session('google_oauth_role') === 'ARTISAN' ? 'ARTISAN' : 'CLIENT';
            $businessName = session('google_oauth_business_name');
            $location = LocaleService::resolveArtisanRegistrationLocation(
                session('google_oauth_country'),
                session('google_oauth_city'),
            );
            $sessionPreferredLocale = session('google_oauth_preferred_locale');
            $currencyPref = CurrencyService::initialUserPreference($request);

            $user = User::create([
                'name' => $googleUser->getName() ?: 'DiasporaPlug User',
                'email' => $email,
                'email_verified_at' => now(),
                'password' => null,
                'oauth_provider' => 'GOOGLE',
                'oauth_id' => $googleUser->getId(),
                'role' => $role,
                'preferred_currency' => $currencyPref['preferred_currency'],
                'preferred_currency_auto' => $currencyPref['preferred_currency_auto'],
                'preferred_locale' => $sessionPreferredLocale ?? $location['locale'] ?? LocaleService::resolve($request)['locale'],
                'avatar_url' => $googleUser->getAvatar() ?: null,
            ]);

            WaitlistEntry::where('email', $email)->update([
                'discount_redeemed' => true,
                'redeemed_by_user_id' => $user->id,
            ]);

            if ($user->isArtisan()) {
                $resolvedBusinessName = $businessName ?: ($user->name . ' Services');

                ArtisanProfile::create([
                    'user_id' => $user->id,
                    'business_name' => $resolvedBusinessName,
                    'slug' => Str::slug($resolvedBusinessName) . '-' . Str::random(5),
                    'city' => $location['city'],
                    'country' => $location['country'],
                    'country_code' => $location['country_code'],
                    'currency' => 'EUR',
                    'kyc_status' => 'NOT_SUBMITTED',
                ]);
            }

            event(new Registered($user));

            AffiliateService::recordRegistration($user, $request);
        }

        session()->forget([
            'google_oauth_role',
            'google_oauth_business_name',
            'google_oauth_country',
            'google_oauth_city',
            'google_oauth_preferred_locale',
        ]);

        Auth::login($user, true);
        $request->session()->regenerate();

        if ($user->isAdmin()) {
            return redirect()->route($user->firstAccessibleAdminRoute());
        }

        if ($user->role === 'AFFILIATE') {
            return redirect()->route('affiliate.dashboard');
        }

        if ($user->role === 'AFFILIATE') {
            return redirect()->route('affiliate.dashboard');
        }

        if ($user->isArtisan()) {
            if (! $user->artisanProfile || $user->artisanProfile->kyc_status === 'NOT_SUBMITTED') {
                return redirect()->route('artisan.onboarding');
            }
            return redirect()->route('artisan.dashboard');
        }

        return redirect()->intended(route('dashboard', absolute: false));
    }
}
