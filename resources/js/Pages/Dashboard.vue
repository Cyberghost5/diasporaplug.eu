<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { useLocale } from '@/composables/useLocale';
import { 
    Sparkles, 
    Calendar, 
    Compass, 
    ShieldCheck, 
    ArrowRight, 
    CreditCard,
    Lock
} from 'lucide-vue-next';

const { t, tStatus } = useLocale();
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
                <!-- Bookings & Activity Grid -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
                    <!-- Left: Upcoming Bookings (Col 8) -->
                    <div class="lg:col-span-8 space-y-4">
                        <div class="flex items-center justify-between">
                            <h3 class="text-lg font-bold text-white font-display">{{ t('cli_recent_bookings') }}</h3>
                            <span class="text-xs text-slate-400">{{ t('cli_protected_until_completion') }}</span>
                        </div>

                        <!-- Empty state / Demo state -->
                        <div class="p-8 rounded-3xl glass-panel border border-white/10 text-center">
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
                                :href="route('explore', { category: 'cooks' })"
                                class="p-3 rounded-2xl bg-white/[0.03] hover:bg-white/[0.08] transition-colors flex items-center justify-between text-xs font-semibold text-white"
                            >
                                <span>{{ t('cli_cat_cooks') }}</span>
                                <ArrowRight class="w-4 h-4 text-slate-400" />
                            </Link>

                            <Link 
                                :href="route('explore', { category: 'barbers' })"
                                class="p-3 rounded-2xl bg-white/[0.03] hover:bg-white/[0.08] transition-colors flex items-center justify-between text-xs font-semibold text-white"
                            >
                                <span>{{ t('cli_cat_barbers') }}</span>
                                <ArrowRight class="w-4 h-4 text-slate-400" />
                            </Link>

                            <Link 
                                :href="route('explore', { category: 'braiders' })"
                                class="p-3 rounded-2xl bg-white/[0.03] hover:bg-white/[0.08] transition-colors flex items-center justify-between text-xs font-semibold text-white"
                            >
                                <span>{{ t('cli_cat_braiders') }}</span>
                                <ArrowRight class="w-4 h-4 text-slate-400" />
                            </Link>

                            <Link 
                                :href="route('explore', { category: 'tailors' })"
                                class="p-3 rounded-2xl bg-white/[0.03] hover:bg-white/[0.08] transition-colors flex items-center justify-between text-xs font-semibold text-white"
                            >
                                <span>{{ t('cli_cat_tailors') }}</span>
                                <ArrowRight class="w-4 h-4 text-slate-400" />
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
