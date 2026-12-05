<script setup>
import Navbar from '@/Components/Navbar.vue';
import Footer from '@/Components/Footer.vue';
import CookieConsentBanner from '@/Components/CookieConsentBanner.vue';
import ImpersonationBanner from '@/Components/ImpersonationBanner.vue';

defineProps({
    canLogin: {
        type: Boolean,
        default: true,
    },
    canRegister: {
        type: Boolean,
        default: true,
    },
});
</script>

<template>
    <div class="min-h-screen flex flex-col bg-[#04080C] text-slate-100 font-sans selection:bg-[#F15A24] selection:text-white">
        <!-- Main Floating Navbar -->
        <Navbar 
            :can-login="canLogin" 
            :can-register="canRegister" 
        />

        <!-- Main Content Area -->
        <main class="flex-grow pt-20">
            <slot />
        </main>

        <!-- Footer -->
        <Footer />

        <!-- EU GDPR Cookie Consent Banner -->
        <CookieConsentBanner />
        <ImpersonationBanner :floating="true" />
    </div>
</template>
