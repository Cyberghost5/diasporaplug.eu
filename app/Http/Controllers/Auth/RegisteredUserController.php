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
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(Request $request): Response
    {
        $this->storeSafeIntendedRedirect($request);

        return Inertia::render('Auth/Register');
    }

    /**
     * Handle an incoming registration request.
     */
    public function store(Request $request): RedirectResponse
    {
        $normalizedPhone = User::normalizePhone($request->input('phone'));
        if ($normalizedPhone !== null) {
            $request->merge(['phone' => $normalizedPhone]);
        }

        $request->validate([
            'role' => 'nullable|in:CLIENT,ARTISAN',
            'name' => 'required|string|max:150',
            'email' => 'required|string|lowercase|email|max:191|unique:'.User::class,
            'phone' => ['required', 'string', 'max:30', 'regex:' . User::PHONE_REGEX],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'preferred_locale' => 'nullable|in:' . implode(',', array_keys(LocaleService::SUPPORTED_LOCALES)),
            'business_name' => 'nullable|string|max:150',
            'country' => 'nullable|string|max:100',
            'city' => 'nullable|string|max:100',
        ], [
            'phone.regex' => __('Please enter a valid phone number including your country code (e.g. +33612345678).'),
        ]);

        $role = $request->role === 'ARTISAN' ? 'ARTISAN' : 'CLIENT';
        $location = LocaleService::resolveArtisanRegistrationLocation($request->country, $request->city);
        $resolvedLocale = $request->filled('preferred_locale')
            ? strtolower($request->preferred_locale)
            : ($location['locale'] ?? LocaleService::resolve($request)['locale']);
        $currencyPref = CurrencyService::initialUserPreference($request, $request->input('preferred_currency'));

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'password' => Hash::make($request->password),
            'role' => $role,
            'preferred_currency' => $currencyPref['preferred_currency'],
            'preferred_currency_auto' => $currencyPref['preferred_currency_auto'],
            'preferred_locale' => $resolvedLocale,
            'avatar_url' => null,
        ]);

        // Auto-link waitlist early access & 30% discount if email was captured
        WaitlistEntry::where('email', strtolower($request->email))->update([
            'discount_redeemed' => true,
            'redeemed_by_user_id' => $user->id,
        ]);

        // If Artisan, create initial artisan_profile record
        if ($user->isArtisan()) {
            $businessName = $request->business_name ?: $request->name . ' Services';

            ArtisanProfile::create([
                'user_id' => $user->id,
                'business_name' => $businessName,
                'slug' => Str::slug($businessName) . '-' . Str::random(5),
                'city' => $location['city'],
                'country' => $location['country'],
                'country_code' => $location['country_code'],
                'currency' => 'EUR',
                'kyc_status' => 'NOT_SUBMITTED',
                'is_active' => false,
            ]);
        }

        event(new Registered($user));

        AffiliateService::recordRegistration($user, $request);

        Auth::login($user);

        if ($user->isArtisan()) {
            return redirect(route('artisan.onboarding'));
        }

        return redirect()->intended(route('dashboard', absolute: false));
    }
}
