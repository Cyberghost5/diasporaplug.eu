<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AddSecondProfileModal from '@/Components/AddSecondProfileModal.vue';
import { useLocale } from '@/composables/useLocale';
import { useCurrency } from '@/composables/useCurrency';
import { 
    ShieldCheck, 
    Clock, 
    Lock,
    AlertTriangle, 
    CheckCircle2, 
    Calendar, 
    CreditCard, 
    Briefcase, 
    Building2,
    Star, 
    ArrowRight,
    Eye,
    Plus,
    Crown,
    ArrowLeftRight
} from 'lucide-vue-next';

const { t, tStatus } = useLocale();
const { currentCurrency, formatFromEur } = useCurrency();

const formatMoney = (val) => {
    const num = Number(val || 0);
    return Number.isInteger(num) ? `${num}.00` : num.toFixed(2);
};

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
    servicesCount: {
        type: Number,
        default: 0,
    },
    scheduleCount: {
        type: Number,
        default: 0,
    },
    categories: {
        type: Array,
        default: () => [],
    },
});

const page = usePage();
const showAddProfileModal = ref(false);
const artisanProfiles = computed(() => page.props.auth?.artisan_profiles || []);
const activeProfileId = computed(() => page.props.auth?.active_artisan_profile_id || props.profile?.id);
const canCreateSecondProfile = computed(() => Boolean(page.props.auth?.can_create_second_profile));

const switchBusinessProfile = (profileId) => {
    if (Number(profileId) === Number(activeProfileId.value)) return;
    router.post(route('artisan.profiles.switch'), { profile_id: profileId }, { preserveScroll: true });
};

const isKycActive = computed(() => props.profile?.kyc_status === 'APPROVED');
const isIdSubmitted = computed(() => ['PENDING', 'PENDING_REVIEW', 'APPROVED'].includes(props.profile?.kyc_status));
</script>

<template>
    <Head :title="t('art_head_title', { business: profile.business_name })" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-extrabold text-white font-display">
                        {{ profile.business_name }}
                    </h1>
                    <p class="text-xs text-slate-400 mt-0.5">
                        {{ t('art_operating_in', { city: profile.city, country: profile.country }) }}
                    </p>
                    <div v-if="artisanProfiles.length > 1" class="flex flex-wrap items-center gap-1.5 mt-2.5">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 inline-flex items-center gap-1 mr-1">
                            <ArrowLeftRight class="w-3 h-3 text-brand-orange-400" />
                            <span>{{ t('mp_switch_label') }}</span>
                        </span>
                        <button
                            v-for="bp in artisanProfiles"
                            :key="bp.id"
                            type="button"
                            @click="switchBusinessProfile(bp.id)"
                            :class="[
                                'px-2.5 py-1 rounded-full text-[11px] font-bold border transition-all',
                                Number(bp.id) === Number(activeProfileId)
                                    ? 'bg-brand-orange-500 border-brand-orange-400 text-white shadow-sm'
                                    : 'bg-white/[0.04] border-white/10 text-slate-300 hover:bg-white/[0.09] hover:text-white'
                            ]"
                        >
                            {{ bp.business_name }}
                        </button>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button
                        v-if="canCreateSecondProfile"
                        type="button"
                        @click="showAddProfileModal = true"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-extrabold bg-gradient-to-r from-amber-500 to-brand-orange-500 hover:from-amber-600 text-white shadow-md shadow-amber-500/20 transition-all"
                    >
                        <Plus class="w-3.5 h-3.5" />
                        <span>{{ t('mp_add_second_btn') }}</span>
                    </button>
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
                    <span v-if="profile.is_physical_store" class="px-3 py-1 rounded-full text-xs font-bold bg-white/[0.05] border border-white/10 text-brand-teal-300">
                        {{ t('prep_time_mins', { mins: profile.prep_time_minutes || 30 }) }}
                    </span>
                    <span v-else class="px-3 py-1 rounded-full text-xs font-bold bg-white/[0.05] border border-white/10 text-slate-300">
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
                    <Link 
                        :href="route('artisan.business.edit')" 
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold bg-brand-teal-600/20 hover:bg-brand-teal-600/30 text-brand-teal-300 border border-brand-teal-500/30 transition-colors"
                    >
                        <Building2 class="w-3.5 h-3.5" />
                        <span>{{ t('art_mod_business_title') }}</span>
                    </Link>
                    <Link 
                        :href="route('artisan.show', profile.slug)" 
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold bg-white/[0.05] hover:bg-white/[0.1] text-white border border-white/10 transition-colors"
                    >
                        <Eye class="w-3.5 h-3.5" />
                        <span>{{ t('art_preview_storefront') }}</span>
                    </Link>
                </div>
            </div>
        </template>

        <div class="py-8 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-20">
            <!-- Friendly Setup Checklist (until ID verified & storefront live) -->
            <div
                v-if="!isKycActive"
                class="p-6 rounded-3xl glass-panel border border-brand-teal-500/30 bg-brand-teal-900/10 mb-8"
            >
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
                    <div>
                        <h3 class="font-bold text-base text-white font-display">{{ t('art_checklist_title') }}</h3>
                        <p class="text-xs text-slate-300 mt-0.5">{{ t('art_checklist_subtitle') }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <!-- Step 1: ID Check -->
                    <Link
                        :href="isIdSubmitted ? route('artisan.onboarding') : route('artisan.onboarding', { step: 'verify' })"
                        class="p-4 rounded-2xl bg-white/[0.04] hover:bg-white/[0.08] border border-white/10 transition-colors flex items-center justify-between gap-3"
                    >
                        <div class="min-w-0">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-brand-teal-300 block">{{ t('onb_step_1') }}</span>
                            <span class="text-xs font-bold text-white block truncate">{{ t('art_step1_title') }}</span>
                        </div>
                        <span
                            v-if="isIdSubmitted"
                            class="shrink-0 inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-emerald-500/20 text-emerald-300 text-[11px] font-bold"
                        >
                            <CheckCircle2 class="w-3.5 h-3.5" />
                            <span>{{ isKycActive ? t('art_step_done') : t('art_kyc_status_pending') }}</span>
                        </span>
                        <span
                            v-else
                            class="shrink-0 px-2.5 py-1 rounded-full bg-brand-teal-500 text-white text-[11px] font-bold"
                        >
                            {{ t('art_step1_cta') }}
                        </span>
                    </Link>

                    <!-- Step 2: Services -->
                    <Link
                        :href="route('artisan.services')"
                        class="p-4 rounded-2xl bg-white/[0.04] hover:bg-white/[0.08] border border-white/10 transition-colors flex items-center justify-between gap-3"
                    >
                        <div class="min-w-0">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-brand-teal-300 block">{{ t('onb_step_2') }}</span>
                            <span class="text-xs font-bold text-white block truncate">{{ t('art_step2_title') }}</span>
                        </div>
                        <span
                            v-if="servicesCount > 0"
                            class="shrink-0 inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-emerald-500/20 text-emerald-300 text-[11px] font-bold"
                        >
                            <CheckCircle2 class="w-3.5 h-3.5" />
                            <span>{{ t('art_step_done') }} ({{ servicesCount }})</span>
                        </span>
                        <span
                            v-else
                            class="shrink-0 px-2.5 py-1 rounded-full bg-white/10 text-white text-[11px] font-bold"
                        >
                            {{ t('art_step2_cta') }}
                        </span>
                    </Link>

                    <!-- Step 3: Schedule -->
                    <Link
                        :href="route('artisan.schedule')"
                        class="p-4 rounded-2xl bg-white/[0.04] hover:bg-white/[0.08] border border-white/10 transition-colors flex items-center justify-between gap-3"
                    >
                        <div class="min-w-0">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-brand-teal-300 block">{{ t('onb_step_3') }}</span>
                            <span class="text-xs font-bold text-white block truncate">{{ t('art_step3_title') }}</span>
                        </div>
                        <span
                            v-if="scheduleCount > 0"
                            class="shrink-0 inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-emerald-500/20 text-emerald-300 text-[11px] font-bold"
                        >
                            <CheckCircle2 class="w-3.5 h-3.5" />
                            <span>{{ t('art_step_done') }}</span>
                        </span>
                        <span
                            v-else
                            class="shrink-0 px-2.5 py-1 rounded-full bg-white/10 text-white text-[11px] font-bold"
                        >
                            {{ t('art_step3_cta') }}
                        </span>
                    </Link>
                </div>
            </div>

            <!-- ID Verification / Visibility Status Alert Banners -->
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
                v-else-if="isKycActive && !profile.is_active && !profile.is_primary"
                class="p-5 rounded-3xl bg-amber-500/15 border border-amber-500/35 text-amber-100 mb-8 flex flex-col sm:flex-row sm:items-center justify-between gap-4"
            >
                <div class="flex items-start gap-3">
                    <div class="p-2 rounded-xl bg-amber-500/20 text-amber-300 flex-shrink-0">
                        <Crown class="w-5 h-5" />
                    </div>
                    <div>
                        <h3 class="font-bold text-sm text-white">{{ t('mp_paused_title') }}</h3>
                        <p class="text-xs text-amber-100/80 mt-1 leading-relaxed">
                            {{ t('mp_paused_desc') }}
                        </p>
                    </div>
                </div>
                <Link
                    :href="route('subscription.show', { tier: 'PRO_BUSINESS' })"
                    class="px-4 py-2 rounded-xl text-xs font-extrabold bg-amber-500 hover:bg-amber-400 text-slate-950 transition-colors shrink-0 w-max"
                >
                    {{ t('mp_paused_cta') }}
                </Link>
            </div>
            <div
                v-else-if="isKycActive && !profile.is_active"
                class="p-5 rounded-3xl bg-brand-teal-900/20 border border-brand-teal-500/30 text-slate-200 mb-8 flex items-start gap-4"
            >
                <div class="p-2 rounded-xl bg-brand-teal-500/20 text-brand-teal-300 flex-shrink-0">
                    <ShieldCheck class="w-5 h-5" />
                </div>
                <div>
                    <h3 class="font-bold text-sm text-white">{{ t('art_dir_hidden_title') }}</h3>
                    <p class="text-xs text-slate-300 mt-1 leading-relaxed">
                        {{ t('art_dir_hidden_desc') }}
                    </p>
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
                        €{{ formatMoney(availableBalance) }}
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
                        €{{ formatMoney(escrowPendingAmount) }}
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
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <!-- Action 0: Edit Business Page -->
                <Link
                    :href="route('artisan.business.edit')"
                    class="p-8 rounded-3xl glass-panel border border-white/10 flex flex-col justify-between transition-all group hover:border-brand-teal-500/40 cursor-pointer"
                >
                    <div>
                        <div class="w-12 h-12 rounded-2xl bg-indigo-500/20 text-indigo-300 flex items-center justify-center mb-4">
                            <Building2 class="w-6 h-6" />
                        </div>
                        <h3 class="text-lg font-bold text-white mb-1">{{ t('art_mod_business_title') }}</h3>
                        <p class="text-xs text-slate-300 leading-relaxed">
                            {{ t('art_mod_business_desc') }}
                        </p>
                    </div>
                    <div class="mt-6 pt-4 border-t border-white/[0.08] flex items-center justify-between text-xs font-bold text-indigo-300 group-hover:text-white transition-colors">
                        <span>{{ t('art_mod_business_cta') }}</span>
                        <ArrowRight class="w-4 h-4 transform group-hover:translate-x-1 transition-transform" />
                    </div>
                </Link>
                <!-- Action 1: Manage Services (Always Unlocked for Setup) -->
                <Link
                    :href="route('artisan.services')"
                    class="p-8 rounded-3xl glass-panel border border-white/10 flex flex-col justify-between transition-all group hover:border-brand-teal-500/40 cursor-pointer"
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
                    <div class="mt-6 pt-4 border-t border-white/[0.08] flex items-center justify-between text-xs font-bold text-brand-teal-300 group-hover:text-white transition-colors">
                        <span>{{ t('art_mod_services_cta') }}</span>
                        <ArrowRight class="w-4 h-4 transform group-hover:translate-x-1 transition-transform" />
                    </div>
                </Link>

                <!-- Action 2: Availability Calendar (Always Unlocked for Setup) -->
                <Link
                    :href="route('artisan.schedule')"
                    class="p-8 rounded-3xl glass-panel border border-white/10 flex flex-col justify-between transition-all group hover:border-brand-orange-500/40 cursor-pointer"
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
                    <div class="mt-6 pt-4 border-t border-white/[0.08] flex items-center justify-between text-xs font-bold text-brand-orange-400 group-hover:text-white transition-colors">
                        <span>{{ t('art_mod_schedule_cta') }}</span>
                        <ArrowRight class="w-4 h-4 transform group-hover:translate-x-1 transition-transform" />
                    </div>
                </Link>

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

        <AddSecondProfileModal
            :open="showAddProfileModal"
            :categories="categories"
            :default-city="profile.city"
            @close="showAddProfileModal = false"
        />
    </AuthenticatedLayout>
</template>
