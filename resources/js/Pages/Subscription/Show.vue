<script setup>
import { ref, computed } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ConfirmBecomeArtisanModal from '@/Components/ConfirmBecomeArtisanModal.vue';
import { 
    Sparkles, 
    Check, 
    Store,
    Crown,
    Users,
    Award
} from 'lucide-vue-next';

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
            { id: 'PAYSTACK', name: 'Paystack', description: 'Cards, Mobile Money, Bank Transfer' },
            { id: 'FLUTTERWAVE', name: 'Flutterwave', description: 'Global Cards, Bank Transfer' },
        ],
    },
});

const page = usePage();
const user = computed(() => page.props.auth?.user);

const selectedTier = ref(props.initialTier || 'STANDARD_VENDOR'); // 'STANDARD_VENDOR' or 'PRO_BUSINESS'
const selectedInterval = ref(props.initialInterval || 'MONTHLY'); // 'MONTHLY' or 'ANNUAL'
const selectedGateway = ref(props.activeGateway || 'STRIPE');

const subscribeForm = useForm({
    tier: selectedTier.value,
    plan_interval: selectedInterval.value,
    gateway: selectedGateway.value,
});

const cancelForm = useForm({});
const confirmSwitchOpen = ref(false);
const becomeVendorForm = useForm({
    confirm_permanent_switch: true,
});

const formattedPrice = (tierId, interval) => {
    const prices = {
        STANDARD_VENDOR: { MONTHLY: '€2.99', ANNUAL: '€26.99' },
        PRO_BUSINESS: { MONTHLY: '€4.99', ANNUAL: '€44.99' },
    };
    return prices[tierId]?.[interval] || '€0';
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
    subscribeForm.tier = selectedTier.value;
    subscribeForm.plan_interval = selectedInterval.value;
    subscribeForm.gateway = selectedGateway.value;
    subscribeForm.post(route('subscription.subscribe'));
};

const handleCancel = () => {
    if (confirm('Are you sure you want to cancel your vendor listing subscription? You will retain your plan benefits until the end of this billing cycle.')) {
        cancelForm.post(route('subscription.cancel'));
    }
};
</script>

<template>
    <Head title="Membership & Vendor Plans | DiasporaPlug EU" />

    <AuthenticatedLayout>
        <template #header>
            <h1 class="text-2xl font-extrabold text-white font-display">Plans & Subscription</h1>
            <p class="text-xs text-slate-400 mt-0.5">Manage your Free Access account or upgrade, downgrade, or cancel vendor listing tiers anytime (all billed in EUR €).</p>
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
                        <span>Active: {{ subscription.tier === 'PRO_BUSINESS' ? 'Pro Business' : 'Standard Vendor' }}</span>
                    </div>

                    <span v-if="subscription.trial_ends_at" class="px-3 py-1 rounded-full bg-brand-orange-500/20 border border-brand-orange-500/30 text-xs font-bold text-brand-orange-300">
                        3-Day Free Trial ends {{ subscription.trial_ends_at }}
                    </span>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-6 pb-6 border-b border-white/[0.08]">
                    <div>
                        <h2 class="text-2xl font-bold text-white font-display">
                            {{ subscription.tier === 'PRO_BUSINESS' ? 'Pro Business Plan' : 'Standard Vendor Plan' }}
                            ({{ subscription.plan_interval === 'ANNUAL' ? 'Annual' : 'Monthly' }})
                        </h2>
                        <p class="text-xs text-slate-300 mt-1">
                            Next renewal: {{ subscription.current_period_end }} • Gateway: {{ subscription.gateway }} • Currency: EUR (€)
                        </p>
                    </div>

                    <div class="text-left sm:text-right">
                        <span class="text-3xl font-extrabold text-white font-display">
                            {{ formattedPrice(subscription.tier === 'PRO_BUSINESS' ? 'PRO_BUSINESS' : 'STANDARD_VENDOR', subscription.plan_interval) }}
                        </span>
                        <span class="text-xs text-slate-400 block font-normal">/ {{ subscription.plan_interval === 'ANNUAL' ? 'year' : 'month' }}</span>
                    </div>
                </div>

                <div class="pt-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                    <span class="text-xs text-slate-400">You can upgrade, downgrade, or cancel anytime below.</span>
                    <button
                        type="button"
                        @click="handleCancel"
                        :disabled="cancelForm.processing"
                        class="text-xs text-rose-400 hover:text-rose-300 hover:underline font-semibold"
                    >
                        Cancel Subscription
                    </button>
                </div>
            </div>

            <!-- Tier 1: Free Access Summary Card (Everyday Clients — Vendor Billing Hidden) -->
            <template v-if="user?.role === 'CLIENT'">
                <div class="p-8 rounded-3xl glass-panel border border-brand-teal-500/40 space-y-5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div>
                            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-brand-teal-500/15 border border-brand-teal-500/30 text-xs font-bold text-brand-teal-300 mb-2">
                                <Users class="w-3.5 h-3.5" />
                                <span>Active Plan • Free Forever</span>
                            </div>
                            <h2 class="text-2xl font-bold text-white font-display">1. Free Access (Clients & Everyday Users)</h2>
                            <p class="text-xs text-slate-300 mt-1">
                                You have full free access to browse specialist service categories, read verified reviews, and connect directly with artisans.
                            </p>
                        </div>
                        <div class="text-left sm:text-right">
                            <span class="text-3xl font-extrabold text-white font-display">€0</span>
                            <span class="text-xs text-emerald-400 block font-semibold">Free Forever</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-4 border-t border-white/[0.08] text-xs text-slate-200">
                        <div class="flex items-center gap-2"><Check class="w-4 h-4 text-brand-teal-400" /><span>Browse all service categories</span></div>
                        <div class="flex items-center gap-2"><Check class="w-4 h-4 text-brand-teal-400" /><span>Verified profiles & reviews</span></div>
                        <div class="flex items-center gap-2"><Check class="w-4 h-4 text-brand-teal-400" /><span>Direct booking inquiries</span></div>
                    </div>
                </div>

                <!-- Become a Vendor Callout for Clients -->
                <div class="p-8 rounded-3xl glass-panel border border-brand-orange-500/30 flex flex-col md:flex-row md:items-center justify-between gap-6">
                    <div class="space-y-2">
                        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-brand-orange-500/15 border border-brand-orange-500/30 text-xs font-bold text-brand-orange-300">
                            <Store class="w-3.5 h-3.5" />
                            <span>Artisans & Businesses Only</span>
                        </div>
                        <h3 class="text-xl font-bold text-white font-display">Want to Offer Your Services on DiasporaPlug?</h3>
                        <p class="text-xs text-slate-300 max-w-xl leading-relaxed">
                            Paid listing subscriptions (<strong class="text-white">Standard Vendor €2.99/mo</strong> and <strong class="text-white">Pro Business €4.99/mo</strong>) are exclusively for verified Vendors. Switch your account to a Vendor profile to complete KYC and activate a storefront.
                        </p>
                    </div>

                    <button
                        type="button"
                        @click="handleBecomeVendor"
                        :disabled="becomeVendorForm.processing"
                        class="px-6 py-3.5 rounded-2xl text-xs sm:text-sm font-extrabold text-white bg-gradient-to-r from-brand-orange-500 via-orange-500 to-amber-500 hover:from-brand-orange-600 shadow-lg shadow-brand-orange-500/25 transition-all whitespace-nowrap flex items-center justify-center gap-2 disabled:opacity-50"
                    >
                        <Store class="w-4 h-4" />
                        <span>{{ becomeVendorForm.processing ? 'Switching...' : 'Become an Artisan / Vendor' }}</span>
                    </button>
                </div>
            </template>

            <!-- Paid Vendor Tiers Selector (Only for Artisans & Businesses — Upgrade / Downgrade / Subscribe) -->
            <div v-else class="p-8 sm:p-10 rounded-3xl glass-panel border border-white/10 shadow-2xl space-y-6">
                <!-- Early-Access Launch Offer Banner -->
                <div class="p-4 rounded-2xl bg-brand-orange-500/15 border border-brand-orange-500/30 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <Sparkles class="w-5 h-5 text-brand-orange-400 flex-shrink-0" />
                        <div>
                            <span class="text-xs font-bold text-white block">Early-Access Launch Offer</span>
                            <span class="text-[11px] text-slate-300">Monthly vendor subscribers receive a <strong class="text-white">3-day free trial</strong> + <strong class="text-brand-orange-400">30% off their first 3 months</strong>.</span>
                        </div>
                    </div>
                    <span class="px-2.5 py-1 rounded-lg bg-brand-orange-500 text-white text-[11px] font-bold w-max">3-DAY TRIAL + 30% OFF</span>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h2 class="text-xl sm:text-2xl font-bold text-white font-display">
                            {{ subscription && subscription.is_active ? 'Switch or Upgrade Vendor Plan' : 'Vendor & Business Listing Plans' }}
                        </h2>
                        <p class="text-xs text-slate-400 mt-1">Choose Standard Vendor or Pro Business in EUR (€). Switch between Monthly and Annual anytime.</p>
                    </div>

                    <!-- Billing Interval Control -->
                    <div class="inline-flex p-1 rounded-xl bg-white/[0.04] border border-white/10 text-xs w-max">
                        <button
                            type="button"
                            @click="selectedInterval = 'MONTHLY'"
                            :class="['px-4 py-1.5 rounded-lg font-semibold transition-all', selectedInterval === 'MONTHLY' ? 'bg-brand-orange-500 text-white' : 'text-slate-400 hover:text-white']"
                        >
                            Monthly
                        </button>
                        <button
                            type="button"
                            @click="selectedInterval = 'ANNUAL'"
                            :class="['px-4 py-1.5 rounded-lg font-semibold transition-all', selectedInterval === 'ANNUAL' ? 'bg-brand-orange-500 text-white' : 'text-slate-400 hover:text-white']"
                        >
                            Annual
                        </button>
                    </div>
                </div>

                <!-- Two Vendor Plans Side by Side -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Standard Vendor -->
                    <div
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
                                <span>2. Standard Vendor</span>
                            </span>
                            <span class="text-[10px] text-slate-400">Artisans & Solo Pros</span>
                        </div>

                        <div>
                            <div class="text-3xl font-extrabold text-white">
                                {{ formattedPrice('STANDARD_VENDOR', selectedInterval) }}
                                <span class="text-xs text-slate-400 font-normal">/ {{ selectedInterval === 'ANNUAL' ? 'year' : 'month' }}</span>
                            </div>
                        </div>

                        <ul class="space-y-2 text-xs text-slate-300">
                            <li class="flex items-center gap-2"><Check class="w-3.5 h-3.5 text-emerald-400" /><span>Verified business storefront in the directory</span></li>
                            <li class="flex items-center gap-2"><Check class="w-3.5 h-3.5 text-emerald-400" /><span>Receive direct client leads & booking requests</span></li>
                            <li class="flex items-center gap-2"><Check class="w-3.5 h-3.5 text-emerald-400" /><span>Manage services, availability & online payments</span></li>
                        </ul>
                    </div>

                    <!-- Pro Business -->
                    <div
                        @click="selectedTier = 'PRO_BUSINESS'"
                        :class="[
                            'p-6 rounded-2xl border cursor-pointer transition-all space-y-4 relative overflow-hidden',
                            selectedTier === 'PRO_BUSINESS'
                                ? 'bg-[#16222F] border-brand-orange-500 ring-1 ring-brand-orange-500/40 shadow-lg'
                                : 'bg-white/[0.02] border-white/10 hover:border-white/20'
                        ]"
                    >
                        <span class="px-2.5 py-0.5 rounded-bl-xl bg-brand-orange-500 text-white text-[9px] font-extrabold uppercase absolute top-0 right-0">Top Placement</span>

                        <div class="flex items-center justify-between">
                            <span class="inline-flex items-center gap-1.5 text-xs font-bold text-brand-orange-400">
                                <Crown class="w-4 h-4" />
                                <span>3. Pro Business</span>
                            </span>
                            <span class="text-[10px] text-slate-400">Growing Brands & Teams</span>
                        </div>

                        <div>
                            <div class="text-3xl font-extrabold text-white">
                                {{ formattedPrice('PRO_BUSINESS', selectedInterval) }}
                                <span class="text-xs text-slate-400 font-normal">/ {{ selectedInterval === 'ANNUAL' ? 'year' : 'month' }}</span>
                            </div>
                        </div>

                        <ul class="space-y-2 text-xs text-slate-300">
                            <li class="flex items-center gap-2"><Check class="w-3.5 h-3.5 text-brand-orange-400" /><span>Everything included in Standard Vendor</span></li>
                            <li class="flex items-center gap-2"><Check class="w-3.5 h-3.5 text-brand-orange-400" /><span>Featured placement at top of category searches</span></li>
                            <li class="flex items-center gap-2"><Check class="w-3.5 h-3.5 text-brand-orange-400" /><span>Verified Pro badge and social media spotlight</span></li>
                        </ul>
                    </div>
                </div>

                <!-- Payment Gateway Selector -->
                <div class="space-y-3 pt-2">
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300">
                        Select Payment Gateway (Billed in EUR €)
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
                                <span class="text-xs font-bold">{{ gw.name }}</span>
                                <div :class="['w-4 h-4 rounded-full border flex items-center justify-center', selectedGateway === gw.id ? 'border-brand-orange-500 bg-brand-orange-500' : 'border-white/30']">
                                    <div v-if="selectedGateway === gw.id" class="w-1.5 h-1.5 rounded-full bg-white"></div>
                                </div>
                            </div>
                            <span class="text-[10px] text-slate-400 block leading-tight">{{ gw.description }}</span>
                        </div>
                    </div>
                </div>

                <button
                    type="button"
                    @click="handleSubscribe"
                    :disabled="subscribeForm.processing"
                    class="w-full py-4 rounded-xl font-bold text-sm text-white bg-gradient-to-r from-brand-orange-500 via-orange-500 to-amber-500 hover:from-brand-orange-600 transition-all shadow-xl shadow-brand-orange-500/25 flex items-center justify-center gap-2"
                >
                    <Award class="w-4 h-4" />
                    <span>
                        {{ subscription && subscription.is_active ? 'Update Vendor Plan' : 'Activate ' + (selectedTier === 'PRO_BUSINESS' ? 'Pro Business' : 'Standard Vendor') + ' Plan' }}
                        ({{ formattedPrice(selectedTier, selectedInterval) }}/{{ selectedInterval === 'ANNUAL' ? 'yr' : 'mo' }})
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
