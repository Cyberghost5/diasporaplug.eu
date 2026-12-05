<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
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

defineProps({
    title: {
        type: String,
        default: 'Admin Console',
    },
});

const page = usePage();

const navItems = [
    { name: 'Executive Overview', routeName: 'admin.dashboard', permission: 'view_dashboard', icon: LayoutDashboard },
    { name: 'KYC Verification', routeName: 'admin.kyc', permission: 'manage_kyc', icon: ShieldCheck },
    { name: 'Disputes & Protection', routeName: 'admin.disputes', permission: 'manage_disputes', icon: AlertTriangle },
    { name: 'User Management', routeName: 'admin.users', activeMatch: 'admin.users*', permission: 'manage_users', icon: Users },
    { name: 'Categories', routeName: 'admin.categories', permission: 'manage_categories', icon: Layers },
    { name: 'Affiliates', routeName: 'admin.affiliates.index', permission: 'manage_affiliates', icon: Link2 },
    { name: 'Roles & Admins', routeName: 'admin.roles.index', permission: 'manage_admins', icon: KeyRound },
    { name: 'Payment Gateways', routeName: 'admin.settings', permission: 'manage_settings', icon: CreditCard },
    { name: 'CMS & Policies', routeName: 'admin.cms', permission: 'manage_cms', icon: FileText },
];

const visibleNavItems = computed(() => {
    const permissions = page.props.auth?.permissions || [];
    return navItems.filter((item) => permissions.includes(item.permission));
});

const roleBadgeLabel = computed(() => page.props.auth?.admin_role_name || 'Super Admin');
</script>

<template>
    <Head :title="`${title} | Admin Console`" />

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
                                <h1 class="text-base font-black text-white tracking-tight">Admin Operations</h1>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-amber-500/15 text-amber-300 border border-amber-500/30 uppercase tracking-wider">
                                    {{ roleBadgeLabel }}
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-400">Role-scoped administration for KYC compliance, disputes, users, categories, and platform settings.</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <Link :href="route('dashboard')" class="text-xs font-semibold text-slate-400 hover:text-white px-3 py-1.5 rounded-lg hover:bg-white/[0.05] transition-colors">
                            &larr; Standard Dashboard
                        </Link>
                    </div>
                </div>

                <!-- Admin Tabs (Filtered by Permissions) -->
                <div class="flex items-center gap-2 overflow-x-auto pb-2 scrollbar-none">
                    <Link
                        v-for="item in visibleNavItems"
                        :key="item.routeName"
                        :href="route(item.routeName)"
                        :class="[
                            'px-4 py-2.5 rounded-xl text-xs font-bold transition-all flex items-center gap-2 whitespace-nowrap',
                            route().current(item.activeMatch || item.routeName)
                                ? 'bg-amber-500/15 text-amber-300 border border-amber-500/30'
                                : 'text-slate-400 hover:text-white hover:bg-white/[0.05]'
                        ]"
                    >
                        <component :is="item.icon" class="w-4 h-4" />
                        <span>{{ item.name }}</span>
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
