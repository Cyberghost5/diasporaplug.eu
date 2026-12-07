import { computed } from 'vue';
import { router, usePage } from '@inertiajs/vue3';

const CURRENCY_SYMBOLS = {
    EUR: '€',
    NGN: '₦',
    GBP: '£',
    USD: '$',
    GHS: '₵',
};

export function useCurrency() {
    const page = usePage();

    const currentCurrency = computed(() =>
        String(page.props.currency || 'EUR').toUpperCase() === 'NGN' ? 'NGN' : 'EUR'
    );

    const currencyMeta = computed(() => page.props.currencyMeta || {
        isAuto: true,
        source: 'default',
        countryCode: null,
        rate: 1750,
        baseCurrency: 'EUR',
        supported: [
            { code: 'EUR', symbol: '€', name: 'Euro', flag: '🇪🇺' },
            { code: 'NGN', symbol: '₦', name: 'Nigerian Naira', flag: '🇳🇬' },
        ],
    });

    const eurToNgnRate = computed(() => {
        const rate = Number(currencyMeta.value?.rate ?? 1750);
        return rate > 0 ? rate : 1750;
    });

    const activeCurrencyInfo = computed(() => {
        const list = currencyMeta.value.supported || [];
        return list.find((c) => c.code === currentCurrency.value) || {
            code: 'EUR',
            symbol: '€',
            name: 'Euro',
            flag: '🇪🇺',
        };
    });

    const currencySymbol = computed(() => CURRENCY_SYMBOLS[currentCurrency.value] || '€');

    const convertFromEur = (eurAmount, targetCurrency = currentCurrency.value) => {
        const num = Number(eurAmount || 0);
        const code = String(targetCurrency || 'EUR').toUpperCase();
        if (code === 'NGN') {
            return Math.round(num * eurToNgnRate.value * 100) / 100;
        }
        return Math.round(num * 100) / 100;
    };

    const formatNumber = (amount, currencyCode = 'EUR', decimals = null) => {
        const num = Number(amount || 0);
        const code = String(currencyCode || 'EUR').toUpperCase();
        if (code === 'NGN') {
            const digits = decimals !== null ? decimals : (Number.isInteger(num) ? 0 : 2);
            return num.toLocaleString('en-US', {
                minimumFractionDigits: digits,
                maximumFractionDigits: digits,
            });
        }
        const digits = decimals !== null ? decimals : (Number.isInteger(num) ? 0 : 2);
        return num.toFixed(digits);
    };

    /**
     * Format an amount that is already in a specific currency (`EUR`, `NGN`, etc.).
     */
    const formatExact = (amount, currencyCode = 'EUR', decimals = null) => {
        const code = String(currencyCode || 'EUR').toUpperCase();
        const symbol = CURRENCY_SYMBOLS[code] || `${code} `;
        return `${symbol}${formatNumber(amount, code, decimals)}`;
    };

    /**
     * Convert a base EUR amount into the user's active currency and format it.
     */
    const formatFromEur = (eurAmount, options = {}) => {
        const target = options.currency || currentCurrency.value;
        const converted = convertFromEur(eurAmount, target);
        return formatExact(converted, target, options.decimals ?? null);
    };

    const switchCurrency = (code) => {
        router.post(
            route('currency.update'),
            { currency: code },
            { preserveScroll: true }
        );
    };

    return {
        currentCurrency,
        currencyMeta,
        eurToNgnRate,
        activeCurrencyInfo,
        currencySymbol,
        convertFromEur,
        formatNumber,
        formatExact,
        formatFromEur,
        switchCurrency,
    };
}
