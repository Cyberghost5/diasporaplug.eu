<script setup>
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { 
    AlertTriangle, 
    Lock, 
    CheckCircle2, 
    RotateCcw, 
    ShieldCheck, 
    X, 
    Calendar,
    DollarSign,
    Scale
} from 'lucide-vue-next';

const props = defineProps({
    disputes: {
        type: Array,
        default: () => [],
    },
});

const activeDispute = ref(null);

const resolveForm = useForm({
    resolution: 'REFUND_CLIENT',
    admin_notes: '',
});

const openResolveModal = (dispute) => {
    activeDispute.value = dispute;
    resolveForm.resolution = 'REFUND_CLIENT';
    resolveForm.admin_notes = '';
};

const submitResolution = () => {
    if (!activeDispute.value) return;

    resolveForm.post(route('admin.disputes.resolve', activeDispute.value.id), {
        onSuccess: () => {
            activeDispute.value = null;
            resolveForm.reset();
        },
    });
};
</script>

<template>
    <AdminLayout title="Dispute & Payment Protection Resolution">
        <div class="space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h2 class="text-xl font-black text-white font-display flex items-center gap-2">
                        <Scale class="w-5 h-5 text-rose-400" />
                        <span>Dispute &amp; Payment Protection Tribunal</span>
                    </h2>
                    <p class="text-xs text-slate-400 mt-1">
                        Arbitrate customer dissatisfaction claims, no-shows, and release or refund protected booking payments.
                    </p>
                </div>
            </div>

            <div v-if="disputes.length === 0" class="p-12 text-center rounded-3xl bg-[#070D12] border border-white/10">
                <CheckCircle2 class="w-12 h-12 text-emerald-400 mx-auto mb-3" />
                <h3 class="text-base font-bold text-white">No active dispute tickets</h3>
                <p class="text-xs text-slate-400 mt-1 max-w-sm mx-auto">
                    All bookings are operating smoothly under Secure Payment Protection rules.
                </p>
            </div>

            <!-- Disputes List -->
            <div v-else class="space-y-4">
                <div
                    v-for="dispute in disputes"
                    :key="dispute.id"
                    class="p-6 rounded-3xl bg-[#070D12] border border-white/10 space-y-4 hover:border-white/20 transition-all shadow-xl"
                >
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div class="flex items-center gap-3">
                            <span class="px-2.5 py-1 rounded-lg bg-rose-500/15 border border-rose-500/30 font-mono font-bold text-xs text-rose-300">
                                #{{ dispute.booking_reference }}
                            </span>
                            <span 
                                :class="[
                                    'px-2.5 py-0.5 rounded-full text-[10px] font-bold border',
                                    ['OPEN', 'UNDER_REVIEW'].includes(dispute.status) 
                                        ? 'bg-rose-500/20 text-rose-300 border-rose-500/30 animate-pulse' 
                                        : 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30'
                                ]"
                            >
                                {{ dispute.status }}
                            </span>
                            <span class="text-xs text-slate-400">Created: {{ dispute.created_at }}</span>
                        </div>

                        <!-- Amount in Escrow -->
                        <div class="flex items-center gap-4">
                            <div class="text-left md:text-right">
                                <span class="text-[10px] uppercase font-bold text-slate-400 block">Funds Frozen</span>
                                <span class="text-lg font-extrabold text-white">€{{ dispute.total_amount }}</span>
                            </div>

                            <button
                                v-if="['OPEN', 'UNDER_REVIEW'].includes(dispute.status)"
                                type="button"
                                @click="openResolveModal(dispute)"
                                class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-gradient-to-r from-rose-600 to-amber-600 hover:from-rose-700 hover:to-amber-700 shadow-lg shadow-rose-600/20 flex items-center gap-1.5"
                            >
                                <Scale class="w-3.5 h-3.5" />
                                <span>Arbitrate Dispute</span>
                            </button>
                        </div>
                    </div>

                    <!-- Parties & Details Grid -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 p-4 rounded-2xl bg-white/[0.02] border border-white/5 text-xs">
                        <div>
                            <span class="text-slate-400 block mb-0.5 font-semibold">Client (Complainant)</span>
                            <div class="text-white font-bold">{{ dispute.client_name }}</div>
                            <div class="text-slate-400 text-[11px]">{{ dispute.client_email }}</div>
                        </div>

                        <div>
                            <span class="text-slate-400 block mb-0.5 font-semibold">Artisan Provider</span>
                            <div class="text-white font-bold">{{ dispute.artisan_business }}</div>
                            <div class="text-slate-400 text-[11px]">{{ dispute.artisan_email }}</div>
                        </div>

                        <div>
                            <span class="text-slate-400 block mb-0.5 font-semibold">Service Package</span>
                            <div class="text-white font-bold truncate">{{ dispute.service_title }}</div>
                            <div class="text-slate-400 text-[11px]">Subtotal: €{{ dispute.subtotal_amount }}</div>
                        </div>
                    </div>

                    <!-- Dispute Reason & Description -->
                    <div class="p-4 rounded-2xl bg-rose-500/[0.03] border border-rose-500/10 space-y-1.5 text-xs">
                        <div class="font-bold text-rose-300">Reason: {{ dispute.reason }}</div>
                        <p class="text-slate-300 leading-relaxed">{{ dispute.description }}</p>
                    </div>

                    <!-- Past Resolution Details if already settled -->
                    <div v-if="dispute.admin_resolution_notes" class="p-4 rounded-2xl bg-emerald-500/[0.05] border border-emerald-500/20 text-xs space-y-1">
                        <div class="flex items-center gap-2 text-emerald-400 font-bold">
                            <CheckCircle2 class="w-4 h-4" />
                            <span>Resolution Arbitrated by {{ dispute.resolved_by || 'Admin' }}:</span>
                        </div>
                        <p class="text-slate-200">{{ dispute.admin_resolution_notes }}</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Arbitration Modal -->
        <div v-if="activeDispute" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/85 backdrop-blur-md">
            <div class="w-full max-w-xl p-6 sm:p-8 rounded-3xl bg-[#0B1117] border border-white/10 shadow-2xl space-y-5">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-lg font-black text-white">Dispute Arbitration Ruling</h3>
                        <p class="text-xs text-slate-400">Ref: {{ activeDispute.booking_reference }} &bull; Protected Amount: €{{ activeDispute.total_amount }}</p>
                    </div>
                    <button @click="activeDispute = null" class="text-slate-400 hover:text-white p-1 rounded-lg hover:bg-white/[0.05]">
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <form @submit.prevent="submitResolution" class="space-y-4">
                    <!-- Resolution Options -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-2">Select Binding Settlement Action</label>
                        <div class="space-y-2">
                            <label :class="['p-3 rounded-2xl border cursor-pointer block transition-all', resolveForm.resolution === 'REFUND_CLIENT' ? 'bg-rose-500/15 border-rose-500 text-white' : 'bg-white/[0.03] border-white/10 text-slate-300 hover:bg-white/[0.05]']">
                                <div class="flex items-center gap-2">
                                    <input type="radio" value="REFUND_CLIENT" v-model="resolveForm.resolution" class="accent-rose-500" />
                                    <span class="text-xs font-bold">100% Refund to Client (€{{ activeDispute.total_amount }})</span>
                                </div>
                                <p class="text-[11px] text-slate-400 mt-1 ml-5">Returns the full protected payment to the client's original payment method. Booking marked REFUNDED.</p>
                            </label>

                            <label :class="['p-3 rounded-2xl border cursor-pointer block transition-all', resolveForm.resolution === 'RELEASE_ARTISAN' ? 'bg-emerald-500/15 border-emerald-500 text-white' : 'bg-white/[0.03] border-white/10 text-slate-300 hover:bg-white/[0.05]']">
                                <div class="flex items-center gap-2">
                                    <input type="radio" value="RELEASE_ARTISAN" v-model="resolveForm.resolution" class="accent-emerald-500" />
                                    <span class="text-xs font-bold">Release Payout to Artisan (€{{ activeDispute.subtotal_amount }})</span>
                                </div>
                                <p class="text-[11px] text-slate-400 mt-1 ml-5">Dismisses the claim and releases funds to the artisan's payout balance. Booking marked COMPLETED.</p>
                            </label>

                            <label :class="['p-3 rounded-2xl border cursor-pointer block transition-all', resolveForm.resolution === 'SPLIT' ? 'bg-amber-500/15 border-amber-500 text-white' : 'bg-white/[0.03] border-white/10 text-slate-300 hover:bg-white/[0.05]']">
                                <div class="flex items-center gap-2">
                                    <input type="radio" value="SPLIT" v-model="resolveForm.resolution" class="accent-amber-500" />
                                    <span class="text-xs font-bold">50 / 50 Split Compromise</span>
                                </div>
                                <p class="text-[11px] text-slate-400 mt-1 ml-5">Refunds 50% to the client and credits 50% to the artisan's earnings.</p>
                            </label>
                        </div>
                    </div>

                    <!-- Admin Resolution Notes -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">Official Arbitration Rationale & Audit Notes</label>
                        <textarea
                            v-model="resolveForm.admin_notes"
                            rows="3"
                            required
                            placeholder="Detail why this decision was reached (visible on official transaction records)..."
                            class="w-full p-3 rounded-xl bg-white/[0.04] border border-white/10 text-xs text-white placeholder-slate-500"
                        ></textarea>
                    </div>

                    <div class="flex justify-end gap-3 pt-2 border-t border-white/10">
                        <button type="button" @click="activeDispute = null" class="px-4 py-2 text-xs font-semibold text-slate-400 hover:text-white">Cancel</button>
                        <button
                            type="submit"
                            :disabled="resolveForm.processing || !resolveForm.admin_notes.trim()"
                            class="px-6 py-2.5 rounded-xl text-xs font-bold text-white bg-gradient-to-r from-rose-600 to-amber-600 hover:from-rose-700 hover:to-amber-700 shadow-lg"
                        >
                            Execute Binding Settlement
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AdminLayout>
</template>
