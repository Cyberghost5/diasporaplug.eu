<script setup>
import { computed, ref, watch } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { useLocale } from '@/composables/useLocale';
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
    EyeOff,
    FileText,
    Globe,
    CheckCircle2,
    XCircle,
    Receipt,
    LogIn
} from 'lucide-vue-next';

const { t, tStatus, tCategory } = useLocale();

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
    const message = props.user.is_suspended
        ? t('adm_ushow_confirm_reactivate', { name: props.user.name })
        : t('adm_ushow_confirm_suspend', { name: props.user.name });
    if (confirm(message)) {
        useForm({}).post(route('admin.users.toggle-suspension', props.user.id));
    }
};

const toggleDirectory = () => {
    if (!props.user.artisan_profile) return;
    const message = props.user.artisan_profile.is_active
        ? t('adm_kyc_confirm_hide_dir', { name: props.user.artisan_profile.business_name })
        : t('adm_kyc_confirm_show_dir', { name: props.user.artisan_profile.business_name });
    if (confirm(message)) {
        useForm({}).post(route('admin.users.toggle-directory', props.user.id), {
            preserveScroll: true,
        });
    }
};

const impersonateUser = () => {
    if (confirm(t('adm_usr_confirm_impersonate', { name: props.user.name }))) {
        router.post(route('admin.users.impersonate', props.user.id));
    }
};

const showTierEditor = ref(false);
const tierForm = useForm({
    tier: props.activeSubscription?.tier || 'FREE_ACCESS',
    plan_interval: props.activeSubscription?.plan_interval || 'MONTHLY',
    duration_preset: '1_MONTH',
    custom_expires_at: '',
});

watch(
    () => props.activeSubscription,
    (sub) => {
        tierForm.tier = sub?.tier || 'FREE_ACCESS';
        tierForm.plan_interval = sub?.plan_interval || 'MONTHLY';
    }
);

const tomorrowDate = computed(() => {
    const d = new Date();
    d.setDate(d.getDate() + 1);
    return d.toISOString().split('T')[0];
});

const submitMembershipTier = () => {
    tierForm.post(route('admin.users.subscription.update', props.user.id), {
        preserveScroll: true,
        onSuccess: () => {
            showTierEditor.value = false;
        },
    });
};

const roleLabel = (role) => {
    if (role === 'ADMIN') return t('adm_ushow_role_admin');
    if (role === 'ARTISAN') return t('adm_ushow_role_artisan');
    if (role === 'CLIENT') return t('adm_ushow_role_client');
    return tStatus(role);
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
    <AdminLayout :title="t('adm_ushow_title', { name: user.name })">
        <div class="space-y-6">
            <!-- Top Bar -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <Link
                    :href="route('admin.users')"
                    class="inline-flex items-center gap-2 text-xs font-semibold text-slate-300 hover:text-white transition-colors"
                >
                    <ArrowLeft class="w-4 h-4 text-amber-400" />
                    <span>{{ t('adm_ushow_back') }}</span>
                </Link>

                <div class="flex items-center gap-2">
                    <Link
                        v-if="user.artisan_profile?.slug"
                        :href="route('artisan.show', user.artisan_profile.slug)"
                        class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-white/[0.05] hover:bg-white/[0.1] border border-white/10 text-slate-200 inline-flex items-center gap-1.5"
                    >
                        <span>{{ t('adm_ushow_view_storefront') }}</span>
                        <ExternalLink class="w-3.5 h-3.5" />
                    </Link>

                    <button
                        v-if="user.role !== 'ADMIN'"
                        type="button"
                        @click="impersonateUser"
                        class="px-4 py-2 rounded-xl text-xs font-bold bg-amber-500/15 hover:bg-amber-500/25 border border-amber-500/30 text-amber-300 transition-colors inline-flex items-center gap-1.5"
                    >
                        <LogIn class="w-3.5 h-3.5" />
                        <span>{{ t('adm_usr_impersonate') }}</span>
                    </button>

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
                        <span>{{ user.is_suspended ? t('adm_ushow_reactivate_user') : t('adm_ushow_suspend_user') }}</span>
                    </button>
                </div>
            </div>

            <div
                v-if="$page.props.flash?.status"
                class="p-4 rounded-2xl bg-emerald-500/15 border border-emerald-500/30 text-xs font-semibold text-emerald-300"
            >
                {{ $page.props.flash.status }}
            </div>

            <!-- Profile Header Card -->
            <div class="p-6 rounded-3xl bg-[#070D12] border border-white/10 shadow-2xl">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                    <div class="flex items-start sm:items-center gap-4">
                        <div class="w-16 h-16 rounded-2xl border border-white/15 overflow-hidden flex-shrink-0">
                            <UserAvatar
                                :src="user.avatar_url"
                                :name="user.name"
                                text-class="text-xl"
                            />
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
                                    <span>{{ roleLabel(user.role) }}</span>
                                </span>
                                <span
                                    :class="[
                                        'px-2.5 py-0.5 rounded-full text-[10px] font-bold border',
                                        user.is_suspended
                                            ? 'bg-rose-500/20 text-rose-300 border-rose-500/30'
                                            : 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30'
                                    ]"
                                >
                                    {{ user.is_suspended ? t('adm_ushow_status_suspended') : t('adm_ushow_status_active') }}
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
                                    <span>{{ user.preferred_currency }} &bull; {{ t('adm_ushow_locale_label', { locale: user.preferred_locale || t('adm_ushow_locale_auto') }) }}</span>
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-[11px] bg-white/[0.02] border border-white/[0.06] rounded-2xl p-3.5">
                        <div>
                            <span class="text-slate-500 block">{{ t('adm_ushow_joined') }}</span>
                            <span class="font-semibold text-white">{{ user.created_at }}</span>
                        </div>
                        <div>
                            <span class="text-slate-500 block">{{ t('adm_ushow_auth_method') }}</span>
                            <span class="font-semibold text-white">{{ user.oauth_provider || t('adm_ushow_auth_email') }}</span>
                        </div>
                        <div>
                            <span class="text-slate-500 block">{{ t('adm_ushow_email_verification') }}</span>
                            <span v-if="user.email_verified_at" class="font-semibold text-emerald-400 inline-flex items-center gap-1">
                                <CheckCircle2 class="w-3 h-3" /> {{ t('adm_ushow_verified') }}
                            </span>
                            <span v-else class="font-semibold text-amber-400 inline-flex items-center gap-1">
                                <XCircle class="w-3 h-3" /> {{ t('adm_ushow_unverified') }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Financial & Subscription KPI Summary -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="p-4 rounded-2xl bg-[#070D12] border border-white/10">
                    <div class="flex items-center justify-between text-xs text-slate-400 mb-2">
                        <span>{{ t('adm_ushow_current_plan') }}</span>
                        <Crown class="w-4 h-4 text-brand-orange-400" />
                    </div>
                    <div class="text-lg font-black text-white">
                        {{ activeSubscription ? activeSubscription.tier_name : t('adm_ushow_free_access') }}
                    </div>
                    <div v-if="activeSubscription" class="text-[11px] text-amber-300 mt-1 flex items-center gap-1">
                        <Clock class="w-3.5 h-3.5" />
                        <span v-if="activeSubscription.current_period_end_date">
                            {{ t('adm_ushow_expires_on', { date: activeSubscription.current_period_end_date }) }}
                            <template v-if="activeSubscription.days_remaining !== null">
                                ({{ t('adm_ushow_days_left', { days: activeSubscription.days_remaining }) }})
                            </template>
                        </span>
                        <span v-else>{{ t('adm_ushow_no_expiration') }}</span>
                    </div>
                    <div v-else class="text-[11px] text-slate-500 mt-1">
                        {{ t('adm_ushow_no_active_sub') }}
                    </div>
                </div>

                <div class="p-4 rounded-2xl bg-[#070D12] border border-white/10">
                    <div class="flex items-center justify-between text-xs text-slate-400 mb-2">
                        <span>{{ t('adm_ushow_total_spent') }}</span>
                        <CreditCard class="w-4 h-4 text-brand-cyan-400" />
                    </div>
                    <div class="text-lg font-black text-white">&euro;{{ stats.total_spent_eur }}</div>
                    <div class="text-[11px] text-slate-400 mt-1">{{ t('adm_ushow_bookings_total', { count: stats.bookings_count }) }}</div>
                </div>

                <div class="p-4 rounded-2xl bg-[#070D12] border border-white/10">
                    <div class="flex items-center justify-between text-xs text-slate-400 mb-2">
                        <span>{{ t('adm_ushow_total_earned') }}</span>
                        <Briefcase class="w-4 h-4 text-emerald-400" />
                    </div>
                    <div class="text-lg font-black text-white">&euro;{{ stats.total_earned_eur }}</div>
                    <div class="text-[11px] text-slate-400 mt-1">{{ t('adm_ushow_earned_sub') }}</div>
                </div>

                <div class="p-4 rounded-2xl bg-[#070D12] border border-white/10">
                    <div class="flex items-center justify-between text-xs text-slate-400 mb-2">
                        <span>{{ t('adm_ushow_tx_recorded') }}</span>
                        <Receipt class="w-4 h-4 text-brand-teal-400" />
                    </div>
                    <div class="text-lg font-black text-white">{{ stats.transactions_count }}</div>
                    <div class="text-[11px] text-slate-400 mt-1">{{ t('adm_ushow_sub_records', { count: stats.subscriptions_count }) }}</div>
                </div>
            </div>

            <!-- Subscriptions & Expiration History -->
            <div class="bg-[#070D12] border border-white/10 rounded-3xl overflow-hidden shadow-2xl">
                <div class="px-6 py-4 border-b border-white/[0.08] flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-2">
                        <Crown class="w-4 h-4 text-brand-orange-400" />
                        <h2 class="text-sm font-black text-white">{{ t('adm_ushow_sub_history') }}</h2>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-[11px] text-slate-400">{{ t('adm_ushow_records_count', { count: subscriptions.length }) }}</span>
                        <button
                            type="button"
                            @click="showTierEditor = !showTierEditor"
                            class="px-3 py-1.5 rounded-xl text-xs font-bold bg-amber-500/15 hover:bg-amber-500/25 border border-amber-500/30 text-amber-300 transition-colors"
                        >
                            {{ showTierEditor ? t('adm_ushow_tier_cancel_btn') : t('adm_ushow_tier_edit_btn') }}
                        </button>
                    </div>
                </div>

                <!-- Manual Membership Tier Assignment Panel -->
                <form
                    v-if="showTierEditor"
                    @submit.prevent="submitMembershipTier"
                    class="px-6 py-5 border-b border-white/[0.08] bg-amber-500/[0.04] space-y-4"
                >
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1.5">
                                {{ t('adm_ushow_tier_label') }}
                            </label>
                            <select
                                v-model="tierForm.tier"
                                class="w-full px-3.5 py-2 rounded-xl bg-[#0B1117] border border-white/15 text-xs text-white font-semibold"
                            >
                                <option value="FREE_ACCESS">{{ t('adm_ushow_free_access') }}</option>
                                <option value="STANDARD_VENDOR">{{ t('adm_ushow_tier_standard') }}</option>
                                <option value="PRO_BUSINESS">{{ t('adm_ushow_tier_pro') }}</option>
                            </select>
                        </div>

                        <div v-if="tierForm.tier !== 'FREE_ACCESS'">
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1.5">
                                {{ t('adm_ushow_tier_interval') }}
                            </label>
                            <select
                                v-model="tierForm.plan_interval"
                                class="w-full px-3.5 py-2 rounded-xl bg-[#0B1117] border border-white/15 text-xs text-white font-semibold"
                            >
                                <option value="MONTHLY">{{ t('adm_ushow_interval_monthly') }}</option>
                                <option value="ANNUAL">{{ t('adm_ushow_interval_annual') }}</option>
                            </select>
                        </div>

                        <div v-if="tierForm.tier !== 'FREE_ACCESS'">
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1.5">
                                {{ t('adm_ushow_tier_duration') }}
                            </label>
                            <select
                                v-model="tierForm.duration_preset"
                                class="w-full px-3.5 py-2 rounded-xl bg-[#0B1117] border border-white/15 text-xs text-white font-semibold"
                            >
                                <option value="1_MONTH">{{ t('adm_ushow_dur_1m') }}</option>
                                <option value="3_MONTHS">{{ t('adm_ushow_dur_3m') }}</option>
                                <option value="1_YEAR">{{ t('adm_ushow_dur_1y') }}</option>
                                <option value="LIFETIME">{{ t('adm_ushow_dur_lifetime') }}</option>
                                <option value="CUSTOM">{{ t('adm_ushow_dur_custom') }}</option>
                            </select>
                        </div>

                        <div v-if="tierForm.tier !== 'FREE_ACCESS' && tierForm.duration_preset === 'CUSTOM'">
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1.5">
                                {{ t('adm_ushow_tier_custom_date') }}
                            </label>
                            <input
                                v-model="tierForm.custom_expires_at"
                                type="date"
                                :min="tomorrowDate"
                                required
                                class="w-full px-3.5 py-2 rounded-xl bg-[#0B1117] border border-white/15 text-xs text-white [color-scheme:dark]"
                            />
                        </div>
                    </div>

                    <div v-if="tierForm.errors.tier || tierForm.errors.custom_expires_at" class="text-xs text-rose-400">
                        {{ tierForm.errors.tier || tierForm.errors.custom_expires_at }}
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                        <p class="text-[11px] text-slate-400">
                            {{ t('adm_ushow_tier_note') }}
                        </p>
                        <button
                            type="submit"
                            :disabled="tierForm.processing"
                            class="px-4 py-2 rounded-xl text-xs font-extrabold bg-gradient-to-r from-brand-orange-500 to-amber-500 hover:from-brand-orange-600 text-white shadow-lg shadow-brand-orange-500/20 disabled:opacity-50"
                        >
                            {{ tierForm.processing ? t('adm_ushow_tier_saving') : t('adm_ushow_tier_save_btn') }}
                        </button>
                    </div>
                </form>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-white/[0.08] text-slate-400 text-[11px] bg-white/[0.01]">
                                <th class="p-4 font-semibold">{{ t('adm_ushow_sub_col_plan') }}</th>
                                <th class="p-4 font-semibold">{{ t('adm_ushow_sub_col_interval') }}</th>
                                <th class="p-4 font-semibold">{{ t('adm_ushow_sub_col_gateway') }}</th>
                                <th class="p-4 font-semibold">{{ t('adm_ushow_sub_col_started') }}</th>
                                <th class="p-4 font-semibold">{{ t('adm_ushow_sub_col_expiration') }}</th>
                                <th class="p-4 font-semibold">{{ t('adm_ushow_sub_col_status') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/[0.05]">
                            <tr v-if="subscriptions.length === 0">
                                <td colspan="6" class="p-6 text-center text-slate-500">
                                    {{ t('adm_ushow_sub_empty') }}
                                </td>
                            </tr>
                            <tr v-for="sub in subscriptions" :key="sub.id" class="hover:bg-white/[0.02]">
                                <td class="p-4">
                                    <div class="font-bold text-white">{{ sub.tier_name }}</div>
                                    <div class="text-[10px] font-mono text-slate-500">{{ sub.tier }}</div>
                                </td>
                                <td class="p-4">
                                    <span class="font-semibold text-white">
                                        {{ sub.plan_price_eur !== null ? `€${sub.plan_price_eur}` : '-' }}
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
                                        {{ tStatus(sub.status) }}
                                    </span>
                                    <div v-if="sub.canceled_at" class="text-[10px] text-rose-400 mt-1">
                                        {{ t('adm_ushow_canceled_at', { date: sub.canceled_at }) }}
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
                        <h2 class="text-sm font-black text-white">{{ t('adm_ushow_tx_ledger') }}</h2>
                    </div>
                    <span class="text-[11px] text-slate-400">{{ t('adm_ushow_tx_showing', { count: transactions.length }) }}</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-white/[0.08] text-slate-400 text-[11px] bg-white/[0.01]">
                                <th class="p-4 font-semibold">{{ t('adm_ushow_tx_col_type') }}</th>
                                <th class="p-4 font-semibold">{{ t('adm_ushow_tx_col_amount') }}</th>
                                <th class="p-4 font-semibold">{{ t('adm_ushow_tx_col_booking') }}</th>
                                <th class="p-4 font-semibold">{{ t('adm_ushow_tx_col_gateway') }}</th>
                                <th class="p-4 font-semibold">{{ t('adm_ushow_tx_col_status') }}</th>
                                <th class="p-4 font-semibold">{{ t('adm_ushow_tx_col_date') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/[0.05]">
                            <tr v-if="transactions.length === 0">
                                <td colspan="6" class="p-6 text-center text-slate-500">
                                    {{ t('adm_ushow_tx_empty') }}
                                </td>
                            </tr>
                            <tr v-for="tx in transactions" :key="tx.id" class="hover:bg-white/[0.02]">
                                <td class="p-4 font-bold text-white">{{ tStatus(tx.type) }}</td>
                                <td class="p-4 font-extrabold text-brand-cyan-300">
                                    {{ tx.currency }} {{ tx.amount }}
                                </td>
                                <td class="p-4">
                                    <div v-if="tx.booking_reference" class="font-semibold text-white">
                                        #{{ tx.booking_reference }}
                                        <span v-if="tx.counterparty" class="text-slate-400 font-normal">&bull; {{ tx.counterparty }}</span>
                                    </div>
                                    <div v-if="tx.service_title" class="text-[11px] text-slate-400">{{ tx.service_title }}</div>
                                    <span v-if="!tx.booking_reference" class="text-slate-500">{{ t('adm_ushow_direct_payout') }}</span>
                                </td>
                                <td class="p-4">
                                    <div class="text-slate-200 font-semibold">{{ tx.gateway }}</div>
                                    <div class="text-[10px] font-mono text-slate-500 truncate max-w-[180px]" :title="tx.gateway_reference">
                                        {{ tx.gateway_reference || '-' }}
                                    </div>
                                </td>
                                <td class="p-4">
                                    <span :class="['px-2.5 py-0.5 rounded-full text-[10px] font-bold border', statusBadgeClass(tx.status)]">
                                        {{ tStatus(tx.status) }}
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
                            <span>{{ t('adm_ushow_artisan_kyc_title') }}</span>
                        </h2>
                        <p class="text-xs text-slate-400 mt-0.5">
                            {{ user.artisan_profile.business_name }} &bull; {{ user.artisan_profile.city }}, {{ user.artisan_profile.country }}
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 self-start sm:self-auto">
                        <span :class="['px-2.5 py-1 rounded-full text-[10px] font-bold border whitespace-nowrap shrink-0', statusBadgeClass(user.artisan_profile.kyc_status)]">
                            {{ t('adm_ushow_kyc_badge', { status: tStatus(user.artisan_profile.kyc_status) }) }}
                        </span>

                        <span
                            :class="[
                                'px-2.5 py-1 rounded-full text-[10px] font-bold border whitespace-nowrap shrink-0',
                                user.artisan_profile.is_active && user.artisan_profile.kyc_status === 'APPROVED' && !user.is_suspended
                                    ? 'bg-brand-teal-500/15 border-brand-teal-500/30 text-brand-teal-300'
                                    : !user.artisan_profile.is_active
                                        ? 'bg-rose-500/15 border-rose-500/30 text-rose-300'
                                        : 'bg-white/10 border-white/15 text-slate-400'
                            ]"
                        >
                            {{
                                user.artisan_profile.is_active && user.artisan_profile.kyc_status === 'APPROVED' && !user.is_suspended
                                    ? t('adm_kyc_dir_listed')
                                    : !user.artisan_profile.is_active
                                        ? t('adm_kyc_dir_hidden')
                                        : t('adm_kyc_dir_unverified')
                            }}
                        </span>

                        <button
                            type="button"
                            @click="toggleDirectory"
                            :class="[
                                'px-3 py-1.5 rounded-xl text-[11px] font-bold border transition-colors inline-flex items-center gap-1.5 whitespace-nowrap shrink-0',
                                user.artisan_profile.is_active
                                    ? 'bg-rose-600/15 hover:bg-rose-600/25 border-rose-500/30 text-rose-300'
                                    : 'bg-brand-teal-500/15 hover:bg-brand-teal-500/25 border-brand-teal-500/30 text-brand-teal-300'
                            ]"
                        >
                            <EyeOff v-if="user.artisan_profile.is_active" class="w-3.5 h-3.5 shrink-0" />
                            <Eye v-else class="w-3.5 h-3.5 shrink-0" />
                            <span>{{ user.artisan_profile.is_active ? t('adm_ushow_hide_explore') : t('adm_ushow_show_explore') }}</span>
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div
                        v-for="docEntry in [
                            { label: t('adm_ushow_doc_id'), doc: user.artisan_profile.kyc_id_document },
                            { label: t('adm_ushow_doc_addr'), doc: user.artisan_profile.kyc_address_document },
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
                                {{ docEntry.doc ? docEntry.doc.name : t('adm_ushow_not_uploaded') }}
                            </div>
                        </div>

                        <div v-if="docEntry.doc && docEntry.doc.exists" class="flex items-center gap-1.5 flex-shrink-0">
                            <a
                                :href="docEntry.doc.view_url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="p-2 rounded-xl bg-white/[0.06] hover:bg-white/[0.12] text-slate-200 transition-colors"
                                :title="t('adm_ushow_view_doc')"
                            >
                                <Eye class="w-3.5 h-3.5" />
                            </a>
                            <a
                                :href="docEntry.doc.download_url"
                                class="p-2 rounded-xl bg-brand-teal-600/25 hover:bg-brand-teal-600/40 text-brand-teal-200 transition-colors"
                                :title="t('adm_ushow_download_doc')"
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
                        <h2 class="text-sm font-black text-white">{{ t('adm_ushow_bookings_title') }}</h2>
                    </div>
                    <span class="text-[11px] text-slate-400">{{ t('adm_ushow_bookings_count', { count: bookings.length }) }}</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-white/[0.08] text-slate-400 text-[11px] bg-white/[0.01]">
                                <th class="p-4 font-semibold">{{ t('adm_ushow_bk_col_ref') }}</th>
                                <th class="p-4 font-semibold">{{ t('adm_ushow_bk_col_role') }}</th>
                                <th class="p-4 font-semibold">{{ t('adm_ushow_bk_col_service') }}</th>
                                <th class="p-4 font-semibold">{{ t('adm_ushow_bk_col_scheduled') }}</th>
                                <th class="p-4 font-semibold">{{ t('adm_ushow_bk_col_total') }}</th>
                                <th class="p-4 font-semibold">{{ t('adm_ushow_bk_col_status') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/[0.05]">
                            <tr v-if="bookings.length === 0">
                                <td colspan="6" class="p-6 text-center text-slate-500">
                                    {{ t('adm_ushow_bk_empty') }}
                                </td>
                            </tr>
                            <tr v-for="b in bookings" :key="b.id" class="hover:bg-white/[0.02]">
                                <td class="p-4 font-mono font-bold text-white">#{{ b.reference }}</td>
                                <td class="p-4 text-slate-300">{{ tStatus(b.role_in_booking) }}</td>
                                <td class="p-4">
                                    <div class="font-semibold text-white">{{ b.service_title }}</div>
                                    <div class="text-[11px] text-slate-400">{{ b.counterparty }}</div>
                                </td>
                                <td class="p-4 text-slate-300 text-[11px]">{{ b.scheduled_start_at || b.created_at }}</td>
                                <td class="p-4 font-bold text-white">{{ b.currency }} {{ b.total_amount }}</td>
                                <td class="p-4">
                                    <span :class="['px-2.5 py-0.5 rounded-full text-[10px] font-bold border', statusBadgeClass(b.status)]">
                                        {{ tStatus(b.status) }}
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
