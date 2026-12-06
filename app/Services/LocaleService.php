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

    /**
     * Map normalized country names (in English and major European languages) to ISO-3166 alpha-2 codes.
     */
    public const COUNTRY_NAME_TO_CODE = [
        'france' => 'FR',
        'frankreich' => 'FR',
        'frankrijk' => 'FR',
        'francia' => 'FR',
        'frança' => 'FR',
        'germany' => 'DE',
        'deutschland' => 'DE',
        'allemagne' => 'DE',
        'duitsland' => 'DE',
        'alemania' => 'DE',
        'alemanha' => 'DE',
        'germania' => 'DE',
        'netherlands' => 'NL',
        'the netherlands' => 'NL',
        'holland' => 'NL',
        'nederland' => 'NL',
        'pays-bas' => 'NL',
        'pays bas' => 'NL',
        'niederlande' => 'NL',
        'países bajos' => 'NL',
        'paises bajos' => 'NL',
        'países baixos' => 'NL',
        'paises baixos' => 'NL',
        'paesi bassi' => 'NL',
        'belgium' => 'BE',
        'belgique' => 'BE',
        'belgien' => 'BE',
        'belgië' => 'BE',
        'belgie' => 'BE',
        'bélgica' => 'BE',
        'belgica' => 'BE',
        'belgio' => 'BE',
        'united kingdom' => 'GB',
        'uk' => 'GB',
        'great britain' => 'GB',
        'england' => 'GB',
        'scotland' => 'GB',
        'wales' => 'GB',
        'royaume-uni' => 'GB',
        'royaume uni' => 'GB',
        'vereinigtes königreich' => 'GB',
        'vereinigtes konigreich' => 'GB',
        'verenigd koninkrijk' => 'GB',
        'reino unido' => 'GB',
        'regno unito' => 'GB',
        'ireland' => 'IE',
        'irlande' => 'IE',
        'irland' => 'IE',
        'ierland' => 'IE',
        'irlanda' => 'IE',
        'spain' => 'ES',
        'españa' => 'ES',
        'espana' => 'ES',
        'espagne' => 'ES',
        'spanien' => 'ES',
        'spanje' => 'ES',
        'espanha' => 'ES',
        'spagna' => 'ES',
        'portugal' => 'PT',
        'portogallo' => 'PT',
        'italy' => 'IT',
        'italia' => 'IT',
        'italie' => 'IT',
        'italien' => 'IT',
        'italië' => 'IT',
        'itália' => 'IT',
        'austria' => 'AT',
        'österreich' => 'AT',
        'osterreich' => 'AT',
        'autriche' => 'AT',
        'oostenrijk' => 'AT',
        'áustria' => 'AT',
        'switzerland' => 'CH',
        'schweiz' => 'CH',
        'suisse' => 'CH',
        'zwitserland' => 'CH',
        'suiza' => 'CH',
        'suíça' => 'CH',
        'svizzera' => 'CH',
        'luxembourg' => 'LU',
        'luxemburg' => 'LU',
        'luxemburgo' => 'LU',
        'lussemburgo' => 'LU',
        'sweden' => 'SE',
        'poland' => 'PL',
        'denmark' => 'DK',
        'norway' => 'NO',
        'finland' => 'FI',
        'greece' => 'GR',
        'nigeria' => 'NG',
        'ghana' => 'GH',
    ];

    public static function countryCodeForName(?string $country): ?string
    {
        if (empty($country)) {
            return null;
        }

        $normalized = mb_strtolower(trim($country));

        return self::COUNTRY_NAME_TO_CODE[$normalized] ?? null;
    }

    public static function localeForCountry(?string $country): ?string
    {
        $code = self::countryCodeForName($country);

        return $code ? (self::COUNTRY_TO_LOCALE[$code] ?? null) : null;
    }

    /**
     * Resolve initial artisan country, country_code, city, and suggested locale from registration inputs.
     *
     * @return array{country: string, country_code: string, city: string, locale: ?string}
     */
    public static function resolveArtisanRegistrationLocation(?string $country, ?string $city): array
    {
        $cleanCountry = trim((string) $country);
        $cleanCity = trim((string) $city);

        if ($cleanCountry !== '') {
            $code = self::countryCodeForName($cleanCountry) ?? 'FR';

            return [
                'country' => $cleanCountry,
                'country_code' => $code,
                'city' => $cleanCity,
                'locale' => self::COUNTRY_TO_LOCALE[$code] ?? null,
            ];
        }

        $fallbackCity = $cleanCity !== '' ? $cleanCity : 'Paris';
        $mappedCountry = match ($fallbackCity) {
            'London' => 'United Kingdom',
            'Dublin' => 'Ireland',
            'Berlin', 'Frankfurt' => 'Germany',
            'Amsterdam' => 'Netherlands',
            'Brussels' => 'Belgium',
            default => 'France',
        };
        $code = self::countryCodeForName($mappedCountry) ?? 'FR';

        return [
            'country' => $mappedCountry,
            'country_code' => $code,
            'city' => $fallbackCity,
            'locale' => self::localeForCity($fallbackCity),
        ];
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
