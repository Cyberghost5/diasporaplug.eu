<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import CurrencySwitcher from '@/Components/CurrencySwitcher.vue';
import LanguageSwitcher from '@/Components/LanguageSwitcher.vue';
import { useLocale } from '@/composables/useLocale';
import { 
    Menu, 
    X, 
    Sparkles, 
    Compass, 
    CreditCard, 
    HelpCircle, 
    ArrowRight,
    ShieldCheck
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

const emit = defineEmits([]);

const { t } = useLocale();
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
            'fixed top-0 left-0 right-0 z-50 transition-all duration-300 px-3 sm:px-6 lg:px-8',
            isScrolled ? 'py-3 bg-[#04080C]/90 backdrop-blur-xl border-b border-white/[0.08] shadow-2xl shadow-black/50' : 'py-4 sm:py-5 bg-transparent'
        ]"
    >
        <div class="max-w-7xl mx-auto flex items-center justify-between gap-2 sm:gap-3">
            <!-- Left: Brand Logo -->
            <Link :href="route('home')" class="flex items-center gap-3 group shrink-0">
                <ApplicationLogo size="md" />
            </Link>

            <!-- Center: Primary Navigation Links (Floating Glass Pill on Desktop) -->
            <nav class="hidden lg:flex items-center gap-1 bg-[#070D12]/80 backdrop-blur-md px-2.5 py-1.5 rounded-2xl border border-white/10 shadow-lg shadow-black/20">
                <Link 
                    :href="route('explore')" 
                    :class="[
                        'px-3 py-1.5 text-xs font-semibold rounded-xl transition-all inline-flex items-center gap-1.5 whitespace-nowrap shrink-0',
                        route().current('explore') 
                            ? 'bg-white/10 text-white shadow-sm' 
                            : 'text-slate-300 hover:text-white hover:bg-white/[0.05]'
                    ]"
                >
                    <Compass class="w-3.5 h-3.5 text-brand-teal-400 shrink-0" />
                    <span>{{ t('explore_directory') }}</span>
                </Link>

                <Link 
                    :href="route('pricing')" 
                    :class="[
                        'px-3 py-1.5 text-xs font-semibold rounded-xl transition-all inline-flex items-center gap-1.5 whitespace-nowrap shrink-0',
                        route().current('pricing') 
                            ? 'bg-white/10 text-white shadow-sm' 
                            : 'text-slate-300 hover:text-white hover:bg-white/[0.05]'
                    ]"
                >
                    <CreditCard class="w-3.5 h-3.5 text-brand-orange-400 shrink-0" />
                    <span>{{ t('membership_pricing') }}</span>
                </Link>

                <Link 
                    :href="route('how-it-works')" 
                    :class="[
                        'px-3 py-1.5 text-xs font-semibold rounded-xl transition-all inline-flex items-center gap-1.5 whitespace-nowrap shrink-0',
                        route().current('how-it-works') 
                            ? 'bg-white/10 text-white shadow-sm' 
                            : 'text-slate-300 hover:text-white hover:bg-white/[0.05]'
                    ]"
                >
                    <HelpCircle class="w-3.5 h-3.5 text-brand-cyan shrink-0" />
                    <span>{{ t('how_it_works') }}</span>
                </Link>

                <Link 
                    :href="route('artisan.apply')" 
                    :class="[
                        'px-3 py-1.5 text-xs font-semibold rounded-xl transition-all inline-flex items-center gap-1.5 whitespace-nowrap shrink-0',
                        route().current('artisan.apply') 
                            ? 'bg-brand-teal-500/20 text-brand-teal-300 shadow-sm' 
                            : 'text-brand-teal-300 hover:text-white hover:bg-white/[0.05]'
                    ]"
                >
                    <ShieldCheck class="w-3.5 h-3.5 text-brand-teal-400 shrink-0" />
                    <span>{{ t('become_an_artisan') }}</span>
                </Link>

                <Link 
                    :href="route('contact')" 
                    :class="[
                        'px-3 py-1.5 text-xs font-semibold rounded-xl transition-all inline-flex items-center gap-1.5 whitespace-nowrap shrink-0',
                        route().current('contact') 
                            ? 'bg-white/10 text-white shadow-sm' 
                            : 'text-slate-300 hover:text-white hover:bg-white/[0.05]'
                    ]"
                >
                    <span>{{ t('contact_support_nav') }}</span>
                </Link>
            </nav>

            <!-- Right: Action CTAs -->
            <div class="hidden lg:flex items-center gap-2.5 shrink-0">
                <CurrencySwitcher />
                <LanguageSwitcher />

                <Link
                    v-if="$page.props.auth?.user"
                    :href="route('dashboard')"
                    class="px-4 py-2 text-xs font-bold rounded-xl bg-white/[0.08] hover:bg-white/[0.12] text-white border border-white/10 transition-colors shadow-sm whitespace-nowrap shrink-0"
                >
                    {{ t('dashboard') }}
                </Link>

                <template v-else>
                    <Link
                        v-if="canLogin"
                        :href="route('login')"
                        class="px-3.5 py-2 text-xs font-semibold text-slate-300 hover:text-white rounded-xl hover:bg-white/[0.05] transition-colors whitespace-nowrap shrink-0"
                    >
                        {{ t('sign_in') }}
                    </Link>

                    <Link
                        v-if="canRegister"
                        :href="route('register')"
                        class="px-4 py-2 text-xs font-bold text-white rounded-xl bg-gradient-to-r from-brand-orange-500 to-amber-500 hover:from-brand-orange-600 shadow-lg shadow-brand-orange-500/20 transition-all whitespace-nowrap shrink-0"
                    >
                        {{ t('create_free_account') }}
                    </Link>
                </template>
            </div>

            <!-- Mobile Right Controls (Fits comfortably on 360px phones in all 7 languages) -->
            <div class="flex lg:hidden items-center gap-1.5 sm:gap-2 shrink-0">
                <CurrencySwitcher />
                <LanguageSwitcher />

                <Link
                    v-if="$page.props.auth?.user"
                    :href="route('dashboard')"
                    class="hidden sm:inline-flex px-3 py-1.5 text-xs font-bold rounded-xl bg-white/[0.08] hover:bg-white/[0.12] text-white border border-white/10 whitespace-nowrap"
                >
                    {{ t('dashboard') }}
                </Link>

                <Link
                    v-else-if="canLogin"
                    :href="route('login')"
                    class="hidden sm:inline-flex px-3 py-1.5 text-xs font-semibold rounded-xl bg-white/[0.06] hover:bg-white/[0.1] text-slate-200 border border-white/10 whitespace-nowrap"
                >
                    {{ t('sign_in') }}
                </Link>

                <button
                    type="button"
                    @click="mobileMenuOpen = !mobileMenuOpen"
                    :aria-label="t('toggle_nav_menu')"
                    class="p-1.5 sm:p-2 rounded-xl bg-white/[0.06] border border-white/10 text-slate-200 hover:text-white transition-colors shrink-0"
                >
                    <Menu v-if="!mobileMenuOpen" class="w-5 h-5" />
                    <X v-else class="w-5 h-5" />
                </button>
            </div>
        </div>

        <!-- Mobile Drawer Menu (No Launching Banner) -->
        <div 
            v-if="mobileMenuOpen" 
            class="lg:hidden mt-3 p-4 rounded-2xl bg-[#070D12] border border-white/10 shadow-2xl backdrop-blur-2xl flex flex-col gap-2 animate-in fade-in slide-in-from-top-4 duration-200"
        >
            <Link 
                :href="route('explore')" 
                @click="mobileMenuOpen = false"
                class="px-3.5 py-2.5 rounded-xl text-slate-200 hover:bg-white/[0.06] flex items-center gap-3 text-xs font-semibold"
            >
                <Compass class="w-4 h-4 text-brand-teal-400" />
                <span>{{ t('explore_directory') }}</span>
            </Link>

            <Link 
                :href="route('pricing')" 
                @click="mobileMenuOpen = false"
                class="px-3.5 py-2.5 rounded-xl text-slate-200 hover:bg-white/[0.06] flex items-center gap-3 text-xs font-semibold"
            >
                <CreditCard class="w-4 h-4 text-brand-orange-400" />
                <span>{{ t('membership_pricing') }}</span>
            </Link>

            <Link 
                :href="route('how-it-works')" 
                @click="mobileMenuOpen = false"
                class="px-3.5 py-2.5 rounded-xl text-slate-200 hover:bg-white/[0.06] flex items-center gap-3 text-xs font-semibold"
            >
                <HelpCircle class="w-4 h-4 text-brand-cyan" />
                <span>{{ t('how_it_works') }}</span>
            </Link>

            <Link 
                :href="route('artisan.apply')" 
                @click="mobileMenuOpen = false"
                class="px-3.5 py-2.5 rounded-xl text-brand-teal-300 hover:bg-white/[0.06] flex items-center gap-3 text-xs font-semibold"
            >
                <ShieldCheck class="w-4 h-4 text-brand-teal-400" />
                <span>{{ t('become_an_artisan_kyc') }}</span>
            </Link>

            <Link 
                :href="route('contact')" 
                @click="mobileMenuOpen = false"
                class="px-3.5 py-2.5 rounded-xl text-slate-200 hover:bg-white/[0.06] flex items-center gap-3 text-xs font-semibold"
            >
                <HelpCircle class="w-4 h-4 text-emerald-400" />
                <span>{{ t('contact_support_nav') }}</span>
            </Link>

            <div class="pt-3 border-t border-white/[0.08] flex flex-col gap-2">
                <template v-if="$page.props.auth?.user">
                    <Link
                        :href="route('dashboard')"
                        class="w-full text-center py-2.5 rounded-xl bg-white/[0.08] text-white font-bold text-xs"
                    >
                        {{ t('dashboard') }}
                    </Link>
                </template>
                <template v-else>
                    <Link
                        :href="route('login')"
                        class="w-full text-center py-2.5 rounded-xl bg-white/[0.05] text-slate-200 font-semibold text-xs"
                    >
                        {{ t('sign_in') }}
                    </Link>
                    <Link
                        v-if="canRegister"
                        :href="route('register')"
                        @click="mobileMenuOpen = false"
                        class="w-full py-2.5 rounded-xl bg-gradient-to-r from-brand-orange-500 to-amber-500 text-white font-black text-xs shadow-lg shadow-brand-orange-500/25 flex items-center justify-center gap-2"
                    >
                        <Sparkles class="w-4 h-4 text-amber-200" />
                        <span>{{ t('create_free_account') }}</span>
                    </Link>
                </template>
            </div>
        </div>
    </header>
</template>
