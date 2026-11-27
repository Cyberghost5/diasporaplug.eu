<script setup>
import { ref, computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { 
    Check, 
    X, 
    Sparkles, 
    ShieldCheck, 
    Lock, 
    ArrowRight, 
    HelpCircle,
    Zap,
    BadgePercent,
    CreditCard
} from 'lucide-vue-next';

const isAnnual = ref(true);
const bookingCount = ref(2); // slider for ROI savings

// Calculate estimated annual savings
const estimatedSavings = computed(() => {
    // Average booking value €120
    // Non-member fee: 10% = €12/booking
    // Member artisan discount: ~15% = €18/booking
    // Total savings per booking = €30
    // Annual membership cost = €99.99
    const totalYearlyBookings = bookingCount.value * 12;
    const grossSavings = totalYearlyBookings * 30;
    const netSavings = grossSavings - (isAnnual.value ? 99.99 : 9.99 * 12);
    return Math.max(0, Math.round(netSavings));
});
</script>

<template>
    <Head title="Membership & Pricing | DiasporaPlug EU" />

    <PublicLayout v-slot="{ openWaitlist }">
        <div class="min-h-screen py-16">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <!-- Header -->
                <div class="text-center max-w-3xl mx-auto mb-14">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-brand-orange-500/15 border border-brand-orange-500/30 text-xs font-semibold text-brand-orange-400 mb-3">
                        <Sparkles class="w-3.5 h-3.5" />
                        <span>Simple, Transparent Pricing</span>
                    </div>
                    <h1 class="text-4xl sm:text-5xl font-extrabold text-white font-display tracking-tight">
                        One Subscription. Zero Booking Fees.
                    </h1>
                    <p class="mt-4 text-slate-300 text-base sm:text-lg">
                        Enjoy culturally grounded, vetted services across Europe and worldwide without markups. Unlock exclusive rates with the DiasporaPlug EU Club.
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
                            Monthly Billing
                        </button>
                        <button
                            type="button"
                            @click="isAnnual = true"
                            :class="[
                                'px-5 py-2 rounded-xl text-xs sm:text-sm font-semibold transition-all flex items-center gap-1.5',
                                isAnnual ? 'bg-gradient-to-r from-brand-orange-500 to-amber-500 text-white shadow-md' : 'text-slate-400 hover:text-white'
                            ]"
                        >
                            <span>Annual (Save 17%)</span>
                            <span class="text-[10px] px-1.5 py-0.5 rounded bg-black/30 font-bold uppercase">Best Value</span>
                        </button>
                    </div>
                </div>

                <!-- Pricing Tier Cards -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 max-w-5xl mx-auto items-stretch">
                    <!-- Free Explorer Card -->
                    <div class="p-8 sm:p-10 rounded-3xl glass-panel border border-white/10 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between mb-4">
                                <h3 class="text-xl font-bold text-white font-display">Free Explorer</h3>
                                <span class="px-2.5 py-1 rounded-full bg-white/[0.06] text-xs font-semibold text-slate-300">Pay As You Go</span>
                            </div>
                            <p class="text-xs text-slate-400 leading-relaxed">
                                Ideal for occasional users who need an artisan once or twice a year.
                            </p>

                            <div class="mt-6 mb-8 flex items-baseline gap-1">
                                <span class="text-4xl font-extrabold text-white">€0</span>
                                <span class="text-xs text-slate-400 font-medium">/ forever</span>
                            </div>

                            <ul class="space-y-3.5 text-xs sm:text-sm text-slate-300">
                                <li class="flex items-start gap-3">
                                    <Check class="w-4 h-4 text-slate-400 flex-shrink-0 mt-0.5" />
                                    <span>Access to full vetted artisan directory</span>
                                </li>
                                <li class="flex items-start gap-3">
                                    <Check class="w-4 h-4 text-slate-400 flex-shrink-0 mt-0.5" />
                                    <span>Stripe Escrow payment protection on all orders</span>
                                </li>
                                <li class="flex items-start gap-3">
                                    <Check class="w-4 h-4 text-slate-400 flex-shrink-0 mt-0.5" />
                                    <span>Direct in-app messaging with artisans</span>
                                </li>
                                <li class="flex items-start gap-3 text-slate-400">
                                    <X class="w-4 h-4 text-slate-400 flex-shrink-0 mt-0.5" />
                                    <span><strong class="text-slate-300">10% Platform Service Fee</strong> added to every booking</span>
                                </li>
                                <li class="flex items-start gap-3 text-slate-400">
                                    <X class="w-4 h-4 text-slate-400 flex-shrink-0 mt-0.5" />
                                    <span>Standard booking queue (no priority weekend slots)</span>
                                </li>
                            </ul>
                        </div>

                        <div class="mt-10">
                            <Link
                                :href="route('explore')"
                                class="w-full py-3.5 rounded-2xl text-xs sm:text-sm font-semibold text-white bg-white/[0.05] hover:bg-white/[0.1] border border-white/10 transition-colors flex items-center justify-center gap-2"
                            >
                                <span>Browse As Guest</span>
                                <ArrowRight class="w-4 h-4" />
                            </Link>
                        </div>
                    </div>

                    <!-- Founding Member Card (Featured) -->
                    <div class="p-8 sm:p-10 rounded-3xl glass-panel relative border-2 border-brand-orange-500/60 shadow-2xl shadow-brand-orange-500/20 flex flex-col justify-between overflow-hidden">
                        <!-- Popular badge -->
                        <div class="absolute top-0 right-0 bg-gradient-to-l from-brand-orange-500 to-amber-500 text-white text-[11px] font-extrabold uppercase tracking-wider py-1.5 px-6 rounded-bl-2xl shadow-md">
                            Most Popular
                        </div>

                        <div>
                            <div class="flex items-center gap-2 mb-2">
                                <h3 class="text-xl font-bold text-white font-display">Founding Member</h3>
                                <span class="px-2 py-0.5 rounded-md bg-brand-orange-500/20 text-brand-orange-300 text-xs font-bold">VIP</span>
                            </div>
                            <p class="text-xs text-slate-300 leading-relaxed">
                                Complete peace of mind for regular diaspora households, professionals, and families.
                            </p>

                            <div class="mt-6 mb-8">
                                <div class="flex items-baseline gap-1">
                                    <span class="text-4xl font-extrabold text-white">
                                        {{ isAnnual ? '€99.99' : '€9.99' }}
                                    </span>
                                    <span class="text-xs text-slate-400 font-medium">
                                        / {{ isAnnual ? 'year' : 'month' }}
                                    </span>
                                </div>
                                <div class="mt-2 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-500/15 border border-emerald-500/30 text-[11px] font-bold text-emerald-400">
                                    <Sparkles class="w-3 h-3" />
                                    <span>Waitlist Promo: 30% Off First 3 Months (Code: WAITLIST30)</span>
                                </div>
                            </div>

                            <ul class="space-y-3.5 text-xs sm:text-sm text-slate-200">
                                <li class="flex items-start gap-3">
                                    <div class="w-4 h-4 rounded-full bg-emerald-500/20 flex items-center justify-center text-emerald-400 flex-shrink-0 mt-0.5">
                                        <Check class="w-3 h-3" />
                                    </div>
                                    <span><strong class="text-white">0% Platform Booking Fees</strong> (Unlimited bookings)</span>
                                </li>
                                <li class="flex items-start gap-3">
                                    <div class="w-4 h-4 rounded-full bg-emerald-500/20 flex items-center justify-center text-emerald-400 flex-shrink-0 mt-0.5">
                                        <Check class="w-3 h-3" />
                                    </div>
                                    <span><strong class="text-white">15%–20% Member Discounts</strong> on all artisan hourly rates</span>
                                </li>
                                <li class="flex items-start gap-3">
                                    <div class="w-4 h-4 rounded-full bg-emerald-500/20 flex items-center justify-center text-emerald-400 flex-shrink-0 mt-0.5">
                                        <Check class="w-3 h-3" />
                                    </div>
                                    <span><strong class="text-white">Priority Weekend Slots</strong> & Emergency Callouts</span>
                                </li>
                                <li class="flex items-start gap-3">
                                    <div class="w-4 h-4 rounded-full bg-emerald-500/20 flex items-center justify-center text-emerald-400 flex-shrink-0 mt-0.5">
                                        <Check class="w-3 h-3" />
                                    </div>
                                    <span>Stripe Escrow protection with dedicated dispute concierge</span>
                                </li>
                                <li class="flex items-start gap-3">
                                    <div class="w-4 h-4 rounded-full bg-emerald-500/20 flex items-center justify-center text-emerald-400 flex-shrink-0 mt-0.5">
                                        <Check class="w-3 h-3" />
                                    </div>
                                    <span>Pause membership anytime (up to 30 days) or cancel with 1 click</span>
                                </li>
                            </ul>
                        </div>

                        <div class="mt-10">
                            <button
                                type="button"
                                @click="openWaitlist"
                                class="w-full py-4 rounded-2xl text-xs sm:text-sm font-extrabold text-white bg-gradient-to-r from-brand-orange-500 via-orange-500 to-amber-500 hover:from-brand-orange-600 hover:to-orange-500 shadow-xl shadow-brand-orange-500/30 transition-all flex items-center justify-center gap-2"
                            >
                                <Sparkles class="w-4 h-4" />
                                <span>Join Waitlist & Claim 30% Off</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Interactive ROI Savings Calculator -->
                <div class="mt-20 p-8 sm:p-12 rounded-3xl glass-panel border border-white/10 max-w-4xl mx-auto relative overflow-hidden">
                    <div class="text-center max-w-xl mx-auto mb-8">
                        <span class="text-xs font-bold uppercase tracking-wider text-brand-cyan">Member Calculator</span>
                        <h2 class="text-2xl sm:text-3xl font-bold text-white font-display mt-1">
                            How Much Will You Save?
                        </h2>
                        <p class="text-xs sm:text-sm text-slate-300 mt-2">
                            See how zero booking fees and member discounts quickly pay for your membership.
                        </p>
                    </div>

                    <div class="space-y-6">
                        <div>
                            <div class="flex justify-between text-xs sm:text-sm font-semibold text-slate-200 mb-2">
                                <span>I book services approximately:</span>
                                <span class="text-brand-orange-400 font-bold text-base">{{ bookingCount }} times per month</span>
                            </div>
                            <input 
                                v-model.number="bookingCount" 
                                type="range" 
                                min="1" 
                                max="10" 
                                step="1" 
                                class="w-full accent-brand-orange-500 cursor-pointer"
                            />
                            <div class="flex justify-between text-[11px] text-slate-400 mt-1">
                                <span>1 booking/mo</span>
                                <span>5 bookings/mo</span>
                                <span>10 bookings/mo</span>
                            </div>
                        </div>

                        <div class="p-6 rounded-2xl bg-[#111A22] border border-white/10 flex flex-col sm:flex-row items-center justify-between gap-4 text-center sm:text-left">
                            <div>
                                <span class="text-xs uppercase text-slate-400 font-semibold block">Your Estimated Net Annual Savings</span>
                                <span class="text-3xl sm:text-4xl font-extrabold text-emerald-400 font-display">
                                    ~€{{ estimatedSavings }} / year
                                </span>
                            </div>
                            <button
                                type="button"
                                @click="openWaitlist"
                                class="px-6 py-3 rounded-xl font-bold text-xs sm:text-sm text-white bg-brand-orange-500 hover:bg-brand-orange-600 transition-colors"
                            >
                                Lock In 30% Discount
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </PublicLayout>
</template>
