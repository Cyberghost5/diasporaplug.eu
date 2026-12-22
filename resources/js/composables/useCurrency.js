import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

const CURRENCY_SYMBOLS = {
    EUR: '€',
};

export function useCurrency() {
    const page = usePage();

    const currentCurrency = computed(() => 'EUR');

    const currencyMeta = computed(() => page.props.currencyMeta || {
        isAuto: false,
        source: 'default',
        countryCode: null,
        rate: 1,
        baseCurrency: 'EUR',
        supported: [
            { code: 'EUR', symbol: '€', name: 'Euro', flag: '🇪🇺' },
        ],
    });

    const eurToNgnRate = computed(() => 1);

    const activeCurrencyInfo = computed(() => ({
        code: 'EUR',
        symbol: '€',
        name: 'Euro',
        flag: '🇪🇺',
    }));

    const currencySymbol = computed(() => '€');

    const convertFromEur = (eurAmount) => {
        const num = Number(eurAmount || 0);
        return Math.round(num * 100) / 100;
    };

    const formatNumber = (amount, currencyCode = 'EUR', decimals = null) => {
        const num = Number(amount || 0);
        const digits = decimals !== null ? decimals : (Number.isInteger(num) ? 0 : 2);
        return num.toFixed(digits);
    };

    const formatExact = (amount, currencyCode = 'EUR', decimals = null) => {
        const symbol = CURRENCY_SYMBOLS[String(currencyCode || 'EUR').toUpperCase()] || '€';
        return `${symbol}${formatNumber(amount, 'EUR', decimals)}`;
    };

    const formatFromEur = (eurAmount, options = {}) => {
        const decimals = options?.decimals ?? null;
        return formatExact(convertFromEur(eurAmount), 'EUR', decimals);
    };

    const setCurrency = () => {};

    return {
        currentCurrency,
        currencyMeta,
        activeCurrencyInfo,
        currencySymbol,
        eurToNgnRate,
        convertFromEur,
        formatNumber,
        formatExact,
        formatFromEur,
        setCurrency,
    };
}
