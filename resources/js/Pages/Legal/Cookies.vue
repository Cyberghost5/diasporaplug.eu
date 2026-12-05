<script setup>
import { Head, Link } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { useLocale } from '@/composables/useLocale';
import { ArrowLeft, SlidersHorizontal } from 'lucide-vue-next';

const { t } = useLocale();

const openCookiePreferences = () => {
    if (typeof window !== 'undefined') {
        window.dispatchEvent(new CustomEvent('open-cookie-preferences'));
    }
};
</script>

<template>
    <Head :title="t('legal_cookies_head')" />

    <PublicLayout>
        <div class="min-h-screen py-16">
            <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
                <Link :href="route('home')" class="inline-flex items-center gap-2 text-xs font-semibold text-slate-400 hover:text-white mb-6">
                    <ArrowLeft class="w-4 h-4" />
                    <span>{{ t('legal_back_home') }}</span>
                </Link>

                <div class="p-8 sm:p-12 rounded-3xl glass-panel border border-white/10 space-y-6 text-slate-300 text-sm leading-relaxed">
                    <h1 class="text-3xl font-extrabold text-white font-display">{{ t('legal_cookies_title') }}</h1>
                    <p class="text-xs text-slate-400">{{ t('legal_effective_date') }}</p>

                    <div class="border-t border-white/[0.08] pt-6 space-y-4">
                        <h2 class="text-lg font-bold text-white">{{ t('legal_cookies_s1_title') }}</h2>
                        <p>
                            {{ t('legal_cookies_s1_body') }}
                        </p>

                        <h2 class="text-lg font-bold text-white">{{ t('legal_cookies_s2_title') }}</h2>
                        <ul class="list-disc pl-5 space-y-2 text-xs sm:text-sm">
                            <li><strong>{{ t('legal_cookies_s2_l1_title') }}</strong> {{ t('legal_cookies_s2_l1_body') }}</li>
                            <li><strong>{{ t('legal_cookies_s2_l2_title') }}</strong> {{ t('legal_cookies_s2_l2_body') }}</li>
                            <li><strong>{{ t('legal_cookies_s2_l3_title') }}</strong> {{ t('legal_cookies_s2_l3_body') }}</li>
                        </ul>

                        <div class="pt-4 border-t border-white/[0.08] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <p class="text-xs text-slate-400">
                                {{ t('legal_cookies_manage_desc') }}
                            </p>
                            <button
                                type="button"
                                @click="openCookiePreferences"
                                class="px-4 py-2.5 rounded-xl text-xs font-bold text-white bg-brand-teal-600 hover:bg-brand-teal-700 transition-colors inline-flex items-center gap-2 self-start sm:self-auto"
                            >
                                <SlidersHorizontal class="w-3.5 h-3.5" />
                                <span>{{ t('legal_cookies_manage_btn') }}</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </PublicLayout>
</template>
