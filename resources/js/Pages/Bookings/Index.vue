<script setup>
import { ref, computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { 
    Calendar, 
    Clock, 
    ShieldCheck, 
    Lock, 
    ArrowRight, 
    CheckCircle2, 
    AlertCircle,
    Compass,
    X
} from 'lucide-vue-next';

const props = defineProps({
    bookings: {
        type: Array,
        default: () => [],
    },
});

const activeTab = ref('all'); // 'all', 'upcoming', 'completed', 'disputed'
const disputeTargetBooking = ref(null);
const disputeForm = useForm({
    reason: 'Poor Service Quality / Not As Described',
    description: '',
});

const openDisputeModal = (booking) => {
    disputeTargetBooking.value = booking;
    disputeForm.reset();
    disputeForm.clearErrors();
};

const submitDispute = () => {
    if (!disputeTargetBooking.value) return;
    disputeForm.post(route('bookings.dispute', disputeTargetBooking.value.reference), {
        onSuccess: () => {
            disputeTargetBooking.value = null;
            disputeForm.reset();
        },
    });
};

const filteredBookings = computed(() => {
    if (activeTab.value === 'upcoming') {
        return props.bookings.filter(b => ['PENDING_ACCEPTANCE', 'CONFIRMED', 'IN_PROGRESS', 'RESCHEDULE_REQUESTED'].includes(b.status));
    }
    if (activeTab.value === 'completed') {
        return props.bookings.filter(b => b.status === 'COMPLETED');
    }
    if (activeTab.value === 'disputed') {
        return props.bookings.filter(b => ['DISPUTED', 'CANCELED'].includes(b.status));
    }
    return props.bookings;
});

const getStatusBadge = (status) => {
    switch (status) {
        case 'CONFIRMED':
            return { label: 'Confirmed', class: 'bg-emerald-500/15 border-emerald-500/30 text-emerald-400' };
        case 'COMPLETED':
            return { label: 'Completed (Payment Released)', class: 'bg-brand-teal-500/15 border-brand-teal-500/30 text-brand-teal-300' };
        case 'PENDING_ACCEPTANCE':
            return { label: 'Pending Artisan Acceptance', class: 'bg-amber-500/15 border-amber-500/30 text-amber-300' };
        case 'DISPUTED':
            return { label: 'Disputed (Payout Paused)', class: 'bg-rose-500/15 border-rose-500/30 text-rose-400' };
        case 'CANCELED':
            return { label: 'Canceled & Refunded', class: 'bg-slate-500/15 border-slate-500/30 text-slate-400' };
        default:
            return { label: status, class: 'bg-white/10 text-white' };
    }
};
</script>

<template>
    <Head title="My Bookings | DiasporaPlug EU" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-extrabold text-white font-display">My Bookings</h1>
                    <p class="text-xs text-slate-400 mt-0.5">Track your appointments, Secure Payment Protection, and service completions.</p>
                </div>
                <Link
                    :href="route('explore')"
                    class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-brand-orange-500 hover:bg-brand-orange-600 transition-colors inline-flex items-center gap-1.5"
                >
                    <Compass class="w-4 h-4" />
                    <span>Explore Directory</span>
                </Link>
            </div>
        </template>

        <div class="py-8 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <!-- Filter Tabs -->
            <div class="flex items-center gap-2 border-b border-white/[0.08] pb-3 overflow-x-auto no-scrollbar">
                <button
                    v-for="tab in [
                        { id: 'all', label: 'All Bookings' },
                        { id: 'upcoming', label: 'Upcoming & Active' },
                        { id: 'completed', label: 'Completed' },
                        { id: 'disputed', label: 'Disputed & Canceled' },
                    ]"
                    :key="tab.id"
                    @click="activeTab = tab.id"
                    :class="[
                        'px-4 py-2 rounded-xl text-xs font-semibold transition-all whitespace-nowrap',
                        activeTab === tab.id 
                            ? 'bg-white/[0.1] text-white shadow-sm' 
                            : 'text-slate-400 hover:text-white'
                    ]"
                >
                    {{ tab.label }}
                </button>
            </div>

            <!-- Bookings List -->
            <div v-if="filteredBookings.length > 0" class="space-y-4">
                <div
                    v-for="b in filteredBookings"
                    :key="b.id"
                    class="p-6 rounded-3xl glass-panel border border-white/10 flex flex-col md:flex-row items-start md:items-center justify-between gap-4 hover:border-white/20 transition-all"
                >
                    <div class="space-y-1.5 flex-1">
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-extrabold text-white font-display">{{ b.reference }}</span>
                            <span :class="['px-2.5 py-0.5 rounded-full text-[10px] font-bold border', getStatusBadge(b.status).class]">
                                {{ getStatusBadge(b.status).label }}
                            </span>
                        </div>
                        <h3 class="text-base font-bold text-white">{{ b.service_title }}</h3>
                        <p class="text-xs text-slate-400">Artisan: <strong class="text-slate-200">{{ b.artisan_name }}</strong> • Scheduled: {{ b.scheduled_start_at }}</p>
                    </div>

                    <div class="flex flex-wrap items-center justify-between md:justify-end gap-3 sm:gap-4 w-full md:w-auto pt-3 md:pt-0 border-t md:border-t-0 border-white/[0.08]">
                        <div class="text-left md:text-right">
                            <span class="text-[10px] uppercase tracking-wider text-slate-400 block">Total Amount</span>
                            <span class="text-base font-extrabold text-white">€{{ b.total_amount }}</span>
                        </div>

                        <button
                            v-if="b.can_dispute"
                            type="button"
                            @click="openDisputeModal(b)"
                            class="px-3.5 py-2 rounded-xl text-xs font-semibold text-rose-300 bg-rose-500/10 hover:bg-rose-500/20 border border-rose-500/30 transition-colors inline-flex items-center gap-1.5"
                        >
                            <AlertCircle class="w-3.5 h-3.5" />
                            <span>Report Issue / Dispute</span>
                        </button>

                        <Link
                            :href="route('bookings.show', b.reference)"
                            class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-white/[0.08] hover:bg-white/[0.15] transition-colors flex items-center gap-1.5"
                        >
                            <span>Manage Booking</span>
                            <ArrowRight class="w-3.5 h-3.5" />
                        </Link>
                    </div>
                </div>
            </div>

            <!-- Empty State -->
            <div v-else class="text-center py-16 rounded-3xl glass-panel p-8">
                <Calendar class="w-12 h-12 mx-auto text-slate-500 mb-3" />
                <h3 class="text-base font-bold text-white">No bookings found in this view</h3>
                <p class="text-xs text-slate-400 mt-1 max-w-sm mx-auto">
                    When you book cooks, barbers, tailors, or logistics, your appointments and payment protection status appear here.
                </p>
            </div>
        </div>

        <!-- Report Issue / Dispute Modal -->
        <div v-if="disputeTargetBooking" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-md">
            <div class="w-full max-w-lg p-6 sm:p-8 rounded-3xl bg-[#0B1117] border border-white/10 shadow-2xl space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-lg font-bold text-white">Report an Issue / Open Dispute</h3>
                        <p class="text-xs text-slate-400 mt-0.5">{{ disputeTargetBooking.reference }} &bull; {{ disputeTargetBooking.service_title }}</p>
                    </div>
                    <button type="button" @click="disputeTargetBooking = null" class="text-slate-400 hover:text-white"><X class="w-5 h-5" /></button>
                </div>
                <p class="text-xs text-slate-300 leading-relaxed">
                    Reporting an issue freezes payout settlement so our Compliance &amp; Support team can review the booking and arbitrate a fair resolution.
                </p>

                <form @submit.prevent="submitDispute" class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">Issue / Reason</label>
                        <select v-model="disputeForm.reason" class="w-full py-2.5 px-3 rounded-xl bg-[#111A22] border border-white/10 text-white text-xs">
                            <option value="Artisan No-Show">Artisan No-Show / Unresponsive</option>
                            <option value="Poor Service Quality / Not As Described">Poor Service Quality / Not As Described</option>
                            <option value="Incomplete Work">Incomplete Work</option>
                            <option value="Billing or Scheduling Issue">Billing or Scheduling Issue</option>
                            <option value="Safety or Conduct Issue">Safety or Conduct Issue</option>
                            <option value="Other Booking Issue">Other Booking Issue</option>
                        </select>
                        <p v-if="disputeForm.errors.reason" class="text-[11px] text-rose-400 mt-1">{{ disputeForm.errors.reason }}</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">Details &amp; Evidence Description</label>
                        <textarea v-model="disputeForm.description" rows="4" required minlength="10" placeholder="Describe what happened so our team can investigate..." class="w-full py-2.5 px-3 rounded-xl bg-white/[0.04] border border-white/10 text-white text-xs"></textarea>
                        <p v-if="disputeForm.errors.description" class="text-[11px] text-rose-400 mt-1">{{ disputeForm.errors.description }}</p>
                    </div>

                    <div class="flex justify-end gap-3 pt-2">
                        <button type="button" @click="disputeTargetBooking = null" class="px-4 py-2 text-xs font-semibold text-slate-400 hover:text-white">Cancel</button>
                        <button type="submit" :disabled="disputeForm.processing" class="px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-rose-600 hover:bg-rose-700 disabled:opacity-50">
                            {{ disputeForm.processing ? 'Submitting...' : 'Submit Issue / Dispute' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
