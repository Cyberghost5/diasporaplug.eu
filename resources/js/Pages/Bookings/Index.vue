<script setup>
import { ref, computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { useLocale } from '@/composables/useLocale';
import { useCurrency } from '@/composables/useCurrency';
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

const { t, tStatus } = useLocale();
const { formatExact } = useCurrency();

const props = defineProps({
    bookings: {
        type: Array,
        default: () => [],
    },
});

const activeTab = ref('all'); // 'all', 'upcoming', 'completed', 'disputed'
const disputeTargetBooking = ref(null);
const completeTargetBooking = ref(null);
const completeForm = useForm({});
const disputeForm = useForm({
    reason: 'Poor Service Quality / Not As Described',
    description: '',
});

const submitComplete = () => {
    if (!completeTargetBooking.value) return;
    completeForm.post(route('bookings.complete', completeTargetBooking.value.reference), {
        preserveScroll: true,
        onSuccess: () => {
            completeTargetBooking.value = null;
        },
        onError: () => {
            completeTargetBooking.value = null;
        },
    });
};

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

const filterTabs = computed(() => [
    { id: 'all', label: t('bk_tab_all') },
    { id: 'upcoming', label: t('bk_tab_upcoming') },
    { id: 'completed', label: t('bk_tab_completed') },
    { id: 'disputed', label: t('bk_tab_disputed') },
]);

const getStatusBadge = (status) => {
    switch (status) {
        case 'CONFIRMED':
            return { label: t('bk_status_confirmed'), class: 'bg-emerald-500/15 border-emerald-500/30 text-emerald-400' };
        case 'COMPLETED':
            return { label: t('bk_status_completed'), class: 'bg-brand-teal-500/15 border-brand-teal-500/30 text-brand-teal-300' };
        case 'PENDING_ACCEPTANCE':
            return { label: t('bk_status_pending'), class: 'bg-amber-500/15 border-amber-500/30 text-amber-300' };
        case 'DISPUTED':
            return { label: t('bk_status_disputed'), class: 'bg-rose-500/15 border-rose-500/30 text-rose-400' };
        case 'CANCELED':
            return { label: t('bk_status_canceled'), class: 'bg-slate-500/15 border-slate-500/30 text-slate-400' };
        default:
            return { label: tStatus(status), class: 'bg-white/10 text-white' };
    }
};
</script>

<template>
    <Head :title="t('bk_index_page_title')" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-extrabold text-white font-display">{{ t('bk_index_heading') }}</h1>
                    <p class="text-xs text-slate-400 mt-0.5">{{ t('bk_index_subheading') }}</p>
                </div>
                <Link
                    :href="route('explore')"
                    class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-brand-orange-500 hover:bg-brand-orange-600 transition-colors inline-flex items-center gap-1.5"
                >
                    <Compass class="w-4 h-4" />
                    <span>{{ t('bk_explore_directory') }}</span>
                </Link>
            </div>
        </template>

        <div class="py-8 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <div
                v-if="$page.props.flash?.status"
                class="p-4 rounded-2xl bg-emerald-500/15 border border-emerald-500/30 text-xs font-semibold text-emerald-300 flex items-center gap-2"
            >
                <CheckCircle2 class="w-4 h-4 text-emerald-400 shrink-0" />
                <span>{{ $page.props.flash.status }}</span>
            </div>

            <div
                v-if="completeForm.errors.gateway || $page.props.errors?.gateway"
                class="p-4 rounded-2xl bg-rose-500/15 border border-rose-500/40 text-xs font-semibold text-rose-300 flex items-center gap-2"
            >
                <AlertCircle class="w-4 h-4 text-rose-400 shrink-0" />
                <span>{{ completeForm.errors.gateway || $page.props.errors?.gateway }}</span>
            </div>

            <!-- Filter Tabs -->
            <div class="flex items-center gap-2 border-b border-white/[0.08] pb-3 overflow-x-auto no-scrollbar">
                <button
                    v-for="tab in filterTabs"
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
                        <p class="text-xs text-slate-400">{{ t('bk_artisan_label') }} <strong class="text-slate-200">{{ b.artisan_name }}</strong> • {{ t('bk_scheduled_label', { date: b.scheduled_start_at }) }}</p>
                    </div>

                    <div class="flex flex-wrap items-center justify-between md:justify-end gap-3 sm:gap-4 w-full md:w-auto pt-3 md:pt-0 border-t md:border-t-0 border-white/[0.08]">
                        <div class="text-left md:text-right">
                            <span class="text-[10px] uppercase tracking-wider text-slate-400 block">{{ t('bk_total_amount') }}</span>
                            <span class="text-base font-extrabold text-white">{{ formatExact(b.total_amount, b.currency) }}</span>
                        </div>

                        <button
                            v-if="b.can_complete"
                            type="button"
                            @click="completeTargetBooking = b"
                            class="px-3.5 py-2 rounded-xl text-xs font-bold text-white bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-600 transition-colors inline-flex items-center gap-1.5 whitespace-nowrap shrink-0"
                        >
                            <CheckCircle2 class="w-3.5 h-3.5 shrink-0" />
                            <span>{{ t('bk_confirm_completed_btn') }}</span>
                        </button>

                        <button
                            v-if="b.can_dispute"
                            type="button"
                            @click="openDisputeModal(b)"
                            class="px-3.5 py-2 rounded-xl text-xs font-semibold text-rose-300 bg-rose-500/10 hover:bg-rose-500/20 border border-rose-500/30 transition-colors inline-flex items-center gap-1.5 whitespace-nowrap shrink-0"
                        >
                            <AlertCircle class="w-3.5 h-3.5 shrink-0" />
                            <span>{{ t('bk_report_issue_btn') }}</span>
                        </button>

                        <Link
                            :href="route('bookings.show', b.reference)"
                            class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-white/[0.08] hover:bg-white/[0.15] transition-colors inline-flex items-center gap-1.5 whitespace-nowrap shrink-0"
                        >
                            <span>{{ t('bk_manage_booking') }}</span>
                            <ArrowRight class="w-3.5 h-3.5 shrink-0" />
                        </Link>
                    </div>
                </div>
            </div>

            <!-- Empty State -->
            <div v-else class="text-center py-16 rounded-3xl glass-panel p-8">
                <Calendar class="w-12 h-12 mx-auto text-slate-500 mb-3" />
                <h3 class="text-base font-bold text-white">{{ t('bk_empty_title') }}</h3>
                <p class="text-xs text-slate-400 mt-1 max-w-sm mx-auto">
                    {{ t('bk_empty_desc') }}
                </p>
            </div>
        </div>

        <!-- Confirm Completion Modal -->
        <div v-if="completeTargetBooking" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-md">
            <div class="w-full max-w-md p-6 sm:p-8 rounded-3xl bg-[#0B1117] border border-white/10 shadow-2xl space-y-5">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-bold text-white flex items-center gap-2">
                        <CheckCircle2 class="w-5 h-5 text-emerald-400" />
                        <span>{{ t('bk_confirm_completed_btn') }}</span>
                    </h3>
                    <button type="button" @click="completeTargetBooking = null" class="text-slate-400 hover:text-white"><X class="w-5 h-5" /></button>
                </div>
                <p class="text-xs text-slate-300 leading-relaxed">
                    {{ t('bk_confirm_complete') }}
                </p>
                <div class="flex justify-end gap-3 pt-2">
                    <button type="button" @click="completeTargetBooking = null" class="px-4 py-2 text-xs font-semibold text-slate-400 hover:text-white">{{ t('bk_cancel') }}</button>
                    <button
                        type="button"
                        @click="submitComplete"
                        :disabled="completeForm.processing"
                        class="px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-600 disabled:opacity-50"
                    >
                        {{ completeForm.processing ? t('bk_submitting') : t('bk_confirm_completed_btn') }}
                    </button>
                </div>
            </div>
        </div>

        <!-- Report Issue / Dispute Modal -->
        <div v-if="disputeTargetBooking" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-md">
            <div class="w-full max-w-lg p-6 sm:p-8 rounded-3xl bg-[#0B1117] border border-white/10 shadow-2xl space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-lg font-bold text-white">{{ t('bk_dispute_modal_title') }}</h3>
                        <p class="text-xs text-slate-400 mt-0.5">{{ disputeTargetBooking.reference }} &bull; {{ disputeTargetBooking.service_title }}</p>
                    </div>
                    <button type="button" @click="disputeTargetBooking = null" class="text-slate-400 hover:text-white"><X class="w-5 h-5" /></button>
                </div>
                <p class="text-xs text-slate-300 leading-relaxed">
                    {{ t('bk_dispute_modal_desc') }}
                </p>

                <form @submit.prevent="submitDispute" class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">{{ t('bk_dispute_reason_label') }}</label>
                        <select v-model="disputeForm.reason" class="w-full py-2.5 px-3 rounded-xl bg-[#111A22] border border-white/10 text-white text-xs">
                            <option value="Artisan No-Show">{{ t('bk_reason_no_show') }}</option>
                            <option value="Poor Service Quality / Not As Described">{{ t('bk_reason_quality') }}</option>
                            <option value="Incomplete Work">{{ t('bk_reason_incomplete') }}</option>
                            <option value="Billing or Scheduling Issue">{{ t('bk_reason_billing') }}</option>
                            <option value="Safety or Conduct Issue">{{ t('bk_reason_safety') }}</option>
                            <option value="Other Booking Issue">{{ t('bk_reason_other') }}</option>
                        </select>
                        <p v-if="disputeForm.errors.reason" class="text-[11px] text-rose-400 mt-1">{{ disputeForm.errors.reason }}</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">{{ t('bk_dispute_details_label') }}</label>
                        <textarea v-model="disputeForm.description" rows="4" required minlength="10" :placeholder="t('bk_dispute_details_placeholder')" class="w-full py-2.5 px-3 rounded-xl bg-white/[0.04] border border-white/10 text-white text-xs"></textarea>
                        <p v-if="disputeForm.errors.description" class="text-[11px] text-rose-400 mt-1">{{ disputeForm.errors.description }}</p>
                    </div>

                    <div class="flex justify-end gap-3 pt-2">
                        <button type="button" @click="disputeTargetBooking = null" class="px-4 py-2 text-xs font-semibold text-slate-400 hover:text-white">{{ t('bk_cancel') }}</button>
                        <button type="submit" :disabled="disputeForm.processing" class="px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-rose-600 hover:bg-rose-700 disabled:opacity-50">
                            {{ disputeForm.processing ? t('bk_submitting') : t('bk_submit_dispute') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
