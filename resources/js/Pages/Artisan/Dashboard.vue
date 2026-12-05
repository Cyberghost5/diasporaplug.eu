<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import { useLocale } from '@/composables/useLocale';
import { 
    ShieldCheck, 
    Clock, 
    Lock,
    AlertTriangle, 
    CheckCircle2, 
    Calendar, 
    CreditCard, 
    Briefcase, 
    Image, 
    Star, 
    ArrowRight,
    LogOut,
    Eye
} from 'lucide-vue-next';

const { t, tStatus } = useLocale();

const kycStatusLabel = (status) => {
    const map = {
        PENDING: t('art_kyc_status_pending'),
        PENDING_REVIEW: t('art_kyc_status_pending_review'),
        APPROVED: t('art_kyc_status_approved'),
        REJECTED: t('art_kyc_status_rejected'),
        NOT_SUBMITTED: t('art_kyc_status_not_submitted'),
    };
    return tStatus(status, map[status] || status);
};

const props = defineProps({
    profile: {
        type: Object,
        required: true,
    },
    subscription: {
        type: Object,
        default: null,
    },
    pendingBookingsCount: {
        type: Number,
        default: 0,
    },
    escrowPendingAmount: {
        type: Number,
        default: 0,
    },
    availableBalance: {
        type: Number,
        default: 0,
    },
});

const isKycActive = computed(() => props.profile?.kyc_status === 'APPROVED');
</script>

<template>
    <Head :title="t('art_head_title', { business: profile.business_name })" />

    <div class="min-h-screen bg-[#04080C] text-slate-100 pb-20">
        <!-- Top Nav -->
        <header class="border-b border-white/[0.08] bg-[#070D12]/80 backdrop-blur-xl px-4 sm:px-6 lg:px-8 py-4">
            <div class="max-w-7xl mx-auto flex items-center justify-between">
                <Link :href="route('home')">
                    <ApplicationLogo size="sm" />
                </Link>

                <div class="flex items-center gap-4">
                    <Link 
                        :href="route('artisan.show', profile.slug)" 
                        class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold bg-white/[0.05] hover:bg-white/[0.1] text-white border border-white/10 transition-colors"
                    >
                        <Eye class="w-3.5 h-3.5" />
                        <span>{{ t('art_preview_storefront') }}</span>
                    </Link>

                    <Link 
                        :href="route('logout')" 
                        method="post" 
                        as="button" 
                        class="p-2 text-slate-400 hover:text-white transition-colors"
                        :title="t('art_sign_out')"
                    >
                        <LogOut class="w-4 h-4" />
                    </Link>
                </div>
            </div>
        </header>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-8">
            <!-- KYC Status Alert Banner -->
            <div 
                v-if="profile.kyc_status === 'PENDING'" 
                class="p-5 rounded-3xl bg-amber-500/15 border border-amber-500/30 text-amber-200 mb-8 flex items-start gap-4 shadow-xl shadow-amber-500/5"
            >
                <div class="p-2 rounded-xl bg-amber-500/20 text-amber-400 flex-shrink-0">
                    <Clock class="w-5 h-5" />
                </div>
                <div>
                    <h3 class="font-bold text-sm text-white">{{ t('art_kyc_pending_title') }}</h3>
                    <p class="text-xs text-amber-200/80 mt-1 leading-relaxed">
                        {{ t('art_kyc_pending_desc') }}
                    </p>
                </div>
            </div>

            <div 
                v-else-if="profile.kyc_status === 'APPROVED' && profile.is_active === false" 
                class="p-5 rounded-3xl bg-rose-500/15 border border-rose-500/30 text-rose-200 mb-8 flex items-start gap-4 shadow-xl shadow-rose-500/5"
            >
                <div class="p-2 rounded-xl bg-rose-500/20 text-rose-400 flex-shrink-0">
                    <AlertTriangle class="w-5 h-5" />
                </div>
                <div>
                    <h3 class="font-bold text-sm text-white">{{ t('art_dir_hidden_title') }}</h3>
                    <p class="text-xs text-rose-200/80 mt-1 leading-relaxed">
                        {{ t('art_dir_hidden_desc') }}
                    </p>
                </div>
            </div>

            <div 
                v-else-if="profile.kyc_status === 'APPROVED'" 
                class="p-5 rounded-3xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-200 mb-8 flex items-start gap-4 shadow-xl shadow-emerald-500/5"
            >
                <div class="p-2 rounded-xl bg-emerald-500/20 text-emerald-400 flex-shrink-0">
                    <ShieldCheck class="w-5 h-5" />
                </div>
                <div>
                    <h3 class="font-bold text-sm text-white">{{ t('art_kyc_approved_title') }}</h3>
                    <p class="text-xs text-emerald-200/80 mt-1 leading-relaxed">
                        {{ t('art_kyc_approved_desc') }}
                    </p>
                </div>
            </div>

            <!-- Welcome Header -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-8">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-white font-display">
                        {{ profile.business_name }}
                    </h1>
                    <p class="text-xs text-slate-400 mt-0.5">
                        {{ t('art_operating_in', { city: profile.city, country: profile.country }) }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <Link
                        :href="route('subscription.show')"
                        :class="[
                            'px-3 py-1 rounded-full text-xs font-bold border transition-colors',
                            subscription?.is_pro
                                ? 'bg-brand-orange-500/20 border-brand-orange-500/40 text-brand-orange-300 hover:bg-brand-orange-500/30'
                                : subscription
                                    ? 'bg-brand-teal-500/20 border-brand-teal-500/40 text-brand-teal-300 hover:bg-brand-teal-500/30'
                                    : 'bg-white/[0.05] border-white/15 text-slate-300 hover:text-white'
                        ]"
                    >
                        {{ t('art_plan_badge', { plan: subscription ? (subscription.is_pro ? t('art_plan_pro') : t('art_plan_standard')) : t('art_plan_choose') }) }}
                    </Link>
                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-white/[0.05] border border-white/10 text-slate-300">
                        {{ t('art_rate_badge', { rate: profile.hourly_rate }) }}
                    </span>
                    <span 
                        :class="[
                            'px-3 py-1 rounded-full text-xs font-bold border',
                            profile.kyc_status === 'APPROVED' 
                                ? 'bg-emerald-500/15 border-emerald-500/30 text-emerald-400' 
                                : 'bg-amber-500/15 border-amber-500/30 text-amber-400'
                        ]"
                    >
                        {{ t('art_kyc_badge', { status: kycStatusLabel(profile.kyc_status) }) }}
                    </span>
                </div>
            </div>

            <!-- KPI Cards Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-10">
                <!-- KPI 1: Available Balance -->
                <component
                    :is="isKycActive ? Link : 'div'"
                    :href="isKycActive ? route('artisan.earnings') : undefined"
                    :class="[
                        'p-6 rounded-3xl glass-panel border border-white/10 transition-all block',
                        isKycActive ? 'hover:border-emerald-500/40 cursor-pointer' : 'opacity-60 cursor-not-allowed select-none'
                    ]"
                >
                    <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider block mb-1">{{ t('art_kpi_available_label') }}</span>
                    <div class="text-3xl font-extrabold text-white font-display">
                        €{{ availableBalance }}.00
                    </div>
                    <span class="text-[11px] text-emerald-400 mt-2 block font-medium">{{ t('art_kpi_stripe_ready') }}</span>
                </component>

                <!-- KPI 2: Protected Pending Payouts -->
                <component
                    :is="isKycActive ? Link : 'div'"
                    :href="isKycActive ? route('artisan.orders') : undefined"
                    :class="[
                        'p-6 rounded-3xl glass-panel border border-white/10 transition-all block',
                        isKycActive ? 'hover:border-brand-orange-500/40 cursor-pointer' : 'opacity-60 cursor-not-allowed select-none'
                    ]"
                >
                    <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider block mb-1">{{ t('art_kpi_held_label') }}</span>
                    <div class="text-3xl font-extrabold text-brand-orange-400 font-display">
                        €{{ escrowPendingAmount }}.00
                    </div>
                    <span class="text-[11px] text-slate-400 mt-2 block">{{ t('art_kpi_held_sub') }}</span>
                </component>

                <!-- KPI 3: Booking Requests -->
                <component
                    :is="isKycActive ? Link : 'div'"
                    :href="isKycActive ? route('artisan.orders') : undefined"
                    :class="[
                        'p-6 rounded-3xl glass-panel border border-white/10 transition-all block',
                        isKycActive ? 'hover:border-brand-teal-500/40 cursor-pointer' : 'opacity-60 cursor-not-allowed select-none'
                    ]"
                >
                    <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider block mb-1">{{ t('art_kpi_pending_orders_label') }}</span>
                    <div class="text-3xl font-extrabold text-brand-cyan font-display">
                        {{ pendingBookingsCount }}
                    </div>
                    <span class="text-[11px] text-slate-400 mt-2 block">{{ t('art_kpi_pending_orders_sub') }}</span>
                </component>

                <!-- KPI 4: Quality Score -->
                <div class="p-6 rounded-3xl glass-panel border border-white/10">
                    <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider block mb-1">{{ t('art_kpi_rating_label') }}</span>
                    <div class="text-3xl font-extrabold text-amber-300 font-display flex items-center gap-1.5">
                        <Star class="w-6 h-6 fill-current text-amber-400" />
                        <span>{{ profile.average_rating || '5.00' }}</span>
                    </div>
                    <span class="text-[11px] text-slate-400 mt-2 block">{{ t('art_kpi_verified_reviews', { count: profile.total_reviews }) }}</span>
                </div>
            </div>

            <!-- Action Modules Grid -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Action 1: Manage Services -->
                <component
                    :is="isKycActive ? Link : 'div'"
                    :href="isKycActive ? route('artisan.services') : undefined"
                    :class="[
                        'p-8 rounded-3xl glass-panel border border-white/10 flex flex-col justify-between transition-all',
                        isKycActive ? 'group hover:border-brand-teal-500/40 cursor-pointer' : 'opacity-60 cursor-not-allowed select-none'
                    ]"
                >
                    <div>
                        <div class="w-12 h-12 rounded-2xl bg-brand-teal-600/20 text-brand-cyan flex items-center justify-center mb-4">
                            <Briefcase class="w-6 h-6" />
                        </div>
                        <h3 class="text-lg font-bold text-white mb-1">{{ t('art_mod_services_title') }}</h3>
                        <p class="text-xs text-slate-300 leading-relaxed">
                            {{ t('art_mod_services_desc') }}
                        </p>
                    </div>
                    <div
                        class="mt-6 pt-4 border-t border-white/[0.08] flex items-center justify-between text-xs font-bold"
                        :class="isKycActive ? 'text-brand-teal-300 group-hover:text-white transition-colors' : 'text-slate-400'"
                    >
                        <span>{{ isKycActive ? t('art_mod_services_cta') : t('art_kyc_locked') }}</span>
                        <ArrowRight v-if="isKycActive" class="w-4 h-4 transform group-hover:translate-x-1 transition-transform" />
                        <Lock v-else class="w-4 h-4 text-amber-400" />
                    </div>
                </component>

                <!-- Action 2: Availability Calendar -->
                <component
                    :is="isKycActive ? Link : 'div'"
                    :href="isKycActive ? route('artisan.schedule') : undefined"
                    :class="[
                        'p-8 rounded-3xl glass-panel border border-white/10 flex flex-col justify-between transition-all',
                        isKycActive ? 'group hover:border-brand-orange-500/40 cursor-pointer' : 'opacity-60 cursor-not-allowed select-none'
                    ]"
                >
                    <div>
                        <div class="w-12 h-12 rounded-2xl bg-brand-orange-500/20 text-brand-orange-400 flex items-center justify-center mb-4">
                            <Calendar class="w-6 h-6" />
                        </div>
                        <h3 class="text-lg font-bold text-white mb-1">{{ t('art_mod_schedule_title') }}</h3>
                        <p class="text-xs text-slate-300 leading-relaxed">
                            {{ t('art_mod_schedule_desc') }}
                        </p>
                    </div>
                    <div
                        class="mt-6 pt-4 border-t border-white/[0.08] flex items-center justify-between text-xs font-bold"
                        :class="isKycActive ? 'text-brand-orange-400 group-hover:text-white transition-colors' : 'text-slate-400'"
                    >
                        <span>{{ isKycActive ? t('art_mod_schedule_cta') : t('art_kyc_locked') }}</span>
                        <ArrowRight v-if="isKycActive" class="w-4 h-4 transform group-hover:translate-x-1 transition-transform" />
                        <Lock v-else class="w-4 h-4 text-amber-400" />
                    </div>
                </component>

                <!-- Action 3: Stripe Connect Payouts -->
                <component
                    :is="isKycActive ? Link : 'div'"
                    :href="isKycActive ? route('artisan.earnings') : undefined"
                    :class="[
                        'p-8 rounded-3xl glass-panel border border-white/10 flex flex-col justify-between transition-all',
                        isKycActive ? 'group hover:border-emerald-500/40 cursor-pointer' : 'opacity-60 cursor-not-allowed select-none'
                    ]"
                >
                    <div>
                        <div class="w-12 h-12 rounded-2xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center mb-4">
                            <CreditCard class="w-6 h-6" />
                        </div>
                        <h3 class="text-lg font-bold text-white mb-1">{{ t('art_mod_payouts_title') }}</h3>
                        <p class="text-xs text-slate-300 leading-relaxed">
                            {{ t('art_mod_payouts_desc') }}
                        </p>
                    </div>
                    <div
                        class="mt-6 pt-4 border-t border-white/[0.08] flex items-center justify-between text-xs font-bold"
                        :class="isKycActive ? 'text-emerald-400 group-hover:text-white transition-colors' : 'text-slate-400'"
                    >
                        <span>{{ isKycActive ? t('art_mod_payouts_cta') : t('art_kyc_locked') }}</span>
                        <ArrowRight v-if="isKycActive" class="w-4 h-4 transform group-hover:translate-x-1 transition-transform" />
                        <Lock v-else class="w-4 h-4 text-amber-400" />
                    </div>
                </component>
            </div>
        </div>
    </div>
</template>
