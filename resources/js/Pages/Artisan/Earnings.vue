<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import { 
    CreditCard, 
    Lock, 
    ShieldCheck, 
    ArrowRight, 
    ArrowLeft,
    CheckCircle2,
    Clock,
    DollarSign
} from 'lucide-vue-next';

const props = defineProps({
    availableBalance: {
        type: Number,
        default: 0,
    },
    escrowPending: {
        type: Number,
        default: 0,
    },
    totalEarnings: {
        type: Number,
        default: 0,
    },
    currency: {
        type: String,
        default: 'EUR',
    },
    transactions: {
        type: Array,
        default: () => [],
    },
    stripeConnected: {
        type: Boolean,
        default: false,
    },
});

const payoutForm = useForm({});

const requestPayout = () => {
    payoutForm.post(route('artisan.payout.request'));
};
</script>

<template>
    <Head title="Artisan Earnings & Stripe Payouts" />

    <div class="min-h-screen bg-[#04080C] text-slate-100 pb-20">
        <!-- Top Nav -->
        <header class="border-b border-white/[0.08] bg-[#070D12]/80 backdrop-blur-xl px-4 sm:px-6 lg:px-8 py-4">
            <div class="max-w-7xl mx-auto flex items-center justify-between">
                <Link :href="route('artisan.dashboard')">
                    <ApplicationLogo size="sm" />
                </Link>
                <Link :href="route('artisan.dashboard')" class="text-xs font-semibold text-slate-400 hover:text-white">
                    ← Dashboard
                </Link>
            </div>
        </header>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 space-y-8">
            <div>
                <h1 class="text-2xl font-extrabold text-white font-display">Earnings & Payouts</h1>
                <p class="text-xs text-slate-400 mt-0.5">Track your protected booking payments and withdraw available funds via Stripe Connect.</p>
            </div>

            <!-- Balance Cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Available Balance -->
                <div class="p-8 rounded-3xl glass-panel border border-emerald-500/30 flex flex-col justify-between">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-emerald-400 block mb-1">Available for Payout</span>
                        <div class="text-4xl font-extrabold text-white font-display">
                            €{{ availableBalance }}.00
                        </div>
                        <p class="text-xs text-slate-400 mt-2">Funds cleared from completed client bookings.</p>
                    </div>

                    <div class="mt-6">
                        <button
                            type="button"
                            @click="requestPayout"
                            :disabled="availableBalance < 20 || payoutForm.processing"
                            class="w-full py-3.5 rounded-xl font-bold text-xs text-white bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-600 transition-all flex items-center justify-center gap-2 shadow-lg shadow-emerald-500/20 disabled:opacity-40"
                        >
                            <CreditCard class="w-4 h-4" />
                            <span>{{ payoutForm.processing ? 'Processing Transfer...' : 'Withdraw to Bank (Stripe)' }}</span>
                        </button>
                        <span class="text-[10px] text-slate-500 block text-center mt-1.5">Minimum withdrawal: €20.00</span>
                    </div>
                </div>

                <!-- Payment Protection Pending -->
                <div class="p-8 rounded-3xl glass-panel border border-brand-orange-500/30 flex flex-col justify-between">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-brand-orange-400 block mb-1">Held Until Completion</span>
                        <div class="text-4xl font-extrabold text-brand-orange-400 font-display">
                            €{{ escrowPending }}.00
                        </div>
                        <p class="text-xs text-slate-400 mt-2">Protected via Secure Payment Protection (funds held safely until job completion) for your upcoming appointments.</p>
                    </div>
                    <div class="mt-6 p-3 rounded-xl bg-white/[0.03] text-xs text-slate-300 flex items-center gap-2">
                        <Lock class="w-4 h-4 text-brand-orange-400 flex-shrink-0" />
                        <span>Automatically released to Stripe Connect upon client confirmation or 48h post-service.</span>
                    </div>
                </div>

                <!-- Lifetime Earnings -->
                <div class="p-8 rounded-3xl glass-panel border border-white/10 flex flex-col justify-between">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-400 block mb-1">Lifetime Released</span>
                        <div class="text-4xl font-extrabold text-white font-display">
                            €{{ totalEarnings }}.00
                        </div>
                        <p class="text-xs text-slate-400 mt-2">Total gross revenue processed through DiasporaPlug EU.</p>
                    </div>
                    <div class="mt-6 flex items-center gap-1.5 text-xs text-brand-teal-300 font-semibold">
                        <ShieldCheck class="w-4 h-4 text-brand-cyan" />
                        <span>Secure Payment Protection</span>
                    </div>
                </div>
            </div>

            <!-- Transactions Ledger -->
            <div class="p-8 rounded-3xl glass-panel border border-white/10 space-y-4">
                <h3 class="text-base font-bold text-white font-display">Payout &amp; Payment Protection History</h3>

                <div v-if="transactions.length > 0" class="space-y-2">
                    <div
                        v-for="t in transactions"
                        :key="t.id"
                        class="p-4 rounded-2xl bg-white/[0.03] border border-white/5 flex items-center justify-between text-xs"
                    >
                        <div>
                            <span class="font-bold text-white block">{{ t.type }}</span>
                            <span class="text-[10px] text-slate-400">{{ t.date }} • Status: {{ t.status }}</span>
                        </div>
                        <span :class="['font-extrabold text-sm', t.type === 'PAYOUT' ? 'text-amber-400' : 'text-emerald-400']">
                            {{ t.type === 'PAYOUT' ? '-' : '+' }}€{{ t.amount }}
                        </span>
                    </div>
                </div>

                <div v-else class="text-center py-8 text-xs text-slate-400">
                    No transactions recorded yet. Once bookings complete, your earnings history will appear here.
                </div>
            </div>
        </div>
    </div>
</template>
