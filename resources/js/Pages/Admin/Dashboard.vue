<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { 
    TrendingUp, 
    ShieldCheck, 
    AlertTriangle, 
    CreditCard, 
    Users, 
    CalendarCheck, 
    Lock, 
    ArrowUpRight,
    CheckCircle2,
    Clock,
    DollarSign,
    Sparkles
} from 'lucide-vue-next';

const props = defineProps({
    metrics: {
        type: Object,
        required: true,
    },
    recentBookings: {
        type: Array,
        default: () => [],
    },
    pendingKycList: {
        type: Array,
        default: () => [],
    },
    recentDisputes: {
        type: Array,
        default: () => [],
    },
    recentTransactions: {
        type: Array,
        default: () => [],
    },
});
</script>

<template>
    <AdminLayout title="Executive Overview">
        <div class="space-y-8">
            <!-- Key Metric Cards Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                <!-- GMV -->
                <div class="p-6 rounded-3xl bg-[#070D12] border border-white/10 relative overflow-hidden group hover:border-brand-teal-500/40 transition-all">
                    <div class="flex items-center justify-between text-slate-400 mb-2">
                        <span class="text-xs font-bold uppercase tracking-wider">Gross Bookings GMV</span>
                        <div class="p-2 rounded-xl bg-brand-teal-500/10 text-brand-teal-400">
                            <TrendingUp class="w-4 h-4" />
                        </div>
                    </div>
                    <div class="text-3xl font-black text-white font-display">
                        €{{ Number(metrics.total_gmv).toLocaleString('en-EU', { minimumFractionDigits: 2 }) }}
                    </div>
                    <p class="text-[11px] text-slate-400 mt-2 flex items-center gap-1">
                        <span class="text-emerald-400 font-bold">€{{ Number(metrics.escrow_held).toLocaleString('en-EU', { minimumFractionDigits: 2 }) }}</span>
                        <span>under Secure Payment Protection</span>
                    </p>
                </div>

                <!-- MRR -->
                <div class="p-6 rounded-3xl bg-[#070D12] border border-white/10 relative overflow-hidden group hover:border-brand-orange-500/40 transition-all">
                    <div class="flex items-center justify-between text-slate-400 mb-2">
                        <span class="text-xs font-bold uppercase tracking-wider">Monthly Recurring Rev</span>
                        <div class="p-2 rounded-xl bg-brand-orange-500/10 text-brand-orange-400">
                            <CreditCard class="w-4 h-4" />
                        </div>
                    </div>
                    <div class="text-3xl font-black text-white font-display">
                        €{{ Number(metrics.mrr).toLocaleString('en-EU', { minimumFractionDigits: 2 }) }}
                    </div>
                    <p class="text-[11px] text-slate-400 mt-2 flex items-center gap-1">
                        <span class="text-brand-orange-400 font-bold">{{ metrics.active_subscribers }}</span>
                        <span>active VIP Founding Members (€9.99/mo)</span>
                    </p>
                </div>

                <!-- Pending KYC -->
                <div class="p-6 rounded-3xl bg-[#070D12] border border-white/10 relative overflow-hidden group hover:border-amber-500/40 transition-all">
                    <div class="flex items-center justify-between text-slate-400 mb-2">
                        <span class="text-xs font-bold uppercase tracking-wider">Pending KYC Audits</span>
                        <div class="p-2 rounded-xl bg-amber-500/10 text-amber-400">
                            <ShieldCheck class="w-4 h-4" />
                        </div>
                    </div>
                    <div class="text-3xl font-black text-white font-display">
                        {{ metrics.pending_kyc_count }}
                    </div>
                    <Link :href="route('admin.kyc', { status: 'PENDING' })" class="text-[11px] text-amber-400 font-bold hover:underline mt-2 inline-flex items-center gap-1">
                        <span>Review verification queue</span>
                        <ArrowUpRight class="w-3.5 h-3.5" />
                    </Link>
                </div>

                <!-- Active Disputes -->
                <div class="p-6 rounded-3xl bg-[#070D12] border border-white/10 relative overflow-hidden group hover:border-rose-500/40 transition-all">
                    <div class="flex items-center justify-between text-slate-400 mb-2">
                        <span class="text-xs font-bold uppercase tracking-wider">Disputes In Review</span>
                        <div class="p-2 rounded-xl bg-rose-500/10 text-rose-400">
                            <AlertTriangle class="w-4 h-4" />
                        </div>
                    </div>
                    <div class="text-3xl font-black text-white font-display">
                        {{ metrics.open_disputes_count }}
                    </div>
                    <Link :href="route('admin.disputes')" class="text-[11px] text-rose-400 font-bold hover:underline mt-2 inline-flex items-center gap-1">
                        <span>Open dispute resolution center</span>
                        <ArrowUpRight class="w-3.5 h-3.5" />
                    </Link>
                </div>
            </div>

            <!-- Operational Sections Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
                
                <!-- Left: Recent Bookings & Escrow Holds (8 Cols) -->
                <div class="lg:col-span-8 space-y-6">
                    <!-- Recent Bookings Table -->
                    <div class="p-6 rounded-3xl bg-[#070D12] border border-white/10 shadow-2xl">
                        <div class="flex items-center justify-between mb-6">
                            <div>
                                <h3 class="text-base font-bold text-white font-display">Recent Marketplace Bookings</h3>
                                <p class="text-xs text-slate-400 mt-0.5">Live platform transactions and service agreements.</p>
                            </div>
                            <span class="text-xs font-bold text-slate-400">Total Bookings: {{ metrics.total_bookings }}</span>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs">
                                <thead>
                                    <tr class="border-b border-white/[0.08] text-slate-400 text-[11px]">
                                        <th class="pb-3 font-semibold">Ref</th>
                                        <th class="pb-3 font-semibold">Client</th>
                                        <th class="pb-3 font-semibold">Artisan</th>
                                        <th class="pb-3 font-semibold">Service</th>
                                        <th class="pb-3 font-semibold">Amount</th>
                                        <th class="pb-3 font-semibold text-right">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-white/[0.05]">
                                    <tr v-for="b in recentBookings" :key="b.id" class="hover:bg-white/[0.02]">
                                        <td class="py-3 font-mono text-brand-orange-400 font-bold">{{ b.reference }}</td>
                                        <td class="py-3 text-white font-medium">{{ b.client_name }}</td>
                                        <td class="py-3 text-slate-300">{{ b.artisan_business }}</td>
                                        <td class="py-3 text-slate-400 truncate max-w-[150px]">{{ b.service }}</td>
                                        <td class="py-3 font-extrabold text-white">€{{ b.amount }}</td>
                                        <td class="py-3 text-right">
                                            <span 
                                                :class="[
                                                    'px-2 py-0.5 rounded-full text-[10px] font-bold border inline-block',
                                                    b.status === 'COMPLETED' ? 'bg-emerald-500/15 border-emerald-500/30 text-emerald-300' :
                                                    b.status === 'CONFIRMED' ? 'bg-brand-teal-500/15 border-brand-teal-500/30 text-brand-teal-300' :
                                                    b.status === 'DISPUTED' ? 'bg-rose-500/15 border-rose-500/30 text-rose-300' :
                                                    'bg-white/10 text-slate-300'
                                                ]"
                                            >
                                                {{ b.status }}
                                            </span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Pending KYC Queue Preview -->
                    <div class="p-6 rounded-3xl bg-[#070D12] border border-white/10 shadow-2xl">
                        <div class="flex items-center justify-between mb-4">
                            <div>
                                <h3 class="text-base font-bold text-white font-display">Priority KYC Submissions</h3>
                                <p class="text-xs text-slate-400 mt-0.5">Artisans awaiting EU ID and address validation.</p>
                            </div>
                            <Link :href="route('admin.kyc')" class="text-xs text-amber-400 font-bold hover:underline">
                                View Full Queue &rarr;
                            </Link>
                        </div>

                        <div v-if="pendingKycList.length === 0" class="py-8 text-center text-xs text-slate-500">
                            No pending KYC audits! All artisans are verified.
                        </div>

                        <div v-else class="space-y-3">
                            <div 
                                v-for="item in pendingKycList" 
                                :key="item.id"
                                class="p-4 rounded-2xl bg-white/[0.03] border border-white/5 flex items-center justify-between gap-4"
                            >
                                <div>
                                    <div class="flex items-center gap-2">
                                        <h4 class="text-xs font-bold text-white">{{ item.business_name }}</h4>
                                        <span class="text-[10px] text-slate-400">({{ item.city }}, {{ item.country }})</span>
                                    </div>
                                    <p class="text-[11px] text-slate-400 mt-0.5">
                                        {{ item.owner_name }} &bull; {{ item.email }} &bull; {{ item.category }}
                                    </p>
                                </div>
                                <Link 
                                    :href="route('admin.kyc')" 
                                    class="px-3 py-1.5 rounded-xl bg-amber-500/15 hover:bg-amber-500/25 border border-amber-500/30 text-amber-300 text-xs font-bold transition-colors"
                                >
                                    Inspect & Verify
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right: Active Disputes & Audit Trail (4 Cols) -->
                <div class="lg:col-span-4 space-y-6">
                    <!-- Open Disputes Widget -->
                    <div class="p-6 rounded-3xl bg-[#070D12] border border-white/10 shadow-2xl">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-base font-bold text-white font-display">Payment Disputes</h3>
                            <Link :href="route('admin.disputes')" class="text-xs text-rose-400 font-bold hover:underline">
                                Arbitrate &rarr;
                            </Link>
                        </div>

                        <div v-if="recentDisputes.length === 0" class="py-8 text-center text-xs text-slate-500">
                            No active disputes. Marketplace payment protection health is 100%.
                        </div>

                        <div v-else class="space-y-3">
                            <div 
                                v-for="d in recentDisputes" 
                                :key="d.id"
                                class="p-4 rounded-2xl bg-rose-500/[0.05] border border-rose-500/20 text-xs space-y-1.5"
                            >
                                <div class="flex items-center justify-between">
                                    <span class="font-mono font-bold text-rose-300">#{{ d.booking_reference }}</span>
                                    <span class="font-extrabold text-white">€{{ d.amount }}</span>
                                </div>
                                <p class="text-slate-300 font-medium">{{ d.reason }}</p>
                                <div class="text-[10px] text-slate-500 flex items-center justify-between pt-1">
                                    <span>{{ d.client_name }} vs {{ d.artisan_business }}</span>
                                    <span>{{ d.created_at }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Platform Financial Audit Ledger -->
                    <div class="p-6 rounded-3xl bg-[#070D12] border border-white/10 shadow-2xl">
                        <h3 class="text-base font-bold text-white font-display mb-4">Real-Time Ledger Stream</h3>
                        <div class="space-y-2.5">
                            <div 
                                v-for="t in recentTransactions" 
                                :key="t.id"
                                class="p-3 rounded-2xl bg-white/[0.02] border border-white/5 flex items-center justify-between text-xs"
                            >
                                <div>
                                    <span class="font-bold text-white block">{{ t.type }}</span>
                                    <span class="text-[10px] text-slate-400">{{ t.created_at }} &bull; {{ t.status }}</span>
                                </div>
                                <span class="font-mono font-extrabold text-emerald-400">€{{ t.amount }}</span>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </AdminLayout>
</template>
