<?php

namespace App\Http\Controllers;

use App\Services\CurrencyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

class CurrencyController extends Controller
{
    /**
     * Platform operates strictly in EUR; normalize session, cookie, and user preference to EUR.
     */
    public function update(Request $request): RedirectResponse
    {
        $request->session()->put('currency', CurrencyService::BASE_CURRENCY);
        Cookie::queue(Cookie::forget('dp_currency'));

        if ($user = $request->user()) {
            $user->update([
                'preferred_currency' => CurrencyService::BASE_CURRENCY,
                'preferred_currency_auto' => false,
            ]);
        }

        return redirect()->back();
    }
}
