import { computed } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { translations } from '@/i18n/translations';

export function useLocale() {
    const page = usePage();

    const currentLocale = computed(() => page.props.locale || 'en');
    const localeMeta = computed(() => page.props.localeMeta || {
        isAuto: true,
        source: 'default',
        countryCode: null,
        supported: [],
    });

    const activeLanguage = computed(() => {
        const list = localeMeta.value.supported || [];
        return list.find((l) => l.code === currentLocale.value) || {
            code: 'en',
            name: 'English',
            native: 'English',
        };
    });

    const interpolate = (template, params) => {
        if (!params || typeof params !== 'object') return template;
        return String(template).replace(/\{(\w+)\}/g, (match, k) => (
            Object.prototype.hasOwnProperty.call(params, k) && params[k] !== null && params[k] !== undefined
                ? String(params[k])
                : match
        ));
    };

    const t = (key, paramsOrFallback = null) => {
        const dict = translations[currentLocale.value] || translations.en;
        const fallback = typeof paramsOrFallback === 'string' ? paramsOrFallback : null;
        const params = paramsOrFallback && typeof paramsOrFallback === 'object' ? paramsOrFallback : null;
        const raw = dict[key] ?? translations.en[key] ?? fallback ?? key;
        return params ? interpolate(raw, params) : raw;
    };

    const tCategory = (slugOrKey, fallback = null) => {
        if (!slugOrKey) return fallback || '';
        const normalized = String(slugOrKey).toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_|_$/g, '');
        const key = `cat_${normalized}`;
        const dict = translations[currentLocale.value] || translations.en;
        return dict[key] ?? translations.en[key] ?? fallback ?? slugOrKey;
    };

    const tStatus = (status, fallback = null) => {
        if (!status) return fallback || '';
        const normalized = String(status).toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_|_$/g, '');
        const key = `status_${normalized}`;
        const dict = translations[currentLocale.value] || translations.en;
        return dict[key] ?? translations.en[key] ?? fallback ?? String(status).replace(/_/g, ' ');
    };

    const switchLocale = (code) => {
        router.post(
            route('locale.update'),
            { locale: code },
            {
                preserveScroll: true,
                onSuccess: () => {
                    if (typeof document !== 'undefined' && code && code !== 'auto') {
                        document.documentElement.lang = code;
                    }
                },
            }
        );
    };

    return {
        currentLocale,
        localeMeta,
        activeLanguage,
        t,
        tCategory,
        tStatus,
        switchLocale,
    };
}
