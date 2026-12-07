<script setup>
import { ref, computed, watch, onMounted } from 'vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { useLocale } from '@/composables/useLocale';
import { useCurrency } from '@/composables/useCurrency';
import {
    CreditCard,
    Lock,
    ShieldCheck,
    ExternalLink,
    Landmark,
    CheckCircle2
} from 'lucide-vue-next';

const { t, tStatus } = useLocale();
const { currentCurrency, formatExact, formatFromEur } = useCurrency();

const txTypeLabel = (type) => {
    const map = {
        ESCROW_HOLD: t('earn_tx_type_escrow_hold'),
        ESCROW_RELEASE: t('earn_tx_type_escrow_release'),
        PAYOUT: t('earn_tx_type_payout'),
        REFUND: t('earn_tx_type_refund'),
    };
    return map[type] || String(type || '').replace(/_/g, ' ');
};

const txStatusLabel = (status) => {
    const map = {
        SUCCEEDED: t('earn_tx_status_succeeded'),
        PENDING: t('earn_tx_status_pending'),
        FAILED: t('earn_tx_status_failed'),
    };
    return tStatus(status, map[status] || String(status || '').replace(/_/g, ' '));
};

const formatMoney = (amount) => {
    return Number(amount || 0).toFixed(2);
};

const props = defineProps({
    availableBalance: {
        type: Number,
        default: 0,
    },
    escrowPending: {
        type: Number,
        default: 0,
    },
    totalEarnings: {
        type: Number,
        default: 0,
    },
    currency: {
        type: String,
        default: 'EUR',
    },
    eurToNgnRate: {
        type: Number,
        default: 1750,
    },
    transactions: {
        type: Array,
        default: () => [],
    },
    activeGateway: {
        type: String,
        default: 'STRIPE',
    },
    enabledGateways: {
        type: Array,
        default: () => [],
    },
    stripeConnected: {
        type: Boolean,
        default: false,
    },
    stripeConnectId: {
        type: String,
        default: '',
    },
    stripePayoutsEnabled: {
        type: Boolean,
        default: false,
    },
    payoutSettings: {
        type: Object,
        default: () => ({
            payout_method: 'STRIPE',
            paystack_recipient_code: '',
            bank_code: '',
            bank_name: '',
            account_number: '',
            account_name: '',
            has_bank_payout: false,
        }),
    },
});

const selectedMethod = ref(props.payoutSettings?.payout_method || props.activeGateway || 'STRIPE');
const banks = ref([]);
const loadingBanks = ref(false);
const banksError = ref('');

const countryCurrencyMap = {
    EU: 'EUR',
    NG: 'NGN',
    GH: 'GHS',
    KE: 'KES',
    ZA: 'ZAR',
    GB: 'GBP',
};

const initialFlwCountry = ['NG', 'GH', 'KE', 'ZA', 'GB'].includes(props.payoutSettings?.payout_bank_country)
    ? props.payoutSettings.payout_bank_country
    : 'EU';

const bankCountry = ref(initialFlwCountry);
const bankCurrency = ref(
    selectedMethod.value === 'FLUTTERWAVE'
        ? (countryCurrencyMap[initialFlwCountry] || 'EUR')
        : (['NGN', 'GHS', 'KES', 'ZAR'].includes(props.payoutSettings?.payout_currency) ? props.payoutSettings.payout_currency : 'NGN')
);
const startingExpress = ref(false);

const payoutForm = useForm({
    gateway: props.payoutSettings?.payout_method || props.activeGateway || 'STRIPE',
});

const stripeForm = useForm({
    payout_method: 'STRIPE',
    stripe_connect_id: props.stripeConnectId || '',
});

const bankForm = useForm({
    payout_method: selectedMethod.value === 'FLUTTERWAVE' ? 'FLUTTERWAVE' : 'PAYSTACK',
    bank_code: props.payoutSettings?.bank_code || '',
    bank_name: props.payoutSettings?.bank_name || '',
    account_number: props.payoutSettings?.account_number || '',
    account_name: props.payoutSettings?.account_name || '',
    bank_currency: bankCurrency.value,
    bank_country: bankCountry.value,
});

const isFlutterwaveEur = computed(() => selectedMethod.value === 'FLUTTERWAVE' && bankCountry.value === 'EU');

const activePayoutCurrency = computed(() => {
    if (selectedMethod.value === 'STRIPE') return 'EUR';
    if (selectedMethod.value === 'PAYSTACK') return bankCurrency.value || 'NGN';
    return countryCurrencyMap[bankCountry.value] || 'EUR';
});

const isDestinationReady = computed(() => {
    if (selectedMethod.value === 'STRIPE') {
        return Boolean(props.stripeConnected && props.stripeConnectId);
    }
    if (selectedMethod.value === 'PAYSTACK') {
        return Boolean(props.payoutSettings?.paystack_recipient_code);
    }
    return Boolean(props.payoutSettings?.has_bank_payout);
});

const fetchBanks = async () => {
    if (selectedMethod.value === 'STRIPE' || isFlutterwaveEur.value) {
        banks.value = [];
        banksError.value = '';
        return;
    }

    loadingBanks.value = true;
    banksError.value = '';
    try {
        const params = new URLSearchParams({
            gateway: selectedMethod.value,
            currency: bankCurrency.value,
            country: bankCountry.value,
        });
        const res = await fetch(`${route('artisan.payout.banks')}?${params.toString()}`, {
            headers: { Accept: 'application/json' },
        });
        const json = await res.json();
        banks.value = Array.isArray(json.banks) ? json.banks : [];
        if (!res.ok && json.error) {
            banksError.value = json.error;
        }
    } catch (e) {
        banks.value = [];
        banksError.value = t('earn_banks_fetch_fallback');
    } finally {
        loadingBanks.value = false;
    }
};

watch(selectedMethod, (val) => {
    payoutForm.gateway = val;
    if (val === 'FLUTTERWAVE') {
        bankForm.payout_method = 'FLUTTERWAVE';
        bankCurrency.value = countryCurrencyMap[bankCountry.value] || 'EUR';
        fetchBanks();
    } else if (val === 'PAYSTACK') {
        bankForm.payout_method = 'PAYSTACK';
        if (!['NGN', 'GHS', 'KES', 'ZAR'].includes(bankCurrency.value)) {
            bankCurrency.value = 'NGN';
        }
        fetchBanks();
    }
});

watch(bankCountry, (val) => {
    bankForm.bank_country = val;
    if (selectedMethod.value === 'FLUTTERWAVE') {
        bankCurrency.value = countryCurrencyMap[val] || 'EUR';
        bankForm.bank_currency = bankCurrency.value;
        fetchBanks();
    }
});

watch(bankCurrency, () => {
    bankForm.bank_currency = bankCurrency.value;
    if (selectedMethod.value === 'PAYSTACK') {
        fetchBanks();
    }
});

onMounted(() => {
    if (selectedMethod.value !== 'STRIPE') {
        fetchBanks();
    }
});

const onBankSelectChange = () => {
    const match = banks.value.find((b) => b.code === bankForm.bank_code);
    if (match) {
        bankForm.bank_name = match.name;
    }
};

const startStripeExpress = () => {
    startingExpress.value = true;
    router.post(route('artisan.payout.stripe.connect'), {}, {
        onFinish: () => {
            startingExpress.value = false;
        },
    });
};

const saveStripeManual = () => {
    stripeForm.post(route('artisan.payout.settings'));
};

const saveBankPayout = () => {
    bankForm.payout_method = selectedMethod.value === 'FLUTTERWAVE' ? 'FLUTTERWAVE' : 'PAYSTACK';
    bankForm.bank_country = bankCountry.value;
    bankForm.bank_currency = selectedMethod.value === 'FLUTTERWAVE'
        ? (countryCurrencyMap[bankCountry.value] || 'EUR')
        : bankCurrency.value;
    bankForm.post(route('artisan.payout.settings'));
};

const requestPayout = () => {
    payoutForm.gateway = selectedMethod.value;
    payoutForm.post(route('artisan.payout.request'));
};
</script>

<template>
    <Head :title="t('earn_head_title')" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-extrabold text-white font-display">{{ t('earn_title') }}</h1>
                    <p class="text-xs text-slate-400 mt-0.5">{{ t('earn_subtitle') }}</p>
                </div>
                <Link :href="route('artisan.dashboard')" class="text-xs font-semibold text-slate-400 hover:text-white self-start sm:self-auto">
                    &larr; {{ t('earn_nav_dashboard') }}
                </Link>
            </div>
        </template>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 pb-20 space-y-8">

            <div
                v-if="$page.props.flash?.status"
                class="p-4 rounded-2xl bg-emerald-500/15 border border-emerald-500/30 text-xs font-semibold text-emerald-300"
            >
                {{ $page.props.flash.status }}
            </div>

            <div
                v-if="payoutForm.errors.gateway || payoutForm.errors.amount"
                class="p-4 rounded-2xl bg-rose-500/15 border border-rose-500/30 text-xs font-semibold text-rose-300"
            >
                {{ payoutForm.errors.gateway || payoutForm.errors.amount }}
            </div>

            <!-- Balance Cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Available Balance -->
                <div class="p-8 rounded-3xl glass-panel border border-emerald-500/30 flex flex-col justify-between">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-emerald-400 block mb-1">{{ t('earn_available_label') }}</span>
                        <div class="text-4xl font-extrabold text-white font-display">
                            €{{ formatMoney(availableBalance) }}
                        </div>
                        <div v-if="currentCurrency === 'NGN' || activePayoutCurrency === 'NGN'" class="text-xs font-bold text-emerald-300 mt-1">
                            ≈ {{ formatFromEur(availableBalance, { currency: 'NGN' }) }}
                        </div>
                        <p class="text-xs text-slate-400 mt-2">{{ t('earn_available_desc') }}</p>
                    </div>

                    <div class="mt-6">
                        <div v-if="activePayoutCurrency === 'NGN'" class="mb-2.5 p-2.5 rounded-xl bg-emerald-500/10 border border-emerald-500/25 text-[11px] text-emerald-200 text-center">
                            {{ t('earn_payout_fx_preview', { eur: formatExact(availableBalance, 'EUR'), ngn: formatFromEur(availableBalance, { currency: 'NGN' }), rate: `₦${Number(eurToNgnRate).toLocaleString()}` }) }}
                        </div>
                        <button
                            type="button"
                            @click="requestPayout"
                            :disabled="availableBalance < 20 || payoutForm.processing || !isDestinationReady"
                            class="w-full py-3.5 rounded-xl font-bold text-xs text-white bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-600 transition-all flex items-center justify-center gap-2 shadow-lg shadow-emerald-500/20 disabled:opacity-40"
                        >
                            <CreditCard class="w-4 h-4" />
                            <span>{{ payoutForm.processing ? t('earn_btn_processing') : t('earn_btn_withdraw') }}</span>
                        </button>
                        <span class="text-[10px] text-slate-500 block text-center mt-1.5">{{ t('earn_min_withdrawal') }}</span>
                    </div>
                </div>

                <!-- Payment Protection Pending -->
                <div class="p-8 rounded-3xl glass-panel border border-brand-orange-500/30 flex flex-col justify-between">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-brand-orange-400 block mb-1">{{ t('earn_held_label') }}</span>
                        <div class="text-4xl font-extrabold text-brand-orange-400 font-display">
                            €{{ formatMoney(escrowPending) }}
                        </div>
                        <div v-if="currentCurrency === 'NGN'" class="text-xs font-bold text-amber-300 mt-1">
                            ≈ {{ formatFromEur(escrowPending, { currency: 'NGN' }) }}
                        </div>
                        <p class="text-xs text-slate-400 mt-2">{{ t('earn_held_desc') }}</p>
                    </div>
                    <div class="mt-6 p-3 rounded-xl bg-white/[0.03] text-xs text-slate-300 flex items-center gap-2">
                        <Lock class="w-4 h-4 text-brand-orange-400 flex-shrink-0" />
                        <span>{{ t('earn_held_note') }}</span>
                    </div>
                </div>

                <!-- Lifetime Earnings -->
                <div class="p-8 rounded-3xl glass-panel border border-white/10 flex flex-col justify-between">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-400 block mb-1">{{ t('earn_lifetime_label') }}</span>
                        <div class="text-4xl font-extrabold text-white font-display">
                            €{{ formatMoney(totalEarnings) }}
                        </div>
                        <div v-if="currentCurrency === 'NGN'" class="text-xs font-bold text-slate-300 mt-1">
                            ≈ {{ formatFromEur(totalEarnings, { currency: 'NGN' }) }}
                        </div>
                        <p class="text-xs text-slate-400 mt-2">{{ t('earn_lifetime_desc') }}</p>
                    </div>
                    <div class="mt-6 flex items-center gap-1.5 text-xs text-brand-teal-300 font-semibold">
                        <ShieldCheck class="w-4 h-4 text-brand-cyan" />
                        <span>{{ t('earn_escrow_badge') }}</span>
                    </div>
                </div>
            </div>

            <!-- Multi-Gateway Payout Account Setup -->
            <div class="p-6 sm:p-8 rounded-3xl glass-panel border border-white/10 space-y-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h3 class="text-base font-bold text-white font-display">{{ t('earn_connect_title') }}</h3>
                        <p class="text-xs text-slate-400 mt-0.5">{{ t('earn_connect_desc') }}</p>
                    </div>
                    <span
                        :class="isDestinationReady ? 'bg-emerald-500/15 border-emerald-500/30 text-emerald-400' : 'bg-amber-500/15 border-amber-500/30 text-amber-300'"
                        class="px-3 py-1 rounded-full text-[11px] font-bold border w-max"
                    >
                        {{ isDestinationReady ? t('earn_connect_connected') : t('earn_connect_not_linked') }}
                    </span>
                </div>

                <!-- Gateway Selector Tabs -->
                <div class="flex flex-wrap gap-2">
                    <button
                        v-for="method in ['STRIPE', 'PAYSTACK', 'FLUTTERWAVE']"
                        :key="method"
                        type="button"
                        @click="selectedMethod = method"
                        :class="[
                            'px-4 py-2 rounded-xl text-xs font-bold border transition-all',
                            selectedMethod === method
                                ? 'bg-brand-orange-500/20 border-brand-orange-500 text-brand-orange-300'
                                : 'bg-white/[0.03] border-white/10 text-slate-400 hover:text-white',
                        ]"
                    >
                        {{ method === 'STRIPE' ? 'Stripe Connect Express' : (method === 'PAYSTACK' ? 'Paystack Bank Transfer' : 'Flutterwave Bank Transfer') }}
                    </button>
                </div>

                <!-- Stripe Connect Express Panel -->
                <div v-if="selectedMethod === 'STRIPE'" class="space-y-4">
                    <div class="p-5 rounded-2xl bg-white/[0.03] border border-white/10 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="space-y-1">
                            <p class="text-xs font-bold text-white flex items-center gap-2">
                                <CheckCircle2 v-if="stripePayoutsEnabled" class="w-4 h-4 text-emerald-400" />
                                <span>{{ t('earn_stripe_express_title') }}</span>
                            </p>
                            <p class="text-[11px] text-slate-400">{{ t('earn_stripe_express_desc') }}</p>
                        </div>
                        <button
                            type="button"
                            @click="startStripeExpress"
                            :disabled="startingExpress"
                            class="px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-[#635BFF] hover:bg-[#5249F5] transition-colors inline-flex items-center gap-2 whitespace-nowrap disabled:opacity-50"
                        >
                            <span>{{ stripeConnected ? t('earn_stripe_manage_btn') : t('earn_stripe_onboard_btn') }}</span>
                            <ExternalLink class="w-3.5 h-3.5" />
                        </button>
                    </div>

                    <form @submit.prevent="saveStripeManual" class="flex flex-col sm:flex-row gap-3">
                        <input
                            v-model="stripeForm.stripe_connect_id"
                            type="text"
                            required
                            :placeholder="t('earn_connect_placeholder')"
                            class="flex-1 px-4 py-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white text-xs focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500"
                        />
                        <button
                            type="submit"
                            :disabled="stripeForm.processing"
                            class="px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 transition-colors whitespace-nowrap"
                        >
                            {{ t('earn_connect_btn_save') }}
                        </button>
                    </form>
                    <p v-if="stripeForm.errors.stripe_connect_id" class="text-[11px] text-rose-400">{{ stripeForm.errors.stripe_connect_id }}</p>
                </div>

                <!-- Paystack / Flutterwave Bank Account Panel -->
                <form v-else @submit.prevent="saveBankPayout" class="space-y-4">
                    <div
                        v-if="selectedMethod === 'PAYSTACK' && payoutSettings.paystack_recipient_code"
                        class="p-3.5 rounded-xl bg-emerald-500/10 border border-emerald-500/25 text-xs text-emerald-300 flex items-center gap-2"
                    >
                        <CheckCircle2 class="w-4 h-4 flex-shrink-0" />
                        <span>{{ t('earn_paystack_recipient_ready', { code: payoutSettings.paystack_recipient_code }) }}</span>
                    </div>

                    <div
                        v-else-if="isFlutterwaveEur && payoutSettings.has_bank_payout && payoutSettings.payout_currency === 'EUR'"
                        class="p-3.5 rounded-xl bg-emerald-500/10 border border-emerald-500/25 text-xs text-emerald-300 flex items-center gap-2"
                    >
                        <CheckCircle2 class="w-4 h-4 flex-shrink-0" />
                        <span>{{ t('earn_flw_eur_ready', { iban: payoutSettings.account_number }) }}</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div v-if="selectedMethod === 'PAYSTACK'">
                            <label class="block text-[11px] font-semibold text-slate-300 mb-1.5">{{ t('earn_bank_currency_label') }}</label>
                            <select
                                v-model="bankCurrency"
                                class="w-full px-4 py-2.5 rounded-xl bg-[#0C131C] border border-white/10 text-white text-xs"
                            >
                                <option value="NGN">NGN (Nigeria)</option>
                                <option value="GHS">GHS (Ghana)</option>
                                <option value="KES">KES (Kenya)</option>
                                <option value="ZAR">ZAR (South Africa)</option>
                            </select>
                        </div>
                        <div v-else>
                            <label class="block text-[11px] font-semibold text-slate-300 mb-1.5">{{ t('earn_bank_country_label') }}</label>
                            <select
                                v-model="bankCountry"
                                class="w-full px-4 py-2.5 rounded-xl bg-[#0C131C] border border-white/10 text-white text-xs"
                            >
                                <option value="EU">{{ t('earn_flw_eur_sepa_opt') }}</option>
                                <option value="NG">Nigeria (NGN)</option>
                                <option value="GH">Ghana (GHS)</option>
                                <option value="KE">Kenya (KES)</option>
                                <option value="ZA">South Africa (ZAR)</option>
                                <option value="GB">United Kingdom (GBP)</option>
                            </select>
                        </div>

                        <template v-if="isFlutterwaveEur">
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-300 mb-1.5">{{ t('earn_bank_name_label') }}</label>
                                <input
                                    v-model="bankForm.bank_name"
                                    type="text"
                                    required
                                    :placeholder="t('earn_bank_name_placeholder')"
                                    class="w-full px-4 py-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white text-xs"
                                />
                            </div>

                            <div>
                                <label class="block text-[11px] font-semibold text-slate-300 mb-1.5">{{ t('earn_iban_label') }}</label>
                                <input
                                    v-model="bankForm.account_number"
                                    type="text"
                                    required
                                    :placeholder="t('earn_iban_placeholder')"
                                    class="w-full px-4 py-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white text-xs uppercase font-mono"
                                />
                            </div>

                            <div>
                                <label class="block text-[11px] font-semibold text-slate-300 mb-1.5">{{ t('earn_swift_label') }}</label>
                                <input
                                    v-model="bankForm.bank_code"
                                    type="text"
                                    required
                                    :placeholder="t('earn_swift_placeholder')"
                                    class="w-full px-4 py-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white text-xs uppercase font-mono"
                                />
                            </div>
                        </template>

                        <template v-else>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-300 mb-1.5">{{ t('earn_bank_select_label') }}</label>
                                <select
                                    v-if="banks.length > 0"
                                    v-model="bankForm.bank_code"
                                    @change="onBankSelectChange"
                                    required
                                    class="w-full px-4 py-2.5 rounded-xl bg-[#0C131C] border border-white/10 text-white text-xs"
                                >
                                    <option value="">{{ loadingBanks ? t('earn_banks_loading') : t('earn_bank_choose') }}</option>
                                    <option v-for="bank in banks" :key="`${bank.code}-${bank.name}`" :value="bank.code">
                                        {{ bank.name }} ({{ bank.code }})
                                    </option>
                                </select>
                                <input
                                    v-else
                                    v-model="bankForm.bank_code"
                                    type="text"
                                    required
                                    :placeholder="t('earn_bank_code_placeholder')"
                                    class="w-full px-4 py-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white text-xs"
                                />
                                <p v-if="banksError" class="text-[11px] text-amber-400 mt-1">{{ banksError }}</p>
                            </div>

                            <div>
                                <label class="block text-[11px] font-semibold text-slate-300 mb-1.5">{{ t('earn_account_number_label') }}</label>
                                <input
                                    v-model="bankForm.account_number"
                                    type="text"
                                    required
                                    :placeholder="t('earn_account_number_placeholder')"
                                    class="w-full px-4 py-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white text-xs"
                                />
                            </div>
                        </template>

                        <div>
                            <label class="block text-[11px] font-semibold text-slate-300 mb-1.5">{{ t('earn_account_name_label') }}</label>
                            <input
                                v-model="bankForm.account_name"
                                type="text"
                                required
                                :placeholder="t('earn_account_name_placeholder')"
                                class="w-full px-4 py-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white text-xs"
                            />
                        </div>
                    </div>

                    <p v-if="bankForm.errors.account_number || bankForm.errors.bank_code || bankForm.errors.bank_name" class="text-[11px] text-rose-400">
                        {{ bankForm.errors.account_number || bankForm.errors.bank_code || bankForm.errors.bank_name }}
                    </p>

                    <button
                        type="submit"
                        :disabled="bankForm.processing"
                        class="px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 transition-colors inline-flex items-center gap-2"
                    >
                        <Landmark class="w-4 h-4" />
                        <span>{{ t('earn_save_bank_btn') }}</span>
                    </button>
                </form>
            </div>

            <!-- Transactions Ledger -->
            <div class="p-8 rounded-3xl glass-panel border border-white/10 space-y-4">
                <h3 class="text-base font-bold text-white font-display">{{ t('earn_history_title') }}</h3>

                <div v-if="transactions.length > 0" class="space-y-2">
                    <div
                        v-for="tx in transactions"
                        :key="tx.id"
                        class="p-4 rounded-2xl bg-white/[0.03] border border-white/5 flex items-center justify-between text-xs"
                    >
                        <div>
                            <span class="font-bold text-white block">{{ txTypeLabel(tx.type) }}</span>
                            <span class="text-[10px] text-slate-400">{{ t('earn_tx_meta', { date: tx.date, status: txStatusLabel(tx.status) }) }}</span>
                        </div>
                        <div class="text-right">
                            <span :class="['font-extrabold text-sm block', tx.type === 'PAYOUT' ? 'text-amber-400' : 'text-emerald-400']">
                                {{ tx.type === 'PAYOUT' ? '-' : '+' }}{{ formatExact(tx.amount, tx.currency) }}
                            </span>
                            <span v-if="tx.currency !== 'EUR' && tx.base_amount_eur" class="text-[10px] text-slate-400 block">
                                ≈ {{ formatExact(tx.base_amount_eur, 'EUR') }}
                            </span>
                        </div>
                    </div>
                </div>

                <div v-else class="text-center py-8 text-xs text-slate-400">
                    {{ t('earn_empty_history') }}
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
