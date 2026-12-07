<script setup>
import { ref, computed } from 'vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { useLocale } from '@/composables/useLocale';
import { useCurrency } from '@/composables/useCurrency';
import { 
    Lock, 
    ShieldCheck, 
    CheckCircle2, 
    AlertCircle, 
    Calendar, 
    MapPin, 
    ArrowLeft,
    Clock,
    X,
    FileText,
    MessageSquare,
    Star,
    Sparkles
} from 'lucide-vue-next';

const { t, tStatus } = useLocale();
const { formatExact } = useCurrency();

const props = defineProps({
    booking: {
        type: Object,
        required: true,
    },
    transactions: {
        type: Array,
        default: () => [],
    },
});

const completeModalOpen = ref(false);
const disputeModalOpen = ref(false);
const reviewModalOpen = ref(false);
const hoverRating = ref(0);

const completeForm = useForm({});

const disputeForm = useForm({
    reason: 'Poor Service Quality / Not As Described',
    description: '',
});

const reviewForm = useForm({
    rating: 5,
    comment: '',
});

const ratingLabels = computed(() => [
    t('bk_rating_1'),
    t('bk_rating_2'),
    t('bk_rating_3'),
    t('bk_rating_4'),
    t('bk_rating_5'),
]);

const submitCompleteBooking = () => {
    completeForm.post(route('bookings.complete', props.booking.reference), {
        preserveScroll: true,
        onSuccess: () => {
            completeModalOpen.value = false;
        },
        onError: () => {
            completeModalOpen.value = false;
        },
    });
};

const submitDispute = () => {
    disputeForm.post(route('bookings.dispute', props.booking.reference), {
        onSuccess: () => {
            disputeModalOpen.value = false;
        },
    });
};

const submitReview = () => {
    reviewForm.post(route('reviews.store', props.booking.reference), {
        onSuccess: () => {
            reviewModalOpen.value = false;
        },
    });
};

const startChat = () => {
    router.post(route('messages.start'), {
        booking_reference: props.booking.reference,
    });
};
</script>

<template>
    <Head :title="t('bk_show_page_title', { reference: booking.reference })" />

    <AuthenticatedLayout>
        <div class="py-10 max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
            <!-- Back button -->
            <Link 
                :href="route('bookings.index')"
                class="inline-flex items-center gap-2 text-xs font-semibold text-slate-400 hover:text-white transition-colors"
            >
                <ArrowLeft class="w-4 h-4" />
                <span>{{ t('bk_back_to_bookings') }}</span>
            </Link>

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

            <!-- Status Header Banner -->
            <div class="p-6 sm:p-8 rounded-3xl glass-panel border border-white/10 shadow-2xl flex flex-col md:flex-row md:items-center justify-between gap-6">
                <div>
                    <div class="flex items-center gap-3 mb-1">
                        <span class="text-xs uppercase font-extrabold tracking-wider text-brand-orange-400">{{ t('bk_protected_booking') }}</span>
                        <span class="text-xs text-slate-400">• {{ t('bk_ref_label', { reference: booking.reference }) }}</span>
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-white font-display">
                        {{ booking.service_title }}
                        <span v-if="booking.quantity > 1" class="text-brand-orange-400 text-lg">× {{ booking.quantity }}</span>
                    </h1>
                    <p class="text-xs text-slate-300 mt-1">
                        {{ t('bk_with_label') }} <strong>{{ booking.artisan.business_name }}</strong> ({{ booking.artisan.city }})
                    </p>
                </div>

                <!-- Action Triggers -->
                <div class="flex flex-wrap items-center gap-3">
                    <!-- Message Artisan Button -->
                    <button
                        type="button"
                        @click="startChat"
                        class="px-4 py-3 rounded-xl text-xs font-semibold bg-white/[0.05] hover:bg-white/[0.1] text-white border border-white/10 transition-colors inline-flex items-center gap-2 whitespace-nowrap shrink-0"
                    >
                        <MessageSquare class="w-4 h-4 text-brand-cyan-400 shrink-0" />
                        <span>{{ t('bk_chat_artisan') }}</span>
                    </button>

                    <!-- Confirm Service Completed (Releases Escrow) -->
                    <button
                        v-if="booking.can_complete ?? ['CONFIRMED', 'IN_PROGRESS'].includes(booking.status)"
                        type="button"
                        :disabled="completeForm.processing"
                        @click="completeModalOpen = true"
                        class="px-5 py-3 rounded-xl text-xs font-bold text-white bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-600 transition-all shadow-lg shadow-emerald-500/25 inline-flex items-center gap-2 whitespace-nowrap shrink-0 disabled:opacity-50"
                    >
                        <CheckCircle2 class="w-4 h-4 shrink-0" />
                        <span>{{ completeForm.processing ? t('bk_submitting') : t('bk_confirm_completed_btn') }}</span>
                    </button>

                    <!-- Leave Review Button (if Completed and not reviewed) -->
                    <button
                        v-if="booking.status === 'COMPLETED' && !booking.has_review"
                        type="button"
                        @click="reviewModalOpen = true"
                        class="px-5 py-3 rounded-xl text-xs font-bold text-white bg-gradient-to-r from-amber-500 to-brand-orange-500 hover:from-amber-600 hover:to-brand-orange-600 transition-all shadow-lg shadow-brand-orange-500/25 inline-flex items-center gap-2 whitespace-nowrap shrink-0"
                    >
                        <Star class="w-4 h-4 fill-white text-white shrink-0" />
                        <span>{{ t('bk_leave_review_btn') }}</span>
                    </button>

                    <!-- Report Issue / Dispute Button -->
                    <button
                        v-if="['PENDING_ACCEPTANCE', 'CONFIRMED', 'IN_PROGRESS', 'COMPLETED'].includes(booking.status) && !booking.has_dispute"
                        type="button"
                        @click="disputeModalOpen = true"
                        class="px-4 py-3 rounded-xl text-xs font-semibold text-rose-300 bg-rose-500/10 hover:bg-rose-500/20 border border-rose-500/30 transition-colors inline-flex items-center gap-1.5 whitespace-nowrap shrink-0"
                    >
                        <AlertCircle class="w-4 h-4 shrink-0" />
                        <span>{{ t('bk_report_dispute_btn') }}</span>
                    </button>
                </div>
            </div>

            <!-- Active Issue / Dispute Notice -->
            <div v-if="booking.dispute" class="p-6 rounded-3xl glass-panel border border-rose-500/35 bg-rose-500/10 space-y-2">
                <div class="flex items-center justify-between gap-2 flex-wrap">
                    <div class="flex items-center gap-2 text-rose-300 font-bold text-sm">
                        <AlertCircle class="w-4 h-4" />
                        <span>{{ t('bk_dispute_active_title') }}</span>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-500/20 border border-rose-500/30 text-rose-200 uppercase">
                        {{ tStatus(booking.dispute.status) }}
                    </span>
                </div>
                <p class="text-xs text-white font-semibold">{{ t('bk_dispute_reason_prefix', { reason: booking.dispute.reason }) }}</p>
                <p class="text-xs text-slate-300 leading-relaxed">{{ booking.dispute.description }}</p>
                <p class="text-[11px] text-slate-400">
                    {{ t('bk_dispute_opened_prefix', { date: booking.dispute.created_at }) }} &bull; {{ t('bk_dispute_urgent_help') }} <a href="mailto:support@diasporaplug.eu" class="text-rose-200 underline">support@diasporaplug.eu</a>
                </p>
            </div>

            <!-- Payment Protection Progress Tracker -->
            <div class="p-8 rounded-3xl glass-panel border border-white/10 space-y-6">
                <h3 class="text-base font-bold text-white font-display flex items-center gap-2">
                    <Lock class="w-4 h-4 text-emerald-400" />
                    <span>{{ t('bk_protection_tracker_title') }}</span>
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                    <div class="p-4 rounded-2xl bg-white/[0.04] border border-emerald-500/40 text-left">
                        <span class="text-[10px] uppercase font-bold text-emerald-400 block mb-0.5">{{ t('bk_step_1') }}</span>
                        <div class="text-xs font-bold text-white">{{ t('bk_step_1_title') }}</div>
                        <p class="text-[10px] text-slate-400 mt-0.5">{{ t('bk_step_1_desc', { amount: formatExact(booking.total_amount, booking.currency) }) }}</p>
                    </div>

                    <div 
                        :class="[
                            'p-4 rounded-2xl border text-left',
                            ['CONFIRMED', 'IN_PROGRESS', 'COMPLETED'].includes(booking.status) 
                                ? 'bg-white/[0.04] border-emerald-500/40' 
                                : 'bg-white/[0.02] border-white/10 opacity-60'
                        ]"
                    >
                        <span class="text-[10px] uppercase font-bold text-slate-400 block mb-0.5">{{ t('bk_step_2') }}</span>
                        <div class="text-xs font-bold text-white">{{ t('bk_step_2_title') }}</div>
                        <p class="text-[10px] text-slate-400 mt-0.5">{{ t('bk_step_2_desc') }}</p>
                    </div>

                    <div 
                        :class="[
                            'p-4 rounded-2xl border text-left',
                            booking.status === 'COMPLETED' 
                                ? 'bg-white/[0.04] border-emerald-500/40' 
                                : 'bg-white/[0.02] border-white/10 opacity-60'
                        ]"
                    >
                        <span class="text-[10px] uppercase font-bold text-slate-400 block mb-0.5">{{ t('bk_step_3') }}</span>
                        <div class="text-xs font-bold text-white">{{ t('bk_step_3_title') }}</div>
                        <p class="text-[10px] text-slate-400 mt-0.5">{{ t('bk_step_3_desc') }}</p>
                    </div>

                    <div 
                        :class="[
                            'p-4 rounded-2xl border text-left',
                            booking.status === 'COMPLETED' 
                                ? 'bg-emerald-500/20 border-emerald-500 text-white' 
                                : 'bg-white/[0.02] border-white/10 opacity-60'
                        ]"
                    >
                        <span class="text-[10px] uppercase font-bold text-slate-400 block mb-0.5">{{ t('bk_step_4') }}</span>
                        <div class="text-xs font-bold text-white">{{ t('bk_step_4_title') }}</div>
                        <p class="text-[10px] text-slate-400 mt-0.5">{{ t('bk_step_4_desc') }}</p>
                    </div>
                </div>
            </div>

            <!-- Client Review Display (if submitted) -->
            <div v-if="booking.review" class="p-6 rounded-3xl glass-panel border border-brand-orange-500/20 bg-brand-orange-500/[0.02] space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-bold text-white font-display flex items-center gap-2">
                        <Sparkles class="w-4 h-4 text-amber-400" />
                        <span>{{ t('bk_your_review_title') }}</span>
                    </h3>
                    <div class="flex items-center gap-1">
                        <Star 
                            v-for="s in 5" 
                            :key="s" 
                            :class="[
                                'w-4 h-4',
                                s <= booking.review.rating ? 'fill-amber-400 text-amber-400' : 'text-slate-600'
                            ]" 
                        />
                    </div>
                </div>

                <p class="text-xs text-slate-200 leading-relaxed italic bg-white/[0.02] p-4 rounded-2xl border border-white/5">
                    "{{ booking.review.comment }}"
                </p>

                <!-- Artisan Reply if available -->
                <div v-if="booking.review.artisan_reply" class="mt-3 pl-4 border-l-2 border-brand-teal-500 space-y-1">
                    <span class="text-[11px] font-bold text-brand-teal-400 block">{{ t('bk_artisan_response_from', { name: booking.artisan.business_name }) }}</span>
                    <p class="text-xs text-slate-300">{{ booking.review.artisan_reply }}</p>
                </div>
            </div>

            <!-- Booking Details Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <!-- Location & Appointment Info -->
                <div class="p-6 rounded-3xl glass-panel border border-white/10 space-y-4">
                    <h3 class="text-base font-bold text-white font-display">{{ t('bk_appointment_location') }}</h3>
                    <div class="space-y-3 text-xs">
                        <div class="flex items-start gap-2.5">
                            <Calendar class="w-4 h-4 text-brand-orange-400 mt-0.5 flex-shrink-0" />
                            <div>
                                <span class="text-slate-400 block">{{ t('bk_scheduled_time') }}</span>
                                <span class="text-white font-semibold">{{ booking.scheduled_start_at }}</span>
                            </div>
                        </div>

                        <div class="flex items-start gap-2.5">
                            <MapPin class="w-4 h-4 text-brand-teal-400 mt-0.5 flex-shrink-0" />
                            <div>
                                <span class="text-slate-400 block">{{ t('bk_service_address') }}</span>
                                <span class="text-white font-semibold">{{ booking.service_address }}</span>
                            </div>
                        </div>

                        <div v-if="booking.client_notes" class="flex items-start gap-2.5">
                            <FileText class="w-4 h-4 text-purple-400 mt-0.5 flex-shrink-0" />
                            <div>
                                <span class="text-slate-400 block">{{ t('bk_instructions_notes') }}</span>
                                <span class="text-slate-200">{{ booking.client_notes }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Financial Ledger & Audit Trail -->
                <div class="p-6 rounded-3xl glass-panel border border-white/10 space-y-4">
                    <h3 class="text-base font-bold text-white font-display">{{ t('bk_audit_trail_title') }}</h3>
                    <div class="p-3.5 rounded-2xl bg-[#111A22] border border-white/10 space-y-1.5 text-xs">
                        <div class="flex justify-between text-slate-400">
                            <span>{{ t('chk_subtotal') }}</span>
                            <span class="text-white font-semibold">{{ formatExact(booking.subtotal_amount, booking.currency) }}</span>
                        </div>
                        <div class="flex justify-between text-slate-400">
                            <span>{{ t('chk_protection_fee', { percent: booking.subtotal_amount > 0 ? Math.round((booking.platform_fee_amount / booking.subtotal_amount) * 1000) / 10 : 0 }) }}</span>
                            <span :class="Number(booking.platform_fee_amount || 0) === 0 ? 'text-emerald-400 font-bold' : 'text-white font-semibold'">
                                {{ Number(booking.platform_fee_amount || 0) === 0 ? t('chk_fee_free') : formatExact(booking.platform_fee_amount, booking.currency) }}
                            </span>
                        </div>
                        <div class="flex justify-between text-sm font-extrabold text-white pt-1.5 border-t border-white/[0.08]">
                            <span>{{ t('chk_total_due') }}</span>
                            <span>{{ formatExact(booking.total_amount, booking.currency) }}</span>
                        </div>
                    </div>
                    <div class="space-y-2.5">
                        <div 
                            v-for="tx in transactions" 
                            :key="tx.id"
                            class="p-3 rounded-2xl bg-white/[0.03] border border-white/5 flex items-center justify-between text-xs"
                        >
                            <div>
                                <span class="font-bold text-white block">{{ tx.type }}</span>
                                <span class="text-[10px] text-slate-400">{{ tx.created_at }} &bull; {{ t('bk_tx_status_label') }} {{ tStatus(tx.status) }}</span>
                            </div>
                            <span class="font-extrabold text-white">{{ formatExact(tx.amount, tx.currency) }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Complete Service Confirmation Modal -->
        <div v-if="completeModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-md">
            <div class="w-full max-w-md p-6 sm:p-8 rounded-3xl bg-[#0B1117] border border-white/10 shadow-2xl space-y-5">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-bold text-white flex items-center gap-2">
                        <CheckCircle2 class="w-5 h-5 text-emerald-400" />
                        <span>{{ t('bk_confirm_completed_btn') }}</span>
                    </h3>
                    <button type="button" @click="completeModalOpen = false" class="text-slate-400 hover:text-white"><X class="w-5 h-5" /></button>
                </div>

                <p class="text-xs text-slate-300 leading-relaxed">
                    {{ t('bk_confirm_complete') }}
                </p>

                <div class="flex justify-end gap-3 pt-2">
                    <button
                        type="button"
                        @click="completeModalOpen = false"
                        class="px-4 py-2 text-xs font-semibold text-slate-400 hover:text-white"
                    >
                        {{ t('bk_cancel') }}
                    </button>
                    <button
                        type="button"
                        @click="submitCompleteBooking"
                        :disabled="completeForm.processing"
                        class="px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-600 disabled:opacity-50"
                    >
                        {{ completeForm.processing ? t('bk_submitting') : t('bk_confirm_completed_btn') }}
                    </button>
                </div>
            </div>
        </div>

        <!-- Review Submission Modal -->
        <div v-if="reviewModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-md">
            <div class="w-full max-w-lg p-6 sm:p-8 rounded-3xl bg-[#0B1117] border border-white/10 shadow-2xl space-y-5">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-lg font-black text-white">{{ t('bk_review_modal_title') }}</h3>
                        <p class="text-xs text-slate-400 mt-0.5">{{ booking.artisan.business_name }} &bull; {{ booking.service_title }}</p>
                    </div>
                    <button @click="reviewModalOpen = false" class="text-slate-400 hover:text-white p-1 rounded-lg hover:bg-white/[0.05]">
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <form @submit.prevent="submitReview" class="space-y-4">
                    <!-- Interactive Star Selector -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-2">{{ t('bk_overall_experience') }}</label>
                        <div class="flex items-center gap-2">
                            <button
                                v-for="star in 5"
                                :key="star"
                                type="button"
                                @click="reviewForm.rating = star"
                                @mouseenter="hoverRating = star"
                                @mouseleave="hoverRating = 0"
                                class="p-1 text-slate-600 hover:scale-110 transition-transform"
                            >
                                <Star 
                                    :class="[
                                        'w-7 h-7',
                                        star <= (hoverRating || reviewForm.rating)
                                            ? 'fill-amber-400 text-amber-400'
                                            : 'text-slate-600'
                                    ]" 
                                />
                            </button>
                            <span class="text-xs font-bold text-amber-400 ml-2">
                                {{ ratingLabels[(hoverRating || reviewForm.rating) - 1] }}
                            </span>
                        </div>
                    </div>

                    <!-- Comment textarea -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">{{ t('bk_detailed_feedback') }}</label>
                        <textarea
                            v-model="reviewForm.comment"
                            rows="4"
                            required
                            :placeholder="t('bk_feedback_placeholder')"
                            class="w-full py-3 px-4 rounded-2xl bg-white/[0.04] border border-white/10 text-white text-xs placeholder-slate-500 focus:outline-none focus:border-brand-orange-500 transition-colors"
                        ></textarea>
                    </div>

                    <div class="flex justify-end gap-3 pt-2">
                        <button
                            type="button"
                            @click="reviewModalOpen = false"
                            class="px-4 py-2 text-xs font-semibold text-slate-400 hover:text-white"
                        >
                            {{ t('bk_cancel') }}
                        </button>
                        <button
                            type="submit"
                            :disabled="reviewForm.processing || !reviewForm.comment.trim()"
                            class="px-6 py-2.5 rounded-xl text-xs font-bold text-white bg-gradient-to-r from-amber-500 to-brand-orange-500 hover:from-amber-600 hover:to-brand-orange-600 disabled:opacity-40 shadow-lg"
                        >
                            {{ t('bk_publish_review') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Dispute Modal -->
        <div v-if="disputeModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-md">
            <div class="w-full max-w-lg p-6 sm:p-8 rounded-3xl bg-[#0B1117] border border-white/10 shadow-2xl space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-bold text-white">{{ t('bk_open_dispute_title') }}</h3>
                    <button @click="disputeModalOpen = false" class="text-slate-400 hover:text-white"><X class="w-5 h-5" /></button>
                </div>
                <p class="text-xs text-slate-300">
                    {{ t('bk_open_dispute_desc') }}
                </p>

                <form @submit.prevent="submitDispute" class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">{{ t('bk_dispute_reason_for') }}</label>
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
                        <textarea v-model="disputeForm.description" rows="3" required minlength="10" :placeholder="t('bk_dispute_short_placeholder')" class="w-full py-2 px-3 rounded-xl bg-white/[0.04] border border-white/10 text-white text-xs"></textarea>
                        <p v-if="disputeForm.errors.description" class="text-[11px] text-rose-400 mt-1">{{ disputeForm.errors.description }}</p>
                    </div>

                    <div class="flex justify-end gap-3 pt-2">
                        <button type="button" @click="disputeModalOpen = false" class="px-4 py-2 text-xs font-semibold text-slate-400 hover:text-white">{{ t('bk_cancel') }}</button>
                        <button type="submit" :disabled="disputeForm.processing" class="px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-rose-600 hover:bg-rose-700 disabled:opacity-50">
                            {{ disputeForm.processing ? t('bk_submitting') : t('bk_submit_dispute') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
