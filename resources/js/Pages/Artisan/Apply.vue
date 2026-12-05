<script setup>
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import ConfirmBecomeArtisanModal from '@/Components/ConfirmBecomeArtisanModal.vue';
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

const steps = [
    {
        step: '01',
        title: 'Create or Upgrade Your Vendor Account',
        description:
            'Register as a Service Artisan on DiasporaPlug EU, or upgrade your existing Free Access Client account in one click with your email verified.',
        icon: UserPlus,
        accent: 'text-brand-orange-400 bg-brand-orange-500/15 border-brand-orange-500/30',
    },
    {
        step: '02',
        title: 'Complete Storefront & Trade Profile',
        description:
            'Inside the Onboarding Portal, enter your business name, primary trade category, European city, hourly rate in EUR (€), and service bio.',
        icon: Briefcase,
        accent: 'text-brand-teal-300 bg-brand-teal-500/15 border-brand-teal-500/30',
    },
    {
        step: '03',
        title: 'Submit Encrypted KYC Documents',
        description:
            'Upload a valid Government-Issued Photo ID and a recent Proof of European Residential Address (utility bill, bank statement, or tenancy agreement under 3 months old).',
        icon: Upload,
        accent: 'text-brand-cyan bg-cyan-500/15 border-cyan-500/30',
    },
    {
        step: '04',
        title: 'Compliance Vetting & Go Live',
        description:
            'Our Admin Compliance team reviews your documents within 24–48 hours. Once approved, you receive the KYC Verified badge, unlock bookings, and receive Stripe Connect payouts.',
        icon: BadgeCheck,
        accent: 'text-emerald-400 bg-emerald-500/15 border-emerald-500/30',
    },
];
</script>

<template>
    <Head title="Become a KYC-Vetted Artisan | How to Apply | DiasporaPlug EU" />

    <PublicLayout>
        <div class="min-h-screen py-14 sm:py-20">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-14">
                <!-- Hero -->
                <div class="text-center max-w-3xl mx-auto space-y-4">
                    <div class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-brand-teal-900/40 border border-brand-teal-700/40 text-xs font-bold text-brand-teal-300">
                        <ShieldCheck class="w-4 h-4 text-emerald-400" />
                        <span>Vendor Onboarding & KYC Verification Flow</span>
                    </div>

                    <h1 class="text-4xl sm:text-5xl font-extrabold text-white font-display tracking-tight leading-tight">
                        How to Apply &amp; Get
                        <span class="gradient-text-teal">KYC-Vetted</span>
                    </h1>

                    <p class="text-sm sm:text-base text-slate-300 leading-relaxed">
                        Every specialist on DiasporaPlug EU goes through identity and address verification so diaspora households can book with 100% confidence and protected Stripe Connect payouts.
                    </p>

                    <!-- Dynamic CTA based on auth/role/KYC state -->
                    <div class="pt-4 flex flex-wrap items-center justify-center gap-3">
                        <template v-if="!$page.props.auth?.user">
                            <Link
                                :href="route('register', { role: 'ARTISAN' })"
                                class="px-7 py-3.5 rounded-2xl text-sm font-black text-white bg-gradient-to-r from-brand-orange-500 via-orange-500 to-amber-500 hover:from-brand-orange-600 shadow-xl shadow-brand-orange-500/25 inline-flex items-center gap-2 transition-all"
                            >
                                <Sparkles class="w-4 h-4" />
                                <span>Start Artisan Application</span>
                                <ArrowRight class="w-4 h-4" />
                            </Link>
                            <Link
                                :href="route('login')"
                                class="px-6 py-3.5 rounded-2xl text-sm font-bold text-slate-200 hover:text-white bg-white/[0.06] hover:bg-white/[0.1] border border-white/10 transition-colors"
                            >
                                Already Registered? Sign In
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
                                <span>{{ becomeVendorForm.processing ? 'Initializing Vendor Profile...' : 'Upgrade Account & Start KYC Verification' }}</span>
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
                                <span>KYC Approved &bull; Go to Artisan Studio</span>
                                <ArrowRight class="w-4 h-4" />
                            </Link>
                            <Link
                                v-else
                                :href="route('artisan.onboarding')"
                                class="px-7 py-3.5 rounded-2xl text-sm font-black text-white bg-gradient-to-r from-brand-orange-500 to-amber-500 hover:from-brand-orange-600 shadow-xl inline-flex items-center gap-2 transition-all"
                            >
                                <FileCheck class="w-4 h-4" />
                                <span>{{ ['PENDING', 'PENDING_REVIEW'].includes(artisanSummary?.kyc_status) ? 'View KYC Submission Status' : 'Continue KYC Onboarding' }}</span>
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
                                Current Application &bull; {{ artisanSummary.business_name }}
                            </div>
                            <div class="text-base font-extrabold text-white mt-0.5">
                                KYC Status: {{ artisanSummary.kyc_status.replace(/_/g, ' ') }}
                            </div>
                            <p v-if="artisanSummary.kyc_status === 'REJECTED' && artisanSummary.kyc_rejection_reason" class="text-xs text-rose-300 mt-1">
                                Reviewer Note: {{ artisanSummary.kyc_rejection_reason }}
                            </p>
                            <p v-else-if="['PENDING', 'PENDING_REVIEW'].includes(artisanSummary.kyc_status)" class="text-xs text-slate-300 mt-1">
                                Your documents are encrypted and queued for Compliance review (typically 24–48 hours).
                            </p>
                            <p v-else-if="artisanSummary.kyc_status === 'NOT_SUBMITTED'" class="text-xs text-slate-300 mt-1">
                                Upload your Government ID and Proof of Address in the onboarding portal to activate your storefront.
                            </p>
                        </div>
                    </div>

                    <Link
                        :href="route('artisan.onboarding')"
                        class="px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-white/10 hover:bg-white/20 border border-white/10 transition-colors whitespace-nowrap self-start sm:self-auto"
                    >
                        Open Onboarding Portal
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
                            <span class="text-xs font-black tracking-widest text-slate-500">STEP {{ item.step }}</span>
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
                            <span>Required KYC Document Checklist</span>
                        </div>
                        <h3 class="text-xl font-extrabold text-white font-display">What You Need Before You Apply</h3>

                        <ul class="space-y-3 text-xs sm:text-sm text-slate-300">
                            <li class="flex items-start gap-2.5">
                                <CheckCircle2 class="w-4 h-4 text-emerald-400 flex-shrink-0 mt-0.5" />
                                <span><strong class="text-white">Valid Government-Issued Photo ID:</strong> Passport, EU/EEA National ID Card, or Valid Residence Permit (clear photo or PDF, max 10MB).</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <CheckCircle2 class="w-4 h-4 text-emerald-400 flex-shrink-0 mt-0.5" />
                                <span><strong class="text-white">Proof of European Residential Address:</strong> Recent utility bill, bank statement, or rental/tenancy agreement issued within the last 3 months.</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <CheckCircle2 class="w-4 h-4 text-emerald-400 flex-shrink-0 mt-0.5" />
                                <span><strong class="text-white">Service &amp; Portfolio Details:</strong> Your business/brand name, primary European city, trade category, and clear service pricing in EUR (€).</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <CheckCircle2 class="w-4 h-4 text-emerald-400 flex-shrink-0 mt-0.5" />
                                <span><strong class="text-white">Payout Readiness:</strong> A SEPA / EU or UK bank account compatible with Stripe Connect payouts after job completion.</span>
                            </li>
                        </ul>
                    </div>

                    <div class="lg:col-span-5 p-7 sm:p-8 rounded-3xl glass-panel border border-emerald-500/25 bg-emerald-500/[0.03] space-y-5 flex flex-col justify-between">
                        <div class="space-y-4">
                            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-500/15 border border-emerald-500/30 text-xs font-bold text-emerald-300">
                                <Lock class="w-3.5 h-3.5" />
                                <span>GDPR Encrypted &amp; Private</span>
                            </div>
                            <h3 class="text-xl font-extrabold text-white font-display">How We Protect Your KYC Data</h3>
                            <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
                                Your ID and address documents are stored in private, non-public encrypted storage accessible only to authorized DiasporaPlug Compliance Officers solely for identity verification and fraud prevention. Documents are never shown to clients or third parties.
                            </p>
                        </div>

                        <div class="pt-4 border-t border-white/[0.08] space-y-2 text-xs text-slate-400">
                            <div>Need help with verification or document formats?</div>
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
