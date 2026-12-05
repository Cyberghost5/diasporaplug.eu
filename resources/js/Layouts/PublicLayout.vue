<script setup>
import Navbar from '@/Components/Navbar.vue';
import AuthenticatedNavbar from '@/Components/AuthenticatedNavbar.vue';
import Footer from '@/Components/Footer.vue';
import CookieConsentBanner from '@/Components/CookieConsentBanner.vue';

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
        <!-- Consistent Logged-In Navbar vs Floating Guest Navbar -->
        <AuthenticatedNavbar v-if="$page.props.auth?.user" />
        <Navbar
            v-else
            :can-login="canLogin"
            :can-register="canRegister"
        />

        <!-- Main Content Area -->
        <main :class="$page.props.auth?.user ? 'flex-grow' : 'flex-grow pt-20'">
            <slot />
        </main>

        <!-- Footer -->
        <Footer />

        <!-- EU GDPR Cookie Consent Banner -->
        <CookieConsentBanner />
    </div>
</template>
