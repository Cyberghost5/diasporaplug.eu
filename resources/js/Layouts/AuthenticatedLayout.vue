<script setup>
import { ref } from 'vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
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
</script>

<template>
    <div class="min-h-screen bg-[#04080C] text-slate-100 selection:bg-[#F15A24] selection:text-white">
        <!-- Top Nav -->
        <nav class="border-b border-white/[0.08] bg-[#070D12]/80 backdrop-blur-xl sticky top-0 z-40">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex h-16 justify-between items-center">
                    <div class="flex items-center gap-8">
                        <!-- Brand Logo -->
                        <Link :href="route('home')">
                            <ApplicationLogo size="sm" />
                        </Link>

                        <!-- Nav Links Desktop -->
                        <div class="hidden sm:flex items-center gap-1">
                            <Link
                                :href="route('dashboard')"
                                :class="[
                                    'px-3.5 py-2 rounded-xl text-xs font-semibold transition-colors',
                                    route().current('dashboard') 
                                        ? 'bg-white/[0.08] text-white' 
                                        : 'text-slate-400 hover:text-white hover:bg-white/[0.04]'
                                ]"
                            >
                                Dashboard
                            </Link>

                            <Link
                                :href="route('explore')"
                                class="px-3.5 py-2 rounded-xl text-xs font-semibold text-slate-400 hover:text-white hover:bg-white/[0.04] transition-colors flex items-center gap-1.5"
                            >
                                <Compass class="w-3.5 h-3.5 text-brand-teal-400" />
                                <span>Explore Directory</span>
                            </Link>

                            <Link
                                :href="route('bookings.index')"
                                :class="[
                                    'px-3.5 py-2 rounded-xl text-xs font-semibold transition-colors flex items-center gap-1.5',
                                    route().current('bookings.*')
                                        ? 'bg-white/[0.08] text-white'
                                        : 'text-slate-400 hover:text-white hover:bg-white/[0.04]'
                                ]"
                            >
                                <CalendarCheck class="w-3.5 h-3.5 text-brand-orange-400" />
                                <span>Bookings</span>
                            </Link>

                            <Link
                                :href="route('messages.index')"
                                :class="[
                                    'px-3.5 py-2 rounded-xl text-xs font-semibold transition-colors flex items-center gap-1.5',
                                    route().current('messages.*')
                                        ? 'bg-white/[0.08] text-white'
                                        : 'text-slate-400 hover:text-white hover:bg-white/[0.04]'
                                ]"
                            >
                                <MessageSquare class="w-3.5 h-3.5 text-brand-cyan-400" />
                                <span>Messages</span>
                            </Link>

                            <Link
                                :href="route('pricing')"
                                class="px-3.5 py-2 rounded-xl text-xs font-semibold text-slate-400 hover:text-white hover:bg-white/[0.04] transition-colors"
                            >
                                Membership
                            </Link>

                            <!-- Artisan Portal link -->
                            <Link
                                v-if="$page.props.auth?.user?.role === 'ARTISAN'"
                                :href="route('artisan.dashboard')"
                                class="px-3 py-1.5 rounded-xl text-xs font-bold bg-brand-teal-900/60 text-brand-teal-300 border border-brand-teal-700/50 hover:bg-brand-teal-900 transition-colors flex items-center gap-1.5"
                            >
                                <Briefcase class="w-3.5 h-3.5" />
                                <span>Artisan Portal</span>
                            </Link>

                            <!-- Super Admin link -->
                            <Link
                                v-if="$page.props.auth?.user?.role === 'ADMIN'"
                                :href="route('admin.dashboard')"
                                class="px-3 py-1.5 rounded-xl text-xs font-bold bg-amber-500/10 text-amber-400 border border-amber-500/30 hover:bg-amber-500/20 transition-colors flex items-center gap-1.5"
                            >
                                <ShieldAlert class="w-3.5 h-3.5" />
                                <span>Admin Console</span>
                            </Link>
                        </div>
                    </div>

                    <!-- Right User Dropdown -->
                    <div class="hidden sm:flex sm:items-center sm:ms-6">
                        <div class="relative ms-3">
                            <Dropdown align="right" width="48">
                                <template #trigger>
                                    <button
                                        type="button"
                                        class="inline-flex items-center gap-2 rounded-xl px-3 py-2 text-xs font-semibold text-slate-300 hover:text-white hover:bg-white/[0.05] transition-colors border border-white/10"
                                    >
                                        <div class="w-6 h-6 rounded-lg bg-brand-orange-500/20 text-brand-orange-400 font-bold flex items-center justify-center text-xs">
                                            {{ $page.props.auth.user.name.charAt(0) }}
                                        </div>
                                        <span>{{ $page.props.auth.user.name }}</span>
                                        <span class="text-[10px] px-1.5 py-0.5 rounded bg-white/[0.06] font-bold text-slate-400">
                                            {{ $page.props.auth.user.role }}
                                        </span>
                                    </button>
                                </template>

                                <template #content>
                                    <div class="p-1 bg-[#0B1117] border border-white/10 rounded-2xl shadow-2xl">
                                        <DropdownLink :href="route('profile.edit')" class="text-xs text-slate-300 hover:text-white rounded-xl">
                                            Profile Settings
                                        </DropdownLink>
                                        <DropdownLink
                                            v-if="$page.props.auth.user.role === 'ARTISAN'"
                                            :href="route('artisan.dashboard')"
                                            class="text-xs text-brand-teal-300 hover:text-white rounded-xl"
                                        >
                                            Artisan Storefront
                                        </DropdownLink>
                                        <DropdownLink
                                            v-if="$page.props.auth.user.role === 'ADMIN'"
                                            :href="route('admin.dashboard')"
                                            class="text-xs text-amber-300 hover:text-white rounded-xl"
                                        >
                                            Admin Console
                                        </DropdownLink>
                                        <DropdownLink :href="route('logout')" method="post" as="button" class="text-xs text-rose-400 hover:text-rose-300 rounded-xl">
                                            Sign Out
                                        </DropdownLink>
                                    </div>
                                </template>
                            </Dropdown>
                        </div>
                    </div>

                    <!-- Mobile Menu Hamburger -->
                    <div class="flex items-center sm:hidden">
                        <button
                            @click="showingNavigationDropdown = !showingNavigationDropdown"
                            class="p-2 rounded-xl text-slate-400 hover:text-white bg-white/[0.05]"
                        >
                            <Menu v-if="!showingNavigationDropdown" class="w-6 h-6" />
                            <X v-else class="w-6 h-6" />
                        </button>
                    </div>
                </div>
            </div>

            <!-- Mobile Drawer -->
            <div v-if="showingNavigationDropdown" class="sm:hidden px-4 pt-2 pb-4 space-y-2 bg-[#0B1117] border-b border-white/10">
                <Link
                    :href="route('dashboard')"
                    class="block px-3 py-2 rounded-xl text-sm font-semibold text-slate-200 hover:bg-white/[0.05]"
                >
                    Dashboard
                </Link>
                <Link
                    :href="route('explore')"
                    class="block px-3 py-2 rounded-xl text-sm font-semibold text-slate-200 hover:bg-white/[0.05]"
                >
                    Explore Directory
                </Link>
                <Link
                    :href="route('bookings.index')"
                    class="block px-3 py-2 rounded-xl text-sm font-semibold text-slate-200 hover:bg-white/[0.05]"
                >
                    My Bookings
                </Link>
                <Link
                    :href="route('messages.index')"
                    class="block px-3 py-2 rounded-xl text-sm font-semibold text-slate-200 hover:bg-white/[0.05]"
                >
                    Messages
                </Link>
                <Link
                    :href="route('pricing')"
                    class="block px-3 py-2 rounded-xl text-sm font-semibold text-slate-200 hover:bg-white/[0.05]"
                >
                    Membership & Pricing
                </Link>
                <Link
                    v-if="$page.props.auth?.user?.role === 'ARTISAN'"
                    :href="route('artisan.dashboard')"
                    class="block px-3 py-2 rounded-xl text-sm font-semibold text-brand-teal-300 hover:bg-white/[0.05]"
                >
                    Artisan Storefront
                </Link>
                <Link
                    v-if="$page.props.auth?.user?.role === 'ADMIN'"
                    :href="route('admin.dashboard')"
                    class="block px-3 py-2 rounded-xl text-sm font-semibold text-amber-400 hover:bg-white/[0.05]"
                >
                    Admin Console
                </Link>
                <div class="pt-2 border-t border-white/[0.08] flex items-center justify-between px-3">
                    <span class="text-xs text-slate-400">{{ $page.props.auth.user.email }}</span>
                    <Link :href="route('logout')" method="post" as="button" class="text-xs font-semibold text-rose-400">
                        Sign Out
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
    </div>
</template>
