<?php

namespace App\Http\Controllers;

use App\Services\CurrencyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

class CurrencyController extends Controller
{
    /**
     * Switch the user's preferred currency (EUR or NGN) or reset to automatic location detection.
     */
    public function update(Request $request): RedirectResponse
    {
        $supported = implode(',', array_keys(CurrencyService::SUPPORTED_CURRENCIES));

        $validated = $request->validate([
            'currency' => "required|in:auto,{$supported}",
        ]);

        $user = $request->user();

        if ($validated['currency'] === 'auto') {
            $request->session()->forget('currency');
            Cookie::queue(Cookie::forget('dp_currency'));

            if ($user) {
                $detected = CurrencyService::detectFromLocation($request);
                $user->update([
                    'preferred_currency' => $detected['currency'],
                    'preferred_currency_auto' => true,
                ]);
            }

            return redirect()->back();
        }

        $currency = strtoupper($validated['currency']);
        $request->session()->put('currency', $currency);
        Cookie::queue('dp_currency', $currency, 60 * 24 * 365);

        if ($user) {
            $user->update([
                'preferred_currency' => $currency,
                'preferred_currency_auto' => false,
            ]);
        }

        return redirect()->back();
    }
}
