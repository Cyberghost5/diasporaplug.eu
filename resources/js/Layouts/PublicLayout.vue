<script setup>
import { ref } from 'vue';
import Navbar from '@/Components/Navbar.vue';
import Footer from '@/Components/Footer.vue';
import WaitlistModal from '@/Components/WaitlistModal.vue';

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

const waitlistOpen = ref(false);
const prefillEmail = ref('');

const openWaitlist = (email = '') => {
    prefillEmail.value = email;
    waitlistOpen.value = true;
};

const closeWaitlist = () => {
    waitlistOpen.value = false;
};
</script>

<template>
    <div class="min-h-screen flex flex-col bg-[#04080C] text-slate-100 font-sans selection:bg-[#F15A24] selection:text-white">
        <!-- Main Floating Navbar -->
        <Navbar 
            :can-login="canLogin" 
            :can-register="canRegister" 
            @open-waitlist="openWaitlist"
        />

        <!-- Main Content Area -->
        <main class="flex-grow pt-20">
            <slot :open-waitlist="openWaitlist" />
        </main>

        <!-- Footer -->
        <Footer @open-waitlist="openWaitlist" />

        <!-- Global Waitlist Modal -->
        <WaitlistModal 
            :show="waitlistOpen" 
            :initial-email="prefillEmail" 
            @close="closeWaitlist"
        />
    </div>
</template>
