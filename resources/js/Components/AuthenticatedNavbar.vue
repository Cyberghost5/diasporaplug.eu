<script setup>
import { ref, computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import LanguageSwitcher from '@/Components/LanguageSwitcher.vue';
import ImpersonationBanner from '@/Components/ImpersonationBanner.vue';
import PhonePromptModal from '@/Components/PhonePromptModal.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { useLocale } from '@/composables/useLocale';
import {
    Compass,
    Briefcase,
    Menu,
    X,
    ShieldCheck,
    MessageSquare,
    CalendarCheck,
    ShieldAlert,
    ClipboardList,
    MailCheck,
    MessageCircle,
    CheckCircle2,
    Store
} from 'lucide-vue-next';

const showingNavigationDropdown = ref(false);
const { t } = useLocale();
const page = usePage();

const user = computed(() => page.props.auth?.user || null);
const artisanProfiles = computed(() => page.props.auth?.artisan_profiles || []);
const activeProfileId = computed(() => page.props.auth?.active_artisan_profile_id || null);

const switchBusinessProfile = (profileId) => {
    if (Number(profileId) === Number(activeProfileId.value)) return;
    showingNavigationDropdown.value = false;
    router.post(route('artisan.profiles.switch'), { profile_id: profileId }, { preserveScroll: true });
};
const verificationSent = ref(false);
const resendingVerification = ref(false);

const verifyWhatsAppHref = computed(() => {
    const base = page.props.siteContact?.whatsapp_direct_url || '';
    if (!base || !user.value?.email) return '';
    const msg = t('verify_email_wa_message', { email: user.value.email }).trim();
    const sep = base.includes('?') ? '&' : '?';
    return `${base}${sep}text=${encodeURIComponent(msg)}`;
});

const resendVerificationLink = () => {
    if (resendingVerification.value) return;
    resendingVerification.value = true;
    router.post(
        route('verification.send'),
        {},
        {
            preserveScroll: true,
            onSuccess: () => {
                verificationSent.value = true;
            },
            onFinish: () => {
                resendingVerification.value = false;
            },
        }
    );
};

const dashboardHref = computed(() => {
    const role = user.value?.role;
    if (role === 'ARTISAN') return route('artisan.dashboard');
    if (role === 'AFFILIATE') return route('affiliate.dashboard');
    return route('dashboard');
});
</script>

<template>
    <div v-if="user">
        <ImpersonationBanner />
        <nav class="border-b border-white/[0.08] bg-[#070D12]/90 backdrop-blur-xl sticky top-0 z-50">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex h-16 justify-between items-center gap-3">
                    <div class="flex items-center gap-3 xl:gap-6 min-w-0">
                        <!-- Brand Logo -->
                        <Link :href="route('home')" class="shrink-0">
                            <ApplicationLogo size="sm" />
                        </Link>

                        <!-- Nav Links Desktop & Tablet -->
                        <div class="hidden md:flex items-center gap-1">
                            <Link
                                :href="dashboardHref"
                                :class="[
                                    'px-2.5 lg:px-3 py-2 rounded-xl text-xs font-semibold transition-colors whitespace-nowrap shrink-0 inline-flex items-center gap-1.5',
                                    route().current('dashboard') || route().current('artisan.dashboard') || route().current('affiliate.dashboard')
                                        ? 'bg-white/[0.08] text-white'
                                        : 'text-slate-400 hover:text-white hover:bg-white/[0.04]'
                                ]"
                            >
                                <Briefcase v-if="user.role === 'ARTISAN'" class="w-3.5 h-3.5 text-brand-teal-400 shrink-0" />
                                <span>{{ t('dashboard') }}</span>
                            </Link>

                            <Link
                                :href="route('explore')"
                                :class="[
                                    'px-2.5 lg:px-3 py-2 rounded-xl text-xs font-semibold transition-colors inline-flex items-center gap-1.5 whitespace-nowrap shrink-0',
                                    route().current('explore') || route().current('artisan.show')
                                        ? 'bg-white/[0.08] text-white'
                                        : 'text-slate-400 hover:text-white hover:bg-white/[0.04]'
                                ]"
                            >
                                <Compass class="w-3.5 h-3.5 text-brand-teal-400 shrink-0" />
                                <span>{{ t('explore_directory') }}</span>
                            </Link>

                            <Link
                                v-if="user.role === 'ARTISAN'"
                                :href="route('artisan.orders')"
                                :class="[
                                    'px-2.5 lg:px-3 py-2 rounded-xl text-xs font-semibold transition-colors inline-flex items-center gap-1.5 whitespace-nowrap shrink-0',
                                    route().current('artisan.orders')
                                        ? 'bg-white/[0.08] text-white'
                                        : 'text-slate-400 hover:text-white hover:bg-white/[0.04]'
                                ]"
                            >
                                <ClipboardList class="w-3.5 h-3.5 text-brand-teal-400 shrink-0" />
                                <span>{{ t('nav_customer_orders') }}</span>
                            </Link>

                            <Link
                                :href="route('bookings.index')"
                                :class="[
                                    'px-2.5 lg:px-3 py-2 rounded-xl text-xs font-semibold transition-colors inline-flex items-center gap-1.5 whitespace-nowrap shrink-0',
                                    route().current('bookings.*')
                                        ? 'bg-white/[0.08] text-white'
                                        : 'text-slate-400 hover:text-white hover:bg-white/[0.04]'
                                ]"
                            >
                                <CalendarCheck class="w-3.5 h-3.5 text-brand-orange-400 shrink-0" />
                                <span>{{ user.role === 'ARTISAN' ? t('nav_my_purchases') : t('bookings') }}</span>
                            </Link>

                            <Link
                                :href="route('messages.index')"
                                :class="[
                                    'px-2.5 lg:px-3 py-2 rounded-xl text-xs font-semibold transition-colors inline-flex items-center gap-1.5 whitespace-nowrap shrink-0',
                                    route().current('messages.*')
                                        ? 'bg-white/[0.08] text-white'
                                        : 'text-slate-400 hover:text-white hover:bg-white/[0.04]'
                                ]"
                            >
                                <MessageSquare class="w-3.5 h-3.5 text-brand-cyan-400 shrink-0" />
                                <span>{{ t('messages') }}</span>
                            </Link>

                            <!-- Admin Console link -->
                            <Link
                                v-if="user.role === 'ADMIN'"
                                :href="route(page.props.auth?.admin_home_route || 'admin.dashboard')"
                                :class="[
                                    'px-2.5 lg:px-3 py-1.5 rounded-xl text-xs font-bold border transition-colors inline-flex items-center gap-1.5 whitespace-nowrap shrink-0',
                                    route().current('admin.*')
                                        ? 'bg-amber-500/20 text-amber-300 border-amber-500/40'
                                        : 'bg-amber-500/10 text-amber-400 border-amber-500/30 hover:bg-amber-500/20'
                                ]"
                            >
                                <ShieldAlert class="w-3.5 h-3.5 shrink-0" />
                                <span>{{ t('admin_console') }}</span>
                            </Link>

                            <!-- Affiliate Portal link (for users with secondary affiliate access) -->
                            <Link
                                v-if="page.props.auth?.is_affiliate && user.role !== 'AFFILIATE'"
                                :href="route('affiliate.dashboard')"
                                :class="[
                                    'px-2.5 lg:px-3 py-1.5 rounded-xl text-xs font-bold border transition-colors inline-flex items-center gap-1.5 whitespace-nowrap shrink-0',
                                    route().current('affiliate.*')
                                        ? 'bg-brand-orange-500/25 text-brand-orange-200 border-brand-orange-500/45'
                                        : 'bg-brand-orange-500/15 text-brand-orange-300 border-brand-orange-500/30 hover:bg-brand-orange-500/25'
                                ]"
                            >
                                <ShieldCheck class="w-3.5 h-3.5 shrink-0" />
                                <span>{{ t('affiliate_portal') }}</span>
                            </Link>
                        </div>
                    </div>

                    <!-- Right User Dropdown -->
                    <div class="hidden md:flex md:items-center md:ms-3 gap-2 shrink-0">
                        <LanguageSwitcher />

                        <div class="relative ms-1">
                            <Dropdown align="right" width="48">
                                <template #trigger>
                                    <button
                                        type="button"
                                        class="inline-flex items-center gap-2 rounded-xl px-2.5 lg:px-3 py-2 text-xs font-semibold text-slate-300 hover:text-white hover:bg-white/[0.05] transition-colors border border-white/10 whitespace-nowrap shrink-0"
                                    >
                                        <div class="w-6 h-6 rounded-lg overflow-hidden shrink-0 ring-1 ring-white/15">
                                            <UserAvatar
                                                :src="user.avatar_url"
                                                :name="user.name"
                                                text-class="text-[10px]"
                                            />
                                        </div>
                                        <span class="max-w-[90px] xl:max-w-[130px] truncate">{{ user.name }}</span>
                                        <span class="hidden xl:inline-block text-[10px] px-1.5 py-0.5 rounded bg-white/[0.06] font-bold text-slate-400 uppercase whitespace-nowrap shrink-0">
                                            {{ t('role_' + (user.role || '').toLowerCase(), user.role) }}
                                        </span>
                                    </button>
                                </template>

                                <template #content>
                                    <div class="p-1 bg-[#0B1117] border border-white/10 rounded-2xl shadow-2xl">
                                        <div
                                            v-if="user.role === 'ARTISAN' && artisanProfiles.length > 1"
                                            class="px-2.5 py-2 mb-1 border-b border-white/[0.08] space-y-1"
                                        >
                                            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">
                                                {{ t('mp_switch_label') }}
                                            </span>
                                            <button
                                                v-for="bp in artisanProfiles"
                                                :key="bp.id"
                                                type="button"
                                                @click="switchBusinessProfile(bp.id)"
                                                :class="[
                                                    'w-full text-left px-2.5 py-1.5 rounded-xl text-xs font-semibold flex items-center justify-between gap-2 transition-colors',
                                                    Number(bp.id) === Number(activeProfileId)
                                                        ? 'bg-brand-orange-500/20 text-brand-orange-300'
                                                        : 'text-slate-300 hover:bg-white/[0.06] hover:text-white'
                                                ]"
                                            >
                                                <span class="truncate inline-flex items-center gap-1.5">
                                                    <Store class="w-3.5 h-3.5 shrink-0" />
                                                    <span class="truncate">{{ bp.business_name }}</span>
                                                </span>
                                                <CheckCircle2 v-if="Number(bp.id) === Number(activeProfileId)" class="w-3.5 h-3.5 shrink-0 text-brand-orange-400" />
                                            </button>
                                        </div>
                                        <DropdownLink
                                            v-if="user.role === 'ARTISAN'"
                                            :href="route('artisan.business.edit')"
                                            class="text-xs text-brand-teal-300 hover:text-white rounded-xl whitespace-nowrap"
                                        >
                                            {{ t('edit_business_page') }}
                                        </DropdownLink>
                                        <DropdownLink :href="route('profile.edit')" class="text-xs text-slate-300 hover:text-white rounded-xl whitespace-nowrap">
                                            {{ t('profile_settings') }}
                                        </DropdownLink>
                                        <DropdownLink :href="route('pricing')" class="text-xs text-slate-300 hover:text-white rounded-xl whitespace-nowrap">
                                            {{ t('membership_pricing') }}
                                        </DropdownLink>
                                        <DropdownLink :href="route('contact')" class="text-xs text-emerald-300 hover:text-white rounded-xl whitespace-nowrap">
                                            {{ t('contact_support_nav') }}
                                        </DropdownLink>
                                        <DropdownLink
                                            v-if="user.role === 'ADMIN'"
                                            :href="route(page.props.auth?.admin_home_route || 'admin.dashboard')"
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
                    <div class="flex items-center gap-1.5 sm:gap-2 md:hidden shrink-0">
                        <LanguageSwitcher />
                        <button
                            type="button"
                            @click="showingNavigationDropdown = !showingNavigationDropdown"
                            :aria-label="t('toggle_nav_menu')"
                            class="p-1.5 sm:p-2 rounded-xl text-slate-400 hover:text-white bg-white/[0.05] shrink-0"
                        >
                            <Menu v-if="!showingNavigationDropdown" class="w-5 h-5 sm:w-6 sm:h-6" />
                            <X v-else class="w-5 h-5 sm:w-6 sm:h-6" />
                        </button>
                    </div>
                </div>
            </div>

            <!-- Mobile Drawer -->
            <div v-if="showingNavigationDropdown" class="md:hidden px-4 pt-2 pb-4 space-y-2 bg-[#0B1117] border-b border-white/10">
                <Link
                    :href="dashboardHref"
                    @click="showingNavigationDropdown = false"
                    class="block px-3 py-2 rounded-xl text-sm font-semibold text-slate-200 hover:bg-white/[0.05]"
                >
                    {{ t('dashboard') }}
                </Link>
                <Link
                    :href="route('explore')"
                    @click="showingNavigationDropdown = false"
                    class="block px-3 py-2 rounded-xl text-sm font-semibold text-slate-200 hover:bg-white/[0.05]"
                >
                    {{ t('explore_directory') }}
                </Link>
                <Link
                    v-if="user.role === 'ARTISAN'"
                    :href="route('artisan.orders')"
                    @click="showingNavigationDropdown = false"
                    class="block px-3 py-2 rounded-xl text-sm font-semibold text-slate-200 hover:bg-white/[0.05]"
                >
                    {{ t('nav_customer_orders') }}
                </Link>
                <Link
                    :href="route('bookings.index')"
                    @click="showingNavigationDropdown = false"
                    class="block px-3 py-2 rounded-xl text-sm font-semibold text-slate-200 hover:bg-white/[0.05]"
                >
                    {{ user.role === 'ARTISAN' ? t('nav_my_purchases') : t('bookings') }}
                </Link>
                <Link
                    :href="route('messages.index')"
                    @click="showingNavigationDropdown = false"
                    class="block px-3 py-2 rounded-xl text-sm font-semibold text-slate-200 hover:bg-white/[0.05]"
                >
                    {{ t('messages') }}
                </Link>
                <Link
                    :href="route('pricing')"
                    @click="showingNavigationDropdown = false"
                    class="block px-3 py-2 rounded-xl text-sm font-semibold text-slate-200 hover:bg-white/[0.05]"
                >
                    {{ t('membership_pricing') }}
                </Link>
                <Link
                    :href="route('contact')"
                    @click="showingNavigationDropdown = false"
                    class="block px-3 py-2 rounded-xl text-sm font-semibold text-emerald-300 hover:bg-white/[0.05]"
                >
                    {{ t('contact_support_nav') }}
                </Link>
                <div
                    v-if="user.role === 'ARTISAN' && artisanProfiles.length > 1"
                    class="px-3 py-2 mb-1 rounded-xl bg-white/[0.03] border border-white/[0.08] space-y-1.5"
                >
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">
                        {{ t('mp_switch_label') }}
                    </span>
                    <button
                        v-for="bp in artisanProfiles"
                        :key="`mob-${bp.id}`"
                        type="button"
                        @click="switchBusinessProfile(bp.id)"
                        :class="[
                            'w-full text-left px-2.5 py-1.5 rounded-lg text-xs font-semibold flex items-center justify-between gap-2',
                            Number(bp.id) === Number(activeProfileId)
                                ? 'bg-brand-orange-500/20 text-brand-orange-300'
                                : 'text-slate-300 hover:bg-white/[0.05]'
                        ]"
                    >
                        <span class="truncate">{{ bp.business_name }}</span>
                        <CheckCircle2 v-if="Number(bp.id) === Number(activeProfileId)" class="w-3.5 h-3.5 shrink-0 text-brand-orange-400" />
                    </button>
                </div>
                <Link
                    v-if="user.role === 'ARTISAN'"
                    :href="route('artisan.business.edit')"
                    @click="showingNavigationDropdown = false"
                    class="block px-3 py-2 rounded-xl text-sm font-semibold text-brand-teal-300 hover:bg-white/[0.05]"
                >
                    {{ t('edit_business_page') }}
                </Link>
                <Link
                    :href="route('profile.edit')"
                    @click="showingNavigationDropdown = false"
                    class="block px-3 py-2 rounded-xl text-sm font-semibold text-slate-200 hover:bg-white/[0.05]"
                >
                    {{ t('profile_settings') }}
                </Link>
                <Link
                    v-if="page.props.auth?.is_affiliate && user.role !== 'AFFILIATE'"
                    :href="route('affiliate.dashboard')"
                    @click="showingNavigationDropdown = false"
                    class="block px-3 py-2 rounded-xl text-sm font-semibold text-brand-orange-300 hover:bg-white/[0.05]"
                >
                    {{ t('affiliate_portal') }}
                </Link>
                <Link
                    v-if="user.role === 'ADMIN'"
                    :href="route(page.props.auth?.admin_home_route || 'admin.dashboard')"
                    @click="showingNavigationDropdown = false"
                    class="block px-3 py-2 rounded-xl text-sm font-semibold text-amber-400 hover:bg-white/[0.05]"
                >
                    {{ t('admin_console') }}
                </Link>
                <div class="pt-2 border-t border-white/[0.08] flex items-center justify-between px-3">
                    <span class="text-xs text-slate-400">{{ user.email }}</span>
                    <Link :href="route('logout')" method="post" as="button" class="text-xs font-semibold text-rose-400">
                        {{ t('sign_out') }}
                    </Link>
                </div>
            </div>
        </nav>

        <!-- Gentle Email Confirmation Reminder (when user is logged in before verifying) -->
        <div
            v-if="user && !user.email_verified_at && !route().current('verification.notice')"
            class="border-b border-amber-500/25 bg-amber-500/10"
        >
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs">
                <div class="flex items-center gap-2 text-amber-100">
                    <MailCheck class="w-4 h-4 text-amber-400 shrink-0" />
                    <span>{{ t('verify_banner_text', { email: user.email }) }}</span>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span
                        v-if="verificationSent"
                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-500/20 border border-emerald-500/30 text-emerald-300 font-semibold"
                    >
                        <CheckCircle2 class="w-3.5 h-3.5" />
                        <span>{{ t('verify_banner_sent') }}</span>
                    </span>
                    <button
                        v-else
                        type="button"
                        @click="resendVerificationLink"
                        :disabled="resendingVerification"
                        class="px-3 py-1 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold transition-colors disabled:opacity-50"
                    >
                        {{ resendingVerification ? t('sending_email') : t('verify_banner_resend') }}
                    </button>
                    <a
                        v-if="verifyWhatsAppHref"
                        :href="verifyWhatsAppHref"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-1 px-3 py-1 rounded-lg bg-emerald-600/80 hover:bg-emerald-500 text-white font-semibold transition-colors"
                    >
                        <MessageCircle class="w-3.5 h-3.5" />
                        <span>{{ t('verify_banner_whatsapp') }}</span>
                    </a>
                </div>
            </div>
        </div>

        <PhonePromptModal />
    </div>
</template>
