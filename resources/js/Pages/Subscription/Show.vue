<script setup>
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { 
    Sparkles, 
    Check, 
    ShieldCheck, 
    CreditCard, 
    ArrowRight, 
    X,
    Lock
} from 'lucide-vue-next';

const props = defineProps({
    subscription: {
        type: Object,
        default: null,
    },
    hasWaitlistDiscount: {
        type: Boolean,
        default: false,
    },
    couponCode: {
        type: String,
        default: null,
    },
});

const selectedPlan = ref('ANNUAL'); // 'MONTHLY' or 'ANNUAL'

const subscribeForm = useForm({
    plan_interval: 'ANNUAL',
});

const cancelForm = useForm({});

const handleSubscribe = () => {
    subscribeForm.plan_interval = selectedPlan.value;
    subscribeForm.post(route('subscription.subscribe'));
};

const handleCancel = () => {
    if (confirm('Are you sure you want to cancel your Founding Membership? You will lose 0% booking fees and member discount rates at the end of this billing cycle.')) {
        cancelForm.post(route('subscription.cancel'));
    }
};
</script>

<template>
    <Head title="Membership Management | DiasporaPlug EU" />

    <AuthenticatedLayout>
        <template #header>
            <h1 class="text-2xl font-extrabold text-white font-display">Membership & Subscription</h1>
            <p class="text-xs text-slate-400 mt-0.5">Manage your recurring plan, discount vouchers, and member benefits.</p>
        </template>

        <div class="py-8 max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
            <!-- Active Subscription State -->
            <div 
                v-if="subscription && subscription.is_active" 
                class="p-8 sm:p-10 rounded-3xl glass-panel border border-brand-orange-500/50 shadow-2xl relative overflow-hidden"
            >
                <div class="flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-500/15 border border-emerald-500/30 text-xs font-bold text-emerald-400 w-max mb-4">
                    <Sparkles class="w-3.5 h-3.5" />
                    <span>Active Founding Member</span>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-6 pb-6 border-b border-white/[0.08]">
                    <div>
                        <h2 class="text-2xl font-bold text-white font-display">
                            {{ subscription.plan_interval === 'ANNUAL' ? 'Annual Founding Membership' : 'Monthly Founding Membership' }}
                        </h2>
                        <p class="text-xs text-slate-300 mt-1">
                            Next renewal: {{ subscription.current_period_end }} • Unlimited 0% booking fees active
                        </p>
                    </div>

                    <div class="text-left sm:text-right">
                        <span class="text-3xl font-extrabold text-white font-display">
                            {{ subscription.plan_interval === 'ANNUAL' ? '€99.99' : '€9.99' }}
                        </span>
                        <span class="text-xs text-slate-400 block font-normal">/ {{ subscription.plan_interval === 'ANNUAL' ? 'year' : 'month' }}</span>
                    </div>
                </div>

                <div class="py-6 grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
                    <div class="flex items-center gap-2 text-slate-200">
                        <Check class="w-4 h-4 text-emerald-400" />
                        <span>0% Platform Booking Fees</span>
                    </div>
                    <div class="flex items-center gap-2 text-slate-200">
                        <Check class="w-4 h-4 text-emerald-400" />
                        <span>15–20% Off Artisan Hourly Rates</span>
                    </div>
                    <div class="flex items-center gap-2 text-slate-200">
                        <Check class="w-4 h-4 text-emerald-400" />
                        <span>Priority Weekend Booking Slots</span>
                    </div>
                </div>

                <div class="pt-6 border-t border-white/[0.08] flex items-center justify-between">
                    <span class="text-xs text-slate-400">Cancel or pause anytime.</span>
                    <button
                        type="button"
                        @click="handleCancel"
                        :disabled="cancelForm.processing"
                        class="text-xs text-rose-400 hover:text-rose-300 hover:underline"
                    >
                        Cancel Membership
                    </button>
                </div>
            </div>

            <!-- Inactive / Upgrade Subscription State -->
            <div v-else class="p-8 sm:p-10 rounded-3xl glass-panel border border-white/10 shadow-2xl space-y-6">
                <!-- Waitlist promo callout -->
                <div v-if="hasWaitlistDiscount" class="p-4 rounded-2xl bg-brand-orange-500/15 border border-brand-orange-500/30 flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <Sparkles class="w-5 h-5 text-brand-orange-400" />
                        <div>
                            <span class="text-xs font-bold text-white block">Early-Access Discount Available!</span>
                            <span class="text-[11px] text-slate-300">Code <strong class="text-brand-orange-400">WAITLIST30</strong> will automatically deduct 30% from your first 3 months.</span>
                        </div>
                    </div>
                    <span class="px-2.5 py-1 rounded-lg bg-brand-orange-500 text-white text-[11px] font-bold">30% OFF</span>
                </div>

                <div>
                    <h2 class="text-2xl font-bold text-white font-display">Upgrade to Founding Membership</h2>
                    <p class="text-xs text-slate-300 mt-1">Unlock 0% booking fees and member pricing across all European diaspora crafts.</p>
                </div>

                <!-- Plan Interval Picker -->
                <div class="grid grid-cols-2 gap-4">
                    <div 
                        @click="selectedPlan = 'MONTHLY'"
                        :class="[
                            'p-5 rounded-2xl border cursor-pointer transition-all',
                            selectedPlan === 'MONTHLY' ? 'bg-[#16222F] border-brand-orange-500' : 'bg-white/[0.02] border-white/10 hover:border-white/20'
                        ]"
                    >
                        <span class="text-xs text-slate-400 font-semibold block">Monthly Plan</span>
                        <div class="text-2xl font-extrabold text-white mt-1">€9.99<span class="text-xs text-slate-400 font-normal">/mo</span></div>
                        <span class="text-[11px] text-slate-400 mt-1 block">Cancel anytime with 1 click</span>
                    </div>

                    <div 
                        @click="selectedPlan = 'ANNUAL'"
                        :class="[
                            'p-5 rounded-2xl border cursor-pointer transition-all relative overflow-hidden',
                            selectedPlan === 'ANNUAL' ? 'bg-[#16222F] border-brand-orange-500 shadow-lg' : 'bg-white/[0.02] border-white/10 hover:border-white/20'
                        ]"
                    >
                        <span class="px-2 py-0.5 rounded bg-brand-orange-500 text-white text-[9px] font-bold uppercase absolute top-3 right-3">Save 17%</span>
                        <span class="text-xs text-slate-400 font-semibold block">Annual Plan</span>
                        <div class="text-2xl font-extrabold text-white mt-1">€99.99<span class="text-xs text-slate-400 font-normal">/yr</span></div>
                        <span class="text-[11px] text-emerald-400 mt-1 block font-semibold">Equivalent to €8.33/mo</span>
                    </div>
                </div>

                <button
                    type="button"
                    @click="handleSubscribe"
                    :disabled="subscribeForm.processing"
                    class="w-full py-4 rounded-xl font-bold text-sm text-white bg-gradient-to-r from-brand-orange-500 via-orange-500 to-amber-500 hover:from-brand-orange-600 transition-all shadow-xl shadow-brand-orange-500/25 flex items-center justify-center gap-2"
                >
                    <Sparkles class="w-4 h-4" />
                    <span>Activate Founding Membership</span>
                </button>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
