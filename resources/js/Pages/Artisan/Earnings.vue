<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import { useLocale } from '@/composables/useLocale';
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

const { t, tStatus } = useLocale();

const txTypeLabel = (type) => {
    const map = {
        ESCROW_HOLD: t('earn_tx_type_escrow_hold'),
        ESCROW_RELEASE: t('earn_tx_type_escrow_release'),
        PAYOUT: t('earn_tx_type_payout'),
        REFUND: t('earn_tx_type_refund'),
    };
    return map[type] || String(type || '').replace(/_/g, ' ');
};

const txStatusLabel = (status) => {
    const map = {
        SUCCEEDED: t('earn_tx_status_succeeded'),
        PENDING: t('earn_tx_status_pending'),
        FAILED: t('earn_tx_status_failed'),
    };
    return tStatus(status, map[status] || String(status || '').replace(/_/g, ' '));
};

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
    stripeConnectId: {
        type: String,
        default: '',
    },
});

const payoutForm = useForm({});
const connectForm = useForm({
    stripe_connect_id: props.stripeConnectId || '',
});

const savePayoutAccount = () => {
    connectForm.post(route('artisan.payout.settings'));
};

const requestPayout = () => {
    payoutForm.post(route('artisan.payout.request'));
};
</script>

<template>
    <Head :title="t('earn_head_title')" />

    <div class="min-h-screen bg-[#04080C] text-slate-100 pb-20">
        <!-- Top Nav -->
        <header class="border-b border-white/[0.08] bg-[#070D12]/80 backdrop-blur-xl px-4 sm:px-6 lg:px-8 py-4">
            <div class="max-w-7xl mx-auto flex items-center justify-between">
                <Link :href="route('artisan.dashboard')">
                    <ApplicationLogo size="sm" />
                </Link>
                <Link :href="route('artisan.dashboard')" class="text-xs font-semibold text-slate-400 hover:text-white">
                    ← {{ t('earn_nav_dashboard') }}
                </Link>
            </div>
        </header>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 space-y-8">
            <div>
                <h1 class="text-2xl font-extrabold text-white font-display">{{ t('earn_title') }}</h1>
                <p class="text-xs text-slate-400 mt-0.5">{{ t('earn_subtitle') }}</p>
            </div>

            <!-- Balance Cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Available Balance -->
                <div class="p-8 rounded-3xl glass-panel border border-emerald-500/30 flex flex-col justify-between">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-emerald-400 block mb-1">{{ t('earn_available_label') }}</span>
                        <div class="text-4xl font-extrabold text-white font-display">
                            €{{ availableBalance }}.00
                        </div>
                        <p class="text-xs text-slate-400 mt-2">{{ t('earn_available_desc') }}</p>
                    </div>

                    <div class="mt-6">
                        <button
                            type="button"
                            @click="requestPayout"
                            :disabled="availableBalance < 20 || payoutForm.processing"
                            class="w-full py-3.5 rounded-xl font-bold text-xs text-white bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-600 transition-all flex items-center justify-center gap-2 shadow-lg shadow-emerald-500/20 disabled:opacity-40"
                        >
                            <CreditCard class="w-4 h-4" />
                            <span>{{ payoutForm.processing ? t('earn_btn_processing') : t('earn_btn_withdraw') }}</span>
                        </button>
                        <span class="text-[10px] text-slate-500 block text-center mt-1.5">{{ t('earn_min_withdrawal') }}</span>
                    </div>
                </div>

                <!-- Payment Protection Pending -->
                <div class="p-8 rounded-3xl glass-panel border border-brand-orange-500/30 flex flex-col justify-between">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-brand-orange-400 block mb-1">{{ t('earn_held_label') }}</span>
                        <div class="text-4xl font-extrabold text-brand-orange-400 font-display">
                            €{{ escrowPending }}.00
                        </div>
                        <p class="text-xs text-slate-400 mt-2">{{ t('earn_held_desc') }}</p>
                    </div>
                    <div class="mt-6 p-3 rounded-xl bg-white/[0.03] text-xs text-slate-300 flex items-center gap-2">
                        <Lock class="w-4 h-4 text-brand-orange-400 flex-shrink-0" />
                        <span>{{ t('earn_held_note') }}</span>
                    </div>
                </div>

                <!-- Lifetime Earnings -->
                <div class="p-8 rounded-3xl glass-panel border border-white/10 flex flex-col justify-between">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-400 block mb-1">{{ t('earn_lifetime_label') }}</span>
                        <div class="text-4xl font-extrabold text-white font-display">
                            €{{ totalEarnings }}.00
                        </div>
                        <p class="text-xs text-slate-400 mt-2">{{ t('earn_lifetime_desc') }}</p>
                    </div>
                    <div class="mt-6 flex items-center gap-1.5 text-xs text-brand-teal-300 font-semibold">
                        <ShieldCheck class="w-4 h-4 text-brand-cyan" />
                        <span>{{ t('earn_escrow_badge') }}</span>
                    </div>
                </div>
            </div>

            <!-- Stripe Connect Payout Account Setup -->
            <div class="p-6 sm:p-8 rounded-3xl glass-panel border border-white/10 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h3 class="text-base font-bold text-white font-display">{{ t('earn_connect_title') }}</h3>
                        <p class="text-xs text-slate-400 mt-0.5">{{ t('earn_connect_desc') }}</p>
                    </div>
                    <span
                        :class="stripeConnected ? 'bg-emerald-500/15 border-emerald-500/30 text-emerald-400' : 'bg-amber-500/15 border-amber-500/30 text-amber-300'"
                        class="px-3 py-1 rounded-full text-[11px] font-bold border w-max"
                    >
                        {{ stripeConnected ? t('earn_connect_connected') : t('earn_connect_not_linked') }}
                    </span>
                </div>

                <form @submit.prevent="savePayoutAccount" class="flex flex-col sm:flex-row gap-3">
                    <input
                        v-model="connectForm.stripe_connect_id"
                        type="text"
                        required
                        :placeholder="t('earn_connect_placeholder')"
                        class="flex-1 px-4 py-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white text-xs focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500"
                    />
                    <button
                        type="submit"
                        :disabled="connectForm.processing"
                        class="px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 transition-colors whitespace-nowrap"
                    >
                        {{ t('earn_connect_btn_save') }}
                    </button>
                </form>
                <p v-if="connectForm.errors.stripe_connect_id" class="text-[11px] text-rose-400">{{ connectForm.errors.stripe_connect_id }}</p>
            </div>

            <!-- Transactions Ledger -->
            <div class="p-8 rounded-3xl glass-panel border border-white/10 space-y-4">
                <h3 class="text-base font-bold text-white font-display">{{ t('earn_history_title') }}</h3>

                <div v-if="transactions.length > 0" class="space-y-2">
                    <div
                        v-for="tx in transactions"
                        :key="tx.id"
                        class="p-4 rounded-2xl bg-white/[0.03] border border-white/5 flex items-center justify-between text-xs"
                    >
                        <div>
                            <span class="font-bold text-white block">{{ txTypeLabel(tx.type) }}</span>
                            <span class="text-[10px] text-slate-400">{{ t('earn_tx_meta', { date: tx.date, status: txStatusLabel(tx.status) }) }}</span>
                        </div>
                        <span :class="['font-extrabold text-sm', tx.type === 'PAYOUT' ? 'text-amber-400' : 'text-emerald-400']">
                            {{ tx.type === 'PAYOUT' ? '-' : '+' }}€{{ tx.amount }}
                        </span>
                    </div>
                </div>

                <div v-else class="text-center py-8 text-xs text-slate-400">
                    {{ t('earn_empty_history') }}
                </div>
            </div>
        </div>
    </div>
</template>
