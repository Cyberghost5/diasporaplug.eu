<?php

namespace App\Services;

use Illuminate\Http\Request;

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
    ];

    /**
     * Kept empty while platform operates strictly in EUR.
     */
    public const COUNTRY_TO_CURRENCY = [];

    public static function isSupported(?string $currency): bool
    {
        return strtoupper(trim((string) $currency)) === self::BASE_CURRENCY;
    }

    public static function normalizeCurrency(?string $currency): string
    {
        return self::BASE_CURRENCY;
    }

    public static function getEurToNgnRate(): float
    {
        return 1.0;
    }

    public static function convertFromEur(float $eurAmount, ?string $toCurrency = null, ?float $rateOverride = null): float
    {
        return round($eurAmount, 2);
    }

    public static function convertToEur(float $amount, ?string $fromCurrency = null, ?float $rateOverride = null): float
    {
        return round($amount, 2);
    }

    public static function symbol(?string $currency = null): string
    {
        return '€';
    }

    /**
     * Always resolve to EUR across the platform.
     */
    public static function resolve(Request $request): array
    {
        return [
            'currency' => self::BASE_CURRENCY,
            'source' => 'default',
            'is_auto' => false,
            'country_code' => LocaleService::detectCountryCode($request),
            'rate' => 1.0,
        ];
    }

    public static function detectFromLocation(Request $request, ?string $countryCode = null, ?float $rate = null): array
    {
        return [
            'currency' => self::BASE_CURRENCY,
            'source' => 'default',
            'is_auto' => false,
            'country_code' => $countryCode ?? LocaleService::detectCountryCode($request),
            'rate' => 1.0,
        ];
    }

    /**
     * Always store EUR preference when creating a user account.
     */
    public static function initialUserPreference(Request $request, ?string $requestedCurrency = null): array
    {
        return [
            'preferred_currency' => self::BASE_CURRENCY,
            'preferred_currency_auto' => false,
        ];
    }
}
