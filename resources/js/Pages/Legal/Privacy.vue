<script setup>
import { Head, Link } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { useLocale } from '@/composables/useLocale';
import { ShieldCheck, ArrowLeft } from 'lucide-vue-next';

const { t } = useLocale();
</script>

<template>
    <Head :title="t('legal_privacy_head')" />

    <PublicLayout>
        <div class="min-h-screen py-16">
            <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
                <Link :href="route('home')" class="inline-flex items-center gap-2 text-xs font-semibold text-slate-400 hover:text-white mb-6">
                    <ArrowLeft class="w-4 h-4" />
                    <span>{{ t('legal_back_home') }}</span>
                </Link>

                <div class="p-8 sm:p-12 rounded-3xl glass-panel border border-white/10 space-y-6 text-slate-300 text-sm leading-relaxed">
                    <div class="flex items-center gap-2 px-3 py-1 rounded-full bg-brand-teal-900/40 text-brand-teal-300 text-xs font-bold w-max">
                        <ShieldCheck class="w-3.5 h-3.5" />
                        <span>{{ t('legal_privacy_badge') }}</span>
                    </div>

                    <h1 class="text-3xl font-extrabold text-white font-display">{{ t('legal_privacy_title') }}</h1>
                    <p class="text-xs text-slate-400">{{ t('legal_effective_date') }}</p>

                    <div class="border-t border-white/[0.08] pt-6 space-y-4">
                        <h2 class="text-lg font-bold text-white">{{ t('legal_privacy_s1_title') }}</h2>
                        <p>
                            {{ t('legal_privacy_s1_body') }}
                        </p>

                        <h2 class="text-lg font-bold text-white">{{ t('legal_privacy_s2_title') }}</h2>
                        <ul class="list-disc pl-5 space-y-1 text-xs sm:text-sm">
                            <li><strong>{{ t('legal_privacy_s2_l1_title') }}</strong> {{ t('legal_privacy_s2_l1_body') }}</li>
                            <li><strong>{{ t('legal_privacy_s2_l2_title') }}</strong> {{ t('legal_privacy_s2_l2_body') }}</li>
                            <li><strong>{{ t('legal_privacy_s2_l3_title') }}</strong> {{ t('legal_privacy_s2_l3_body') }}</li>
                            <li><strong>{{ t('legal_privacy_s2_l4_title') }}</strong> {{ t('legal_privacy_s2_l4_body') }}</li>
                        </ul>

                        <h2 class="text-lg font-bold text-white">{{ t('legal_privacy_s3_title') }}</h2>
                        <p>
                            {{ t('legal_privacy_s3_body_prefix') }} <a href="mailto:privacy@diasporaplug.eu" class="text-brand-orange-400 underline">privacy@diasporaplug.eu</a>.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </PublicLayout>
</template>
