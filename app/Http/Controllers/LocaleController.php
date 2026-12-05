<?php

namespace App\Http\Controllers;

use App\Services\LocaleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cookie;

class LocaleController extends Controller
{
    /**
     * Switch the user's preferred language or reset to automatic location detection.
     */
    public function update(Request $request): RedirectResponse
    {
        $supported = implode(',', array_keys(LocaleService::SUPPORTED_LOCALES));

        $validated = $request->validate([
            'locale' => "required|in:auto,{$supported}",
        ]);

        $user = $request->user();

        if ($validated['locale'] === 'auto') {
            $request->session()->forget('locale');
            Cookie::queue(Cookie::forget('dp_locale'));

            if ($user) {
                $user->update(['preferred_locale' => null]);
            }

            $detected = LocaleService::detectFromLocation($request);
            App::setLocale($detected['locale']);

            return redirect()->back();
        }

        $locale = strtolower($validated['locale']);
        $request->session()->put('locale', $locale);
        Cookie::queue('dp_locale', $locale, 60 * 24 * 365);

        if ($user) {
            $user->update(['preferred_locale' => $locale]);
        }

        App::setLocale($locale);

        return redirect()->back();
    }
}
