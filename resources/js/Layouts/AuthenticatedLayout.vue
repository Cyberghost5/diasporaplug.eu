<script setup>
import AuthenticatedNavbar from '@/Components/AuthenticatedNavbar.vue';
import CookieConsentBanner from '@/Components/CookieConsentBanner.vue';
</script>

<template>
    <div class="min-h-screen bg-[#04080C] text-slate-100 selection:bg-[#F15A24] selection:text-white">
        <AuthenticatedNavbar />

        <!-- Page Header Slot -->
        <header v-if="$slots.header" class="border-b border-white/[0.06] bg-[#020508]/40 py-6">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <slot name="header" />
            </div>
        </header>

        <!-- Page Content -->
        <main>
            <slot />
        </main>

        <!-- EU GDPR Cookie Consent Banner -->
        <CookieConsentBanner />
    </div>
</template>
