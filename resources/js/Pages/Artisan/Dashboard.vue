<script setup>
import { Head, Link } from '@inertiajs/vue3';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import { 
    ShieldCheck, 
    Clock, 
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

defineProps({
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
</script>

<template>
    <Head :title="`${profile.business_name} - Provider Dashboard`" />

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
                        <span>Preview Live Storefront</span>
                    </Link>

                    <Link 
                        :href="route('logout')" 
                        method="post" 
                        as="button" 
                        class="p-2 text-slate-400 hover:text-white transition-colors"
                        title="Sign Out"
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
                    <h3 class="font-bold text-sm text-white">KYC Verification Under Review</h3>
                    <p class="text-xs text-amber-200/80 mt-1 leading-relaxed">
                        Our compliance team is verifying your government ID and proof of European address. Reviews typically take under 24 business hours. Once verified, your storefront will accept live bookings protected until job completion.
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
                    <h3 class="font-bold text-sm text-white">Storefront Live & Verified</h3>
                    <p class="text-xs text-emerald-200/80 mt-1 leading-relaxed">
                        Your KYC documents are verified! You are active in European and worldwide search results.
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
                        Provider Portal • Operating in {{ profile.city }}, {{ profile.country }}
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
                        Plan: {{ subscription ? (subscription.is_pro ? 'Pro Business' : 'Standard Vendor') : 'Choose Vendor Plan' }}
                    </Link>
                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-white/[0.05] border border-white/10 text-slate-300">
                        Rate: €{{ profile.hourly_rate }}/hr
                    </span>
                    <span 
                        :class="[
                            'px-3 py-1 rounded-full text-xs font-bold border',
                            profile.kyc_status === 'APPROVED' 
                                ? 'bg-emerald-500/15 border-emerald-500/30 text-emerald-400' 
                                : 'bg-amber-500/15 border-amber-500/30 text-amber-400'
                        ]"
                    >
                        KYC: {{ profile.kyc_status }}
                    </span>
                </div>
            </div>

            <!-- KPI Cards Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-10">
                <!-- KPI 1: Available Balance -->
                <div class="p-6 rounded-3xl glass-panel border border-white/10">
                    <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider block mb-1">Available For Payout</span>
                    <div class="text-3xl font-extrabold text-white font-display">
                        €{{ availableBalance }}.00
                    </div>
                    <span class="text-[11px] text-emerald-400 mt-2 block font-medium">Stripe Connect Ready</span>
                </div>

                <!-- KPI 2: Protected Pending Payouts -->
                <div class="p-6 rounded-3xl glass-panel border border-white/10">
                    <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider block mb-1">Held Until Completion</span>
                    <div class="text-3xl font-extrabold text-brand-orange-400 font-display">
                        €{{ escrowPendingAmount }}.00
                    </div>
                    <span class="text-[11px] text-slate-400 mt-2 block">Released on job completion</span>
                </div>

                <!-- KPI 3: Booking Requests -->
                <div class="p-6 rounded-3xl glass-panel border border-white/10">
                    <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider block mb-1">Pending Orders</span>
                    <div class="text-3xl font-extrabold text-brand-cyan font-display">
                        {{ pendingBookingsCount }}
                    </div>
                    <span class="text-[11px] text-slate-400 mt-2 block">Requires your action</span>
                </div>

                <!-- KPI 4: Quality Score -->
                <div class="p-6 rounded-3xl glass-panel border border-white/10">
                    <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider block mb-1">Customer Rating</span>
                    <div class="text-3xl font-extrabold text-amber-300 font-display flex items-center gap-1.5">
                        <Star class="w-6 h-6 fill-current text-amber-400" />
                        <span>{{ profile.average_rating || '5.00' }}</span>
                    </div>
                    <span class="text-[11px] text-slate-400 mt-2 block">{{ profile.total_reviews }} verified reviews</span>
                </div>
            </div>

            <!-- Action Modules Grid -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Action 1: Manage Services -->
                <div class="p-8 rounded-3xl glass-panel border border-white/10 flex flex-col justify-between group hover:border-brand-teal-500/40 transition-all">
                    <div>
                        <div class="w-12 h-12 rounded-2xl bg-brand-teal-600/20 text-brand-cyan flex items-center justify-center mb-4">
                            <Briefcase class="w-6 h-6" />
                        </div>
                        <h3 class="text-lg font-bold text-white mb-1">Services & Packages</h3>
                        <p class="text-xs text-slate-300 leading-relaxed">
                            Configure your menu of fixed and hourly services, delivery timeframes, and member rates.
                        </p>
                    </div>
                    <div class="mt-6 pt-4 border-t border-white/[0.08] flex items-center justify-between text-xs font-bold text-brand-teal-300">
                        <span>Edit Catalog</span>
                        <ArrowRight class="w-4 h-4" />
                    </div>
                </div>

                <!-- Action 2: Availability Calendar -->
                <div class="p-8 rounded-3xl glass-panel border border-white/10 flex flex-col justify-between group hover:border-brand-orange-500/40 transition-all">
                    <div>
                        <div class="w-12 h-12 rounded-2xl bg-brand-orange-500/20 text-brand-orange-400 flex items-center justify-center mb-4">
                            <Calendar class="w-6 h-6" />
                        </div>
                        <h3 class="text-lg font-bold text-white mb-1">Availability Schedule</h3>
                        <p class="text-xs text-slate-300 leading-relaxed">
                            Block holiday dates, configure your weekly recurring hours, and set minimum notice times.
                        </p>
                    </div>
                    <div class="mt-6 pt-4 border-t border-white/[0.08] flex items-center justify-between text-xs font-bold text-brand-orange-400">
                        <span>Manage Calendar</span>
                        <ArrowRight class="w-4 h-4" />
                    </div>
                </div>

                <!-- Action 3: Stripe Connect Payouts -->
                <div class="p-8 rounded-3xl glass-panel border border-white/10 flex flex-col justify-between group hover:border-emerald-500/40 transition-all">
                    <div>
                        <div class="w-12 h-12 rounded-2xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center mb-4">
                            <CreditCard class="w-6 h-6" />
                        </div>
                        <h3 class="text-lg font-bold text-white mb-1">Stripe Connect Payouts</h3>
                        <p class="text-xs text-slate-300 leading-relaxed">
                            Link your European or UK bank account (SEPA / Faster Payments) for automated payouts.
                        </p>
                    </div>
                    <div class="mt-6 pt-4 border-t border-white/[0.08] flex items-center justify-between text-xs font-bold text-emerald-400">
                        <span>Connect Bank Account</span>
                        <ArrowRight class="w-4 h-4" />
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
