<script setup>
import { ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { useLocale } from '@/composables/useLocale';
import {
    Link2,
    Copy,
    Check,
    Users,
    Briefcase,
    MousePointerClick,
    Coins,
    Clock,
    CheckCircle2,
    BadgeEuro,
    Sparkles
} from 'lucide-vue-next';

const { t, tStatus } = useLocale();

const referralRoleLabel = (role) => {
    if (role === 'ARTISAN') return t('aff_role_artisan');
    if (role === 'CLIENT') return t('aff_role_client');
    return role;
};

const referralStatusLabel = (status) => {
    const map = {
        PAID: t('aff_status_paid'),
        APPROVED: t('aff_status_approved'),
        PENDING: t('aff_status_pending'),
        REJECTED: t('aff_status_rejected'),
    };
    return tStatus(status, map[status] || String(status || '').replace(/_/g, ' '));
};

const conversionTriggerLabel = (trigger) => {
    const map = {
        EMAIL_VERIFIED: t('aff_trigger_email_verified'),
        KYC_APPROVED: t('aff_trigger_kyc_approved'),
        SUBSCRIPTION_PAID: t('aff_trigger_subscription_paid'),
        VENDOR_SUBSCRIPTION: t('aff_trigger_vendor_subscription'),
    };
    return map[trigger] || String(trigger || '').replace(/_/g, ' ');
};

const props = defineProps({
    affiliate: {
        type: Object,
        required: true,
    },
    stats: {
        type: Object,
        required: true,
    },
    referrals: {
        type: Array,
        default: () => [],
    },
});

const copiedKey = ref('');

const copyUrl = async (url, key) => {
    try {
        await navigator.clipboard.writeText(url);
        copiedKey.value = key;
        setTimeout(() => {
            if (copiedKey.value === key) copiedKey.value = '';
        }, 2000);
    } catch {
        // Fallback ignored in headless browsers
    }
};

const statusClass = (status) => {
    switch (status) {
        case 'PAID':
            return 'bg-emerald-500/15 border-emerald-500/30 text-emerald-300';
        case 'APPROVED':
            return 'bg-brand-cyan-500/15 border-brand-cyan-500/30 text-brand-cyan-300';
        case 'PENDING':
            return 'bg-amber-500/15 border-amber-500/30 text-amber-300';
        default:
            return 'bg-rose-500/15 border-rose-500/30 text-rose-300';
    }
};
</script>

<template>
    <Head :title="t('aff_head_title')" />

    <AuthenticatedLayout>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
            <!-- Hero Header -->
            <div class="p-6 sm:p-8 rounded-3xl bg-[#070D12] border border-white/10 shadow-2xl flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                <div class="space-y-2">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-brand-orange-500/15 border border-brand-orange-500/30 text-[11px] font-bold text-brand-orange-300">
                        <Sparkles class="w-3.5 h-3.5" />
                        <span>{{ t('aff_badge') }}</span>
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-black text-white font-display">
                        {{ t('aff_hero_title') }}
                    </h1>
                    <p class="text-xs sm:text-sm text-slate-400 max-w-2xl">
                        {{ t('aff_hero_subtitle') }}
                    </p>
                </div>

                <!-- Your Commission Rates -->
                <div class="grid grid-cols-2 gap-3 bg-white/[0.03] border border-white/10 rounded-2xl p-4 flex-shrink-0">
                    <div>
                        <span class="text-[10px] uppercase tracking-wider text-slate-400 block">{{ t('aff_rate_client') }}</span>
                        <span class="text-lg font-black text-white">&euro;{{ affiliate.client_commission_eur }}</span>
                    </div>
                    <div>
                        <span class="text-[10px] uppercase tracking-wider text-slate-400 block">{{ t('aff_rate_artisan') }}</span>
                        <span class="text-lg font-black text-brand-teal-300">&euro;{{ affiliate.artisan_commission_eur }}</span>
                    </div>
                </div>
            </div>

            <!-- Shareable Invite Links Card -->
            <div class="p-6 rounded-3xl bg-[#070D12] border border-white/10 shadow-xl space-y-4">
                <div class="flex items-center gap-2 text-sm font-black text-white">
                    <Link2 class="w-4 h-4 text-brand-teal-400" />
                    <span>{{ t('aff_invite_link_title') }}</span>
                    <span class="text-[11px] font-mono text-slate-400">({{ affiliate.code }})</span>
                </div>

                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
                    <div class="flex-1 px-4 py-3 rounded-2xl bg-[#04080C] border border-white/10 text-xs sm:text-sm font-mono text-brand-teal-300 truncate">
                        {{ affiliate.invite_url }}
                    </div>
                    <button
                        type="button"
                        @click="copyUrl(affiliate.invite_url, 'main')"
                        class="px-5 py-3 rounded-2xl bg-gradient-to-r from-brand-orange-500 to-amber-500 hover:from-brand-orange-600 text-xs font-bold text-white flex items-center justify-center gap-2 shadow-lg shadow-brand-orange-500/20"
                    >
                        <Check v-if="copiedKey === 'main'" class="w-4 h-4" />
                        <Copy v-else class="w-4 h-4" />
                        <span>{{ copiedKey === 'main' ? t('aff_copied') : t('aff_copy_invite') }}</span>
                    </button>
                </div>

                <div class="flex flex-wrap items-center gap-2 pt-1">
                    <button
                        type="button"
                        @click="copyUrl(affiliate.invite_artisan_url, 'artisan')"
                        class="px-3.5 py-2 rounded-xl bg-white/[0.05] hover:bg-white/[0.1] border border-white/10 text-xs font-semibold text-slate-200 inline-flex items-center gap-1.5"
                    >
                        <Briefcase class="w-3.5 h-3.5 text-brand-teal-400" />
                        <span>{{ copiedKey === 'artisan' ? t('aff_artisan_copied') : t('aff_copy_artisan') }}</span>
                    </button>

                    <button
                        type="button"
                        @click="copyUrl(affiliate.invite_client_url, 'client')"
                        class="px-3.5 py-2 rounded-xl bg-white/[0.05] hover:bg-white/[0.1] border border-white/10 text-xs font-semibold text-slate-200 inline-flex items-center gap-1.5"
                    >
                        <Users class="w-3.5 h-3.5 text-brand-orange-400" />
                        <span>{{ copiedKey === 'client' ? t('aff_client_copied') : t('aff_copy_client') }}</span>
                    </button>
                </div>
            </div>

            <!-- KPI Metrics Grid -->
            <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
                <div class="p-4 rounded-2xl bg-[#070D12] border border-white/10">
                    <div class="flex items-center justify-between text-xs text-slate-400 mb-1.5">
                        <span>{{ t('aff_kpi_clicks') }}</span>
                        <MousePointerClick class="w-4 h-4 text-slate-400" />
                    </div>
                    <div class="text-2xl font-black text-white">{{ affiliate.clicks_count }}</div>
                </div>

                <div class="p-4 rounded-2xl bg-[#070D12] border border-white/10">
                    <div class="flex items-center justify-between text-xs text-slate-400 mb-1.5">
                        <span>{{ t('aff_kpi_signups') }}</span>
                        <Users class="w-4 h-4 text-brand-cyan-400" />
                    </div>
                    <div class="text-2xl font-black text-white">{{ stats.total_referrals }}</div>
                    <div class="text-[11px] text-slate-400 mt-0.5">
                        {{ t('aff_kpi_signups_breakdown', { clients: stats.client_referrals, artisans: stats.artisan_referrals }) }}
                    </div>
                </div>

                <div class="p-4 rounded-2xl bg-[#070D12] border border-white/10">
                    <div class="flex items-center justify-between text-xs text-slate-400 mb-1.5">
                        <span>{{ t('aff_kpi_pending') }}</span>
                        <Clock class="w-4 h-4 text-amber-400" />
                    </div>
                    <div class="text-2xl font-black text-amber-300">&euro;{{ stats.pending_earnings_eur }}</div>
                    <div class="text-[11px] text-slate-400 mt-0.5">{{ t('aff_kpi_pending_sub', { count: stats.pending_count }) }}</div>
                </div>

                <div class="p-4 rounded-2xl bg-[#070D12] border border-white/10">
                    <div class="flex items-center justify-between text-xs text-slate-400 mb-1.5">
                        <span>{{ t('aff_kpi_approved') }}</span>
                        <BadgeEuro class="w-4 h-4 text-brand-teal-400" />
                    </div>
                    <div class="text-2xl font-black text-brand-teal-300">&euro;{{ stats.approved_earnings_eur }}</div>
                    <div class="text-[11px] text-slate-400 mt-0.5">{{ t('aff_kpi_approved_sub', { count: stats.approved_count }) }}</div>
                </div>

                <div class="p-4 rounded-2xl bg-[#070D12] border border-white/10">
                    <div class="flex items-center justify-between text-xs text-slate-400 mb-1.5">
                        <span>{{ t('aff_kpi_paid') }}</span>
                        <CheckCircle2 class="w-4 h-4 text-emerald-400" />
                    </div>
                    <div class="text-2xl font-black text-emerald-300">&euro;{{ stats.paid_earnings_eur }}</div>
                    <div class="text-[11px] text-slate-400 mt-0.5">{{ t('aff_kpi_paid_sub', { count: stats.paid_count }) }}</div>
                </div>
            </div>

            <!-- Referrals History Table -->
            <div class="bg-[#070D12] border border-white/10 rounded-3xl overflow-hidden shadow-2xl">
                <div class="px-6 py-4 border-b border-white/[0.08] flex items-center justify-between">
                    <h2 class="text-sm font-black text-white flex items-center gap-2">
                        <Coins class="w-4 h-4 text-brand-orange-400" />
                        <span>{{ t('aff_table_title') }}</span>
                    </h2>
                    <span class="text-[11px] text-slate-400">{{ t('aff_record_count', { count: referrals.length }) }}</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-white/[0.08] text-slate-400 text-[11px] bg-white/[0.01]">
                                <th class="p-4 font-semibold">{{ t('aff_col_member') }}</th>
                                <th class="p-4 font-semibold">{{ t('aff_col_type') }}</th>
                                <th class="p-4 font-semibold">{{ t('aff_col_reward') }}</th>
                                <th class="p-4 font-semibold">{{ t('aff_col_status') }}</th>
                                <th class="p-4 font-semibold">{{ t('aff_col_joined') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/[0.05]">
                            <tr v-if="referrals.length === 0">
                                <td colspan="5" class="p-8 text-center text-slate-500">
                                    {{ t('aff_empty_referrals') }}
                                </td>
                            </tr>
                            <tr v-for="refItem in referrals" :key="refItem.id" class="hover:bg-white/[0.02]">
                                <td class="p-4 font-bold text-white">{{ refItem.referred_name }}</td>
                                <td class="p-4">
                                    <span
                                        :class="[
                                            'px-2.5 py-0.5 rounded-full text-[10px] font-bold border',
                                            refItem.referred_role === 'ARTISAN'
                                                ? 'bg-brand-teal-500/15 border-brand-teal-500/30 text-brand-teal-300'
                                                : 'bg-white/10 border-white/15 text-slate-200'
                                        ]"
                                    >
                                        {{ referralRoleLabel(refItem.referred_role) }}
                                    </span>
                                </td>
                                <td class="p-4 font-extrabold text-white">&euro;{{ refItem.commission_amount_eur }}</td>
                                <td class="p-4">
                                    <span :class="['px-2.5 py-0.5 rounded-full text-[10px] font-bold border', statusClass(refItem.status)]">
                                        {{ referralStatusLabel(refItem.status) }}
                                    </span>
                                    <span v-if="refItem.conversion_trigger" class="text-[10px] text-slate-400 ml-2">
                                        {{ conversionTriggerLabel(refItem.conversion_trigger) }}
                                    </span>
                                </td>
                                <td class="p-4 text-slate-400 text-[11px]">{{ refItem.created_at }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
