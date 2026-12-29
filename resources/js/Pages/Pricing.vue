<script setup>
import { ref } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { useLocale } from '@/composables/useLocale';
import { useCurrency } from '@/composables/useCurrency';
import { 
    Check, 
    Sparkles, 
    ShieldCheck, 
    ArrowRight, 
    CreditCard,
    Crown,
    Store,
    Users,
    Award
} from 'lucide-vue-next';

const props = defineProps({
    plans: {
        type: Object,
        default: () => ({}),
    },
});

const page = usePage();
const { t } = useLocale();
const { currentCurrency, formatExact, formatFromEur } = useCurrency();
const isAnnual = ref(false);

const getVendorLink = (tierId) => {
    const interval = isAnnual.value ? 'ANNUAL' : 'MONTHLY';
    if (page.props.auth?.user) {
        return route('subscription.show', {
            tier: tierId,
            interval,
        });
    }
    return route('register', { role: 'ARTISAN' });
};
</script>

<template>
    <Head :title="t('price_head_title')" />

    <PublicLayout>
        <div class="min-h-screen py-16">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <!-- Header -->
                <div class="text-center max-w-3xl mx-auto mb-12">
                    <div class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-brand-orange-500/15 border border-brand-orange-500/30 text-xs font-semibold text-brand-orange-400 mb-3">
                        <Sparkles class="w-3.5 h-3.5" />
                        <span>{{ t('price_badge') }}</span>
                    </div>
                    <h1 class="text-4xl sm:text-5xl font-extrabold text-white font-display tracking-tight">
                        {{ t('pricing_title') }}
                    </h1>
                    <p class="mt-4 text-slate-300 text-base sm:text-lg leading-relaxed">
                        {{ t('pricing_subtitle') }}
                    </p>

                    <!-- Billing Toggle -->
                    <div class="mt-8 inline-flex items-center p-1.5 rounded-2xl bg-white/[0.04] border border-white/10">
                        <button
                            type="button"
                            @click="isAnnual = false"
                            :class="[
                                'px-5 py-2 rounded-xl text-xs sm:text-sm font-semibold transition-all',
                                !isAnnual ? 'bg-white/10 text-white shadow-md' : 'text-slate-400 hover:text-white'
                            ]"
                        >
                            {{ t('monthly_billing') }}
                        </button>
                        <button
                            type="button"
                            @click="isAnnual = true"
                            :class="[
                                'px-5 py-2 rounded-xl text-xs sm:text-sm font-semibold transition-all flex items-center gap-1.5',
                                isAnnual ? 'bg-gradient-to-r from-brand-orange-500 to-amber-500 text-white shadow-md' : 'text-slate-400 hover:text-white'
                            ]"
                        >
                            <span>{{ t('annual_billing') }}</span>
                            <span class="text-[10px] px-1.5 py-0.5 rounded bg-black/30 font-bold uppercase">{{ t('price_save_annual') }}</span>
                        </button>
                    </div>
                </div>

                <!-- Three-Tier Plan Comparison Grid -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-7 max-w-6xl mx-auto items-stretch">
                    <!-- TIER 1: FREE ACCESS -->
                    <div class="p-8 rounded-3xl glass-panel border border-white/10 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between mb-3">
                                <span class="px-2.5 py-1 rounded-full bg-white/[0.06] text-[11px] font-bold text-slate-300 uppercase tracking-wider flex items-center gap-1.5">
                                    <Users class="w-3.5 h-3.5 text-brand-teal-400" />
                                    <span>{{ t('price_tier1_audience') }}</span>
                                </span>
                            </div>

                            <h3 class="text-2xl font-extrabold text-white font-display">{{ t('price_tier1_name') }}</h3>
                            <p class="text-xs text-slate-400 mt-1 leading-relaxed">
                                {{ t('price_tier1_desc') }}
                            </p>

                            <div class="mt-6 mb-7 pb-6 border-b border-white/[0.08]">
                                <div class="flex items-baseline gap-1.5">
                                    <span class="text-4xl font-extrabold text-white">{{ formatExact(0, currentCurrency) }}</span>
                                    <span class="text-xs text-slate-400 font-semibold">/ {{ t('price_free_forever') }}</span>
                                </div>
                            </div>

                            <ul class="space-y-3.5 text-xs sm:text-sm text-slate-200">
                                <li class="flex items-start gap-3">
                                    <div class="w-4 h-4 rounded-full bg-brand-teal-500/20 flex items-center justify-center text-brand-teal-300 flex-shrink-0 mt-0.5">
                                        <Check class="w-3 h-3" />
                                    </div>
                                    <span>{{ t('price_tier1_f1_prefix') }} <strong class="text-white">{{ t('price_tier1_f1_bold') }}</strong></span>
                                </li>
                                <li class="flex items-start gap-3">
                                    <div class="w-4 h-4 rounded-full bg-brand-teal-500/20 flex items-center justify-center text-brand-teal-300 flex-shrink-0 mt-0.5">
                                        <Check class="w-3 h-3" />
                                    </div>
                                    <span>{{ t('price_tier1_f2') }}</span>
                                </li>
                                <li class="flex items-start gap-3">
                                    <div class="w-4 h-4 rounded-full bg-brand-teal-500/20 flex items-center justify-center text-brand-teal-300 flex-shrink-0 mt-0.5">
                                        <Check class="w-3 h-3" />
                                    </div>
                                    <span>{{ t('price_tier1_f3') }}</span>
                                </li>
                            </ul>
                        </div>

                        <div class="mt-10">
                            <Link
                                :href="$page.props.auth?.user ? route('explore') : route('register')"
                                class="w-full py-3.5 rounded-2xl text-xs sm:text-sm font-bold text-white bg-white/[0.06] hover:bg-white/[0.12] border border-white/10 transition-colors flex items-center justify-center gap-2"
                            >
                                <span>{{ $page.props.auth?.user ? t('explore_directory') : t('price_tier1_cta_guest') }}</span>
                                <ArrowRight class="w-4 h-4" />
                            </Link>
                        </div>
                    </div>

                    <!-- TIER 2: STANDARD VENDOR -->
                    <div class="p-8 rounded-3xl glass-panel border border-brand-teal-500/40 flex flex-col justify-between relative overflow-hidden">
                        <div>
                            <div class="flex items-center justify-between mb-3">
                                <span class="px-2.5 py-1 rounded-full bg-brand-teal-500/15 border border-brand-teal-500/30 text-[11px] font-bold text-brand-teal-300 uppercase tracking-wider flex items-center gap-1.5">
                                    <Store class="w-3.5 h-3.5" />
                                    <span>{{ t('price_tier2_audience') }}</span>
                                </span>
                            </div>

                            <h3 class="text-2xl font-extrabold text-white font-display">{{ t('price_tier2_name') }}</h3>
                            <p class="text-xs text-slate-300 mt-1 leading-relaxed">
                                {{ t('price_tier2_desc') }}
                            </p>

                            <div class="mt-6 mb-7 pb-6 border-b border-white/[0.08]">
                                <div class="flex items-baseline gap-1.5">
                                    <span class="text-4xl font-extrabold text-white">
                                        {{ formatFromEur(isAnnual ? (plans?.STANDARD_VENDOR?.eur_annual ?? 26.99) : (plans?.STANDARD_VENDOR?.eur_monthly ?? 2.99)) }}
                                    </span>
                                    <span class="text-xs text-slate-400 font-medium">
                                        / {{ isAnnual ? t('price_per_year') : t('price_per_month') }}
                                    </span>
                                </div>

                                <div v-if="!isAnnual" class="mt-2.5 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-500/15 border border-emerald-500/30 text-[11px] font-bold text-emerald-400">
                                    <Sparkles class="w-3 h-3" />
                                    <span>{{ t('price_trial_offer') }}</span>
                                </div>
                            </div>

                            <ul class="space-y-3.5 text-xs sm:text-sm text-slate-200">
                                <li class="flex items-start gap-3">
                                    <div class="w-4 h-4 rounded-full bg-emerald-500/20 flex items-center justify-center text-emerald-400 flex-shrink-0 mt-0.5">
                                        <Check class="w-3 h-3" />
                                    </div>
                                    <span><strong class="text-white">{{ t('price_tier2_f1_bold') }}</strong> {{ t('price_tier2_f1_suffix') }}</span>
                                </li>
                                <li class="flex items-start gap-3">
                                    <div class="w-4 h-4 rounded-full bg-emerald-500/20 flex items-center justify-center text-emerald-400 flex-shrink-0 mt-0.5">
                                        <Check class="w-3 h-3" />
                                    </div>
                                    <span>{{ t('price_tier2_f2') }}</span>
                                </li>
                                <li class="flex items-start gap-3">
                                    <div class="w-4 h-4 rounded-full bg-emerald-500/20 flex items-center justify-center text-emerald-400 flex-shrink-0 mt-0.5">
                                        <Check class="w-3 h-3" />
                                    </div>
                                    <span>{{ t('price_tier2_f3') }}</span>
                                </li>
                                <li class="flex items-start gap-3">
                                    <div class="w-4 h-4 rounded-full bg-emerald-500/20 flex items-center justify-center text-emerald-400 flex-shrink-0 mt-0.5">
                                        <Check class="w-3 h-3" />
                                    </div>
                                    <span><strong class="text-white">{{ t('price_tier2_f4_bold') }}</strong> {{ t('price_tier2_f4_suffix') }}</span>
                                </li>
                            </ul>
                        </div>

                        <div class="mt-10">
                            <Link
                                :href="getVendorLink('STANDARD_VENDOR')"
                                class="w-full py-3.5 rounded-2xl text-xs sm:text-sm font-extrabold text-white bg-brand-teal-600 hover:bg-brand-teal-500 shadow-lg shadow-brand-teal-600/25 transition-all flex items-center justify-center gap-2"
                            >
                                <span>{{ $page.props.auth?.user?.role === 'CLIENT' ? t('price_tier2_cta_client') : ($page.props.auth?.user ? t('price_tier2_cta_user') : t('price_tier2_cta_guest')) }}</span>
                                <ArrowRight class="w-4 h-4" />
                            </Link>
                        </div>
                    </div>

                    <!-- TIER 3: PRO BUSINESS -->
                    <div class="p-8 rounded-3xl glass-panel relative border-2 border-brand-orange-500/70 shadow-2xl shadow-brand-orange-500/20 flex flex-col justify-between overflow-hidden">
                        <div class="absolute top-0 right-0 bg-gradient-to-l from-brand-orange-500 to-amber-500 text-white text-[11px] font-extrabold uppercase tracking-wider py-1.5 px-5 rounded-bl-2xl shadow-md">
                            {{ t('price_recommended') }}
                        </div>

                        <div>
                            <div class="flex items-center gap-2 mb-3">
                                <span class="px-2.5 py-1 rounded-full bg-brand-orange-500/15 border border-brand-orange-500/30 text-[11px] font-bold text-brand-orange-300 uppercase tracking-wider flex items-center gap-1.5">
                                    <Crown class="w-3.5 h-3.5" />
                                    <span>{{ t('price_tier3_audience') }}</span>
                                </span>
                            </div>

                            <h3 class="text-2xl font-extrabold text-white font-display">{{ t('price_tier3_name') }}</h3>
                            <p class="text-xs text-slate-300 mt-1 leading-relaxed">
                                {{ t('price_tier3_desc') }}
                            </p>

                            <div class="mt-6 mb-7 pb-6 border-b border-white/[0.08]">
                                <div class="flex items-baseline gap-1.5">
                                    <span class="text-4xl font-extrabold text-white">
                                        {{ formatFromEur(isAnnual ? (plans?.PRO_BUSINESS?.eur_annual ?? 44.99) : (plans?.PRO_BUSINESS?.eur_monthly ?? 4.99)) }}
                                    </span>
                                    <span class="text-xs text-slate-400 font-medium">
                                        / {{ isAnnual ? t('price_per_year') : t('price_per_month') }}
                                    </span>
                                </div>

                                <div v-if="!isAnnual" class="mt-2.5 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-500/15 border border-emerald-500/30 text-[11px] font-bold text-emerald-400">
                                    <Sparkles class="w-3 h-3" />
                                    <span>{{ t('price_trial_offer') }}</span>
                                </div>
                            </div>

                            <ul class="space-y-3.5 text-xs sm:text-sm text-slate-200">
                                <li class="flex items-start gap-3">
                                    <div class="w-4 h-4 rounded-full bg-brand-orange-500/25 flex items-center justify-center text-brand-orange-400 flex-shrink-0 mt-0.5">
                                        <Check class="w-3 h-3" />
                                    </div>
                                    <span><strong class="text-white">{{ t('price_tier3_f1') }}</strong></span>
                                </li>
                                <li class="flex items-start gap-3">
                                    <div class="w-4 h-4 rounded-full bg-brand-orange-500/25 flex items-center justify-center text-brand-orange-400 flex-shrink-0 mt-0.5">
                                        <Check class="w-3 h-3" />
                                    </div>
                                    <span><strong class="text-white">{{ t('price_tier3_f2_bold') }}</strong> {{ t('price_tier3_f2_suffix') }}</span>
                                </li>
                                <li class="flex items-start gap-3">
                                    <div class="w-4 h-4 rounded-full bg-brand-orange-500/25 flex items-center justify-center text-brand-orange-400 flex-shrink-0 mt-0.5">
                                        <Check class="w-3 h-3" />
                                    </div>
                                    <span><strong class="text-white">{{ t('price_tier3_f3_bold') }}</strong> {{ t('price_tier3_f3_suffix') }}</span>
                                </li>
                                <li class="flex items-start gap-3">
                                    <div class="w-4 h-4 rounded-full bg-brand-orange-500/25 flex items-center justify-center text-brand-orange-400 flex-shrink-0 mt-0.5">
                                        <Check class="w-3 h-3" />
                                    </div>
                                    <span><strong class="text-white">{{ t('price_tier3_f4_bold') }}</strong> {{ t('price_tier3_f4_suffix') }}</span>
                                </li>
                            </ul>
                        </div>

                        <div class="mt-10">
                            <Link
                                :href="getVendorLink('PRO_BUSINESS')"
                                class="w-full py-3.5 rounded-2xl text-xs sm:text-sm font-extrabold text-white bg-gradient-to-r from-brand-orange-500 via-orange-500 to-amber-500 hover:from-brand-orange-600 hover:to-orange-500 shadow-xl shadow-brand-orange-500/30 transition-all flex items-center justify-center gap-2"
                            >
                                <Award class="w-4 h-4" />
                                <span>{{ $page.props.auth?.user?.role === 'CLIENT' ? t('price_tier3_cta_client') : ($page.props.auth?.user ? t('price_tier3_cta_user') : t('price_tier3_cta_guest')) }}</span>
                            </Link>
                        </div>
                    </div>
                </div>

                <!-- Early-Access Launch Offer Banner -->
                <div class="max-w-6xl mx-auto mt-10 p-6 sm:p-7 rounded-2xl bg-gradient-to-r from-brand-orange-500/15 via-amber-500/10 to-brand-teal-600/15 border border-brand-orange-500/30 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                    <div class="flex items-start gap-3.5">
                        <div class="p-2.5 rounded-xl bg-brand-orange-500/20 text-brand-orange-400 flex-shrink-0">
                            <Sparkles class="w-5 h-5" />
                        </div>
                        <div>
                            <h4 class="text-sm font-bold text-white">{{ t('price_launch_title') }}</h4>
                            <p class="text-xs sm:text-sm text-slate-300 mt-0.5">
                                {{ t('price_launch_p1') }} <strong class="text-white">{{ t('price_launch_b1') }}</strong> {{ t('price_launch_p3') }}
                            </p>
                        </div>
                    </div>
                    <Link
                        :href="getVendorLink('PRO_BUSINESS')"
                        class="px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-brand-orange-500 hover:bg-brand-orange-600 transition-colors whitespace-nowrap"
                    >
                        {{ t('price_launch_cta') }}
                    </Link>
                </div>

                <!-- Billing & Payment Support Section -->
                <div class="mt-16 max-w-6xl mx-auto grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="p-8 rounded-3xl glass-panel border border-white/10 space-y-4">
                        <div class="flex items-center gap-2.5 text-brand-cyan text-xs font-bold uppercase tracking-wider">
                            <CreditCard class="w-4 h-4" />
                            <span>{{ t('price_gateways_title') }}</span>
                        </div>
                        <div class="space-y-3 text-sm text-slate-300">
                            <div>
                                <strong class="text-white block">Stripe:</strong>
                                <span>{{ t('price_stripe_methods') }}</span>
                            </div>
                            <div>
                                <strong class="text-white block">Paystack & Flutterwave:</strong>
                                <span>{{ t('price_paystack_methods') }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="p-8 rounded-3xl glass-panel border border-white/10 space-y-4">
                        <div class="flex items-center gap-2.5 text-emerald-400 text-xs font-bold uppercase tracking-wider">
                            <ShieldCheck class="w-4 h-4" />
                            <span>{{ t('price_terms_title') }}</span>
                        </div>
                        <p class="text-sm text-slate-300 leading-relaxed">
                            {{ t('price_terms_p1') }} <strong class="text-white">{{ t('price_terms_b1') }}</strong>{{ t('price_terms_p2') }} <strong class="text-white">{{ t('price_terms_b2') }}</strong> {{ t('price_terms_p3') }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </PublicLayout>
</template>
