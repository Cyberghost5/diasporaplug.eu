<script setup>
import { ref, computed, watch } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ConfirmBecomeArtisanModal from '@/Components/ConfirmBecomeArtisanModal.vue';
import { useLocale } from '@/composables/useLocale';
import { useCurrency } from '@/composables/useCurrency';
import { 
    Sparkles, 
    Check, 
    Store,
    Crown,
    Users,
    Award
} from 'lucide-vue-next';

const { t, tStatus } = useLocale();
const { currentCurrency, formatExact, formatFromEur } = useCurrency();

const props = defineProps({
    subscription: {
        type: Object,
        default: null,
    },
    plans: {
        type: Object,
        default: () => ({}),
    },
    initialTier: {
        type: String,
        default: 'STANDARD_VENDOR',
    },
    initialInterval: {
        type: String,
        default: 'MONTHLY',
    },
    hasWaitlistDiscount: {
        type: Boolean,
        default: false,
    },
    couponCode: {
        type: String,
        default: null,
    },
    activeGateway: {
        type: String,
        default: 'STRIPE',
    },
    enabledGateways: {
        type: Array,
        default: () => [
            { id: 'STRIPE', name: 'Stripe', description: 'Cards, Apple Pay, Google Pay, SEPA' },
            { id: 'FLUTTERWAVE', name: 'Flutterwave', description: 'Global Cards, Bank Transfer (EUR)' },
        ],
    },
});

const page = usePage();
const user = computed(() => page.props.auth?.user);

const selectedTier = ref(props.initialTier || 'STANDARD_VENDOR'); // 'STANDARD_VENDOR' or 'PRO_BUSINESS'
const selectedInterval = ref(props.initialInterval || 'MONTHLY'); // 'MONTHLY' or 'ANNUAL'
const selectedGateway = ref(props.activeGateway || 'STRIPE');

const isCurrentPlan = (tierId, interval) => {
    return Boolean(
        props.subscription?.is_active &&
        props.subscription?.tier === tierId &&
        props.subscription?.plan_interval === interval
    );
};

const showStandardPlan = computed(() => ! isCurrentPlan('STANDARD_VENDOR', selectedInterval.value));
const showProPlan = computed(() => ! isCurrentPlan('PRO_BUSINESS', selectedInterval.value));
const isSelectedCurrentPlan = computed(() => isCurrentPlan(selectedTier.value, selectedInterval.value));

watch(selectedInterval, (interval) => {
    if (isCurrentPlan(selectedTier.value, interval)) {
        selectedTier.value = selectedTier.value === 'STANDARD_VENDOR' ? 'PRO_BUSINESS' : 'STANDARD_VENDOR';
    }
}, { immediate: true });

const subscribeForm = useForm({
    tier: selectedTier.value,
    plan_interval: selectedInterval.value,
    gateway: selectedGateway.value,
    currency: currentCurrency.value,
});

watch(
    () => [props.enabledGateways, props.activeGateway],
    ([gateways, activeGw]) => {
        const ids = (gateways || []).map((g) => g.id);
        if (ids.length > 0 && !ids.includes(selectedGateway.value)) {
            selectedGateway.value = ids.includes(activeGw) ? activeGw : ids[0];
        }
    }
);

const cancelForm = useForm({});
const confirmSwitchOpen = ref(false);
const becomeVendorForm = useForm({
    confirm_permanent_switch: true,
});

const formattedPrice = (tierId, interval, targetCurrency = null) => {
    const plan = props.plans?.[tierId];
    const fallbackPrices = {
        STANDARD_VENDOR: { MONTHLY: 2.99, ANNUAL: 26.99 },
        PRO_BUSINESS: { MONTHLY: 4.99, ANNUAL: 44.99 },
    };
    const eurVal = plan
        ? Number(interval === 'ANNUAL' ? plan.eur_annual : plan.eur_monthly)
        : (fallbackPrices[tierId]?.[interval] || 0);

    return formatFromEur(eurVal, { currency: targetCurrency || currentCurrency.value });
};

const handleBecomeVendor = () => {
    confirmSwitchOpen.value = true;
};

const confirmBecomeVendor = () => {
    becomeVendorForm.post(route('artisan.become'), {
        onSuccess: () => {
            confirmSwitchOpen.value = false;
        },
    });
};

const handleSubscribe = () => {
    if (isSelectedCurrentPlan.value) return;
    subscribeForm.tier = selectedTier.value;
    subscribeForm.plan_interval = selectedInterval.value;
    subscribeForm.gateway = selectedGateway.value;
    subscribeForm.currency = currentCurrency.value;
    subscribeForm.post(route('subscription.subscribe'));
};

const gatewayDisplayName = (gw) => {
    const id = typeof gw === 'string' ? gw : gw?.id;
    const map = {
        STRIPE: t('chk_gw_stripe_name'),
        PAYSTACK: t('chk_gw_paystack_name'),
        FLUTTERWAVE: t('chk_gw_flutterwave_name'),
    };
    return map[id] || (typeof gw === 'object' ? gw?.name : id);
};

const gatewayDescription = (gw) => {
    const map = {
        STRIPE: t('sub_gw_stripe_desc'),
        PAYSTACK: t('sub_gw_paystack_desc'),
        FLUTTERWAVE: t('sub_gw_flutterwave_desc'),
    };
    return map[gw.id] || gw.description;
};

const handleCancel = () => {
    if (confirm(t('sub_cancel_confirm'))) {
        cancelForm.post(route('subscription.cancel'));
    }
};
</script>

<template>
    <Head :title="t('sub_page_title')" />

    <AuthenticatedLayout>
        <template #header>
            <h1 class="text-2xl font-extrabold text-white font-display">{{ t('sub_heading') }}</h1>
            <p class="text-xs text-slate-400 mt-0.5">{{ t('sub_subheading') }}</p>
        </template>

        <div class="py-8 max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
            <!-- Flash Status -->
            <div v-if="$page.props.flash?.status" class="p-4 rounded-2xl bg-emerald-500/15 border border-emerald-500/30 text-xs font-semibold text-emerald-300 flex items-center gap-2">
                <Check class="w-4 h-4 text-emerald-400" />
                <span>{{ $page.props.flash.status }}</span>
            </div>

            <!-- Gateway / Validation Errors -->
            <div v-if="subscribeForm.errors.gateway || $page.props.errors?.gateway || subscribeForm.errors.tier" class="p-4 rounded-2xl bg-rose-500/15 border border-rose-500/40 text-xs font-semibold text-rose-300">
                {{ subscribeForm.errors.gateway || $page.props.errors?.gateway || subscribeForm.errors.tier }}
            </div>

            <!-- Current Active Paid Subscription Summary -->
            <div 
                v-if="subscription && subscription.is_active" 
                class="p-8 rounded-3xl glass-panel border border-brand-orange-500/50 shadow-2xl relative overflow-hidden"
            >
                <div class="flex flex-wrap items-center justify-between gap-4 mb-4">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-500/15 border border-emerald-500/30 text-xs font-bold text-emerald-400">
                        <Crown v-if="subscription.tier === 'PRO_BUSINESS'" class="w-3.5 h-3.5" />
                        <Sparkles v-else class="w-3.5 h-3.5" />
                        <span>{{ t('sub_active_badge', { tier: subscription.tier === 'PRO_BUSINESS' ? t('sub_tier_pro') : t('sub_tier_standard') }) }}</span>
                    </div>

                    <span v-if="subscription.trial_ends_at" class="px-3 py-1 rounded-full bg-brand-orange-500/20 border border-brand-orange-500/30 text-xs font-bold text-brand-orange-300">
                        {{ t('sub_trial_ends', { date: subscription.trial_ends_at }) }}
                    </span>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-6 pb-6 border-b border-white/[0.08]">
                    <div>
                        <h2 class="text-2xl font-bold text-white font-display">
                            {{ subscription.tier === 'PRO_BUSINESS' ? t('sub_plan_pro') : t('sub_plan_standard') }}
                            ({{ subscription.plan_interval === 'ANNUAL' ? t('sub_interval_annual') : t('sub_interval_monthly') }})
                        </h2>
                        <p class="text-xs text-slate-300 mt-1">
                            {{ t('sub_renewal_info', { date: subscription.current_period_end, gateway: subscription.gateway }) }}
                        </p>
                        <p v-if="subscription.card_last4" class="text-[11px] text-emerald-300 font-semibold mt-1">
                            {{ t('sub_bound_card', { brand: subscription.card_brand || 'CARD', last4: subscription.card_last4 }) }}
                        </p>
                    </div>

                    <div class="text-left sm:text-right">
                        <span class="text-3xl font-extrabold text-white font-display">
                            {{ formattedPrice(subscription.tier === 'PRO_BUSINESS' ? 'PRO_BUSINESS' : 'STANDARD_VENDOR', subscription.plan_interval, subscription.currency || currentCurrency) }}
                        </span>
                        <span class="text-xs text-slate-400 block font-normal">/ {{ subscription.plan_interval === 'ANNUAL' ? t('sub_unit_year') : t('sub_unit_month') }}</span>
                    </div>
                </div>

                <div class="pt-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                    <span class="text-xs text-slate-400">{{ t('sub_manage_hint') }}</span>
                    <button
                        type="button"
                        @click="handleCancel"
                        :disabled="cancelForm.processing"
                        class="text-xs text-rose-400 hover:text-rose-300 hover:underline font-semibold"
                    >
                        {{ t('sub_cancel_btn') }}
                    </button>
                </div>
            </div>

            <!-- Tier 1: Free Access Summary Card (Everyday Clients - Vendor Billing Hidden) -->
            <template v-if="user?.role === 'CLIENT'">
                <div class="p-8 rounded-3xl glass-panel border border-brand-teal-500/40 space-y-5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div>
                            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-brand-teal-500/15 border border-brand-teal-500/30 text-xs font-bold text-brand-teal-300 mb-2">
                                <Users class="w-3.5 h-3.5" />
                                <span>{{ t('sub_free_active_badge') }}</span>
                            </div>
                            <h2 class="text-2xl font-bold text-white font-display">{{ t('sub_free_title') }}</h2>
                            <p class="text-xs text-slate-300 mt-1">
                                {{ t('sub_free_desc') }}
                            </p>
                        </div>
                        <div class="text-left sm:text-right">
                            <span class="text-3xl font-extrabold text-white font-display">{{ formatExact(0, currentCurrency) }}</span>
                            <span class="text-xs text-emerald-400 block font-semibold">{{ t('sub_free_forever') }}</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-4 border-t border-white/[0.08] text-xs text-slate-200">
                        <div class="flex items-center gap-2"><Check class="w-4 h-4 text-brand-teal-400" /><span>{{ t('sub_free_perk_1') }}</span></div>
                        <div class="flex items-center gap-2"><Check class="w-4 h-4 text-brand-teal-400" /><span>{{ t('sub_free_perk_2') }}</span></div>
                        <div class="flex items-center gap-2"><Check class="w-4 h-4 text-brand-teal-400" /><span>{{ t('sub_free_perk_3') }}</span></div>
                    </div>
                </div>

                <!-- Become a Vendor Callout for Clients -->
                <div class="p-8 rounded-3xl glass-panel border border-brand-orange-500/30 flex flex-col md:flex-row md:items-center justify-between gap-6">
                    <div class="space-y-2">
                        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-brand-orange-500/15 border border-brand-orange-500/30 text-xs font-bold text-brand-orange-300">
                            <Store class="w-3.5 h-3.5" />
                            <span>{{ t('sub_artisans_only_badge') }}</span>
                        </div>
                        <h3 class="text-xl font-bold text-white font-display">{{ t('sub_offer_services_title') }}</h3>
                        <p class="text-xs text-slate-300 max-w-xl leading-relaxed">
                            {{ t('sub_offer_services_desc_1') }}<strong class="text-white">{{ t('sub_offer_services_std') }}</strong>{{ t('sub_offer_services_and') }}<strong class="text-white">{{ t('sub_offer_services_pro') }}</strong>{{ t('sub_offer_services_desc_2') }}
                        </p>
                    </div>

                    <button
                        type="button"
                        @click="handleBecomeVendor"
                        :disabled="becomeVendorForm.processing"
                        class="px-6 py-3.5 rounded-2xl text-xs sm:text-sm font-extrabold text-white bg-gradient-to-r from-brand-orange-500 via-orange-500 to-amber-500 hover:from-brand-orange-600 shadow-lg shadow-brand-orange-500/25 transition-all whitespace-nowrap flex items-center justify-center gap-2 disabled:opacity-50"
                    >
                        <Store class="w-4 h-4" />
                        <span>{{ becomeVendorForm.processing ? t('sub_switching') : t('sub_become_vendor_btn') }}</span>
                    </button>
                </div>
            </template>

            <!-- Paid Vendor Tiers Selector (Only for Artisans & Businesses - Upgrade / Downgrade / Subscribe) -->
            <div v-else class="p-8 sm:p-10 rounded-3xl glass-panel border border-white/10 shadow-2xl space-y-6">
                <!-- Early-Access Launch Offer Banner (only for new subscribers without an existing subscription) -->
                <div v-if="!subscription" class="p-4 rounded-2xl bg-brand-orange-500/15 border border-brand-orange-500/30 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <Sparkles class="w-5 h-5 text-brand-orange-400 flex-shrink-0" />
                        <div>
                            <span class="text-xs font-bold text-white block">{{ t('sub_launch_offer_title') }}</span>
                            <span class="text-[11px] text-slate-300">{{ t('sub_launch_offer_prefix') }}<strong class="text-white">{{ t('sub_launch_offer_trial') }}</strong>.</span>
                        </div>
                    </div>
                    <span class="px-2.5 py-1 rounded-lg bg-brand-orange-500 text-white text-[11px] font-bold w-max">{{ t('sub_launch_offer_badge') }}</span>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h2 class="text-xl sm:text-2xl font-bold text-white font-display">
                            {{ subscription && subscription.is_active ? t('sub_switch_upgrade_title') : t('sub_vendor_plans_title') }}
                        </h2>
                        <p class="text-xs text-slate-400 mt-1">{{ t('sub_vendor_plans_subtitle') }}</p>
                    </div>

                    <!-- Billing Interval Control -->
                    <div class="inline-flex p-1 rounded-xl bg-white/[0.04] border border-white/10 text-xs w-max">
                        <button
                            type="button"
                            @click="selectedInterval = 'MONTHLY'"
                            :class="['px-4 py-1.5 rounded-lg font-semibold transition-all', selectedInterval === 'MONTHLY' ? 'bg-brand-orange-500 text-white' : 'text-slate-400 hover:text-white']"
                        >
                            {{ t('sub_interval_monthly') }}
                        </button>
                        <button
                            type="button"
                            @click="selectedInterval = 'ANNUAL'"
                            :class="['px-4 py-1.5 rounded-lg font-semibold transition-all', selectedInterval === 'ANNUAL' ? 'bg-brand-orange-500 text-white' : 'text-slate-400 hover:text-white']"
                        >
                            {{ t('sub_interval_annual') }}
                        </button>
                    </div>
                </div>

                <!-- Available Plans to Subscribe / Switch / Upgrade (excludes currently active plan+interval) -->
                <div :class="['grid grid-cols-1 gap-4', (showStandardPlan && showProPlan) ? 'md:grid-cols-2' : '']">
                    <!-- Standard Vendor -->
                    <div
                        v-if="showStandardPlan"
                        @click="selectedTier = 'STANDARD_VENDOR'"
                        :class="[
                            'p-6 rounded-2xl border cursor-pointer transition-all space-y-4',
                            selectedTier === 'STANDARD_VENDOR'
                                ? 'bg-[#16222F] border-brand-teal-500 ring-1 ring-brand-teal-500/40'
                                : 'bg-white/[0.02] border-white/10 hover:border-white/20'
                        ]"
                    >
                        <div class="flex items-center justify-between">
                            <span class="inline-flex items-center gap-1.5 text-xs font-bold text-brand-teal-300">
                                <Store class="w-4 h-4" />
                                <span>{{ t('sub_std_card_title') }}</span>
                            </span>
                            <span class="text-[10px] text-slate-400">{{ t('sub_std_card_tag') }}</span>
                        </div>

                        <div>
                            <div class="text-3xl font-extrabold text-white">
                                {{ formattedPrice('STANDARD_VENDOR', selectedInterval) }}
                                <span class="text-xs text-slate-400 font-normal">/ {{ selectedInterval === 'ANNUAL' ? t('sub_unit_year') : t('sub_unit_month') }}</span>
                            </div>
                        </div>

                        <ul class="space-y-2 text-xs text-slate-300">
                            <li class="flex items-center gap-2"><Check class="w-3.5 h-3.5 text-emerald-400" /><span>{{ t('sub_std_perk_1') }}</span></li>
                            <li class="flex items-center gap-2"><Check class="w-3.5 h-3.5 text-emerald-400" /><span>{{ t('sub_std_perk_2') }}</span></li>
                            <li class="flex items-center gap-2"><Check class="w-3.5 h-3.5 text-emerald-400" /><span>{{ t('sub_std_perk_3') }}</span></li>
                            <li class="flex items-center gap-2"><Check class="w-3.5 h-3.5 text-emerald-400" /><span>{{ t('sub_std_perk_4') }}</span></li>
                        </ul>
                    </div>

                    <!-- Pro Business -->
                    <div
                        v-if="showProPlan"
                        @click="selectedTier = 'PRO_BUSINESS'"
                        :class="[
                            'p-6 rounded-2xl border cursor-pointer transition-all space-y-4 relative overflow-hidden',
                            selectedTier === 'PRO_BUSINESS'
                                ? 'bg-[#16222F] border-brand-orange-500 ring-1 ring-brand-orange-500/40 shadow-lg'
                                : 'bg-white/[0.02] border-white/10 hover:border-white/20'
                        ]"
                    >
                        <span class="px-2.5 py-0.5 rounded-bl-xl bg-brand-orange-500 text-white text-[9px] font-extrabold uppercase absolute top-0 right-0">{{ t('sub_pro_badge') }}</span>

                        <div class="flex items-center justify-between">
                            <span class="inline-flex items-center gap-1.5 text-xs font-bold text-brand-orange-400">
                                <Crown class="w-4 h-4" />
                                <span>{{ t('sub_pro_card_title') }}</span>
                            </span>
                            <span class="text-[10px] text-slate-400">{{ t('sub_pro_card_tag') }}</span>
                        </div>

                        <div>
                            <div class="text-3xl font-extrabold text-white">
                                {{ formattedPrice('PRO_BUSINESS', selectedInterval) }}
                                <span class="text-xs text-slate-400 font-normal">/ {{ selectedInterval === 'ANNUAL' ? t('sub_unit_year') : t('sub_unit_month') }}</span>
                            </div>
                        </div>

                        <ul class="space-y-2 text-xs text-slate-300">
                            <li class="flex items-center gap-2"><Check class="w-3.5 h-3.5 text-brand-orange-400" /><span>{{ t('sub_pro_perk_1') }}</span></li>
                            <li class="flex items-center gap-2"><Check class="w-3.5 h-3.5 text-brand-orange-400" /><span>{{ t('sub_pro_perk_2') }}</span></li>
                            <li class="flex items-center gap-2"><Check class="w-3.5 h-3.5 text-brand-orange-400" /><span>{{ t('sub_pro_perk_3') }}</span></li>
                            <li class="flex items-center gap-2"><Check class="w-3.5 h-3.5 text-brand-orange-400" /><span>{{ t('sub_pro_perk_4') }}</span></li>
                        </ul>
                    </div>
                </div>

                <!-- Payment Gateway Selector -->
                <div class="space-y-3 pt-2">
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300">
                        {{ t('sub_select_gateway') }}
                    </label>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                        <div
                            v-for="gw in enabledGateways"
                            :key="gw.id"
                            @click="selectedGateway = gw.id"
                            :class="[
                                'p-3.5 rounded-2xl border cursor-pointer transition-all flex flex-col justify-between gap-2',
                                selectedGateway === gw.id
                                    ? 'bg-[#16222F] border-brand-orange-500 ring-1 ring-brand-orange-500/40 text-white'
                                    : 'bg-white/[0.02] border-white/10 text-slate-300 hover:bg-white/[0.05]'
                            ]"
                        >
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold">{{ gatewayDisplayName(gw) }}</span>
                                <div :class="['w-4 h-4 rounded-full border flex items-center justify-center', selectedGateway === gw.id ? 'border-brand-orange-500 bg-brand-orange-500' : 'border-white/30']">
                                    <div v-if="selectedGateway === gw.id" class="w-1.5 h-1.5 rounded-full bg-white"></div>
                                </div>
                            </div>
                            <span class="text-[10px] text-slate-400 block leading-tight">{{ gatewayDescription(gw) }}</span>
                        </div>
                    </div>
                </div>

                <div v-if="!subscription && selectedInterval === 'MONTHLY'" class="p-3.5 rounded-2xl bg-white/[0.03] border border-white/10 text-[11px] text-slate-300 leading-relaxed">
                    {{ t('sub_trial_card_notice') }}
                </div>

                <button
                    type="button"
                    @click="handleSubscribe"
                    :disabled="subscribeForm.processing || isSelectedCurrentPlan"
                    class="w-full py-4 rounded-xl font-bold text-sm text-white bg-gradient-to-r from-brand-orange-500 via-orange-500 to-amber-500 hover:from-brand-orange-600 transition-all shadow-xl shadow-brand-orange-500/25 flex items-center justify-center gap-2 disabled:opacity-50"
                >
                    <Award class="w-4 h-4 shrink-0" />
                    <span v-if="subscribeForm.processing">{{ t('sub_redirecting_checkout') }}</span>
                    <span v-else>
                        {{ subscription && subscription.is_active ? t('sub_update_plan_btn') : t('sub_activate_plan_btn', { tier: selectedTier === 'PRO_BUSINESS' ? t('sub_tier_pro') : t('sub_tier_standard') }) }}
                        ({{ formattedPrice(selectedTier, selectedInterval) }}/{{ selectedInterval === 'ANNUAL' ? t('sub_unit_yr') : t('sub_unit_mo') }})
                    </span>
                </button>
            </div>
        </div>

        <ConfirmBecomeArtisanModal
            :show="confirmSwitchOpen"
            :processing="becomeVendorForm.processing"
            :error="becomeVendorForm.errors.confirm_permanent_switch || ''"
            @close="confirmSwitchOpen = false"
            @confirm="confirmBecomeVendor"
        />
    </AuthenticatedLayout>
</template>
