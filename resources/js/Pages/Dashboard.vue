<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { useLocale } from '@/composables/useLocale';
import {
    Calendar,
    Compass,
    ShieldCheck,
    ArrowRight,
    CheckCircle2,
    Lock,
    MessageSquare
} from 'lucide-vue-next';

const props = defineProps({
    bookings: {
        type: Array,
        default: () => [],
    },
    stats: {
        type: Object,
        default: () => ({
            total_bookings: 0,
            active_escrow_count: 0,
            completed_bookings: 0,
            unread_messages: 0,
        }),
    },
    categories: {
        type: Array,
        default: () => [],
    },
});

const { t, tStatus, tCategory } = useLocale();

const formatCurrency = (amount, currency = 'EUR') => {
    const val = Number(amount || 0).toFixed(2).replace(/\.00$/, '');
    const symbols = { EUR: '€', GBP: '£', USD: '$', NGN: '₦', GHS: '₵' };
    return `${symbols[currency] || `${currency} `}${val}`;
};

const statusBadgeClass = (status) => {
    switch (status) {
        case 'COMPLETED':
            return 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30';
        case 'CONFIRMED':
        case 'IN_PROGRESS':
            return 'bg-brand-teal-500/15 text-brand-teal-300 border-brand-teal-500/30';
        case 'DISPUTED':
            return 'bg-rose-500/15 text-rose-300 border-rose-500/30';
        case 'DECLINED':
        case 'CANCELLED':
            return 'bg-slate-500/15 text-slate-300 border-slate-500/30';
        default:
            return 'bg-amber-500/15 text-amber-300 border-amber-500/30';
    }
};
</script>

<template>
    <Head :title="t('cli_page_title')" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h2 class="text-2xl font-extrabold text-white font-display">
                        {{ t('cli_heading') }}
                    </h2>
                    <p class="text-xs text-slate-400 mt-0.5">
                        {{ t('cli_subheading') }}
                    </p>
                </div>

                <div class="flex items-center gap-3">
                    <Link
                        :href="route('explore')"
                        class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-gradient-to-r from-brand-orange-500 to-amber-500 hover:from-brand-orange-600 transition-all shadow-md shadow-brand-orange-500/20 flex items-center gap-1.5"
                    >
                        <Compass class="w-4 h-4" />
                        <span>{{ t('cli_book_artisan') }}</span>
                    </Link>
                </div>
            </div>
        </template>

        <div class="py-8">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
                <!-- Live Client Activity Stats -->
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="p-5 rounded-2xl glass-panel border border-white/10">
                        <div class="flex items-center justify-between text-slate-400 mb-2">
                            <span class="text-[11px] font-bold uppercase tracking-wider">{{ t('cli_stat_bookings') }}</span>
                            <Calendar class="w-4 h-4 text-brand-orange-400" />
                        </div>
                        <p class="text-2xl font-extrabold text-white font-display">{{ stats.total_bookings }}</p>
                    </div>
                    <div class="p-5 rounded-2xl glass-panel border border-white/10">
                        <div class="flex items-center justify-between text-slate-400 mb-2">
                            <span class="text-[11px] font-bold uppercase tracking-wider">{{ t('cli_stat_escrow') }}</span>
                            <Lock class="w-4 h-4 text-amber-400" />
                        </div>
                        <p class="text-2xl font-extrabold text-white font-display">{{ stats.active_escrow_count }}</p>
                    </div>
                    <div class="p-5 rounded-2xl glass-panel border border-white/10">
                        <div class="flex items-center justify-between text-slate-400 mb-2">
                            <span class="text-[11px] font-bold uppercase tracking-wider">{{ t('cli_stat_completed') }}</span>
                            <CheckCircle2 class="w-4 h-4 text-emerald-400" />
                        </div>
                        <p class="text-2xl font-extrabold text-white font-display">{{ stats.completed_bookings }}</p>
                    </div>
                    <Link
                        :href="route('messages.index')"
                        class="p-5 rounded-2xl glass-panel border border-white/10 hover:border-brand-teal-500/40 transition-colors"
                    >
                        <div class="flex items-center justify-between text-slate-400 mb-2">
                            <span class="text-[11px] font-bold uppercase tracking-wider">{{ t('cli_stat_unread') }}</span>
                            <MessageSquare class="w-4 h-4 text-brand-teal-400" />
                        </div>
                        <p class="text-2xl font-extrabold text-white font-display">{{ stats.unread_messages }}</p>
                    </Link>
                </div>

                <!-- Bookings & Activity Grid -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
                    <!-- Left: Upcoming Bookings (Col 8) -->
                    <div class="lg:col-span-8 space-y-4">
                        <div class="flex items-center justify-between">
                            <h3 class="text-lg font-bold text-white font-display">{{ t('cli_recent_bookings') }}</h3>
                            <Link
                                v-if="bookings.length > 0"
                                :href="route('bookings.index')"
                                class="text-xs font-semibold text-brand-orange-400 hover:text-brand-orange-300 inline-flex items-center gap-1"
                            >
                                <span>{{ t('cli_view_all_bookings') }}</span>
                                <ArrowRight class="w-3.5 h-3.5" />
                            </Link>
                            <span v-else class="text-xs text-slate-400">{{ t('cli_protected_until_completion') }}</span>
                        </div>

                        <!-- Live Recent Bookings List -->
                        <div v-if="bookings.length > 0" class="space-y-3">
                            <Link
                                v-for="booking in bookings"
                                :key="booking.id"
                                :href="route('bookings.show', booking.reference)"
                                class="block p-5 rounded-3xl glass-panel border border-white/10 hover:border-brand-orange-500/40 transition-all"
                            >
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div class="space-y-1">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="text-[11px] font-mono text-slate-400">#{{ booking.reference }}</span>
                                            <span
                                                :class="[
                                                    'text-[10px] font-bold px-2.5 py-0.5 rounded-full border uppercase tracking-wider',
                                                    statusBadgeClass(booking.status),
                                                ]"
                                            >
                                                {{ tStatus(booking.status) }}
                                            </span>
                                        </div>
                                        <h4 class="text-sm font-bold text-white">{{ booking.service_title }}</h4>
                                        <p class="text-xs text-slate-400">
                                            {{ booking.artisan_name }}
                                            <span v-if="booking.artisan_city"> &bull; {{ booking.artisan_city }}</span>
                                            <span v-if="booking.scheduled_start_at"> &bull; {{ booking.scheduled_start_at }}</span>
                                        </p>
                                    </div>
                                    <div class="flex items-center gap-3 self-end sm:self-center">
                                        <span class="text-base font-extrabold text-white">
                                            {{ formatCurrency(booking.total_amount, booking.currency) }}
                                        </span>
                                        <ArrowRight class="w-4 h-4 text-slate-400" />
                                    </div>
                                </div>
                            </Link>
                        </div>

                        <!-- Empty state when user has no paid bookings yet -->
                        <div v-else class="p-8 rounded-3xl glass-panel border border-white/10 text-center">
                            <div class="w-12 h-12 mx-auto rounded-2xl bg-white/[0.04] border border-white/10 flex items-center justify-center text-slate-400 mb-3">
                                <Calendar class="w-6 h-6" />
                            </div>
                            <h4 class="text-base font-bold text-white">{{ t('cli_empty_title') }}</h4>
                            <p class="text-xs text-slate-400 mt-1 max-w-md mx-auto">
                                {{ t('cli_empty_desc') }}
                            </p>
                            <Link
                                :href="route('explore')"
                                class="inline-flex items-center gap-2 mt-4 px-5 py-2 rounded-xl text-xs font-bold text-white bg-brand-orange-500 hover:bg-brand-orange-600 transition-colors"
                            >
                                <span>{{ t('cli_explore_directory') }}</span>
                                <ArrowRight class="w-3.5 h-3.5" />
                            </Link>
                        </div>

                        <div
                            v-if="$page.props.auth?.user?.role === 'CLIENT'"
                            class="p-6 rounded-3xl glass-panel border border-brand-teal-500/30 bg-brand-teal-900/10 flex flex-col sm:flex-row sm:items-center justify-between gap-4"
                        >
                            <div class="space-y-1">
                                <div class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-brand-teal-300">
                                    <ShieldCheck class="w-3.5 h-3.5" />
                                    <span>{{ t('cli_offer_craft') }}</span>
                                </div>
                                <h4 class="text-sm font-bold text-white">{{ t('cli_apply_title') }}</h4>
                                <p class="text-xs text-slate-400">{{ t('cli_apply_desc') }}</p>
                            </div>
                            <Link
                                :href="route('artisan.apply')"
                                class="px-4 py-2.5 rounded-xl text-xs font-bold text-white bg-brand-teal-600 hover:bg-brand-teal-700 transition-colors inline-flex items-center gap-1.5 whitespace-nowrap self-start sm:self-auto"
                            >
                                <span>{{ t('cli_how_to_apply') }}</span>
                                <ArrowRight class="w-3.5 h-3.5" />
                            </Link>
                        </div>
                    </div>

                    <!-- Right: Quick Category Shortcuts (Col 4) -->
                    <div class="lg:col-span-4 space-y-4">
                        <h3 class="text-lg font-bold text-white font-display">{{ t('cli_quick_categories') }}</h3>

                        <div class="p-6 rounded-3xl glass-panel border border-white/10 space-y-3">
                            <Link
                                v-for="cat in categories"
                                :key="cat.id"
                                :href="route('explore', { category: cat.slug })"
                                class="p-3 rounded-2xl bg-white/[0.03] hover:bg-white/[0.08] transition-colors flex items-center justify-between text-xs font-semibold text-white"
                            >
                                <span>{{ tCategory(cat.slug, cat.name) }}</span>
                                <ArrowRight class="w-4 h-4 text-slate-400" />
                            </Link>

                            <Link
                                v-if="categories.length === 0"
                                :href="route('explore')"
                                class="p-3 rounded-2xl bg-white/[0.03] hover:bg-white/[0.08] transition-colors flex items-center justify-between text-xs font-semibold text-white"
                            >
                                <span>{{ t('cli_explore_directory') }}</span>
                                <ArrowRight class="w-4 h-4 text-slate-400" />
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
