export const DEFAULT_COUNTRY_ISO_BY_LOCALE = {
    en: 'GB',
    fr: 'FR',
    de: 'DE',
    nl: 'NL',
    es: 'ES',
    pt: 'PT',
    it: 'IT',
};

// Comprehensive list covering Europe, Africa, the Caribbean, Americas, Asia, and Oceania (sorted A–Z)
export const PHONE_COUNTRIES = [
    // Primary European & Diaspora hubs
    { iso: 'FR', name: 'France', dialCode: '+33', flag: '🇫🇷', aliases: ['france', 'frankreich', 'frankrijk', 'francia', 'frança'] },
    { iso: 'DE', name: 'Germany', dialCode: '+49', flag: '🇩🇪', aliases: ['germany', 'deutschland', 'allemagne', 'duitsland', 'alemania', 'alemanha', 'germania'] },
    { iso: 'GB', name: 'United Kingdom', dialCode: '+44', flag: '🇬🇧', aliases: ['united kingdom', 'uk', 'great britain', 'britain', 'england', 'scotland', 'wales', 'royaume-uni', 'reino unido', 'regno unito'] },
    { iso: 'NL', name: 'Netherlands', dialCode: '+31', flag: '🇳🇱', aliases: ['netherlands', 'nederland', 'holland', 'pays-bas', 'niederlande', 'países bajos'] },
    { iso: 'BE', name: 'Belgium', dialCode: '+32', flag: '🇧🇪', aliases: ['belgium', 'belgique', 'belgië', 'belgien', 'bélgica', 'belgio'] },
    { iso: 'ES', name: 'Spain', dialCode: '+34', flag: '🇪🇸', aliases: ['spain', 'españa', 'espana', 'espagne', 'spanien', 'spanje', 'spagna'] },
    { iso: 'IT', name: 'Italy', dialCode: '+39', flag: '🇮🇹', aliases: ['italy', 'italia', 'italie', 'italien', 'italië'] },
    { iso: 'PT', name: 'Portugal', dialCode: '+351', flag: '🇵🇹', aliases: ['portugal'] },
    { iso: 'IE', name: 'Ireland', dialCode: '+353', flag: '🇮🇪', aliases: ['ireland', 'irlande', 'irland', 'ierland', 'irlanda'] },
    { iso: 'CH', name: 'Switzerland', dialCode: '+41', flag: '🇨🇭', aliases: ['switzerland', 'suisse', 'schweiz', 'svizzera', 'suiza'] },
    { iso: 'AT', name: 'Austria', dialCode: '+43', flag: '🇦🇹', aliases: ['austria', 'österreich', 'autriche'] },
    { iso: 'LU', name: 'Luxembourg', dialCode: '+352', flag: '🇱🇺', aliases: ['luxembourg', 'luxemburg'] },
    { iso: 'SE', name: 'Sweden', dialCode: '+46', flag: '🇸🇪', aliases: ['sweden', 'sverige', 'suède', 'schweden'] },
    { iso: 'DK', name: 'Denmark', dialCode: '+45', flag: '🇩🇰', aliases: ['denmark', 'danmark', 'danemark'] },
    { iso: 'NO', name: 'Norway', dialCode: '+47', flag: '🇳🇴', aliases: ['norway', 'norge', 'norvège'] },
    { iso: 'FI', name: 'Finland', dialCode: '+358', flag: '🇫🇮', aliases: ['finland', 'suomi', 'finlande'] },
    { iso: 'PL', name: 'Poland', dialCode: '+48', flag: '🇵🇱', aliases: ['poland', 'polska', 'pologne', 'polen'] },
    { iso: 'GR', name: 'Greece', dialCode: '+30', flag: '🇬🇷', aliases: ['greece', 'grèce', 'griechenland'] },
    { iso: 'CZ', name: 'Czechia', dialCode: '+420', flag: '🇨🇿', aliases: ['czechia', 'czech republic'] },
    { iso: 'RO', name: 'Romania', dialCode: '+40', flag: '🇷🇴', aliases: ['romania', 'roumanie'] },
    { iso: 'HU', name: 'Hungary', dialCode: '+36', flag: '🇭🇺', aliases: ['hungary', 'hongrie'] },
    { iso: 'CY', name: 'Cyprus', dialCode: '+357', flag: '🇨🇾', aliases: ['cyprus'] },
    { iso: 'MT', name: 'Malta', dialCode: '+356', flag: '🇲🇹', aliases: ['malta'] },
    { iso: 'IS', name: 'Iceland', dialCode: '+354', flag: '🇮🇸', aliases: ['iceland'] },
    { iso: 'BG', name: 'Bulgaria', dialCode: '+359', flag: '🇧🇬', aliases: ['bulgaria'] },
    { iso: 'HR', name: 'Croatia', dialCode: '+385', flag: '🇭🇷', aliases: ['croatia'] },
    { iso: 'SK', name: 'Slovakia', dialCode: '+421', flag: '🇸🇰', aliases: ['slovakia'] },
    { iso: 'SI', name: 'Slovenia', dialCode: '+386', flag: '🇸🇮', aliases: ['slovenia'] },
    { iso: 'EE', name: 'Estonia', dialCode: '+372', flag: '🇪🇪', aliases: ['estonia'] },
    { iso: 'LV', name: 'Latvia', dialCode: '+371', flag: '🇱🇻', aliases: ['latvia'] },
    { iso: 'LT', name: 'Lithuania', dialCode: '+370', flag: '🇱🇹', aliases: ['lithuania'] },
    { iso: 'MC', name: 'Monaco', dialCode: '+377', flag: '🇲🇨', aliases: ['monaco'] },

    // African Diaspora Countries
    { iso: 'NG', name: 'Nigeria', dialCode: '+234', flag: '🇳🇬', aliases: ['nigeria'] },
    { iso: 'GH', name: 'Ghana', dialCode: '+233', flag: '🇬🇭', aliases: ['ghana'] },
    { iso: 'SN', name: 'Senegal', dialCode: '+221', flag: '🇸🇳', aliases: ['senegal', 'sénégal'] },
    { iso: 'CI', name: "Côte d'Ivoire", dialCode: '+225', flag: '🇨🇮', aliases: ['ivory coast', "cote d'ivoire", "côte d'ivoire"] },
    { iso: 'CM', name: 'Cameroon', dialCode: '+237', flag: '🇨🇲', aliases: ['cameroon', 'cameroun'] },
    { iso: 'KE', name: 'Kenya', dialCode: '+254', flag: '🇰🇪', aliases: ['kenya'] },
    { iso: 'ZA', name: 'South Africa', dialCode: '+27', flag: '🇿🇦', aliases: ['south africa'] },
    { iso: 'CD', name: 'DR Congo', dialCode: '+243', flag: '🇨🇩', aliases: ['dr congo', 'drc', 'congo'] },
    { iso: 'CG', name: 'Republic of the Congo', dialCode: '+242', flag: '🇨🇬', aliases: ['congo-brazzaville'] },
    { iso: 'AO', name: 'Angola', dialCode: '+244', flag: '🇦🇴', aliases: ['angola'] },
    { iso: 'CV', name: 'Cabo Verde', dialCode: '+238', flag: '🇨🇻', aliases: ['cabo verde', 'cape verde'] },
    { iso: 'ET', name: 'Ethiopia', dialCode: '+251', flag: '🇪🇹', aliases: ['ethiopia'] },
    { iso: 'UG', name: 'Uganda', dialCode: '+256', flag: '🇺🇬', aliases: ['uganda'] },
    { iso: 'TZ', name: 'Tanzania', dialCode: '+255', flag: '🇹🇿', aliases: ['tanzania'] },
    { iso: 'RW', name: 'Rwanda', dialCode: '+250', flag: '🇷🇼', aliases: ['rwanda'] },
    { iso: 'ZW', name: 'Zimbabwe', dialCode: '+263', flag: '🇿🇼', aliases: ['zimbabwe'] },
    { iso: 'ZM', name: 'Zambia', dialCode: '+260', flag: '🇿🇲', aliases: ['zambia'] },
    { iso: 'ML', name: 'Mali', dialCode: '+223', flag: '🇲🇱', aliases: ['mali'] },
    { iso: 'BF', name: 'Burkina Faso', dialCode: '+226', flag: '🇧🇫', aliases: ['burkina faso'] },
    { iso: 'TG', name: 'Togo', dialCode: '+228', flag: '🇹🇬', aliases: ['togo'] },
    { iso: 'BJ', name: 'Benin', dialCode: '+229', flag: '🇧🇯', aliases: ['benin', 'bénin'] },
    { iso: 'GN', name: 'Guinea', dialCode: '+224', flag: '🇬🇳', aliases: ['guinea', 'guinée'] },
    { iso: 'SL', name: 'Sierra Leone', dialCode: '+232', flag: '🇸🇱', aliases: ['sierra leone'] },
    { iso: 'GM', name: 'Gambia', dialCode: '+220', flag: '🇬🇲', aliases: ['gambia'] },
    { iso: 'GA', name: 'Gabon', dialCode: '+241', flag: '🇬🇦', aliases: ['gabon'] },
    { iso: 'MA', name: 'Morocco', dialCode: '+212', flag: '🇲🇦', aliases: ['morocco', 'maroc'] },
    { iso: 'DZ', name: 'Algeria', dialCode: '+213', flag: '🇩🇿', aliases: ['algeria', 'algérie'] },
    { iso: 'TN', name: 'Tunisia', dialCode: '+216', flag: '🇹🇳', aliases: ['tunisia', 'tunisie'] },
    { iso: 'EG', name: 'Egypt', dialCode: '+20', flag: '🇪🇬', aliases: ['egypt'] },
    { iso: 'MU', name: 'Mauritius', dialCode: '+230', flag: '🇲🇺', aliases: ['mauritius', 'maurice'] },

    // Caribbean & Americas
    { iso: 'US', name: 'United States', dialCode: '+1', flag: '🇺🇸', aliases: ['united states', 'usa', 'us'] },
    { iso: 'CA', name: 'Canada', dialCode: '+1', flag: '🇨🇦', aliases: ['canada'] },
    { iso: 'JM', name: 'Jamaica', dialCode: '+1876', flag: '🇯🇲', aliases: ['jamaica', 'jamaïque'] },
    { iso: 'TT', name: 'Trinidad & Tobago', dialCode: '+1868', flag: '🇹🇹', aliases: ['trinidad', 'trinidad and tobago', 'trinidad & tobago'] },
    { iso: 'BB', name: 'Barbados', dialCode: '+1246', flag: '🇧🇧', aliases: ['barbados'] },
    { iso: 'BS', name: 'Bahamas', dialCode: '+1242', flag: '🇧🇸', aliases: ['bahamas'] },
    { iso: 'HT', name: 'Haiti', dialCode: '+509', flag: '🇭🇹', aliases: ['haiti', 'haïti'] },
    { iso: 'DO', name: 'Dominican Republic', dialCode: '+1809', flag: '🇩🇴', aliases: ['dominican republic'] },
    { iso: 'LC', name: 'Saint Lucia', dialCode: '+1758', flag: '🇱🇨', aliases: ['saint lucia', 'st lucia'] },
    { iso: 'GD', name: 'Grenada', dialCode: '+1473', flag: '🇬🇩', aliases: ['grenada'] },
    { iso: 'GY', name: 'Guyana', dialCode: '+592', flag: '🇬🇾', aliases: ['guyana'] },
    { iso: 'SR', name: 'Suriname', dialCode: '+597', flag: '🇸🇷', aliases: ['suriname'] },
    { iso: 'BR', name: 'Brazil', dialCode: '+55', flag: '🇧🇷', aliases: ['brazil', 'brasil', 'brésil'] },
    { iso: 'MX', name: 'Mexico', dialCode: '+52', flag: '🇲🇽', aliases: ['mexico', 'méxico', 'mexique'] },
    { iso: 'CO', name: 'Colombia', dialCode: '+57', flag: '🇨🇴', aliases: ['colombia'] },
    { iso: 'AR', name: 'Argentina', dialCode: '+54', flag: '🇦🇷', aliases: ['argentina'] },

    // Asia, Middle East & Oceania
    { iso: 'AE', name: 'United Arab Emirates', dialCode: '+971', flag: '🇦🇪', aliases: ['uae', 'united arab emirates', 'dubai'] },
    { iso: 'SA', name: 'Saudi Arabia', dialCode: '+966', flag: '🇸🇦', aliases: ['saudi arabia'] },
    { iso: 'TR', name: 'Turkey', dialCode: '+90', flag: '🇹🇷', aliases: ['turkey', 'türkiye'] },
    { iso: 'IN', name: 'India', dialCode: '+91', flag: '🇮🇳', aliases: ['india'] },
    { iso: 'PK', name: 'Pakistan', dialCode: '+92', flag: '🇵🇰', aliases: ['pakistan'] },
    { iso: 'CN', name: 'China', dialCode: '+86', flag: '🇨🇳', aliases: ['china'] },
    { iso: 'JP', name: 'Japan', dialCode: '+81', flag: '🇯🇵', aliases: ['japan'] },
    { iso: 'AU', name: 'Australia', dialCode: '+61', flag: '🇦🇺', aliases: ['australia'] },
    { iso: 'NZ', name: 'New Zealand', dialCode: '+64', flag: '🇳🇿', aliases: ['new zealand'] },
].sort((a, b) => a.name.localeCompare(b.name, 'en'));

const COUNTRIES_BY_DIAL_DESC = [...PHONE_COUNTRIES].sort(
    (a, b) => b.dialCode.length - a.dialCode.length
);

export function findPhoneCountryByIso(iso) {
    if (!iso) return null;
    const upper = String(iso).trim().toUpperCase();
    return PHONE_COUNTRIES.find((c) => c.iso === upper) || null;
}

export function findPhoneCountryByName(name) {
    if (!name) return null;
    const lower = String(name).trim().toLowerCase();
    return (
        PHONE_COUNTRIES.find(
            (c) =>
                c.name.toLowerCase() === lower ||
                (Array.isArray(c.aliases) && c.aliases.includes(lower))
        ) || null
    );
}

export function splitInternationalPhone(rawPhone, fallbackIso = 'FR') {
    const cleaned = String(rawPhone || '').replace(/[^\d+]/g, '');
    const fallback = findPhoneCountryByIso(fallbackIso) || PHONE_COUNTRIES[0];

    if (!cleaned.startsWith('+')) {
        return {
            country: fallback,
            localNumber: cleaned.replace(/\D/g, ''),
        };
    }

    const match = COUNTRIES_BY_DIAL_DESC.find((c) => cleaned.startsWith(c.dialCode));
    if (!match) {
        return {
            country: fallback,
            localNumber: cleaned.replace(/\D/g, ''),
        };
    }

    return {
        country: match,
        localNumber: cleaned.slice(match.dialCode.length).replace(/\D/g, ''),
    };
}
