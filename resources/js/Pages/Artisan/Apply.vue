<script setup>
import { ref, computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import ConfirmBecomeArtisanModal from '@/Components/ConfirmBecomeArtisanModal.vue';
import { useLocale } from '@/composables/useLocale';
import {
    ShieldCheck,
    FileCheck,
    UserPlus,
    Briefcase,
    Upload,
    CheckCircle2,
    AlertCircle,
    Clock,
    Lock,
    ArrowRight,
    BadgeCheck,
    Sparkles,
} from 'lucide-vue-next';

const props = defineProps({
    artisanSummary: {
        type: Object,
        default: null,
    },
    categories: {
        type: Array,
        default: () => [],
    },
});

const { t, tStatus } = useLocale();

const confirmSwitchOpen = ref(false);
const becomeVendorForm = useForm({
    confirm_permanent_switch: true,
});

const confirmUpgradeToArtisan = () => {
    becomeVendorForm.post(route('artisan.become'), {
        onSuccess: () => {
            confirmSwitchOpen.value = false;
        },
    });
};

const steps = computed(() => [
    {
        step: '01',
        title: t('apply_step1_title'),
        description: t('apply_step1_desc'),
        icon: UserPlus,
        accent: 'text-brand-orange-400 bg-brand-orange-500/15 border-brand-orange-500/30',
    },
    {
        step: '02',
        title: t('apply_step2_title'),
        description: t('apply_step2_desc'),
        icon: Briefcase,
        accent: 'text-brand-teal-300 bg-brand-teal-500/15 border-brand-teal-500/30',
    },
    {
        step: '03',
        title: t('apply_step3_title'),
        description: t('apply_step3_desc'),
        icon: Upload,
        accent: 'text-brand-cyan bg-cyan-500/15 border-cyan-500/30',
    },
    {
        step: '04',
        title: t('apply_step4_title'),
        description: t('apply_step4_desc'),
        icon: BadgeCheck,
        accent: 'text-emerald-400 bg-emerald-500/15 border-emerald-500/30',
    },
]);
</script>

<template>
    <Head :title="t('apply_head_title')" />

    <PublicLayout>
        <div class="min-h-screen py-14 sm:py-20">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-14">
                <!-- Hero -->
                <div class="text-center max-w-3xl mx-auto space-y-4">
                    <div class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-brand-teal-900/40 border border-brand-teal-700/40 text-xs font-bold text-brand-teal-300">
                        <ShieldCheck class="w-4 h-4 text-emerald-400" />
                        <span>{{ t('apply_badge') }}</span>
                    </div>

                    <h1 class="text-4xl sm:text-5xl font-extrabold text-white font-display tracking-tight leading-tight">
                        {{ t('apply_title_prefix') }}
                        <span class="gradient-text-teal">{{ t('apply_title_highlight') }}</span>
                    </h1>

                    <p class="text-sm sm:text-base text-slate-300 leading-relaxed">
                        {{ t('apply_subtitle') }}
                    </p>

                    <!-- Dynamic CTA based on auth/role/KYC state -->
                    <div class="pt-4 flex flex-wrap items-center justify-center gap-3">
                        <template v-if="!$page.props.auth?.user">
                            <Link
                                :href="route('register', { role: 'ARTISAN' })"
                                class="px-7 py-3.5 rounded-2xl text-sm font-black text-white bg-gradient-to-r from-brand-orange-500 via-orange-500 to-amber-500 hover:from-brand-orange-600 shadow-xl shadow-brand-orange-500/25 inline-flex items-center gap-2 transition-all"
                            >
                                <Sparkles class="w-4 h-4" />
                                <span>{{ t('apply_cta_start') }}</span>
                                <ArrowRight class="w-4 h-4" />
                            </Link>
                            <Link
                                :href="route('login')"
                                class="px-6 py-3.5 rounded-2xl text-sm font-bold text-slate-200 hover:text-white bg-white/[0.06] hover:bg-white/[0.1] border border-white/10 transition-colors"
                            >
                                {{ t('apply_cta_sign_in') }}
                            </Link>
                        </template>

                        <template v-else-if="$page.props.auth.user.role === 'CLIENT'">
                            <button
                                type="button"
                                @click="confirmSwitchOpen = true"
                                :disabled="becomeVendorForm.processing"
                                class="px-7 py-3.5 rounded-2xl text-sm font-black text-white bg-gradient-to-r from-brand-teal-600 to-cyan-600 hover:from-brand-teal-700 shadow-xl shadow-brand-teal-500/25 inline-flex items-center gap-2 transition-all disabled:opacity-50"
                            >
                                <ShieldCheck class="w-4 h-4" />
                                <span>{{ becomeVendorForm.processing ? t('apply_cta_initializing') : t('apply_cta_upgrade') }}</span>
                                <ArrowRight class="w-4 h-4" />
                            </button>
                        </template>

                        <template v-else-if="$page.props.auth.user.role === 'ARTISAN'">
                            <Link
                                v-if="artisanSummary?.kyc_status === 'APPROVED'"
                                :href="route('artisan.dashboard')"
                                class="px-7 py-3.5 rounded-2xl text-sm font-black text-white bg-emerald-600 hover:bg-emerald-700 shadow-xl inline-flex items-center gap-2 transition-all"
                            >
                                <CheckCircle2 class="w-4 h-4" />
                                <span>{{ t('apply_cta_approved') }}</span>
                                <ArrowRight class="w-4 h-4" />
                            </Link>
                            <Link
                                v-else
                                :href="route('artisan.onboarding')"
                                class="px-7 py-3.5 rounded-2xl text-sm font-black text-white bg-gradient-to-r from-brand-orange-500 to-amber-500 hover:from-brand-orange-600 shadow-xl inline-flex items-center gap-2 transition-all"
                            >
                                <FileCheck class="w-4 h-4" />
                                <span>{{ ['PENDING', 'PENDING_REVIEW'].includes(artisanSummary?.kyc_status) ? t('apply_cta_view_kyc') : t('apply_cta_continue_kyc') }}</span>
                                <ArrowRight class="w-4 h-4" />
                            </Link>
                        </template>
                    </div>
                </div>

                <!-- Live Status Banner if Logged-In Artisan -->
                <div
                    v-if="artisanSummary"
                    class="p-6 rounded-3xl glass-panel border flex flex-col sm:flex-row sm:items-center justify-between gap-4"
                    :class="
                        artisanSummary.kyc_status === 'APPROVED'
                            ? 'border-emerald-500/40 bg-emerald-500/5'
                            : artisanSummary.kyc_status === 'REJECTED'
                                ? 'border-rose-500/40 bg-rose-500/5'
                                : ['PENDING', 'PENDING_REVIEW'].includes(artisanSummary.kyc_status)
                                    ? 'border-amber-500/40 bg-amber-500/5'
                                    : 'border-white/10'
                    "
                >
                    <div class="flex items-start gap-3">
                        <CheckCircle2 v-if="artisanSummary.kyc_status === 'APPROVED'" class="w-6 h-6 text-emerald-400 flex-shrink-0 mt-0.5" />
                        <Clock v-else-if="['PENDING', 'PENDING_REVIEW'].includes(artisanSummary.kyc_status)" class="w-6 h-6 text-amber-400 flex-shrink-0 mt-0.5" />
                        <AlertCircle v-else class="w-6 h-6 text-rose-400 flex-shrink-0 mt-0.5" />

                        <div>
                            <div class="text-xs font-bold uppercase tracking-wider text-slate-400">
                                {{ t('apply_current_app', { name: artisanSummary.business_name }) }}
                            </div>
                            <div class="text-base font-extrabold text-white mt-0.5">
                                {{ t('apply_kyc_status_label', { status: tStatus(artisanSummary.kyc_status) }) }}
                            </div>
                            <p v-if="artisanSummary.kyc_status === 'REJECTED' && artisanSummary.kyc_rejection_reason" class="text-xs text-rose-300 mt-1">
                                {{ t('apply_reviewer_note', { note: artisanSummary.kyc_rejection_reason }) }}
                            </p>
                            <p v-else-if="['PENDING', 'PENDING_REVIEW'].includes(artisanSummary.kyc_status)" class="text-xs text-slate-300 mt-1">
                                {{ t('apply_status_pending_desc') }}
                            </p>
                            <p v-else-if="artisanSummary.kyc_status === 'NOT_SUBMITTED'" class="text-xs text-slate-300 mt-1">
                                {{ t('apply_status_not_submitted_desc') }}
                            </p>
                        </div>
                    </div>

                    <Link
                        :href="route('artisan.onboarding')"
                        class="px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-white/10 hover:bg-white/20 border border-white/10 transition-colors whitespace-nowrap self-start sm:self-auto"
                    >
                        {{ t('apply_open_portal') }}
                    </Link>
                </div>

                <!-- 4-Step Application & Vetting Process -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div
                        v-for="item in steps"
                        :key="item.step"
                        class="p-7 rounded-3xl glass-panel border border-white/10 hover:border-white/20 transition-all space-y-4"
                    >
                        <div class="flex items-center justify-between">
                            <div :class="['w-11 h-11 rounded-2xl border flex items-center justify-center', item.accent]">
                                <component :is="item.icon" class="w-5 h-5" />
                            </div>
                            <span class="text-xs font-black tracking-widest text-slate-500">{{ t('apply_step_label', { step: item.step }) }}</span>
                        </div>
                        <h2 class="text-lg font-bold text-white font-display">{{ item.title }}</h2>
                        <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">{{ item.description }}</p>
                    </div>
                </div>

                <!-- Document Checklist & Privacy Assurance -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                    <div class="lg:col-span-7 p-7 sm:p-8 rounded-3xl glass-panel border border-white/10 space-y-5">
                        <div class="flex items-center gap-2 text-brand-teal-300 text-xs font-bold uppercase tracking-wider">
                            <FileCheck class="w-4 h-4" />
                            <span>{{ t('apply_checklist_eyebrow') }}</span>
                        </div>
                        <h3 class="text-xl font-extrabold text-white font-display">{{ t('apply_checklist_title') }}</h3>

                        <ul class="space-y-3 text-xs sm:text-sm text-slate-300">
                            <li class="flex items-start gap-2.5">
                                <CheckCircle2 class="w-4 h-4 text-emerald-400 flex-shrink-0 mt-0.5" />
                                <span><strong class="text-white">{{ t('apply_check1_title') }}</strong> {{ t('apply_check1_desc') }}</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <CheckCircle2 class="w-4 h-4 text-emerald-400 flex-shrink-0 mt-0.5" />
                                <span><strong class="text-white">{{ t('apply_check2_title') }}</strong> {{ t('apply_check2_desc') }}</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <CheckCircle2 class="w-4 h-4 text-emerald-400 flex-shrink-0 mt-0.5" />
                                <span><strong class="text-white">{{ t('apply_check3_title') }}</strong> {{ t('apply_check3_desc') }}</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <CheckCircle2 class="w-4 h-4 text-emerald-400 flex-shrink-0 mt-0.5" />
                                <span><strong class="text-white">{{ t('apply_check4_title') }}</strong> {{ t('apply_check4_desc') }}</span>
                            </li>
                        </ul>
                    </div>

                    <div class="lg:col-span-5 p-7 sm:p-8 rounded-3xl glass-panel border border-emerald-500/25 bg-emerald-500/[0.03] space-y-5 flex flex-col justify-between">
                        <div class="space-y-4">
                            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-500/15 border border-emerald-500/30 text-xs font-bold text-emerald-300">
                                <Lock class="w-3.5 h-3.5" />
                                <span>{{ t('apply_privacy_badge') }}</span>
                            </div>
                            <h3 class="text-xl font-extrabold text-white font-display">{{ t('apply_privacy_title') }}</h3>
                            <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
                                {{ t('apply_privacy_desc') }}
                            </p>
                        </div>

                        <div class="pt-4 border-t border-white/[0.08] space-y-2 text-xs text-slate-400">
                            <div>{{ t('apply_privacy_help') }}</div>
                            <a href="mailto:support@diasporaplug.eu" class="text-brand-teal-300 hover:text-white font-bold underline">
                                support@diasporaplug.eu
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <ConfirmBecomeArtisanModal
            :show="confirmSwitchOpen"
            :processing="becomeVendorForm.processing"
            :error="becomeVendorForm.errors.confirm_permanent_switch || ''"
            @close="confirmSwitchOpen = false"
            @confirm="confirmUpgradeToArtisan"
        />
    </PublicLayout>
</template>
