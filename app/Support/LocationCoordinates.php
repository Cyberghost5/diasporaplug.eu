<?php

namespace App\Support;

use Illuminate\Support\Str;

class LocationCoordinates
{
    /**
     * Normalized city => [latitude, longitude] lookup for major European, African, and global diaspora hubs.
     *
     * @var array<string, array{0: float, 1: float}>
     */
    private const CITY_COORDINATES = [
        // France
        'paris' => [48.8566, 2.3522],
        'lyon' => [45.7640, 4.8357],
        'marseille' => [43.2965, 5.3698],
        'toulouse' => [43.6047, 1.4442],
        'nice' => [43.7102, 7.2620],
        'bordeaux' => [44.8378, -0.5792],
        'lille' => [50.6292, 3.0573],
        // UK
        'london' => [51.5074, -0.1278],
        'manchester' => [53.4808, -2.2426],
        'birmingham' => [52.4862, -1.8904],
        'leeds' => [53.8008, -1.5491],
        'glasgow' => [55.8642, -4.2518],
        // Germany
        'berlin' => [52.5200, 13.4050],
        'frankfurt' => [50.1109, 8.6821],
        'frankfurt am main' => [50.1109, 8.6821],
        'munich' => [48.1351, 11.5820],
        'munchen' => [48.1351, 11.5820],
        'hamburg' => [53.5511, 9.9937],
        'cologne' => [50.9375, 6.9603],
        'koln' => [50.9375, 6.9603],
        'dusseldorf' => [51.2277, 6.7735],
        'stuttgart' => [48.7758, 9.1829],
        // Netherlands
        'amsterdam' => [52.3676, 4.9041],
        'rotterdam' => [51.9244, 4.4777],
        'the hague' => [52.0705, 4.3007],
        'den haag' => [52.0705, 4.3007],
        'utrecht' => [52.0907, 5.1214],
        'eindhoven' => [51.4416, 5.4697],
        // Belgium
        'brussels' => [50.8503, 4.3517],
        'bruxelles' => [50.8503, 4.3517],
        'antwerp' => [51.2194, 4.4025],
        'antwerpen' => [51.2194, 4.4025],
        'ghent' => [51.0543, 3.7174],
        'liege' => [50.6326, 5.5797],
        // Ireland
        'dublin' => [53.3498, -6.2603],
        'cork' => [51.8985, -8.4756],
        // Italy
        'rome' => [41.9028, 12.4964],
        'roma' => [41.9028, 12.4964],
        'milan' => [45.4642, 9.1900],
        'milano' => [45.4642, 9.1900],
        'turin' => [45.0703, 7.6869],
        'torino' => [45.0703, 7.6869],
        'naples' => [40.8518, 14.2681],
        'napoli' => [40.8518, 14.2681],
        'genova' => [44.4056, 8.9463],
        'genoa' => [44.4056, 8.9463],
        'bologna' => [44.4949, 11.3426],
        'florence' => [43.7696, 11.2558],
        'firenze' => [43.7696, 11.2558],
        'schio' => [45.7133, 11.3563],
        'vicenza' => [45.5455, 11.5354],
        'verona' => [45.4384, 10.9916],
        'padua' => [45.4064, 11.8768],
        'padova' => [45.4064, 11.8768],
        // Spain & Portugal
        'madrid' => [40.4168, -3.7038],
        'barcelona' => [41.3874, 2.1686],
        'valencia' => [39.4699, -0.3763],
        'seville' => [37.3891, -5.9845],
        'lisbon' => [38.7223, -9.1393],
        'lisboa' => [38.7223, -9.1393],
        'porto' => [41.1579, -8.6291],
        // Other Europe
        'zurich' => [47.3769, 8.5417],
        'geneva' => [46.2044, 6.1432],
        'basel' => [47.5596, 7.5886],
        'vienna' => [48.2082, 16.3738],
        'wien' => [48.2082, 16.3738],
        'stockholm' => [59.3293, 18.0686],
        'gothenburg' => [57.7089, 11.9746],
        'oslo' => [59.9139, 10.7522],
        'copenhagen' => [55.6761, 12.5683],
        'warsaw' => [52.2297, 21.0122],
        'prague' => [50.0755, 14.4378],
        'athens' => [37.9838, 23.7275],
        // Nigeria & West/East/Southern Africa
        'lagos' => [6.5244, 3.3792],
        'abuja' => [9.0765, 7.3986],
        'port harcourt' => [4.8156, 7.0498],
        'ibadan' => [7.3775, 3.9470],
        'kano' => [12.0022, 8.5920],
        'enugu' => [6.4584, 7.5464],
        'benin city' => [6.3350, 5.6037],
        'owerri' => [5.4836, 7.0333],
        'accra' => [5.6037, -0.1870],
        'kumasi' => [6.6885, -1.6244],
        'nairobi' => [-1.2921, 36.8219],
        'johannesburg' => [-26.2041, 28.0473],
        'cape town' => [-33.9249, 18.4241],
        'dakar' => [14.7167, -17.4677],
        'abidjan' => [5.3600, -4.0083],
        'douala' => [4.0511, 9.7679],
        'yaounde' => [3.8480, 11.5021],
        'kigali' => [-1.9441, 30.0619],
        'kampala' => [0.3476, 32.5825],
        // North America
        'new york' => [40.7128, -74.0060],
        'atlanta' => [33.7490, -84.3880],
        'houston' => [29.7604, -95.3698],
        'washington' => [38.9072, -77.0369],
        'chicago' => [41.8781, -87.6298],
        'los angeles' => [34.0522, -118.2437],
        'toronto' => [43.6532, -79.3832],
        'montreal' => [45.5017, -73.5673],
    ];

    /**
     * Country ISO code => [latitude, longitude] fallback lookup.
     *
     * @var array<string, array{0: float, 1: float}>
     */
    private const COUNTRY_COORDINATES = [
        'FR' => [48.8566, 2.3522],
        'GB' => [51.5074, -0.1278],
        'UK' => [51.5074, -0.1278],
        'DE' => [52.5200, 13.4050],
        'NL' => [52.3676, 4.9041],
        'BE' => [50.8503, 4.3517],
        'IT' => [41.9028, 12.4964],
        'ES' => [40.4168, -3.7038],
        'PT' => [38.7223, -9.1393],
        'IE' => [53.3498, -6.2603],
        'CH' => [47.3769, 8.5417],
        'AT' => [48.2082, 16.3738],
        'SE' => [59.3293, 18.0686],
        'NO' => [59.9139, 10.7522],
        'DK' => [55.6761, 12.5683],
        'PL' => [52.2297, 21.0122],
        'NG' => [9.0765, 7.3986],
        'GH' => [5.6037, -0.1870],
        'KE' => [-1.2921, 36.8219],
        'ZA' => [-26.2041, 28.0473],
        'SN' => [14.7167, -17.4677],
        'CI' => [5.3600, -4.0083],
        'CM' => [4.0511, 9.7679],
        'US' => [40.7128, -74.0060],
        'CA' => [43.6532, -79.3832],
    ];

    /**
     * Resolve exact or city/country fallback coordinates for directory map plotting.
     *
     * @return array{latitude: float, longitude: float, coordinates_approximate: bool}
     */
    public static function resolve(
        ?float $latitude,
        ?float $longitude,
        ?string $city,
        ?string $country,
        ?string $countryCode,
        int $seedId = 0
    ): array {
        if ($latitude !== null && $longitude !== null && ($latitude != 0.0 || $longitude != 0.0)) {
            return [
                'latitude' => round($latitude, 6),
                'longitude' => round($longitude, 6),
                'coordinates_approximate' => false,
            ];
        }

        $base = self::lookupBaseCoordinates($city, $country, $countryCode);

        // Apply a small deterministic radial offset (~0.7km - 1.5km) so multiple vendors in the same city stay clickable.
        $angle = (($seedId * 137.5) % 360) * M_PI / 180;
        $radius = 0.006 + (($seedId % 5) * 0.0025);

        return [
            'latitude' => round($base[0] + sin($angle) * $radius, 6),
            'longitude' => round($base[1] + cos($angle) * $radius, 6),
            'coordinates_approximate' => true,
        ];
    }

    /**
     * @return array{0: float, 1: float}
     */
    private static function lookupBaseCoordinates(?string $city, ?string $country, ?string $countryCode): array
    {
        $normalizedCity = self::normalize((string) $city);
        if ($normalizedCity !== '') {
            if (isset(self::CITY_COORDINATES[$normalizedCity])) {
                return self::CITY_COORDINATES[$normalizedCity];
            }

            foreach (self::CITY_COORDINATES as $knownCity => $coords) {
                if (str_contains($normalizedCity, $knownCity)) {
                    return $coords;
                }
            }
        }

        $upperCode = strtoupper(trim((string) $countryCode));
        if ($upperCode !== '' && isset(self::COUNTRY_COORDINATES[$upperCode])) {
            return self::COUNTRY_COORDINATES[$upperCode];
        }

        $normalizedCountry = self::normalize((string) $country);
        $countryNameToCode = [
            'france' => 'FR',
            'united kingdom' => 'GB',
            'uk' => 'GB',
            'england' => 'GB',
            'germany' => 'DE',
            'deutschland' => 'DE',
            'netherlands' => 'NL',
            'nederland' => 'NL',
            'belgium' => 'BE',
            'belgique' => 'BE',
            'belgie' => 'BE',
            'italy' => 'IT',
            'italia' => 'IT',
            'spain' => 'ES',
            'espana' => 'ES',
            'portugal' => 'PT',
            'ireland' => 'IE',
            'switzerland' => 'CH',
            'austria' => 'AT',
            'sweden' => 'SE',
            'norway' => 'NO',
            'denmark' => 'DK',
            'poland' => 'PL',
            'nigeria' => 'NG',
            'ghana' => 'GH',
            'kenya' => 'KE',
            'south africa' => 'ZA',
            'senegal' => 'SN',
            'cameroon' => 'CM',
            'united states' => 'US',
            'usa' => 'US',
            'canada' => 'CA',
        ];

        if ($normalizedCountry !== '' && isset($countryNameToCode[$normalizedCountry])) {
            return self::COUNTRY_COORDINATES[$countryNameToCode[$normalizedCountry]];
        }

        return [48.8566, 2.3522];
    }

    private static function normalize(string $value): string
    {
        $ascii = Str::ascii(mb_strtolower(trim($value)));
        $cleaned = preg_replace('/[^a-z0-9\s]+/', ' ', $ascii) ?? '';

        return trim(preg_replace('/\s+/', ' ', $cleaned) ?? '');
    }
}
