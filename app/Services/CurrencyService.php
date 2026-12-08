<?php

namespace App\Services;

use App\Models\PlatformSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class CurrencyService
{
    public const BASE_CURRENCY = 'EUR';

    public const SUPPORTED_CURRENCIES = [
        'EUR' => [
            'code' => 'EUR',
            'symbol' => '€',
            'name' => 'Euro',
            'flag' => '🇪🇺',
        ],
        'NGN' => [
            'code' => 'NGN',
            'symbol' => '₦',
            'name' => 'Nigerian Naira',
            'flag' => '🇳🇬',
        ],
    ];

    /**
     * Map ISO-3166 country codes (from Geo-IP headers) to supported display currencies.
     */
    public const COUNTRY_TO_CURRENCY = [
        'NG' => 'NGN',
    ];

    public static function isSupported(?string $currency): bool
    {
        return ! empty($currency) && array_key_exists(strtoupper($currency), self::SUPPORTED_CURRENCIES);
    }

    public static function normalizeCurrency(?string $currency): string
    {
        $upper = strtoupper(trim((string) $currency));

        return self::isSupported($upper) ? $upper : self::BASE_CURRENCY;
    }

    public static function getEurToNgnRate(): float
    {
        return PlatformSetting::getEurToNgnRate();
    }

    /**
     * Convert an amount stored in EUR into the target supported currency.
     */
    public static function convertFromEur(float $eurAmount, ?string $toCurrency = null, ?float $rateOverride = null): float
    {
        $currency = self::normalizeCurrency($toCurrency);

        if ($currency === 'NGN') {
            $rate = $rateOverride !== null && $rateOverride > 0 ? $rateOverride : self::getEurToNgnRate();

            return round($eurAmount * $rate, 2);
        }

        return round($eurAmount, 2);
    }

    /**
     * Convert an amount in a supported currency back to base EUR.
     */
    public static function convertToEur(float $amount, ?string $fromCurrency = null, ?float $rateOverride = null): float
    {
        $currency = self::normalizeCurrency($fromCurrency);

        if ($currency === 'NGN') {
            $rate = $rateOverride !== null && $rateOverride > 0 ? $rateOverride : self::getEurToNgnRate();

            return round($amount / $rate, 2);
        }

        return round($amount, 2);
    }

    public static function symbol(?string $currency): string
    {
        $code = self::normalizeCurrency($currency);

        return self::SUPPORTED_CURRENCIES[$code]['symbol'] ?? '€';
    }

    /**
     * Resolve active display/checkout currency plus metadata about whether it was auto-detected.
     *
     * Priority:
     * 1. Explicit user preference saved on user account (when preferred_currency_auto is false)
     * 2. Explicit session or persistent `dp_currency` cookie
     * 3. Location-based detection (Geo-IP NG -> NGN, all others -> EUR)
     * 4. Default `EUR`
     */
    public static function resolve(Request $request): array
    {
        $rate = self::getEurToNgnRate();
        $countryCode = LocaleService::detectCountryCode($request);
        $user = $request->user();

        if ($user && ! (bool) ($user->preferred_currency_auto ?? true) && self::isSupported($user->preferred_currency)) {
            return [
                'currency' => strtoupper($user->preferred_currency),
                'source' => 'profile',
                'is_auto' => false,
                'country_code' => $countryCode,
                'rate' => $rate,
            ];
        }

        $sessionCurrency = $request->hasSession() ? $request->session()->get('currency') : null;
        if (self::isSupported($sessionCurrency)) {
            return [
                'currency' => strtoupper($sessionCurrency),
                'source' => 'session',
                'is_auto' => false,
                'country_code' => $countryCode,
                'rate' => $rate,
            ];
        }

        $cookieCurrency = $request->cookie('dp_currency');
        if (self::isSupported($cookieCurrency)) {
            return [
                'currency' => strtoupper($cookieCurrency),
                'source' => 'cookie',
                'is_auto' => false,
                'country_code' => $countryCode,
                'rate' => $rate,
            ];
        }

        return self::detectFromLocation($request, $countryCode, $rate);
    }

    public static function detectFromLocation(Request $request, ?string $countryCode = null, ?float $rate = null): array
    {
        $resolvedCountry = $countryCode ?? LocaleService::detectCountryCode($request);
        $resolvedRate = $rate ?? self::getEurToNgnRate();

        if ($resolvedCountry && isset(self::COUNTRY_TO_CURRENCY[$resolvedCountry])) {
            return [
                'currency' => self::COUNTRY_TO_CURRENCY[$resolvedCountry],
                'source' => 'geo_ip',
                'is_auto' => true,
                'country_code' => $resolvedCountry,
                'rate' => $resolvedRate,
            ];
        }

        return [
            'currency' => self::BASE_CURRENCY,
            'source' => 'default',
            'is_auto' => true,
            'country_code' => $resolvedCountry,
            'rate' => $resolvedRate,
        ];
    }

    /**
     * Fetch the live EUR <-> NGN market rate from free, keyless public FX APIs.
     */
    public static function fetchLiveEurToNgnRate(): array
    {
        // Primary: ExchangeRate-API Open Access (free, no key required)
        try {
            $res = Http::timeout(6)
                ->acceptJson()
                ->get('https://open.er-api.com/v6/latest/EUR');

            if ($res->successful() && $res->json('result') === 'success') {
                $ngnRate = (float) ($res->json('rates.NGN') ?? 0);
                if ($ngnRate > 1.0) {
                    return self::formatLiveFxResponse($ngnRate, 'open.er-api.com', (string) ($res->json('time_last_update_utc') ?? ''));
                }
            }
        } catch (\Throwable) {
            // Fall through to secondary free endpoint
        }

        // Secondary fallback: Fawaz Ahmed Currency API on jsDelivr CDN (free, no key required)
        try {
            $res = Http::timeout(6)
                ->acceptJson()
                ->get('https://cdn.jsdelivr.net/npm/@fawazahmed0/currency-api@latest/v1/currencies/eur.json');

            if ($res->successful()) {
                $ngnRate = (float) ($res->json('eur.ngn') ?? 0);
                if ($ngnRate > 1.0) {
                    return self::formatLiveFxResponse($ngnRate, 'fawazahmed0 currency-api', (string) ($res->json('date') ?? ''));
                }
            }
        } catch (\Throwable) {
            // Handled below
        }

        throw new \RuntimeException('Unable to reach live EUR/NGN exchange rate APIs right now.');
    }

    protected static function formatLiveFxResponse(float $eurToNgn, string $source, string $updatedAt = ''): array
    {
        $roundedRate = round($eurToNgn, 2);

        return [
            'eur_to_ngn' => $roundedRate,
            'ngn_to_eur' => round(1 / $eurToNgn, 6),
            'eur_for_1000_ngn' => round(1000 / $eurToNgn, 2),
            'source' => $source,
            'updated_at' => $updatedAt,
        ];
    }

    /**
     * Determine initial currency fields when creating a new user account.
     */
    public static function initialUserPreference(Request $request, ?string $requestedCurrency = null): array
    {
        if (self::isSupported($requestedCurrency)) {
            return [
                'preferred_currency' => strtoupper($requestedCurrency),
                'preferred_currency_auto' => false,
            ];
        }

        $sessionOrCookie = ($request->hasSession() ? $request->session()->get('currency') : null)
            ?: $request->cookie('dp_currency');

        if (self::isSupported($sessionOrCookie)) {
            return [
                'preferred_currency' => strtoupper($sessionOrCookie),
                'preferred_currency_auto' => false,
            ];
        }

        $detected = self::detectFromLocation($request);

        return [
            'preferred_currency' => $detected['currency'],
            'preferred_currency_auto' => true,
        ];
    }
}
