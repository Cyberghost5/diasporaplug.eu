<script setup>
import { ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { useLocale } from '@/composables/useLocale';
import { 
    ShieldCheck, 
    Lock, 
    Sparkles, 
    CheckCircle2, 
    ArrowRight, 
    Users, 
    Briefcase,
    Calendar,
    MessageSquare,
    DollarSign,
    FileCheck
} from 'lucide-vue-next';

const { t } = useLocale();
const audienceTab = ref('clients'); // 'clients' or 'artisans'
</script>

<template>
    <Head :title="t('hiw_head_title')" />

    <PublicLayout>
        <div class="min-h-screen py-16">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <!-- Header -->
                <div class="text-center max-w-3xl mx-auto mb-12">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-brand-teal-900/40 border border-brand-teal-700/40 text-xs font-semibold text-brand-teal-300 mb-3">
                        <Sparkles class="w-3.5 h-3.5" />
                        <span>{{ t('hiw_badge') }}</span>
                    </div>
                    <h1 class="text-4xl sm:text-5xl font-extrabold text-white font-display tracking-tight">
                        {{ t('hiw_title') }}
                    </h1>
                    <p class="mt-4 text-slate-300 text-base sm:text-lg">
                        {{ t('hiw_subtitle') }}
                    </p>

                    <!-- Audience Switcher -->
                    <div class="mt-8 inline-flex items-center p-1.5 rounded-2xl bg-white/[0.04] border border-white/10">
                        <button
                            type="button"
                            @click="audienceTab = 'clients'"
                            :class="[
                                'px-6 py-2.5 rounded-xl text-xs sm:text-sm font-semibold transition-all flex items-center gap-2',
                                audienceTab === 'clients' ? 'bg-brand-orange-500 text-white shadow-md' : 'text-slate-400 hover:text-white'
                            ]"
                        >
                            <Users class="w-4 h-4" />
                            <span>{{ t('hiw_tab_clients') }}</span>
                        </button>
                        <button
                            type="button"
                            @click="audienceTab = 'artisans'"
                            :class="[
                                'px-6 py-2.5 rounded-xl text-xs sm:text-sm font-semibold transition-all flex items-center gap-2',
                                audienceTab === 'artisans' ? 'bg-brand-teal-600 text-white shadow-md' : 'text-slate-400 hover:text-white'
                            ]"
                        >
                            <Briefcase class="w-4 h-4" />
                            <span>{{ t('hiw_tab_artisans') }}</span>
                        </button>
                    </div>
                </div>

                <!-- FOR CLIENTS TAB -->
                <div v-if="audienceTab === 'clients'" class="space-y-12 max-w-4xl mx-auto">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8 items-center">
                        <div class="p-8 rounded-3xl glass-panel border border-white/10 space-y-4">
                            <div class="w-10 h-10 rounded-xl bg-brand-orange-500/20 text-brand-orange-400 flex items-center justify-center font-bold text-lg">1</div>
                            <h3 class="text-xl font-bold text-white font-display">{{ t('hiw_client_1_title') }}</h3>
                            <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
                                {{ t('hiw_client_1_desc') }}
                            </p>
                        </div>

                        <div class="p-8 rounded-3xl glass-panel border border-white/10 space-y-4">
                            <div class="w-10 h-10 rounded-xl bg-brand-teal-500/20 text-brand-cyan flex items-center justify-center font-bold text-lg">2</div>
                            <h3 class="text-xl font-bold text-white font-display">{{ t('hiw_client_2_title') }}</h3>
                            <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
                                {{ t('hiw_client_2_desc') }}
                            </p>
                        </div>

                        <div class="p-8 rounded-3xl glass-panel border border-white/10 space-y-4">
                            <div class="w-10 h-10 rounded-xl bg-purple-500/20 text-purple-400 flex items-center justify-center font-bold text-lg">3</div>
                            <h3 class="text-xl font-bold text-white font-display">{{ t('hiw_client_3_title') }}</h3>
                            <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
                                {{ t('hiw_client_3_desc') }}
                            </p>
                        </div>

                        <div class="p-8 rounded-3xl glass-panel border border-white/10 space-y-4">
                            <div class="w-10 h-10 rounded-xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center font-bold text-lg">4</div>
                            <h3 class="text-xl font-bold text-white font-display">{{ t('hiw_client_4_title') }}</h3>
                            <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
                                {{ t('hiw_client_4_desc') }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- FOR ARTISANS TAB -->
                <div v-else class="space-y-12 max-w-4xl mx-auto">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8 items-center">
                        <div class="p-8 rounded-3xl glass-panel border border-white/10 space-y-4">
                            <div class="w-10 h-10 rounded-xl bg-brand-teal-500/20 text-brand-cyan flex items-center justify-center font-bold text-lg">1</div>
                            <h3 class="text-xl font-bold text-white font-display">{{ t('hiw_artisan_1_title') }}</h3>
                            <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
                                {{ t('hiw_artisan_1_desc') }}
                            </p>
                        </div>

                        <div class="p-8 rounded-3xl glass-panel border border-white/10 space-y-4">
                            <div class="w-10 h-10 rounded-xl bg-brand-orange-500/20 text-brand-orange-400 flex items-center justify-center font-bold text-lg">2</div>
                            <h3 class="text-xl font-bold text-white font-display">{{ t('hiw_artisan_2_title') }}</h3>
                            <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
                                {{ t('hiw_artisan_2_desc') }}
                            </p>
                        </div>

                        <div class="p-8 rounded-3xl glass-panel border border-white/10 space-y-4">
                            <div class="w-10 h-10 rounded-xl bg-purple-500/20 text-purple-400 flex items-center justify-center font-bold text-lg">3</div>
                            <h3 class="text-xl font-bold text-white font-display">{{ t('hiw_artisan_3_title') }}</h3>
                            <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
                                {{ t('hiw_artisan_3_desc') }}
                            </p>
                        </div>

                        <div class="p-8 rounded-3xl glass-panel border border-white/10 space-y-4">
                            <div class="w-10 h-10 rounded-xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center font-bold text-lg">4</div>
                            <h3 class="text-xl font-bold text-white font-display">{{ t('hiw_artisan_4_title') }}</h3>
                            <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
                                {{ t('hiw_artisan_4_desc') }}
                            </p>
                        </div>
                    </div>

                    <div class="p-6 sm:p-8 rounded-3xl glass-panel border border-brand-teal-500/30 bg-brand-teal-900/15 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div>
                            <h4 class="text-base sm:text-lg font-extrabold text-white font-display">{{ t('hiw_artisan_cta_title') }}</h4>
                            <p class="text-xs text-slate-300 mt-1">{{ t('hiw_artisan_cta_desc') }}</p>
                        </div>
                        <Link
                            :href="route('artisan.apply')"
                            class="px-5 py-3 rounded-xl text-xs font-bold text-white bg-brand-teal-600 hover:bg-brand-teal-700 transition-colors inline-flex items-center gap-2 whitespace-nowrap self-start sm:self-auto"
                        >
                            <ShieldCheck class="w-4 h-4" />
                            <span>{{ t('hiw_artisan_cta_btn') }}</span>
                            <ArrowRight class="w-4 h-4" />
                        </Link>
                    </div>
                </div>

                <!-- Call to action -->
                <div class="mt-16 flex flex-wrap items-center justify-center gap-4 text-center">
                    <Link
                        :href="$page.props.auth?.user ? route('explore') : route('register')"
                        class="inline-flex items-center gap-2 px-8 py-4 rounded-2xl font-bold text-sm text-white bg-gradient-to-r from-brand-orange-500 via-orange-500 to-amber-500 hover:from-brand-orange-600 transition-all shadow-xl shadow-brand-orange-500/25"
                    >
                        <span>{{ $page.props.auth?.user ? t('explore_directory') : t('hiw_create_free_account') }}</span>
                        <ArrowRight class="w-4 h-4" />
                    </Link>
                    <Link
                        :href="$page.props.auth?.user?.role === 'ARTISAN' ? route('artisan.dashboard') : route('artisan.apply')"
                        class="inline-flex items-center gap-2 px-7 py-4 rounded-2xl font-bold text-sm text-brand-teal-300 hover:text-white bg-white/[0.05] hover:bg-white/[0.1] border border-brand-teal-500/30 transition-all"
                    >
                        <ShieldCheck class="w-4 h-4" />
                        <span>{{ $page.props.auth?.user?.role === 'ARTISAN' ? t('hiw_open_artisan_studio') : t('hiw_apply_artisan_kyc') }}</span>
                    </Link>
                </div>
            </div>
        </div>
    </PublicLayout>
</template>
