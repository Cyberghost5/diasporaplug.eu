<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { useLocale } from '@/composables/useLocale';
import { 
    LayoutDashboard, 
    ShieldCheck, 
    AlertTriangle, 
    Users, 
    Layers,
    FileText,
    ShieldAlert,
    ExternalLink,
    CreditCard,
    KeyRound,
    Link2
} from 'lucide-vue-next';

const props = defineProps({
    title: {
        type: String,
        default: 'Admin Console',
    },
});

const { t } = useLocale();
const page = usePage();

const navItems = [
    { key: 'admin_nav_overview', routeName: 'admin.dashboard', permission: 'view_dashboard', icon: LayoutDashboard },
    { key: 'admin_nav_kyc', routeName: 'admin.kyc', permission: 'manage_kyc', icon: ShieldCheck },
    { key: 'admin_nav_disputes', routeName: 'admin.disputes', permission: 'manage_disputes', icon: AlertTriangle },
    { key: 'admin_nav_users', routeName: 'admin.users', activeMatch: 'admin.users*', permission: 'manage_users', icon: Users },
    { key: 'admin_nav_categories', routeName: 'admin.categories', permission: 'manage_categories', icon: Layers },
    { key: 'admin_nav_affiliates', routeName: 'admin.affiliates.index', permission: 'manage_affiliates', icon: Link2 },
    { key: 'admin_nav_roles', routeName: 'admin.roles.index', permission: 'manage_admins', icon: KeyRound },
    { key: 'admin_nav_gateways', routeName: 'admin.settings', permission: 'manage_settings', icon: CreditCard },
    { key: 'admin_nav_cms', routeName: 'admin.cms', permission: 'manage_cms', icon: FileText },
];

const visibleNavItems = computed(() => {
    const permissions = page.props.auth?.permissions || [];
    return navItems.filter((item) => permissions.includes(item.permission));
});

const roleBadgeLabel = computed(() => page.props.auth?.admin_role_name || t('super_admin'));
const resolvedTitle = computed(() => (props.title === 'Admin Console' ? t('admin_console') : props.title));
</script>

<template>
    <Head :title="`${resolvedTitle} | ${t('admin_console')}`" />

    <AuthenticatedLayout>
        <!-- Admin Subheader & Navigation -->
        <div class="border-b border-white/[0.08] bg-[#070D12]">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="py-4 flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-amber-500/10 border border-amber-500/30 text-amber-400 flex items-center justify-center">
                            <ShieldAlert class="w-5 h-5" />
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h1 class="text-base font-black text-white tracking-tight whitespace-nowrap">{{ t('admin_operations') }}</h1>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-amber-500/15 text-amber-300 border border-amber-500/30 uppercase tracking-wider whitespace-nowrap shrink-0">
                                    {{ roleBadgeLabel }}
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-400">{{ t('admin_operations_subtitle') }}</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <Link :href="route('dashboard')" class="text-xs font-semibold text-slate-400 hover:text-white px-3 py-1.5 rounded-lg hover:bg-white/[0.05] transition-colors whitespace-nowrap shrink-0">
                            &larr; {{ t('standard_dashboard') }}
                        </Link>
                    </div>
                </div>

                <!-- Admin Tabs (Filtered by Permissions, clean wrap instead of horizontal clip) -->
                <div class="flex flex-wrap items-center gap-1.5 pb-3">
                    <Link
                        v-for="item in visibleNavItems"
                        :key="item.routeName"
                        :href="route(item.routeName)"
                        :class="[
                            'px-3 py-2 rounded-xl text-xs font-bold transition-all inline-flex items-center gap-1.5 whitespace-nowrap shrink-0',
                            route().current(item.activeMatch || item.routeName)
                                ? 'bg-amber-500/15 text-amber-300 border border-amber-500/30'
                                : 'text-slate-400 hover:text-white hover:bg-white/[0.05]'
                        ]"
                    >
                        <component :is="item.icon" class="w-3.5 h-3.5 shrink-0" />
                        <span>{{ t(item.key) }}</span>
                    </Link>
                </div>
            </div>
        </div>

        <!-- Main Slot -->
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <slot />
        </div>
    </AuthenticatedLayout>
</template>
