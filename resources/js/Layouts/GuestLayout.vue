<script setup>
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import CookieConsentBanner from '@/Components/CookieConsentBanner.vue';
import ImpersonationBanner from '@/Components/ImpersonationBanner.vue';
import { useLocale } from '@/composables/useLocale';
import { Link } from '@inertiajs/vue3';
import { ShieldCheck, Lock } from 'lucide-vue-next';

const { t } = useLocale();
</script>

<template>
    <div class="relative min-h-screen flex flex-col items-center justify-center p-4 sm:p-6 bg-[#04080C] text-slate-100 selection:bg-[#F15A24] selection:text-white overflow-hidden">
        <!-- Ambient Background Glows -->
        <div class="absolute -top-32 -left-32 w-96 h-96 bg-brand-teal-600/15 rounded-full blur-[140px] pointer-events-none"></div>
        <div class="absolute -bottom-32 -right-32 w-96 h-96 bg-brand-orange-500/15 rounded-full blur-[140px] pointer-events-none"></div>

        <!-- Header / Logo -->
        <div class="mb-8 text-center relative z-10">
            <Link :href="route('home')">
                <ApplicationLogo size="lg" />
            </Link>
        </div>

        <!-- Glass Auth Container -->
        <div class="relative z-10 w-full max-w-md p-8 sm:p-10 rounded-3xl glass-panel border border-white/10 shadow-2xl shadow-black/80">
            <slot />
        </div>

        <!-- Trust footer -->
        <div class="mt-8 flex items-center gap-4 text-xs text-slate-400 relative z-10">
            <div class="flex items-center gap-1.5">
                <ShieldCheck class="w-4 h-4 text-brand-teal-400" />
                <span>{{ t('guest_kyc_vetted') }}</span>
            </div>
            <span>•</span>
            <div class="flex items-center gap-1.5">
                <Lock class="w-4 h-4 text-brand-orange-400" />
                <span>{{ t('guest_secure_payment') }}</span>
            </div>
        </div>

        <CookieConsentBanner />
        <ImpersonationBanner :floating="true" />
    </div>
</template>
