<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ArtisanProfile;
use App\Models\User;
use App\Models\WaitlistEntry;
use App\Services\AffiliateService;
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
    public function create(): Response
    {
        return Inertia::render('Auth/Register');
    }

    /**
     * Handle an incoming registration request.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'role' => 'nullable|in:CLIENT,ARTISAN',
            'name' => 'required|string|max:150',
            'email' => 'required|string|lowercase|email|max:191|unique:'.User::class,
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'preferred_locale' => 'nullable|in:' . implode(',', array_keys(LocaleService::SUPPORTED_LOCALES)),
            'business_name' => 'nullable|string|max:150',
            'city' => 'nullable|string|max:100',
        ]);

        $role = $request->role === 'ARTISAN' ? 'ARTISAN' : 'CLIENT';
        $resolvedLocale = $request->filled('preferred_locale')
            ? strtolower($request->preferred_locale)
            : (LocaleService::localeForCity($request->city) ?? LocaleService::resolve($request)['locale']);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $role,
            'preferred_currency' => 'EUR',
            'preferred_locale' => $resolvedLocale,
            'avatar_url' => 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=200&q=80',
        ]);

        // Auto-link waitlist early access & 30% discount if email was captured
        WaitlistEntry::where('email', strtolower($request->email))->update([
            'discount_redeemed' => true,
            'redeemed_by_user_id' => $user->id,
        ]);

        // If Artisan, create initial artisan_profile record
        if ($user->isArtisan()) {
            $businessName = $request->business_name ?: $request->name . ' Services';
            $city = $request->city ?: 'Paris';

            ArtisanProfile::create([
                'user_id' => $user->id,
                'business_name' => $businessName,
                'slug' => Str::slug($businessName) . '-' . Str::random(5),
                'city' => $city,
                'country' => $city === 'London' ? 'United Kingdom' : ($city === 'Berlin' ? 'Germany' : 'France'),
                'country_code' => $city === 'London' ? 'GB' : ($city === 'Berlin' ? 'DE' : 'FR'),
                'currency' => 'EUR',
                'kyc_status' => 'NOT_SUBMITTED',
            ]);
        }

        event(new Registered($user));

        AffiliateService::recordRegistration($user, $request);

        Auth::login($user);

        if ($user->isArtisan()) {
            return redirect(route('artisan.onboarding'));
        }

        return redirect(route('dashboard'));
    }
}
