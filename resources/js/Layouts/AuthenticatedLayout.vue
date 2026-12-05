<script setup>
import { ref } from 'vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import LanguageSwitcher from '@/Components/LanguageSwitcher.vue';
import CookieConsentBanner from '@/Components/CookieConsentBanner.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { useLocale } from '@/composables/useLocale';
import { Link } from '@inertiajs/vue3';
import { 
    Compass, 
    CreditCard, 
    Briefcase, 
    User, 
    LogOut, 
    Menu, 
    X,
    ShieldCheck,
    MessageSquare,
    CalendarCheck,
    ShieldAlert
} from 'lucide-vue-next';

const showingNavigationDropdown = ref(false);
const { t } = useLocale();
</script>

<template>
    <div class="min-h-screen bg-[#04080C] text-slate-100 selection:bg-[#F15A24] selection:text-white">
        <!-- Top Nav -->
        <nav class="border-b border-white/[0.08] bg-[#070D12]/80 backdrop-blur-xl sticky top-0 z-40">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex h-16 justify-between items-center gap-3">
                    <div class="flex items-center gap-4 xl:gap-6 min-w-0">
                        <!-- Brand Logo -->
                        <Link :href="route('home')" class="shrink-0">
                            <ApplicationLogo size="sm" />
                        </Link>

                        <!-- Nav Links Desktop -->
                        <div class="hidden lg:flex items-center gap-1">
                            <Link
                                :href="route('dashboard')"
                                :class="[
                                    'px-3 py-2 rounded-xl text-xs font-semibold transition-colors whitespace-nowrap shrink-0',
                                    route().current('dashboard') 
                                        ? 'bg-white/[0.08] text-white' 
                                        : 'text-slate-400 hover:text-white hover:bg-white/[0.04]'
                                ]"
                            >
                                {{ t('dashboard') }}
                            </Link>

                            <Link
                                :href="route('explore')"
                                class="px-3 py-2 rounded-xl text-xs font-semibold text-slate-400 hover:text-white hover:bg-white/[0.04] transition-colors inline-flex items-center gap-1.5 whitespace-nowrap shrink-0"
                            >
                                <Compass class="w-3.5 h-3.5 text-brand-teal-400 shrink-0" />
                                <span>{{ t('explore_directory') }}</span>
                            </Link>

                            <Link
                                :href="route('bookings.index')"
                                :class="[
                                    'px-3 py-2 rounded-xl text-xs font-semibold transition-colors inline-flex items-center gap-1.5 whitespace-nowrap shrink-0',
                                    route().current('bookings.*')
                                        ? 'bg-white/[0.08] text-white'
                                        : 'text-slate-400 hover:text-white hover:bg-white/[0.04]'
                                ]"
                            >
                                <CalendarCheck class="w-3.5 h-3.5 text-brand-orange-400 shrink-0" />
                                <span>{{ t('bookings') }}</span>
                            </Link>

                            <Link
                                :href="route('messages.index')"
                                :class="[
                                    'px-3 py-2 rounded-xl text-xs font-semibold transition-colors inline-flex items-center gap-1.5 whitespace-nowrap shrink-0',
                                    route().current('messages.*')
                                        ? 'bg-white/[0.08] text-white'
                                        : 'text-slate-400 hover:text-white hover:bg-white/[0.04]'
                                ]"
                            >
                                <MessageSquare class="w-3.5 h-3.5 text-brand-cyan-400 shrink-0" />
                                <span>{{ t('messages') }}</span>
                            </Link>

                            <!-- Artisan Portal link -->
                            <Link
                                v-if="$page.props.auth?.user?.role === 'ARTISAN'"
                                :href="route('artisan.dashboard')"
                                class="px-3 py-1.5 rounded-xl text-xs font-bold bg-brand-teal-900/60 text-brand-teal-300 border border-brand-teal-700/50 hover:bg-brand-teal-900 transition-colors inline-flex items-center gap-1.5 whitespace-nowrap shrink-0"
                            >
                                <Briefcase class="w-3.5 h-3.5 shrink-0" />
                                <span>{{ t('artisan_portal') }}</span>
                            </Link>

                            <!-- Super Admin link -->
                            <Link
                                v-if="$page.props.auth?.user?.role === 'ADMIN'"
                                :href="route($page.props.auth?.admin_home_route || 'admin.dashboard')"
                                class="px-3 py-1.5 rounded-xl text-xs font-bold bg-amber-500/10 text-amber-400 border border-amber-500/30 hover:bg-amber-500/20 transition-colors inline-flex items-center gap-1.5 whitespace-nowrap shrink-0"
                            >
                                <ShieldAlert class="w-3.5 h-3.5 shrink-0" />
                                <span>{{ t('admin_console') }}</span>
                            </Link>

                            <!-- Affiliate Portal link -->
                            <Link
                                v-if="$page.props.auth?.is_affiliate"
                                :href="route('affiliate.dashboard')"
                                class="px-3 py-1.5 rounded-xl text-xs font-bold bg-brand-orange-500/15 text-brand-orange-300 border border-brand-orange-500/30 hover:bg-brand-orange-500/25 transition-colors inline-flex items-center gap-1.5 whitespace-nowrap shrink-0"
                            >
                                <ShieldCheck class="w-3.5 h-3.5 shrink-0" />
                                <span>{{ t('affiliate_portal') }}</span>
                            </Link>
                        </div>
                    </div>

                    <!-- Right User Dropdown -->
                    <div class="hidden lg:flex lg:items-center lg:ms-4 gap-2 shrink-0">
                        <LanguageSwitcher />

                        <div class="relative ms-1">
                            <Dropdown align="right" width="48">
                                <template #trigger>
                                    <button
                                        type="button"
                                        class="inline-flex items-center gap-2 rounded-xl px-3 py-2 text-xs font-semibold text-slate-300 hover:text-white hover:bg-white/[0.05] transition-colors border border-white/10 whitespace-nowrap shrink-0"
                                    >
                                        <div class="w-6 h-6 rounded-lg overflow-hidden shrink-0 ring-1 ring-white/15">
                                            <UserAvatar
                                                :src="$page.props.auth.user.avatar_url"
                                                :name="$page.props.auth.user.name"
                                                text-class="text-[10px]"
                                            />
                                        </div>
                                        <span class="max-w-[130px] truncate">{{ $page.props.auth.user.name }}</span>
                                        <span class="text-[10px] px-1.5 py-0.5 rounded bg-white/[0.06] font-bold text-slate-400 uppercase whitespace-nowrap shrink-0">
                                            {{ t('role_' + ($page.props.auth.user.role || '').toLowerCase(), $page.props.auth.user.role) }}
                                        </span>
                                    </button>
                                </template>

                                <template #content>
                                    <div class="p-1 bg-[#0B1117] border border-white/10 rounded-2xl shadow-2xl">
                                        <DropdownLink :href="route('profile.edit')" class="text-xs text-slate-300 hover:text-white rounded-xl whitespace-nowrap">
                                            {{ t('profile_settings') }}
                                        </DropdownLink>
                                        <DropdownLink :href="route('pricing')" class="text-xs text-slate-300 hover:text-white rounded-xl whitespace-nowrap">
                                            {{ t('membership_pricing') }}
                                        </DropdownLink>
                                        <DropdownLink
                                            v-if="$page.props.auth.user.role === 'ARTISAN'"
                                            :href="route('artisan.dashboard')"
                                            class="text-xs text-brand-teal-300 hover:text-white rounded-xl whitespace-nowrap"
                                        >
                                            {{ t('artisan_portal') }}
                                        </DropdownLink>
                                        <DropdownLink
                                            v-if="$page.props.auth.user.role === 'ADMIN'"
                                            :href="route($page.props.auth?.admin_home_route || 'admin.dashboard')"
                                            class="text-xs text-amber-300 hover:text-white rounded-xl whitespace-nowrap"
                                        >
                                            {{ t('admin_console') }}
                                        </DropdownLink>
                                        <DropdownLink :href="route('logout')" method="post" as="button" class="text-xs text-rose-400 hover:text-rose-300 rounded-xl whitespace-nowrap">
                                            {{ t('sign_out') }}
                                        </DropdownLink>
                                    </div>
                                </template>
                            </Dropdown>
                        </div>
                    </div>

                    <!-- Mobile Menu Hamburger -->
                    <div class="flex items-center gap-2 lg:hidden shrink-0">
                        <LanguageSwitcher />
                        <button
                            @click="showingNavigationDropdown = !showingNavigationDropdown"
                            class="p-2 rounded-xl text-slate-400 hover:text-white bg-white/[0.05] shrink-0"
                        >
                            <Menu v-if="!showingNavigationDropdown" class="w-6 h-6" />
                            <X v-else class="w-6 h-6" />
                        </button>
                    </div>
                </div>
            </div>

            <!-- Mobile Drawer -->
            <div v-if="showingNavigationDropdown" class="lg:hidden px-4 pt-2 pb-4 space-y-2 bg-[#0B1117] border-b border-white/10">
                <Link
                    :href="route('dashboard')"
                    class="block px-3 py-2 rounded-xl text-sm font-semibold text-slate-200 hover:bg-white/[0.05]"
                >
                    {{ t('dashboard') }}
                </Link>
                <Link
                    :href="route('explore')"
                    class="block px-3 py-2 rounded-xl text-sm font-semibold text-slate-200 hover:bg-white/[0.05]"
                >
                    {{ t('explore_directory') }}
                </Link>
                <Link
                    :href="route('bookings.index')"
                    class="block px-3 py-2 rounded-xl text-sm font-semibold text-slate-200 hover:bg-white/[0.05]"
                >
                    {{ t('bookings') }}
                </Link>
                <Link
                    :href="route('messages.index')"
                    class="block px-3 py-2 rounded-xl text-sm font-semibold text-slate-200 hover:bg-white/[0.05]"
                >
                    {{ t('messages') }}
                </Link>
                <Link
                    :href="route('pricing')"
                    class="block px-3 py-2 rounded-xl text-sm font-semibold text-slate-200 hover:bg-white/[0.05]"
                >
                    {{ t('membership_pricing') }}
                </Link>
                <Link
                    v-if="$page.props.auth?.user?.role === 'ARTISAN'"
                    :href="route('artisan.dashboard')"
                    class="block px-3 py-2 rounded-xl text-sm font-semibold text-brand-teal-300 hover:bg-white/[0.05]"
                >
                    {{ t('artisan_portal') }}
                </Link>
                <Link
                    v-if="$page.props.auth?.is_affiliate"
                    :href="route('affiliate.dashboard')"
                    class="block px-3 py-2 rounded-xl text-sm font-semibold text-brand-orange-300 hover:bg-white/[0.05]"
                >
                    {{ t('affiliate_portal') }}
                </Link>
                <Link
                    v-if="$page.props.auth?.user?.role === 'ADMIN'"
                    :href="route($page.props.auth?.admin_home_route || 'admin.dashboard')"
                    class="block px-3 py-2 rounded-xl text-sm font-semibold text-amber-400 hover:bg-white/[0.05]"
                >
                    {{ t('admin_console') }}
                </Link>
                <div class="pt-2 border-t border-white/[0.08] flex items-center justify-between px-3">
                    <span class="text-xs text-slate-400">{{ $page.props.auth.user.email }}</span>
                    <Link :href="route('logout')" method="post" as="button" class="text-xs font-semibold text-rose-400">
                        {{ t('sign_out') }}
                    </Link>
                </div>
            </div>
        </nav>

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
