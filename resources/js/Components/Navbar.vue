<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import { 
    Menu, 
    X, 
    Sparkles, 
    Search, 
    ShieldCheck, 
    Compass, 
    CreditCard, 
    HelpCircle, 
    ArrowRight,
    UserCheck,
    Globe
} from 'lucide-vue-next';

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

const emit = defineEmits(['openWaitlist']);

const isScrolled = ref(false);
const mobileMenuOpen = ref(false);

const handleScroll = () => {
    isScrolled.value = window.scrollY > 20;
};

onMounted(() => {
    window.addEventListener('scroll', handleScroll);
});

onUnmounted(() => {
    window.removeEventListener('scroll', handleScroll);
});
</script>

<template>
    <header 
        :class="[
            'fixed top-0 left-0 right-0 z-50 transition-all duration-300 px-4 sm:px-6 lg:px-8',
            isScrolled ? 'py-3 bg-[#04080C]/85 backdrop-blur-xl border-b border-white/[0.08] shadow-2xl shadow-black/50' : 'py-5 bg-transparent'
        ]"
    >
        <div class="max-w-7xl mx-auto flex items-center justify-between">
            <!-- Brand Logo -->
            <Link :href="route('home')" class="flex items-center gap-3 group">
                <ApplicationLogo size="md" />
            </Link>

            <!-- Launch Status Pill (Desktop) -->
            <div class="hidden xl:flex items-center gap-2 px-3 py-1 rounded-full bg-brand-teal-900/40 border border-brand-teal-700/40 text-xs text-brand-teal-300">
                <span class="relative flex h-2 w-2">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-brand-orange-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2 w-2 bg-brand-orange-500"></span>
                </span>
                <span class="font-medium">Launching Europe & Worldwide • Q2 2026</span>
            </div>

            <!-- Desktop Nav Links -->
            <nav class="hidden md:flex items-center gap-1 lg:gap-2">
                <Link 
                    :href="route('explore')" 
                    class="px-3 py-2 text-sm font-medium rounded-lg text-slate-300 hover:text-white hover:bg-white/[0.06] transition-colors flex items-center gap-1.5"
                >
                    <Compass class="w-4 h-4 text-brand-teal-400" />
                    <span>Explore Directory</span>
                </Link>

                <Link 
                    :href="route('pricing')" 
                    class="px-3 py-2 text-sm font-medium rounded-lg text-slate-300 hover:text-white hover:bg-white/[0.06] transition-colors flex items-center gap-1.5"
                >
                    <CreditCard class="w-4 h-4 text-brand-orange-400" />
                    <span>Membership & Pricing</span>
                </Link>

                <Link 
                    :href="route('how-it-works')" 
                    class="px-3 py-2 text-sm font-medium rounded-lg text-slate-300 hover:text-white hover:bg-white/[0.06] transition-colors flex items-center gap-1.5"
                >
                    <HelpCircle class="w-4 h-4 text-brand-cyan" />
                    <span>How It Works</span>
                </Link>
            </nav>

            <!-- Action CTAs -->
            <div class="hidden md:flex items-center gap-3">
                <Link
                    v-if="$page.props.auth?.user"
                    :href="route('dashboard')"
                    class="px-4 py-2 text-sm font-semibold rounded-lg bg-white/[0.08] hover:bg-white/[0.12] text-white border border-white/10 transition-colors"
                >
                    Dashboard
                </Link>

                <template v-else>
                    <Link
                        v-if="canLogin"
                        :href="route('login')"
                        class="px-3.5 py-2 text-sm font-medium text-slate-300 hover:text-white transition-colors"
                    >
                        Sign In
                    </Link>

                    <button
                        type="button"
                        @click="$emit('openWaitlist')"
                        class="relative group px-4 py-2 text-sm font-bold text-white rounded-xl bg-gradient-to-r from-brand-orange-500 via-orange-500 to-amber-500 hover:from-brand-orange-600 hover:to-orange-500 shadow-lg shadow-brand-orange-500/25 hover:shadow-brand-orange-500/40 transition-all duration-300 hover:-translate-y-0.5 flex items-center gap-2 overflow-hidden"
                    >
                        <span class="absolute inset-0 w-full h-full bg-white/20 transform -skew-x-12 -translate-x-full group-hover:translate-x-full transition-transform duration-700"></span>
                        <Sparkles class="w-4 h-4 text-amber-200" />
                        <span>Join Waitlist (30% Off)</span>
                    </button>
                </template>
            </div>

            <!-- Mobile Hamburger Button -->
            <div class="flex md:hidden items-center gap-2">
                <button
                    type="button"
                    @click="$emit('openWaitlist')"
                    class="px-3 py-1.5 text-xs font-bold rounded-lg bg-brand-orange-500 text-white flex items-center gap-1 shadow-md shadow-brand-orange-500/20"
                >
                    <Sparkles class="w-3.5 h-3.5" />
                    <span>30% Off</span>
                </button>

                <button
                    type="button"
                    @click="mobileMenuOpen = !mobileMenuOpen"
                    class="p-2 rounded-lg bg-white/[0.05] border border-white/10 text-slate-300 hover:text-white"
                >
                    <Menu v-if="!mobileMenuOpen" class="w-6 h-6" />
                    <X v-else class="w-6 h-6" />
                </button>
            </div>
        </div>

        <!-- Mobile Drawer -->
        <div 
            v-if="mobileMenuOpen" 
            class="md:hidden mt-3 p-4 rounded-2xl bg-[#0B1117] border border-white/10 shadow-2xl backdrop-blur-2xl flex flex-col gap-3 animate-in fade-in slide-in-from-top-4 duration-200"
        >
            <div class="flex items-center gap-2 px-3 py-1.5 rounded-lg bg-brand-teal-950/60 border border-brand-teal-800/40 text-xs text-brand-teal-300">
                <span class="w-2 h-2 rounded-full bg-brand-orange-500 animate-pulse"></span>
                <span>Launching in EU & Worldwide • Q2 2026</span>
            </div>

            <Link 
                :href="route('explore')" 
                @click="mobileMenuOpen = false"
                class="px-3 py-2.5 rounded-lg text-slate-200 hover:bg-white/[0.06] flex items-center gap-3 text-sm font-medium"
            >
                <Compass class="w-5 h-5 text-brand-teal-400" />
                <span>Explore Directory</span>
            </Link>

            <Link 
                :href="route('pricing')" 
                @click="mobileMenuOpen = false"
                class="px-3 py-2.5 rounded-lg text-slate-200 hover:bg-white/[0.06] flex items-center gap-3 text-sm font-medium"
            >
                <CreditCard class="w-5 h-5 text-brand-orange-400" />
                <span>Membership & Pricing</span>
            </Link>

            <Link 
                :href="route('how-it-works')" 
                @click="mobileMenuOpen = false"
                class="px-3 py-2.5 rounded-lg text-slate-200 hover:bg-white/[0.06] flex items-center gap-3 text-sm font-medium"
            >
                <HelpCircle class="w-5 h-5 text-brand-cyan" />
                <span>How It Works</span>
            </Link>

            <div class="pt-2 border-t border-white/[0.08] flex flex-col gap-2">
                <template v-if="$page.props.auth?.user">
                    <Link
                        :href="route('dashboard')"
                        class="w-full text-center py-2.5 rounded-xl bg-white/[0.08] text-white font-medium text-sm"
                    >
                        Go to Dashboard
                    </Link>
                </template>
                <template v-else>
                    <Link
                        :href="route('login')"
                        class="w-full text-center py-2.5 rounded-xl bg-white/[0.05] text-slate-200 font-medium text-sm"
                    >
                        Sign In
                    </Link>
                    <button
                        type="button"
                        @click="() => { mobileMenuOpen = false; $emit('openWaitlist'); }"
                        class="w-full py-2.5 rounded-xl bg-gradient-to-r from-brand-orange-500 to-amber-500 text-white font-bold text-sm shadow-lg shadow-brand-orange-500/25 flex items-center justify-center gap-2"
                    >
                        <Sparkles class="w-4 h-4" />
                        <span>Join Waitlist (Early Access + 30% Off)</span>
                    </button>
                </template>
            </div>
        </div>
    </header>
</template>
