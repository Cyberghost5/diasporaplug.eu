<?php

namespace App\Services;

use Illuminate\Http\Request;

class LocaleService
{
    public const SUPPORTED_LOCALES = [
        'en' => ['code' => 'en', 'name' => 'English', 'native' => 'English', 'flag' => '🇬🇧'],
        'fr' => ['code' => 'fr', 'name' => 'French', 'native' => 'Français', 'flag' => '🇫🇷'],
        'de' => ['code' => 'de', 'name' => 'German', 'native' => 'Deutsch', 'flag' => '🇩🇪'],
        'nl' => ['code' => 'nl', 'name' => 'Dutch', 'native' => 'Nederlands', 'flag' => '🇳🇱'],
        'es' => ['code' => 'es', 'name' => 'Spanish', 'native' => 'Español', 'flag' => '🇪🇸'],
        'pt' => ['code' => 'pt', 'name' => 'Portuguese', 'native' => 'Português', 'flag' => '🇵🇹'],
        'it' => ['code' => 'it', 'name' => 'Italian', 'native' => 'Italiano', 'flag' => '🇮🇹'],
    ];

    /**
     * Map ISO-3166 country codes (from Geo-IP / proxy headers) to supported locales.
     */
    public const COUNTRY_TO_LOCALE = [
        // French-speaking Europe & Diaspora hubs
        'FR' => 'fr', 'BE' => 'fr', 'LU' => 'fr', 'MC' => 'fr',
        'SN' => 'fr', 'CI' => 'fr', 'CM' => 'fr', 'CD' => 'fr', 'CG' => 'fr', 'ML' => 'fr', 'BF' => 'fr', 'TG' => 'fr', 'BJ' => 'fr',
        // German-speaking
        'DE' => 'de', 'AT' => 'de', 'CH' => 'de',
        // Dutch-speaking
        'NL' => 'nl', 'SR' => 'nl',
        // Spanish-speaking
        'ES' => 'es', 'CO' => 'es', 'DO' => 'es', 'CU' => 'es', 'MX' => 'es', 'AR' => 'es',
        // Portuguese-speaking
        'PT' => 'pt', 'BR' => 'pt', 'AO' => 'pt', 'CV' => 'pt', 'MZ' => 'pt', 'GW' => 'pt',
        // Italian-speaking
        'IT' => 'it', 'SM' => 'it', 'VA' => 'it',
        // English-speaking
        'GB' => 'en', 'IE' => 'en', 'US' => 'en', 'CA' => 'en', 'NG' => 'en', 'GH' => 'en', 'KE' => 'en', 'ZA' => 'en', 'JM' => 'en',
    ];

    /**
     * Map city names (e.g. from artisan onboarding / registration) to locales.
     */
    public const CITY_TO_LOCALE = [
        'paris' => 'fr',
        'lyon' => 'fr',
        'marseille' => 'fr',
        'brussels' => 'fr',
        'berlin' => 'de',
        'frankfurt' => 'de',
        'munich' => 'de',
        'hamburg' => 'de',
        'amsterdam' => 'nl',
        'rotterdam' => 'nl',
        'madrid' => 'es',
        'barcelona' => 'es',
        'lisbon' => 'pt',
        'porto' => 'pt',
        'rome' => 'it',
        'roma' => 'it',
        'milan' => 'it',
        'milano' => 'it',
        'naples' => 'it',
        'napoli' => 'it',
        'turin' => 'it',
        'torino' => 'it',
        'bologna' => 'it',
        'florence' => 'it',
        'firenze' => 'it',
        'london' => 'en',
        'dublin' => 'en',
        'lagos' => 'en',
    ];

    public static function isSupported(?string $locale): bool
    {
        return ! empty($locale) && array_key_exists(strtolower($locale), self::SUPPORTED_LOCALES);
    }

    /**
     * Resolve active locale plus metadata about whether it was auto-detected from location.
     *
     * Priority:
     * 1. Explicit user preference saved on user account (`users.preferred_locale`)
     * 2. Explicit session or persistent `dp_locale` cookie
     * 3. Location-based detection (Geo-IP header -> City -> Accept-Language regional header)
     * 4. Default `en`
     */
    public static function resolve(Request $request): array
    {
        $user = $request->user();

        if ($user && self::isSupported($user->preferred_locale)) {
            $code = strtolower($user->preferred_locale);
            return [
                'locale' => $code,
                'source' => 'profile',
                'is_auto' => false,
                'country_code' => self::detectCountryCode($request),
            ];
        }

        $sessionLocale = $request->hasSession() ? $request->session()->get('locale') : null;
        if (self::isSupported($sessionLocale)) {
            return [
                'locale' => strtolower($sessionLocale),
                'source' => 'session',
                'is_auto' => false,
                'country_code' => self::detectCountryCode($request),
            ];
        }

        $cookieLocale = $request->cookie('dp_locale');
        if (self::isSupported($cookieLocale)) {
            return [
                'locale' => strtolower($cookieLocale),
                'source' => 'cookie',
                'is_auto' => false,
                'country_code' => self::detectCountryCode($request),
            ];
        }

        return self::detectFromLocation($request);
    }

    /**
     * Detect best matching language purely from location signals.
     */
    public static function detectFromLocation(Request $request): array
    {
        $countryCode = self::detectCountryCode($request);

        if ($countryCode && isset(self::COUNTRY_TO_LOCALE[$countryCode])) {
            return [
                'locale' => self::COUNTRY_TO_LOCALE[$countryCode],
                'source' => 'geo_ip',
                'is_auto' => true,
                'country_code' => $countryCode,
            ];
        }

        // Fallback to browser regional Accept-Language preference (e.g., fr-FR, de-DE, nl-NL)
        $browserLang = $request->getPreferredLanguage(array_keys(self::SUPPORTED_LOCALES));
        if ($browserLang && self::isSupported($browserLang)) {
            return [
                'locale' => strtolower($browserLang),
                'source' => 'browser',
                'is_auto' => true,
                'country_code' => $countryCode,
            ];
        }

        return [
            'locale' => 'en',
            'source' => 'default',
            'is_auto' => true,
            'country_code' => $countryCode,
        ];
    }

    public static function detectCountryCode(Request $request): ?string
    {
        foreach (['CF-IPCountry', 'X-Country-Code', 'X-Vercel-IP-Country', 'GEOIP_COUNTRY_CODE'] as $header) {
            $value = strtoupper(trim((string) $request->header($header, '')));
            if (strlen($value) === 2 && $value !== 'XX' && ctype_alpha($value)) {
                return $value;
            }
        }

        return null;
    }

    public static function localeForCity(?string $city): ?string
    {
        if (empty($city)) {
            return null;
        }

        $normalized = strtolower(trim($city));
        return self::CITY_TO_LOCALE[$normalized] ?? null;
    }
}
