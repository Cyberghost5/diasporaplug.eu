<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import {
    ArrowLeft,
    User,
    Mail,
    Phone,
    ShieldCheck,
    Briefcase,
    Crown,
    Calendar,
    CreditCard,
    Clock,
    UserX,
    UserCheck,
    ExternalLink,
    Download,
    Eye,
    FileText,
    Globe,
    CheckCircle2,
    XCircle,
    Receipt
} from 'lucide-vue-next';

const props = defineProps({
    user: {
        type: Object,
        required: true,
    },
    activeSubscription: {
        type: Object,
        default: null,
    },
    subscriptions: {
        type: Array,
        default: () => [],
    },
    transactions: {
        type: Array,
        default: () => [],
    },
    bookings: {
        type: Array,
        default: () => [],
    },
    stats: {
        type: Object,
        default: () => ({
            total_spent_eur: 0,
            total_earned_eur: 0,
            bookings_count: 0,
            transactions_count: 0,
            subscriptions_count: 0,
        }),
    },
});

const toggleSuspension = () => {
    const actionText = props.user.is_suspended ? 're-activate' : 'suspend';
    if (confirm(`Are you sure you want to ${actionText} ${props.user.name}'s account?`)) {
        useForm({}).post(route('admin.users.toggle-suspension', props.user.id));
    }
};

const statusBadgeClass = (status) => {
    switch (status) {
        case 'ACTIVE':
        case 'SUCCEEDED':
        case 'COMPLETED':
        case 'APPROVED':
            return 'bg-emerald-500/15 border-emerald-500/30 text-emerald-300';
        case 'PENDING':
        case 'PENDING_ACCEPTANCE':
        case 'CONFIRMED':
        case 'PAST_DUE':
            return 'bg-amber-500/15 border-amber-500/30 text-amber-300';
        case 'CANCELED':
        case 'FAILED':
        case 'REJECTED':
        case 'REFUNDED':
            return 'bg-rose-500/15 border-rose-500/30 text-rose-300';
        default:
            return 'bg-white/10 border-white/15 text-slate-300';
    }
};
</script>

<template>
    <AdminLayout :title="`User: ${user.name}`">
        <div class="space-y-6">
            <!-- Top Bar -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <Link
                    :href="route('admin.users')"
                    class="inline-flex items-center gap-2 text-xs font-semibold text-slate-300 hover:text-white transition-colors"
                >
                    <ArrowLeft class="w-4 h-4 text-amber-400" />
                    <span>Back to User Directory</span>
                </Link>

                <div class="flex items-center gap-2">
                    <Link
                        v-if="user.artisan_profile?.slug"
                        :href="route('artisan.show', user.artisan_profile.slug)"
                        class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-white/[0.05] hover:bg-white/[0.1] border border-white/10 text-slate-200 inline-flex items-center gap-1.5"
                    >
                        <span>View Storefront</span>
                        <ExternalLink class="w-3.5 h-3.5" />
                    </Link>

                    <button
                        v-if="user.role !== 'ADMIN'"
                        type="button"
                        @click="toggleSuspension"
                        :class="[
                            'px-4 py-2 rounded-xl text-xs font-bold transition-colors inline-flex items-center gap-1.5',
                            user.is_suspended
                                ? 'bg-emerald-600/20 text-emerald-400 hover:bg-emerald-600/30 border border-emerald-500/30'
                                : 'bg-rose-600/20 text-rose-400 hover:bg-rose-600/30 border border-rose-500/30'
                        ]"
                    >
                        <UserCheck v-if="user.is_suspended" class="w-3.5 h-3.5" />
                        <UserX v-else class="w-3.5 h-3.5" />
                        <span>{{ user.is_suspended ? 'Re-activate User' : 'Suspend User' }}</span>
                    </button>
                </div>
            </div>

            <!-- Profile Header Card -->
            <div class="p-6 rounded-3xl bg-[#070D12] border border-white/10 shadow-2xl">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                    <div class="flex items-start sm:items-center gap-4">
                        <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-brand-orange-500/30 to-brand-teal-500/30 border border-white/15 flex items-center justify-center text-xl font-black text-white overflow-hidden flex-shrink-0">
                            <img v-if="user.avatar_url" :src="user.avatar_url" :alt="user.name" class="w-full h-full object-cover" />
                            <span v-else>{{ user.name.charAt(0) }}</span>
                        </div>
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h1 class="text-xl font-black text-white font-display">{{ user.name }}</h1>
                                <span
                                    :class="[
                                        'px-2.5 py-0.5 rounded-full text-[10px] font-bold border inline-flex items-center gap-1',
                                        user.role === 'ADMIN' ? 'bg-amber-500/15 border-amber-500/30 text-amber-300' :
                                        user.role === 'ARTISAN' ? 'bg-brand-teal-500/15 border-brand-teal-500/30 text-brand-teal-300' :
                                        'bg-white/10 border-white/15 text-slate-300'
                                    ]"
                                >
                                    <Briefcase v-if="user.role === 'ARTISAN'" class="w-3 h-3" />
                                    <ShieldCheck v-else-if="user.role === 'ADMIN'" class="w-3 h-3" />
                                    <User v-else class="w-3 h-3" />
                                    <span>{{ user.role }}</span>
                                </span>
                                <span
                                    :class="[
                                        'px-2.5 py-0.5 rounded-full text-[10px] font-bold border',
                                        user.is_suspended
                                            ? 'bg-rose-500/20 text-rose-300 border-rose-500/30'
                                            : 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30'
                                    ]"
                                >
                                    {{ user.is_suspended ? 'Suspended' : 'Active Account' }}
                                </span>
                            </div>

                            <div class="flex flex-wrap items-center gap-x-5 gap-y-1 text-xs text-slate-400 pt-1">
                                <span class="inline-flex items-center gap-1.5">
                                    <Mail class="w-3.5 h-3.5 text-slate-500" />
                                    <span>{{ user.email }}</span>
                                </span>
                                <span v-if="user.phone" class="inline-flex items-center gap-1.5">
                                    <Phone class="w-3.5 h-3.5 text-slate-500" />
                                    <span>{{ user.phone }}</span>
                                </span>
                                <span class="inline-flex items-center gap-1.5">
                                    <Globe class="w-3.5 h-3.5 text-slate-500" />
                                    <span>{{ user.preferred_currency }} &bull; Locale: {{ user.preferred_locale || 'Auto' }}</span>
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-[11px] bg-white/[0.02] border border-white/[0.06] rounded-2xl p-3.5">
                        <div>
                            <span class="text-slate-500 block">Joined</span>
                            <span class="font-semibold text-white">{{ user.created_at }}</span>
                        </div>
                        <div>
                            <span class="text-slate-500 block">Auth Method</span>
                            <span class="font-semibold text-white">{{ user.oauth_provider || 'EMAIL' }}</span>
                        </div>
                        <div>
                            <span class="text-slate-500 block">Email Verification</span>
                            <span v-if="user.email_verified_at" class="font-semibold text-emerald-400 inline-flex items-center gap-1">
                                <CheckCircle2 class="w-3 h-3" /> Verified
                            </span>
                            <span v-else class="font-semibold text-amber-400 inline-flex items-center gap-1">
                                <XCircle class="w-3 h-3" /> Unverified
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Financial & Subscription KPI Summary -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="p-4 rounded-2xl bg-[#070D12] border border-white/10">
                    <div class="flex items-center justify-between text-xs text-slate-400 mb-2">
                        <span>Current Plan</span>
                        <Crown class="w-4 h-4 text-brand-orange-400" />
                    </div>
                    <div class="text-lg font-black text-white">
                        {{ activeSubscription ? activeSubscription.tier_name : 'Free Access' }}
                    </div>
                    <div v-if="activeSubscription" class="text-[11px] text-amber-300 mt-1 flex items-center gap-1">
                        <Clock class="w-3.5 h-3.5" />
                        <span v-if="activeSubscription.current_period_end_date">
                            Expires {{ activeSubscription.current_period_end_date }}
                            <template v-if="activeSubscription.days_remaining !== null">
                                ({{ activeSubscription.days_remaining }}d left)
                            </template>
                        </span>
                        <span v-else>No expiration date set</span>
                    </div>
                    <div v-else class="text-[11px] text-slate-500 mt-1">
                        No active paid subscription
                    </div>
                </div>

                <div class="p-4 rounded-2xl bg-[#070D12] border border-white/10">
                    <div class="flex items-center justify-between text-xs text-slate-400 mb-2">
                        <span>Total Spent (Client)</span>
                        <CreditCard class="w-4 h-4 text-brand-cyan-400" />
                    </div>
                    <div class="text-lg font-black text-white">&euro;{{ stats.total_spent_eur }}</div>
                    <div class="text-[11px] text-slate-400 mt-1">{{ stats.bookings_count }} booking(s) total</div>
                </div>

                <div class="p-4 rounded-2xl bg-[#070D12] border border-white/10">
                    <div class="flex items-center justify-between text-xs text-slate-400 mb-2">
                        <span>Total Earned (Artisan)</span>
                        <Briefcase class="w-4 h-4 text-emerald-400" />
                    </div>
                    <div class="text-lg font-black text-white">&euro;{{ stats.total_earned_eur }}</div>
                    <div class="text-[11px] text-slate-400 mt-1">Completed &amp; payout transfers</div>
                </div>

                <div class="p-4 rounded-2xl bg-[#070D12] border border-white/10">
                    <div class="flex items-center justify-between text-xs text-slate-400 mb-2">
                        <span>Transactions Recorded</span>
                        <Receipt class="w-4 h-4 text-brand-teal-400" />
                    </div>
                    <div class="text-lg font-black text-white">{{ stats.transactions_count }}</div>
                    <div class="text-[11px] text-slate-400 mt-1">{{ stats.subscriptions_count }} subscription record(s)</div>
                </div>
            </div>

            <!-- Subscriptions & Expiration History -->
            <div class="bg-[#070D12] border border-white/10 rounded-3xl overflow-hidden shadow-2xl">
                <div class="px-6 py-4 border-b border-white/[0.08] flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <Crown class="w-4 h-4 text-brand-orange-400" />
                        <h2 class="text-sm font-black text-white">Subscriptions &amp; Expiration History</h2>
                    </div>
                    <span class="text-[11px] text-slate-400">{{ subscriptions.length }} record(s)</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-white/[0.08] text-slate-400 text-[11px] bg-white/[0.01]">
                                <th class="p-4 font-semibold">Plan / Tier</th>
                                <th class="p-4 font-semibold">Interval &amp; Price</th>
                                <th class="p-4 font-semibold">Gateway &amp; Ref</th>
                                <th class="p-4 font-semibold">Started</th>
                                <th class="p-4 font-semibold">Expiration Date</th>
                                <th class="p-4 font-semibold">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/[0.05]">
                            <tr v-if="subscriptions.length === 0">
                                <td colspan="6" class="p-6 text-center text-slate-500">
                                    No subscription records found for this user.
                                </td>
                            </tr>
                            <tr v-for="sub in subscriptions" :key="sub.id" class="hover:bg-white/[0.02]">
                                <td class="p-4">
                                    <div class="font-bold text-white">{{ sub.tier_name }}</div>
                                    <div class="text-[10px] font-mono text-slate-500">{{ sub.tier }}</div>
                                </td>
                                <td class="p-4">
                                    <span class="font-semibold text-white">
                                        {{ sub.plan_price_eur !== null ? `€${sub.plan_price_eur}` : '—' }}
                                    </span>
                                    <span class="text-slate-400 ml-1">/ {{ sub.plan_interval }}</span>
                                </td>
                                <td class="p-4">
                                    <div class="font-semibold text-slate-200">{{ sub.gateway }}</div>
                                    <div class="text-[10px] font-mono text-slate-500 truncate max-w-[180px]" :title="sub.stripe_subscription_id">
                                        {{ sub.stripe_subscription_id }}
                                    </div>
                                </td>
                                <td class="p-4 text-slate-300 text-[11px]">
                                    {{ sub.current_period_start || sub.created_at }}
                                </td>
                                <td class="p-4">
                                    <div v-if="sub.current_period_end" class="space-y-0.5">
                                        <div class="font-semibold text-white">{{ sub.current_period_end }}</div>
                                        <div :class="['text-[10px]', sub.is_expired ? 'text-rose-400' : 'text-emerald-400']">
                                            {{ sub.current_period_end_human }}
                                        </div>
                                    </div>
                                    <span v-else class="text-slate-500">&mdash;</span>
                                </td>
                                <td class="p-4">
                                    <span :class="['px-2.5 py-0.5 rounded-full text-[10px] font-bold border', statusBadgeClass(sub.status)]">
                                        {{ sub.status }}
                                    </span>
                                    <div v-if="sub.canceled_at" class="text-[10px] text-rose-400 mt-1">
                                        Canceled: {{ sub.canceled_at }}
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Financial Transactions Table -->
            <div class="bg-[#070D12] border border-white/10 rounded-3xl overflow-hidden shadow-2xl">
                <div class="px-6 py-4 border-b border-white/[0.08] flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <Receipt class="w-4 h-4 text-brand-teal-400" />
                        <h2 class="text-sm font-black text-white">Transactions Ledger</h2>
                    </div>
                    <span class="text-[11px] text-slate-400">Showing latest {{ transactions.length }} transaction(s)</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-white/[0.08] text-slate-400 text-[11px] bg-white/[0.01]">
                                <th class="p-4 font-semibold">Type</th>
                                <th class="p-4 font-semibold">Amount</th>
                                <th class="p-4 font-semibold">Booking &amp; Counterparty</th>
                                <th class="p-4 font-semibold">Gateway Ref</th>
                                <th class="p-4 font-semibold">Status</th>
                                <th class="p-4 font-semibold">Date</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/[0.05]">
                            <tr v-if="transactions.length === 0">
                                <td colspan="6" class="p-6 text-center text-slate-500">
                                    No transactions recorded for this user.
                                </td>
                            </tr>
                            <tr v-for="tx in transactions" :key="tx.id" class="hover:bg-white/[0.02]">
                                <td class="p-4 font-bold text-white">{{ tx.type }}</td>
                                <td class="p-4 font-extrabold text-brand-cyan-300">
                                    {{ tx.currency }} {{ tx.amount }}
                                </td>
                                <td class="p-4">
                                    <div v-if="tx.booking_reference" class="font-semibold text-white">
                                        #{{ tx.booking_reference }}
                                        <span v-if="tx.counterparty" class="text-slate-400 font-normal">&bull; {{ tx.counterparty }}</span>
                                    </div>
                                    <div v-if="tx.service_title" class="text-[11px] text-slate-400">{{ tx.service_title }}</div>
                                    <span v-if="!tx.booking_reference" class="text-slate-500">Direct Payout / Account Tx</span>
                                </td>
                                <td class="p-4">
                                    <div class="text-slate-200 font-semibold">{{ tx.gateway }}</div>
                                    <div class="text-[10px] font-mono text-slate-500 truncate max-w-[180px]" :title="tx.gateway_reference">
                                        {{ tx.gateway_reference || '—' }}
                                    </div>
                                </td>
                                <td class="p-4">
                                    <span :class="['px-2.5 py-0.5 rounded-full text-[10px] font-bold border', statusBadgeClass(tx.status)]">
                                        {{ tx.status }}
                                    </span>
                                </td>
                                <td class="p-4 text-slate-400 text-[11px]">{{ tx.created_at }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Artisan Storefront & KYC Documents (if artisan) -->
            <div v-if="user.artisan_profile" class="bg-[#070D12] border border-white/10 rounded-3xl p-6 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-white/[0.08] pb-4">
                    <div>
                        <h2 class="text-sm font-black text-white flex items-center gap-2">
                            <Briefcase class="w-4 h-4 text-brand-teal-400" />
                            <span>Artisan Storefront &amp; KYC Documents</span>
                        </h2>
                        <p class="text-xs text-slate-400 mt-0.5">
                            {{ user.artisan_profile.business_name }} &bull; {{ user.artisan_profile.city }}, {{ user.artisan_profile.country }}
                        </p>
                    </div>
                    <span :class="['px-2.5 py-1 rounded-full text-[10px] font-bold border self-start sm:self-auto', statusBadgeClass(user.artisan_profile.kyc_status)]">
                        KYC: {{ user.artisan_profile.kyc_status }}
                    </span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div
                        v-for="docEntry in [
                            { label: 'Government ID / Passport', doc: user.artisan_profile.kyc_id_document },
                            { label: 'Proof of EU Address', doc: user.artisan_profile.kyc_address_document },
                        ]"
                        :key="docEntry.label"
                        class="p-4 rounded-2xl bg-white/[0.03] border border-white/10 flex items-center justify-between gap-3"
                    >
                        <div class="min-w-0">
                            <div class="text-xs font-bold text-white flex items-center gap-1.5">
                                <FileText class="w-3.5 h-3.5 text-brand-orange-400" />
                                <span>{{ docEntry.label }}</span>
                            </div>
                            <div class="text-[11px] text-slate-400 font-mono truncate mt-1">
                                {{ docEntry.doc ? docEntry.doc.name : 'Not uploaded' }}
                            </div>
                        </div>

                        <div v-if="docEntry.doc && docEntry.doc.exists" class="flex items-center gap-1.5 flex-shrink-0">
                            <a
                                :href="docEntry.doc.view_url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="p-2 rounded-xl bg-white/[0.06] hover:bg-white/[0.12] text-slate-200 transition-colors"
                                title="View Document"
                            >
                                <Eye class="w-3.5 h-3.5" />
                            </a>
                            <a
                                :href="docEntry.doc.download_url"
                                class="p-2 rounded-xl bg-brand-teal-600/25 hover:bg-brand-teal-600/40 text-brand-teal-200 transition-colors"
                                title="Download Document"
                            >
                                <Download class="w-3.5 h-3.5" />
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bookings History -->
            <div class="bg-[#070D12] border border-white/10 rounded-3xl overflow-hidden shadow-2xl">
                <div class="px-6 py-4 border-b border-white/[0.08] flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <Calendar class="w-4 h-4 text-amber-400" />
                        <h2 class="text-sm font-black text-white">Recent Bookings</h2>
                    </div>
                    <span class="text-[11px] text-slate-400">{{ bookings.length }} booking(s)</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-white/[0.08] text-slate-400 text-[11px] bg-white/[0.01]">
                                <th class="p-4 font-semibold">Reference</th>
                                <th class="p-4 font-semibold">Role</th>
                                <th class="p-4 font-semibold">Service &amp; Counterparty</th>
                                <th class="p-4 font-semibold">Scheduled</th>
                                <th class="p-4 font-semibold">Total</th>
                                <th class="p-4 font-semibold">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/[0.05]">
                            <tr v-if="bookings.length === 0">
                                <td colspan="6" class="p-6 text-center text-slate-500">
                                    No bookings associated with this user.
                                </td>
                            </tr>
                            <tr v-for="b in bookings" :key="b.id" class="hover:bg-white/[0.02]">
                                <td class="p-4 font-mono font-bold text-white">#{{ b.reference }}</td>
                                <td class="p-4 text-slate-300">{{ b.role_in_booking }}</td>
                                <td class="p-4">
                                    <div class="font-semibold text-white">{{ b.service_title }}</div>
                                    <div class="text-[11px] text-slate-400">{{ b.counterparty }}</div>
                                </td>
                                <td class="p-4 text-slate-300 text-[11px]">{{ b.scheduled_start_at || b.created_at }}</td>
                                <td class="p-4 font-bold text-white">{{ b.currency }} {{ b.total_amount }}</td>
                                <td class="p-4">
                                    <span :class="['px-2.5 py-0.5 rounded-full text-[10px] font-bold border', statusBadgeClass(b.status)]">
                                        {{ b.status }}
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
