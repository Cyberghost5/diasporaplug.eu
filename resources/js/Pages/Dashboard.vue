<script setup>
import { ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { useLocale } from '@/composables/useLocale';
import { useCurrency } from '@/composables/useCurrency';
import {
    Calendar,
    Compass,
    ShieldCheck,
    ArrowRight,
    CheckCircle2,
    Lock,
    MessageSquare,
    Search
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
const { formatExact } = useCurrency();

const searchQuery = ref('');

const searchServices = () => {
    const q = searchQuery.value.trim();
    router.visit(route('explore', q ? { city: q } : {}));
};

const formatCurrency = (amount, currency = 'EUR') => formatExact(amount, currency);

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
                <!-- Search-First Hero Card for Everyday Shoppers -->
                <div class="p-6 sm:p-8 rounded-3xl glass-panel border border-white/10 bg-gradient-to-br from-[#0F202C] via-[#0B1117] to-[#1A1320] space-y-5 shadow-2xl">
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                        <div>
                            <h3 class="text-xl sm:text-2xl font-extrabold text-white font-display">
                                {{ t('cli_search_heading') }}
                            </h3>
                            <p class="text-xs text-slate-300 mt-1">
                                {{ t('cli_empty_desc') }}
                            </p>
                        </div>

                        <form @submit.prevent="searchServices" class="flex flex-col sm:flex-row gap-2.5 w-full lg:w-[460px] shrink-0">
                            <div class="relative flex-1">
                                <Search class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                                <input
                                    v-model="searchQuery"
                                    type="text"
                                    :placeholder="t('cli_search_placeholder')"
                                    class="w-full pl-10 pr-4 py-3 rounded-xl bg-black/30 border border-white/15 text-sm text-white placeholder-slate-400 focus:border-brand-orange-500 focus:ring-1 focus:ring-brand-orange-500"
                                />
                            </div>
                            <button
                                type="submit"
                                class="px-5 py-3 rounded-xl text-xs font-bold text-white bg-gradient-to-r from-brand-orange-500 to-amber-500 hover:from-brand-orange-600 shadow-lg shadow-brand-orange-500/20 inline-flex items-center justify-center gap-1.5 whitespace-nowrap"
                            >
                                <Search class="w-3.5 h-3.5" />
                                <span>{{ t('cli_search_btn') }}</span>
                            </button>
                        </form>
                    </div>

                    <!-- Quick Category Chips -->
                    <div v-if="categories.length > 0" class="flex flex-wrap items-center gap-2 pt-2 border-t border-white/[0.08]">
                        <Link
                            v-for="cat in categories"
                            :key="cat.id"
                            :href="route('explore', { category: cat.slug })"
                            class="px-3.5 py-1.5 rounded-full bg-white/[0.05] hover:bg-brand-orange-500/20 border border-white/10 hover:border-brand-orange-400/50 text-xs font-semibold text-slate-200 hover:text-white transition-all"
                        >
                            {{ tCategory(cat.slug, cat.name) }}
                        </Link>
                        <Link
                            :href="route('explore')"
                            class="px-3.5 py-1.5 rounded-full bg-brand-teal-500/15 hover:bg-brand-teal-500/25 border border-brand-teal-500/30 text-xs font-semibold text-brand-teal-300 hover:text-white transition-all inline-flex items-center gap-1"
                        >
                            <span>{{ t('cli_explore_directory') }}</span>
                            <ArrowRight class="w-3 h-3" />
                        </Link>
                    </div>
                </div>

                <!-- Calm Activity Strip -->
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                    <Link
                        :href="route('bookings.index')"
                        class="px-4 py-3.5 rounded-2xl glass-panel border border-white/10 hover:border-brand-orange-500/40 transition-colors flex items-center justify-between gap-3"
                    >
                        <div class="min-w-0">
                            <span class="text-[11px] font-semibold text-slate-400 block truncate">{{ t('cli_stat_bookings') }}</span>
                            <span class="text-lg font-extrabold text-white font-display">{{ stats.total_bookings }}</span>
                        </div>
                        <Calendar class="w-4 h-4 text-brand-orange-400 shrink-0" />
                    </Link>
                    <Link
                        :href="route('bookings.index')"
                        class="px-4 py-3.5 rounded-2xl glass-panel border border-white/10 hover:border-amber-500/40 transition-colors flex items-center justify-between gap-3"
                    >
                        <div class="min-w-0">
                            <span class="text-[11px] font-semibold text-slate-400 block truncate">{{ t('cli_stat_escrow') }}</span>
                            <span class="text-lg font-extrabold text-white font-display">{{ stats.active_escrow_count }}</span>
                        </div>
                        <Lock class="w-4 h-4 text-amber-400 shrink-0" />
                    </Link>
                    <Link
                        :href="route('bookings.index')"
                        class="px-4 py-3.5 rounded-2xl glass-panel border border-white/10 hover:border-emerald-500/40 transition-colors flex items-center justify-between gap-3"
                    >
                        <div class="min-w-0">
                            <span class="text-[11px] font-semibold text-slate-400 block truncate">{{ t('cli_stat_completed') }}</span>
                            <span class="text-lg font-extrabold text-white font-display">{{ stats.completed_bookings }}</span>
                        </div>
                        <CheckCircle2 class="w-4 h-4 text-emerald-400 shrink-0" />
                    </Link>
                    <Link
                        :href="route('messages.index')"
                        class="px-4 py-3.5 rounded-2xl glass-panel border border-white/10 hover:border-brand-teal-500/40 transition-colors flex items-center justify-between gap-3"
                    >
                        <div class="min-w-0">
                            <span class="text-[11px] font-semibold text-slate-400 block truncate">{{ t('cli_stat_unread') }}</span>
                            <span class="text-lg font-extrabold text-white font-display">{{ stats.unread_messages }}</span>
                        </div>
                        <MessageSquare class="w-4 h-4 text-brand-teal-400 shrink-0" />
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
