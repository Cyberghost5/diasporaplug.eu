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
            flag: '🇬🇧',
        };
    });

    const t = (key, fallback = null) => {
        const dict = translations[currentLocale.value] || translations.en;
        return dict[key] || translations.en[key] || fallback || key;
    };

    const switchLocale = (code) => {
        router.post(
            route('locale.update'),
            { locale: code },
            { preserveScroll: true }
        );
    };

    return {
        currentLocale,
        localeMeta,
        activeLanguage,
        t,
        switchLocale,
    };
}
