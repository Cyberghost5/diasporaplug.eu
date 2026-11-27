<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { 
    LayoutDashboard, 
    ShieldCheck, 
    AlertTriangle, 
    Users, 
    FileText,
    ShieldAlert,
    ExternalLink,
    CreditCard
} from 'lucide-vue-next';

defineProps({
    title: {
        type: String,
        default: 'Admin Console',
    },
});

const navItems = [
    { name: 'Executive Overview', routeName: 'admin.dashboard', icon: LayoutDashboard },
    { name: 'KYC Verification', routeName: 'admin.kyc', icon: ShieldCheck },
    { name: 'Disputes & Escrow', routeName: 'admin.disputes', icon: AlertTriangle },
    { name: 'User Management', routeName: 'admin.users', icon: Users },
    { name: 'Payment Gateways', routeName: 'admin.settings', icon: CreditCard },
    { name: 'CMS & Policies', routeName: 'admin.cms', icon: FileText },
];
</script>

<template>
    <Head :title="`${title} | Super Admin Console`" />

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
                                <h1 class="text-base font-black text-white tracking-tight">Super Admin Operations</h1>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-amber-500/15 text-amber-300 border border-amber-500/30 uppercase tracking-wider">
                                    EU Compliance Tier
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-400">KYC onboarding audits, Stripe escrow dispute arbitration, and MRR intelligence.</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <Link :href="route('dashboard')" class="text-xs font-semibold text-slate-400 hover:text-white px-3 py-1.5 rounded-lg hover:bg-white/[0.05] transition-colors">
                            &larr; Standard Dashboard
                        </Link>
                    </div>
                </div>

                <!-- Admin Tabs -->
                <div class="flex items-center gap-2 overflow-x-auto pb-2 scrollbar-none">
                    <Link
                        v-for="item in navItems"
                        :key="item.routeName"
                        :href="route(item.routeName)"
                        :class="[
                            'px-4 py-2.5 rounded-xl text-xs font-bold transition-all flex items-center gap-2 whitespace-nowrap',
                            route().current(item.routeName)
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
