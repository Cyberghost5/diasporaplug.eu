<script setup>
import { ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { useLocale } from '@/composables/useLocale';
import { 
    CreditCard, 
    Zap, 
    Globe, 
    CheckCircle2, 
    ShieldCheck, 
    Lock, 
    Key, 
    Eye, 
    EyeOff, 
    Save,
    Sparkles,
    AlertCircle,
    Copy,
    Check,
    RefreshCw
} from 'lucide-vue-next';

const { t } = useLocale();

const props = defineProps({
    activeGateway: {
        type: String,
        default: 'STRIPE',
    },
    gateways: {
        type: Object,
        required: true,
    },
    enabledGatewaysList: {
        type: Array,
        default: () => [],
    },
    clientBookingFeePercent: {
        type: Number,
        default: 10,
    },
    physicalStoreFeePercent: {
        type: Number,
        default: 5,
    },
    eurToNgnRate: {
        type: Number,
        default: 1750,
    },
});

const showStripeSecret = ref(false);
const showPaystackSecret = ref(false);
const showFlutterwaveSecret = ref(false);
const copiedWebhook = ref(null);
const liveFxLoading = ref(false);
const liveFxResult = ref(null);
const liveFxError = ref('');

const checkLiveFxRate = async () => {
    liveFxLoading.value = true;
    liveFxError.value = '';
    try {
        const res = await fetch(route('admin.settings.live-fx-rate'), {
            headers: { Accept: 'application/json' },
        });
        const data = await res.json();
        if (!res.ok || !data.success) {
            liveFxError.value = data.message || t('adm_set_fx_check_error');
            return;
        }
        liveFxResult.value = data;
    } catch {
        liveFxError.value = t('adm_set_fx_check_error');
    } finally {
        liveFxLoading.value = false;
    }
};

const applyLiveFxRate = () => {
    if (!liveFxResult.value?.eur_to_ngn) return;
    form.eur_to_ngn_rate = liveFxResult.value.eur_to_ngn;
};

const copyWebhookUrl = async (gatewayId, url) => {
    if (!url || !navigator?.clipboard) return;
    await navigator.clipboard.writeText(url);
    copiedWebhook.value = gatewayId;
    setTimeout(() => {
        if (copiedWebhook.value === gatewayId) copiedWebhook.value = null;
    }, 2000);
};

const form = useForm({
    active_payment_gateway: props.activeGateway,
    client_booking_fee_percent: props.clientBookingFeePercent ?? 10,
    physical_store_fee_percent: props.physicalStoreFeePercent ?? 5,
    eur_to_ngn_rate: props.eurToNgnRate ?? 1750,
    stripe_enabled: Boolean(props.gateways.stripe?.enabled),
    paystack_enabled: Boolean(props.gateways.paystack?.enabled),
    flutterwave_enabled: Boolean(props.gateways.flutterwave?.enabled),
    stripe_currencies: props.gateways.stripe?.currencies?.length ? [...props.gateways.stripe.currencies] : ['EUR', 'NGN'],
    paystack_currencies: props.gateways.paystack?.currencies?.length ? [...props.gateways.paystack.currencies] : ['EUR', 'NGN'],
    flutterwave_currencies: props.gateways.flutterwave?.currencies?.length ? [...props.gateways.flutterwave.currencies] : ['EUR', 'NGN'],
    
    // Stripe
    stripe_publishable_key: props.gateways.stripe?.publishable_key || '',
    stripe_secret_key: props.gateways.stripe?.secret_key_preview || '',
    stripe_webhook_secret: props.gateways.stripe?.webhook_secret || '',

    // Paystack
    paystack_public_key: props.gateways.paystack?.public_key || '',
    paystack_secret_key: props.gateways.paystack?.secret_key_preview || '',

    // Flutterwave
    flutterwave_public_key: props.gateways.flutterwave?.public_key || '',
    flutterwave_secret_key: props.gateways.flutterwave?.secret_key_preview || '',
    flutterwave_encryption_key: props.gateways.flutterwave?.encryption_key || '',
    flutterwave_webhook_hash: props.gateways.flutterwave?.webhook_hash || '',
});

const toggleGatewayCurrency = (field, currencyCode) => {
    const current = Array.isArray(form[field]) ? [...form[field]] : [];
    const idx = current.indexOf(currencyCode);
    if (idx === -1) {
        current.push(currencyCode);
        form[field] = current;
    } else if (current.length > 1) {
        current.splice(idx, 1);
        form[field] = current;
    }
};

const selectActiveGateway = (gatewayId) => {
    form.active_payment_gateway = gatewayId;
};

const submitSettings = () => {
    form.post(route('admin.settings.gateways'), {
        preserveScroll: true,
    });
};
</script>

<template>
    <AdminLayout :title="t('adm_set_title')">
        <div class="space-y-8 max-w-5xl mx-auto">
            <!-- Header -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h2 class="text-xl font-black text-white font-display flex items-center gap-2">
                        <CreditCard class="w-5 h-5 text-amber-400" />
                        <span>{{ t('adm_set_heading') }}</span>
                    </h2>
                    <p class="text-xs text-slate-400 mt-1">
                        {{ t('adm_set_subtitle') }}
                    </p>
                </div>

                <button
                    type="button"
                    @click="submitSettings"
                    :disabled="form.processing"
                    class="px-5 py-2.5 rounded-2xl bg-gradient-to-r from-amber-500 to-brand-orange-500 hover:from-amber-600 hover:to-brand-orange-600 text-white font-black text-xs flex items-center gap-2 shadow-lg shadow-brand-orange-500/20 disabled:opacity-50 self-start sm:self-auto transition-all"
                >
                    <Save class="w-4 h-4" />
                    <span>{{ form.processing ? t('adm_set_saving') : t('adm_set_save_config') }}</span>
                </button>
            </div>

            <!-- Active Gateway Selection Grid -->
            <div>
                <label class="block text-xs font-black uppercase tracking-wider text-slate-300 mb-3">
                    {{ t('adm_set_primary_gateway_label') }}
                </label>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                    <!-- STRIPE CARD -->
                    <div
                        @click="selectActiveGateway('STRIPE')"
                        :class="[
                            'p-6 rounded-3xl border transition-all cursor-pointer relative overflow-hidden flex flex-col justify-between',
                            form.active_payment_gateway === 'STRIPE'
                                ? 'bg-[#0E1520] border-emerald-500 shadow-xl shadow-emerald-500/10 ring-2 ring-emerald-500/30'
                                : 'bg-[#070D12] border-white/10 hover:border-white/20'
                        ]"
                    >
                        <div>
                            <div class="flex items-center justify-between mb-4">
                                <div class="w-10 h-10 rounded-2xl bg-[#635BFF]/15 text-[#635BFF] flex items-center justify-center font-black text-sm border border-[#635BFF]/30">
                                    <CreditCard class="w-5 h-5" />
                                </div>
                                <span
                                    v-if="form.active_payment_gateway === 'STRIPE'"
                                    class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-emerald-500/20 text-emerald-300 border border-emerald-500/40 flex items-center gap-1"
                                >
                                    <CheckCircle2 class="w-3 h-3" />
                                    <span>{{ t('adm_set_badge_active') }}</span>
                                </span>
                            </div>

                            <h3 class="text-base font-extrabold text-white">{{ t('adm_set_stripe_name') }}</h3>
                            <p class="text-xs text-slate-400 mt-1 leading-relaxed">
                                {{ t('adm_set_stripe_desc') }}
                            </p>

                            <div class="mt-4 pt-3 border-t border-white/[0.08] space-y-1.5 text-[11px] text-slate-300">
                                <div><strong>{{ t('adm_set_field_currency') }}</strong> {{ form.stripe_currencies.join(', ') }}</div>
                                <div><strong>{{ t('adm_set_field_payouts') }}</strong> {{ t('adm_set_stripe_payouts') }}</div>
                                <div><strong>{{ t('adm_set_field_protection_hold') }}</strong> {{ t('adm_set_stripe_hold') }}</div>
                            </div>
                        </div>

                        <button
                            type="button"
                            class="mt-5 w-full py-2 rounded-xl text-xs font-bold transition-colors"
                            :class="form.active_payment_gateway === 'STRIPE' ? 'bg-emerald-500 text-[#04080C]' : 'bg-white/[0.05] text-slate-300 hover:bg-white/[0.1]'"
                        >
                            {{ form.active_payment_gateway === 'STRIPE' ? t('adm_set_selected_default') : t('adm_set_select_stripe') }}
                        </button>
                    </div>

                    <!-- PAYSTACK CARD -->
                    <div
                        @click="selectActiveGateway('PAYSTACK')"
                        :class="[
                            'p-6 rounded-3xl border transition-all cursor-pointer relative overflow-hidden flex flex-col justify-between',
                            form.active_payment_gateway === 'PAYSTACK'
                                ? 'bg-[#0E1520] border-[#00C3F7] shadow-xl shadow-[#00C3F7]/10 ring-2 ring-[#00C3F7]/30'
                                : 'bg-[#070D12] border-white/10 hover:border-white/20'
                        ]"
                    >
                        <div>
                            <div class="flex items-center justify-between mb-4">
                                <div class="w-10 h-10 rounded-2xl bg-[#00C3F7]/15 text-[#00C3F7] flex items-center justify-center font-black text-sm border border-[#00C3F7]/30">
                                    <Zap class="w-5 h-5" />
                                </div>
                                <span
                                    v-if="form.active_payment_gateway === 'PAYSTACK'"
                                    class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-[#00C3F7]/20 text-[#00C3F7] border border-[#00C3F7]/40 flex items-center gap-1"
                                >
                                    <CheckCircle2 class="w-3 h-3" />
                                    <span>{{ t('adm_set_badge_active') }}</span>
                                </span>
                            </div>

                            <h3 class="text-base font-extrabold text-white">{{ t('adm_set_paystack_name') }}</h3>
                            <p class="text-xs text-slate-400 mt-1 leading-relaxed">
                                {{ t('adm_set_paystack_desc') }}
                            </p>

                            <div class="mt-4 pt-3 border-t border-white/[0.08] space-y-1.5 text-[11px] text-slate-300">
                                <div><strong>{{ t('adm_set_field_currency') }}</strong> {{ form.paystack_currencies.join(', ') }}</div>
                                <div><strong>{{ t('adm_set_field_payouts') }}</strong> {{ t('adm_set_paystack_payouts') }}</div>
                                <div><strong>{{ t('adm_set_field_protection_hold') }}</strong> {{ t('adm_set_paystack_hold') }}</div>
                            </div>
                        </div>

                        <button
                            type="button"
                            class="mt-5 w-full py-2 rounded-xl text-xs font-bold transition-colors"
                            :class="form.active_payment_gateway === 'PAYSTACK' ? 'bg-[#00C3F7] text-[#04080C]' : 'bg-white/[0.05] text-slate-300 hover:bg-white/[0.1]'"
                        >
                            {{ form.active_payment_gateway === 'PAYSTACK' ? t('adm_set_selected_default') : t('adm_set_select_paystack') }}
                        </button>
                    </div>

                    <!-- FLUTTERWAVE CARD -->
                    <div
                        @click="selectActiveGateway('FLUTTERWAVE')"
                        :class="[
                            'p-6 rounded-3xl border transition-all cursor-pointer relative overflow-hidden flex flex-col justify-between',
                            form.active_payment_gateway === 'FLUTTERWAVE'
                                ? 'bg-[#0E1520] border-[#F5A623] shadow-xl shadow-[#F5A623]/10 ring-2 ring-[#F5A623]/30'
                                : 'bg-[#070D12] border-white/10 hover:border-white/20'
                        ]"
                    >
                        <div>
                            <div class="flex items-center justify-between mb-4">
                                <div class="w-10 h-10 rounded-2xl bg-[#F5A623]/15 text-[#F5A623] flex items-center justify-center font-black text-sm border border-[#F5A623]/30">
                                    <Globe class="w-5 h-5" />
                                </div>
                                <span
                                    v-if="form.active_payment_gateway === 'FLUTTERWAVE'"
                                    class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-[#F5A623]/20 text-[#F5A623] border border-[#F5A623]/40 flex items-center gap-1"
                                >
                                    <CheckCircle2 class="w-3 h-3" />
                                    <span>{{ t('adm_set_badge_active') }}</span>
                                </span>
                            </div>

                            <h3 class="text-base font-extrabold text-white">{{ t('adm_set_flutterwave_name') }}</h3>
                            <p class="text-xs text-slate-400 mt-1 leading-relaxed">
                                {{ t('adm_set_flutterwave_desc') }}
                            </p>

                            <div class="mt-4 pt-3 border-t border-white/[0.08] space-y-1.5 text-[11px] text-slate-300">
                                <div><strong>{{ t('adm_set_field_currency') }}</strong> {{ form.flutterwave_currencies.join(', ') }}</div>
                                <div><strong>{{ t('adm_set_field_payouts') }}</strong> {{ t('adm_set_flutterwave_payouts') }}</div>
                                <div><strong>{{ t('adm_set_field_protection_hold') }}</strong> {{ t('adm_set_flutterwave_hold') }}</div>
                            </div>
                        </div>

                        <button
                            type="button"
                            class="mt-5 w-full py-2 rounded-xl text-xs font-bold transition-colors"
                            :class="form.active_payment_gateway === 'FLUTTERWAVE' ? 'bg-[#F5A623] text-[#04080C]' : 'bg-white/[0.05] text-slate-300 hover:bg-white/[0.1]'"
                        >
                            {{ form.active_payment_gateway === 'FLUTTERWAVE' ? t('adm_set_selected_default') : t('adm_set_select_flutterwave') }}
                        </button>
                    </div>
                </div>
            </div>

            <!-- Gateway Enablement Switches -->
            <div class="p-6 rounded-3xl bg-[#070D12] border border-white/10 space-y-4">
                <h3 class="text-sm font-black text-white uppercase tracking-wider">
                    {{ t('adm_set_availability_heading') }}
                </h3>
                <p class="text-xs text-slate-400">
                    {{ t('adm_set_availability_desc') }}
                </p>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2">
                    <div class="p-4 rounded-2xl bg-white/[0.02] border border-white/5 space-y-3">
                        <label class="flex items-center justify-between cursor-pointer">
                            <div>
                                <span class="text-xs font-bold text-white block">{{ t('adm_set_enable_stripe') }}</span>
                                <span class="text-[10px] text-slate-400">{{ t('adm_set_enable_stripe_desc') }}</span>
                            </div>
                            <input type="checkbox" v-model="form.stripe_enabled" class="rounded accent-emerald-500 w-4 h-4 cursor-pointer" />
                        </label>
                        <div class="pt-2 border-t border-white/5 flex items-center justify-between gap-2 text-[11px]">
                            <span class="text-slate-400">{{ t('adm_set_supported_currencies') }}</span>
                            <div class="flex items-center gap-1.5">
                                <button
                                    v-for="cur in ['EUR', 'NGN']"
                                    :key="`stripe-${cur}`"
                                    type="button"
                                    @click="toggleGatewayCurrency('stripe_currencies', cur)"
                                    :class="[
                                        'px-2 py-0.5 rounded-lg font-bold border transition-colors',
                                        form.stripe_currencies.includes(cur)
                                            ? 'bg-emerald-500/20 border-emerald-500/50 text-emerald-300'
                                            : 'bg-white/[0.03] border-white/10 text-slate-500'
                                    ]"
                                >
                                    {{ cur }}
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="p-4 rounded-2xl bg-white/[0.02] border border-white/5 space-y-3">
                        <label class="flex items-center justify-between cursor-pointer">
                            <div>
                                <span class="text-xs font-bold text-white block">{{ t('adm_set_enable_paystack') }}</span>
                                <span class="text-[10px] text-slate-400">{{ t('adm_set_enable_paystack_desc') }}</span>
                            </div>
                            <input type="checkbox" v-model="form.paystack_enabled" class="rounded accent-[#00C3F7] w-4 h-4 cursor-pointer" />
                        </label>
                        <div class="pt-2 border-t border-white/5 flex items-center justify-between gap-2 text-[11px]">
                            <span class="text-slate-400">{{ t('adm_set_supported_currencies') }}</span>
                            <div class="flex items-center gap-1.5">
                                <button
                                    v-for="cur in ['EUR', 'NGN']"
                                    :key="`paystack-${cur}`"
                                    type="button"
                                    @click="toggleGatewayCurrency('paystack_currencies', cur)"
                                    :class="[
                                        'px-2 py-0.5 rounded-lg font-bold border transition-colors',
                                        form.paystack_currencies.includes(cur)
                                            ? 'bg-[#00C3F7]/20 border-[#00C3F7]/50 text-[#00C3F7]'
                                            : 'bg-white/[0.03] border-white/10 text-slate-500'
                                    ]"
                                >
                                    {{ cur }}
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="p-4 rounded-2xl bg-white/[0.02] border border-white/5 space-y-3">
                        <label class="flex items-center justify-between cursor-pointer">
                            <div>
                                <span class="text-xs font-bold text-white block">{{ t('adm_set_enable_flutterwave') }}</span>
                                <span class="text-[10px] text-slate-400">{{ t('adm_set_enable_flutterwave_desc') }}</span>
                            </div>
                            <input type="checkbox" v-model="form.flutterwave_enabled" class="rounded accent-[#F5A623] w-4 h-4 cursor-pointer" />
                        </label>
                        <div class="pt-2 border-t border-white/5 flex items-center justify-between gap-2 text-[11px]">
                            <span class="text-slate-400">{{ t('adm_set_supported_currencies') }}</span>
                            <div class="flex items-center gap-1.5">
                                <button
                                    v-for="cur in ['EUR', 'NGN']"
                                    :key="`flutterwave-${cur}`"
                                    type="button"
                                    @click="toggleGatewayCurrency('flutterwave_currencies', cur)"
                                    :class="[
                                        'px-2 py-0.5 rounded-lg font-bold border transition-colors',
                                        form.flutterwave_currencies.includes(cur)
                                            ? 'bg-[#F5A623]/20 border-[#F5A623]/50 text-[#F5A623]'
                                            : 'bg-white/[0.03] border-white/10 text-slate-500'
                                    ]"
                                >
                                    {{ cur }}
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Exchange Rate Configuration (EUR Base -> NGN) -->
            <div class="p-6 rounded-3xl bg-[#070D12] border border-white/10 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-black text-white uppercase tracking-wider">
                            {{ t('adm_set_fx_heading') }}
                        </h3>
                        <p class="text-xs text-slate-400 mt-0.5">
                            {{ t('adm_set_fx_desc') }}
                        </p>
                    </div>
                    <span class="px-3 py-1 rounded-full bg-emerald-500/15 border border-emerald-500/30 text-xs font-bold text-emerald-300 w-max">
                        €1 = ₦{{ Number(form.eur_to_ngn_rate || 0).toLocaleString() }}
                    </span>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center gap-4 pt-1">
                    <div class="relative w-56">
                        <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 font-bold text-xs">1 EUR =</span>
                        <input
                            v-model.number="form.eur_to_ngn_rate"
                            type="number"
                            min="1"
                            max="1000000"
                            step="0.01"
                            class="w-full p-3 pl-20 pr-12 rounded-xl bg-white/[0.04] border border-white/10 text-white font-bold text-sm focus:border-brand-orange-500 focus:ring-1 focus:ring-brand-orange-500"
                        />
                        <span class="absolute right-3.5 top-1/2 -translate-y-1/2 text-emerald-400 font-bold text-xs">NGN</span>
                    </div>

                    <button
                        type="button"
                        @click="checkLiveFxRate"
                        :disabled="liveFxLoading"
                        class="px-4 py-3 rounded-xl bg-brand-teal-600/20 hover:bg-brand-teal-600/30 border border-brand-teal-500/40 text-brand-teal-200 font-bold text-xs inline-flex items-center gap-2 transition-colors disabled:opacity-50 w-max"
                    >
                        <RefreshCw :class="['w-3.5 h-3.5', liveFxLoading ? 'animate-spin' : '']" />
                        <span>{{ liveFxLoading ? t('adm_set_fx_checking') : t('adm_set_fx_check_btn') }}</span>
                    </button>

                    <p class="text-[11px] text-slate-400">
                        {{ t('adm_set_fx_preview', { tenEur: `₦${(Number(form.eur_to_ngn_rate || 0) * 10).toLocaleString(undefined, { maximumFractionDigits: 2 })}` }) }}
                    </p>
                </div>

                <div v-if="liveFxError" class="p-3 rounded-xl bg-rose-500/15 border border-rose-500/30 text-xs text-rose-300">
                    {{ liveFxError }}
                </div>

                <div
                    v-if="liveFxResult"
                    class="p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/30 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs"
                >
                    <div class="space-y-1">
                        <div class="font-bold text-emerald-300">
                            {{ t('adm_set_fx_live_label', { eurToNgn: `₦${Number(liveFxResult.eur_to_ngn).toLocaleString(undefined, { maximumFractionDigits: 2 })}`, ngnToEur: `€${Number(liveFxResult.eur_for_1000_ngn).toFixed(2)}` }) }}
                        </div>
                        <div class="text-[11px] text-slate-400">
                            {{ t('adm_set_fx_live_source', { source: liveFxResult.source, updated: liveFxResult.updated_at || 'Live' }) }}
                        </div>
                    </div>

                    <button
                        type="button"
                        @click="applyLiveFxRate"
                        class="px-3.5 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-[#04080C] font-black text-xs transition-colors w-max shrink-0"
                    >
                        {{ t('adm_set_fx_apply_btn') }}
                    </button>
                </div>
            </div>

            <!-- Client Checkout Fee Configuration -->
            <div class="p-6 rounded-3xl bg-[#070D12] border border-white/10 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-black text-white uppercase tracking-wider">
                            {{ t('adm_set_fee_heading') }}
                        </h3>
                        <p class="text-xs text-slate-400 mt-0.5">
                            {{ t('adm_set_fee_desc') }}
                        </p>
                    </div>
                    <span class="px-3 py-1 rounded-full bg-brand-teal-500/15 border border-brand-teal-500/30 text-xs font-bold text-brand-teal-300 w-max">
                        {{ t('adm_set_fee_current', { percent: form.client_booking_fee_percent }) }}
                    </span>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center gap-4 pt-2">
                    <div class="relative w-44">
                        <input
                            v-model.number="form.client_booking_fee_percent"
                            type="number"
                            min="0"
                            max="50"
                            step="0.5"
                            class="w-full p-3 pr-10 rounded-xl bg-white/[0.04] border border-white/10 text-white font-bold text-sm focus:border-brand-orange-500 focus:ring-1 focus:ring-brand-orange-500"
                        />
                        <span class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 font-bold text-sm">%</span>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <button
                            v-for="preset in [0, 5, 10, 15]"
                            :key="preset"
                            type="button"
                            @click="form.client_booking_fee_percent = preset"
                            :class="[
                                'px-3.5 py-2 rounded-xl font-bold border transition-colors',
                                Number(form.client_booking_fee_percent) === preset
                                    ? 'bg-brand-orange-500 border-brand-orange-500 text-white'
                                    : 'bg-white/[0.04] border-white/10 text-slate-300 hover:bg-white/[0.08]'
                            ]"
                        >
                            {{ preset === 0 ? t('adm_set_fee_zero_free') : `${preset}%` }}
                        </button>
                    </div>
                </div>

                <!-- Physical Store / Food Shop Separate Order Fee -->
                <div class="pt-5 mt-5 border-t border-white/[0.08] space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <h4 class="text-xs font-black text-white uppercase tracking-wider">
                                {{ t('adm_set_store_fee_heading') }}
                            </h4>
                            <p class="text-xs text-slate-400 mt-0.5">
                                {{ t('adm_set_store_fee_desc') }}
                            </p>
                        </div>
                        <span class="px-3 py-1 rounded-full bg-brand-orange-500/15 border border-brand-orange-500/30 text-xs font-bold text-brand-orange-300 w-max">
                            {{ t('adm_set_fee_current', { percent: form.physical_store_fee_percent }) }}
                        </span>
                    </div>

                    <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                        <div class="relative w-44">
                            <input
                                v-model.number="form.physical_store_fee_percent"
                                type="number"
                                min="0"
                                max="50"
                                step="0.5"
                                class="w-full p-3 pr-10 rounded-xl bg-white/[0.04] border border-white/10 text-white font-bold text-sm focus:border-brand-orange-500 focus:ring-1 focus:ring-brand-orange-500"
                            />
                            <span class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 font-bold text-sm">%</span>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <button
                                v-for="preset in [0, 3, 5, 10]"
                                :key="`store-${preset}`"
                                type="button"
                                @click="form.physical_store_fee_percent = preset"
                                :class="[
                                    'px-3.5 py-2 rounded-xl font-bold border transition-colors',
                                    Number(form.physical_store_fee_percent) === preset
                                        ? 'bg-brand-orange-500 border-brand-orange-500 text-white'
                                        : 'bg-white/[0.04] border-white/10 text-slate-300 hover:bg-white/[0.08]'
                                ]"
                            >
                                {{ preset === 0 ? t('adm_set_fee_zero_free') : `${preset}%` }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- API Credentials Configuration Panels -->
            <div class="space-y-6">
                <h3 class="text-sm font-black text-white uppercase tracking-wider">
                    {{ t('adm_set_api_heading') }}
                </h3>

                <!-- 1. Stripe Credentials -->
                <div class="p-6 rounded-3xl bg-[#070D12] border border-white/10 space-y-4">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <CreditCard class="w-4 h-4 text-[#635BFF]" />
                            <h4 class="text-sm font-bold text-white">{{ t('adm_set_stripe_api_title') }}</h4>
                        </div>
                        <span class="text-[10px] text-slate-400 font-mono">dashboard.stripe.com</span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">{{ t('adm_set_label_publishable_key') }}</label>
                            <input
                                v-model="form.stripe_publishable_key"
                                type="text"
                                placeholder="pk_test_..."
                                class="w-full p-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white font-mono text-xs focus:border-[#635BFF]"
                            />
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">{{ t('adm_set_label_secret_key') }}</label>
                            <div class="relative">
                                <input
                                    v-model="form.stripe_secret_key"
                                    :type="showStripeSecret ? 'text' : 'password'"
                                    placeholder="sk_test_..."
                                    class="w-full p-2.5 pr-10 rounded-xl bg-white/[0.04] border border-white/10 text-white font-mono text-xs focus:border-[#635BFF]"
                                />
                                <button
                                    type="button"
                                    @click="showStripeSecret = !showStripeSecret"
                                    class="absolute right-3 top-2.5 text-slate-400 hover:text-white"
                                >
                                    <EyeOff v-if="showStripeSecret" class="w-4 h-4" />
                                    <Eye v-else class="w-4 h-4" />
                                </button>
                            </div>
                        </div>

                        <div class="md:col-span-2">
                            <label class="block font-semibold text-slate-300 mb-1">{{ t('adm_set_label_webhook_secret') }}</label>
                            <input
                                v-model="form.stripe_webhook_secret"
                                type="text"
                                placeholder="whsec_..."
                                class="w-full p-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white font-mono text-xs focus:border-[#635BFF]"
                            />
                        </div>

                        <div class="md:col-span-2">
                            <label class="block font-semibold text-slate-300 mb-1">{{ t('adm_set_label_webhook_url') }}</label>
                            <div class="flex items-center gap-2">
                                <input
                                    :value="gateways.stripe?.webhook_url"
                                    type="text"
                                    readonly
                                    class="flex-1 p-2.5 rounded-xl bg-white/[0.02] border border-white/10 text-slate-300 font-mono text-xs"
                                />
                                <button
                                    type="button"
                                    @click="copyWebhookUrl('stripe', gateways.stripe?.webhook_url)"
                                    class="px-3 py-2.5 rounded-xl bg-white/[0.06] hover:bg-white/[0.12] border border-white/10 text-xs font-semibold text-white inline-flex items-center gap-1.5"
                                >
                                    <Check v-if="copiedWebhook === 'stripe'" class="w-3.5 h-3.5 text-emerald-400" />
                                    <Copy v-else class="w-3.5 h-3.5" />
                                    <span>{{ copiedWebhook === 'stripe' ? t('adm_set_btn_copied') : t('adm_set_btn_copy') }}</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2. Paystack Credentials -->
                <div class="p-6 rounded-3xl bg-[#070D12] border border-white/10 space-y-4">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <Zap class="w-4 h-4 text-[#00C3F7]" />
                            <h4 class="text-sm font-bold text-white">{{ t('adm_set_paystack_api_title') }}</h4>
                        </div>
                        <span class="text-[10px] text-slate-400 font-mono">dashboard.paystack.com</span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">{{ t('adm_set_label_public_key') }}</label>
                            <input
                                v-model="form.paystack_public_key"
                                type="text"
                                placeholder="pk_test_..."
                                class="w-full p-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white font-mono text-xs focus:border-[#00C3F7]"
                            />
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">{{ t('adm_set_label_secret_key') }}</label>
                            <div class="relative">
                                <input
                                    v-model="form.paystack_secret_key"
                                    :type="showPaystackSecret ? 'text' : 'password'"
                                    placeholder="sk_test_..."
                                    class="w-full p-2.5 pr-10 rounded-xl bg-white/[0.04] border border-white/10 text-white font-mono text-xs focus:border-[#00C3F7]"
                                />
                                <button
                                    type="button"
                                    @click="showPaystackSecret = !showPaystackSecret"
                                    class="absolute right-3 top-2.5 text-slate-400 hover:text-white"
                                >
                                    <EyeOff v-if="showPaystackSecret" class="w-4 h-4" />
                                    <Eye v-else class="w-4 h-4" />
                                </button>
                            </div>
                        </div>

                        <div class="md:col-span-2">
                            <label class="block font-semibold text-slate-300 mb-1">{{ t('adm_set_label_webhook_url') }}</label>
                            <div class="flex items-center gap-2">
                                <input
                                    :value="gateways.paystack?.webhook_url"
                                    type="text"
                                    readonly
                                    class="flex-1 p-2.5 rounded-xl bg-white/[0.02] border border-white/10 text-slate-300 font-mono text-xs"
                                />
                                <button
                                    type="button"
                                    @click="copyWebhookUrl('paystack', gateways.paystack?.webhook_url)"
                                    class="px-3 py-2.5 rounded-xl bg-white/[0.06] hover:bg-white/[0.12] border border-white/10 text-xs font-semibold text-white inline-flex items-center gap-1.5"
                                >
                                    <Check v-if="copiedWebhook === 'paystack'" class="w-3.5 h-3.5 text-emerald-400" />
                                    <Copy v-else class="w-3.5 h-3.5" />
                                    <span>{{ copiedWebhook === 'paystack' ? t('adm_set_btn_copied') : t('adm_set_btn_copy') }}</span>
                                </button>
                            </div>
                            <p class="text-[11px] text-slate-400 mt-1">{{ t('adm_set_paystack_webhook_note') }}</p>
                        </div>
                    </div>
                </div>

                <!-- 3. Flutterwave Credentials -->
                <div class="p-6 rounded-3xl bg-[#070D12] border border-white/10 space-y-4">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <Globe class="w-4 h-4 text-[#F5A623]" />
                            <h4 class="text-sm font-bold text-white">{{ t('adm_set_flutterwave_api_title') }}</h4>
                        </div>
                        <span class="text-[10px] text-slate-400 font-mono">dashboard.flutterwave.com</span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">{{ t('adm_set_label_public_key') }}</label>
                            <input
                                v-model="form.flutterwave_public_key"
                                type="text"
                                placeholder="FLWPUBK_TEST-..."
                                class="w-full p-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white font-mono text-xs focus:border-[#F5A623]"
                            />
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">{{ t('adm_set_label_secret_key') }}</label>
                            <div class="relative">
                                <input
                                    v-model="form.flutterwave_secret_key"
                                    :type="showFlutterwaveSecret ? 'text' : 'password'"
                                    placeholder="FLWSECK_TEST-..."
                                    class="w-full p-2.5 pr-10 rounded-xl bg-white/[0.04] border border-white/10 text-white font-mono text-xs focus:border-[#F5A623]"
                                />
                                <button
                                    type="button"
                                    @click="showFlutterwaveSecret = !showFlutterwaveSecret"
                                    class="absolute right-3 top-2.5 text-slate-400 hover:text-white"
                                >
                                    <EyeOff v-if="showFlutterwaveSecret" class="w-4 h-4" />
                                    <Eye v-else class="w-4 h-4" />
                                </button>
                            </div>
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">{{ t('adm_set_label_encryption_key') }}</label>
                            <input
                                v-model="form.flutterwave_encryption_key"
                                type="text"
                                placeholder="FLWSECK_TEST_ENCR-..."
                                class="w-full p-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white font-mono text-xs focus:border-[#F5A623]"
                            />
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">{{ t('adm_set_label_flutterwave_webhook_hash') }}</label>
                            <input
                                v-model="form.flutterwave_webhook_hash"
                                type="text"
                                placeholder="verif-hash secret..."
                                class="w-full p-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white font-mono text-xs focus:border-[#F5A623]"
                            />
                        </div>

                        <div class="md:col-span-2">
                            <label class="block font-semibold text-slate-300 mb-1">{{ t('adm_set_label_webhook_url') }}</label>
                            <div class="flex items-center gap-2">
                                <input
                                    :value="gateways.flutterwave?.webhook_url"
                                    type="text"
                                    readonly
                                    class="flex-1 p-2.5 rounded-xl bg-white/[0.02] border border-white/10 text-slate-300 font-mono text-xs"
                                />
                                <button
                                    type="button"
                                    @click="copyWebhookUrl('flutterwave', gateways.flutterwave?.webhook_url)"
                                    class="px-3 py-2.5 rounded-xl bg-white/[0.06] hover:bg-white/[0.12] border border-white/10 text-xs font-semibold text-white inline-flex items-center gap-1.5"
                                >
                                    <Check v-if="copiedWebhook === 'flutterwave'" class="w-3.5 h-3.5 text-emerald-400" />
                                    <Copy v-else class="w-3.5 h-3.5" />
                                    <span>{{ copiedWebhook === 'flutterwave' ? t('adm_set_btn_copied') : t('adm_set_btn_copy') }}</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bottom Save Action Bar -->
            <div class="flex items-center justify-between p-6 rounded-3xl bg-[#070D12] border border-white/10">
                <div class="flex items-center gap-2 text-xs text-slate-400">
                    <ShieldCheck class="w-4 h-4 text-emerald-400" />
                    <span>{{ t('adm_set_encrypted_note') }}</span>
                </div>

                <button
                    type="button"
                    @click="submitSettings"
                    :disabled="form.processing"
                    class="px-6 py-2.5 rounded-2xl bg-gradient-to-r from-amber-500 to-brand-orange-500 hover:from-amber-600 hover:to-brand-orange-600 text-white font-black text-xs flex items-center gap-2 shadow-lg disabled:opacity-50"
                >
                    <Save class="w-4 h-4" />
                    <span>{{ form.processing ? t('adm_set_saving_changes') : t('adm_set_save_config') }}</span>
                </button>
            </div>
        </div>
    </AdminLayout>
</template>
