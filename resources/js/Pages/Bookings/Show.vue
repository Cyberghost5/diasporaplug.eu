<script setup>
import { ref } from 'vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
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

const disputeModalOpen = ref(false);
const reviewModalOpen = ref(false);
const hoverRating = ref(0);

const disputeForm = useForm({
    reason: 'Poor Service Quality / Not As Described',
    description: '',
});

const reviewForm = useForm({
    rating: 5,
    comment: '',
});

const completeBooking = () => {
    if (confirm('Are you sure the service has been satisfactorily delivered? This will release the payout to the artisan.')) {
        useForm({}).post(route('bookings.complete', props.booking.reference));
    }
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
    <Head :title="`Booking ${booking.reference} | DiasporaPlug EU`" />

    <AuthenticatedLayout>
        <div class="py-10 max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
            <!-- Back button -->
            <Link 
                :href="route('bookings.index')"
                class="inline-flex items-center gap-2 text-xs font-semibold text-slate-400 hover:text-white transition-colors"
            >
                <ArrowLeft class="w-4 h-4" />
                <span>Back to My Bookings</span>
            </Link>

            <!-- Status Header Banner -->
            <div class="p-6 sm:p-8 rounded-3xl glass-panel border border-white/10 shadow-2xl flex flex-col md:flex-row md:items-center justify-between gap-6">
                <div>
                    <div class="flex items-center gap-3 mb-1">
                        <span class="text-xs uppercase font-extrabold tracking-wider text-brand-orange-400">Protected Booking</span>
                        <span class="text-xs text-slate-400">• Ref: {{ booking.reference }}</span>
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-white font-display">
                        {{ booking.service_title }}
                    </h1>
                    <p class="text-xs text-slate-300 mt-1">
                        With <strong>{{ booking.artisan.business_name }}</strong> ({{ booking.artisan.city }})
                    </p>
                </div>

                <!-- Action Triggers -->
                <div class="flex flex-wrap items-center gap-3">
                    <!-- Message Artisan Button -->
                    <button
                        type="button"
                        @click="startChat"
                        class="px-4 py-3 rounded-xl text-xs font-semibold bg-white/[0.05] hover:bg-white/[0.1] text-white border border-white/10 transition-colors flex items-center gap-2"
                    >
                        <MessageSquare class="w-4 h-4 text-brand-cyan-400" />
                        <span>Chat with Artisan</span>
                    </button>

                    <!-- Confirm Service Completed (Releases Escrow) -->
                    <button
                        v-if="['CONFIRMED', 'IN_PROGRESS'].includes(booking.status)"
                        type="button"
                        @click="completeBooking"
                        class="px-5 py-3 rounded-xl text-xs font-bold text-white bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-600 transition-all shadow-lg shadow-emerald-500/25 flex items-center gap-2"
                    >
                        <CheckCircle2 class="w-4 h-4" />
                        <span>Confirm Service Completed</span>
                    </button>

                    <!-- Leave Review Button (if Completed and not reviewed) -->
                    <button
                        v-if="booking.status === 'COMPLETED' && !booking.has_review"
                        type="button"
                        @click="reviewModalOpen = true"
                        class="px-5 py-3 rounded-xl text-xs font-bold text-white bg-gradient-to-r from-amber-500 to-brand-orange-500 hover:from-amber-600 hover:to-brand-orange-600 transition-all shadow-lg shadow-brand-orange-500/25 flex items-center gap-2"
                    >
                        <Star class="w-4 h-4 fill-white text-white" />
                        <span>Leave a Review</span>
                    </button>

                    <!-- Report Issue / Dispute Button -->
                    <button
                        v-if="['PENDING_ACCEPTANCE', 'CONFIRMED', 'IN_PROGRESS', 'COMPLETED'].includes(booking.status) && !booking.has_dispute"
                        type="button"
                        @click="disputeModalOpen = true"
                        class="px-4 py-3 rounded-xl text-xs font-semibold text-rose-300 bg-rose-500/10 hover:bg-rose-500/20 border border-rose-500/30 transition-colors inline-flex items-center gap-1.5"
                    >
                        <AlertCircle class="w-4 h-4" />
                        <span>Report an Issue / Dispute</span>
                    </button>
                </div>
            </div>

            <!-- Active Issue / Dispute Notice -->
            <div v-if="booking.dispute" class="p-6 rounded-3xl glass-panel border border-rose-500/35 bg-rose-500/10 space-y-2">
                <div class="flex items-center justify-between gap-2 flex-wrap">
                    <div class="flex items-center gap-2 text-rose-300 font-bold text-sm">
                        <AlertCircle class="w-4 h-4" />
                        <span>Issue Reported / Dispute Under Admin Review</span>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-500/20 border border-rose-500/30 text-rose-200 uppercase">
                        {{ booking.dispute.status.replace(/_/g, ' ') }}
                    </span>
                </div>
                <p class="text-xs text-white font-semibold">Reason: {{ booking.dispute.reason }}</p>
                <p class="text-xs text-slate-300 leading-relaxed">{{ booking.dispute.description }}</p>
                <p class="text-[11px] text-slate-400">
                    Opened on {{ booking.dispute.created_at }} &bull; Need urgent assistance? Contact <a href="mailto:support@diasporaplug.eu" class="text-rose-200 underline">support@diasporaplug.eu</a>
                </p>
            </div>

            <!-- Payment Protection Progress Tracker -->
            <div class="p-8 rounded-3xl glass-panel border border-white/10 space-y-6">
                <h3 class="text-base font-bold text-white font-display flex items-center gap-2">
                    <Lock class="w-4 h-4 text-emerald-400" />
                    <span>Secure Payment Protection (funds held safely until job completion)</span>
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                    <div class="p-4 rounded-2xl bg-white/[0.04] border border-emerald-500/40 text-left">
                        <span class="text-[10px] uppercase font-bold text-emerald-400 block mb-0.5">Step 1</span>
                        <div class="text-xs font-bold text-white">Payment Protected</div>
                        <p class="text-[10px] text-slate-400 mt-0.5">€{{ booking.total_amount }} held safely until job completion</p>
                    </div>

                    <div 
                        :class="[
                            'p-4 rounded-2xl border text-left',
                            ['CONFIRMED', 'IN_PROGRESS', 'COMPLETED'].includes(booking.status) 
                                ? 'bg-white/[0.04] border-emerald-500/40' 
                                : 'bg-white/[0.02] border-white/10 opacity-60'
                        ]"
                    >
                        <span class="text-[10px] uppercase font-bold text-slate-400 block mb-0.5">Step 2</span>
                        <div class="text-xs font-bold text-white">Artisan Accepted</div>
                        <p class="text-[10px] text-slate-400 mt-0.5">Appointment locked on calendar</p>
                    </div>

                    <div 
                        :class="[
                            'p-4 rounded-2xl border text-left',
                            booking.status === 'COMPLETED' 
                                ? 'bg-white/[0.04] border-emerald-500/40' 
                                : 'bg-white/[0.02] border-white/10 opacity-60'
                        ]"
                    >
                        <span class="text-[10px] uppercase font-bold text-slate-400 block mb-0.5">Step 3</span>
                        <div class="text-xs font-bold text-white">Service Delivered</div>
                        <p class="text-[10px] text-slate-400 mt-0.5">Craft completed in full</p>
                    </div>

                    <div 
                        :class="[
                            'p-4 rounded-2xl border text-left',
                            booking.status === 'COMPLETED' 
                                ? 'bg-emerald-500/20 border-emerald-500 text-white' 
                                : 'bg-white/[0.02] border-white/10 opacity-60'
                        ]"
                    >
                        <span class="text-[10px] uppercase font-bold text-slate-400 block mb-0.5">Step 4</span>
                        <div class="text-xs font-bold text-white">Payout Released</div>
                        <p class="text-[10px] text-slate-400 mt-0.5">Transferred to artisan Stripe Connect account</p>
                    </div>
                </div>
            </div>

            <!-- Client Review Display (if submitted) -->
            <div v-if="booking.review" class="p-6 rounded-3xl glass-panel border border-brand-orange-500/20 bg-brand-orange-500/[0.02] space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-bold text-white font-display flex items-center gap-2">
                        <Sparkles class="w-4 h-4 text-amber-400" />
                        <span>Your Review & Rating</span>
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
                    <span class="text-[11px] font-bold text-brand-teal-400 block">Response from {{ booking.artisan.business_name }}:</span>
                    <p class="text-xs text-slate-300">{{ booking.review.artisan_reply }}</p>
                </div>
            </div>

            <!-- Booking Details Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <!-- Location & Appointment Info -->
                <div class="p-6 rounded-3xl glass-panel border border-white/10 space-y-4">
                    <h3 class="text-base font-bold text-white font-display">Appointment & Location</h3>
                    <div class="space-y-3 text-xs">
                        <div class="flex items-start gap-2.5">
                            <Calendar class="w-4 h-4 text-brand-orange-400 mt-0.5 flex-shrink-0" />
                            <div>
                                <span class="text-slate-400 block">Scheduled Time</span>
                                <span class="text-white font-semibold">{{ booking.scheduled_start_at }}</span>
                            </div>
                        </div>

                        <div class="flex items-start gap-2.5">
                            <MapPin class="w-4 h-4 text-brand-teal-400 mt-0.5 flex-shrink-0" />
                            <div>
                                <span class="text-slate-400 block">Service Address</span>
                                <span class="text-white font-semibold">{{ booking.service_address }}</span>
                            </div>
                        </div>

                        <div v-if="booking.client_notes" class="flex items-start gap-2.5">
                            <FileText class="w-4 h-4 text-purple-400 mt-0.5 flex-shrink-0" />
                            <div>
                                <span class="text-slate-400 block">Instructions & Notes</span>
                                <span class="text-slate-200">{{ booking.client_notes }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Financial Ledger & Audit Trail -->
                <div class="p-6 rounded-3xl glass-panel border border-white/10 space-y-4">
                    <h3 class="text-base font-bold text-white font-display">Payment Protection Audit Trail</h3>
                    <div class="space-y-2.5">
                        <div 
                            v-for="t in transactions" 
                            :key="t.id"
                            class="p-3 rounded-2xl bg-white/[0.03] border border-white/5 flex items-center justify-between text-xs"
                        >
                            <div>
                                <span class="font-bold text-white block">{{ t.type }}</span>
                                <span class="text-[10px] text-slate-400">{{ t.created_at }} &bull; Status: {{ t.status }}</span>
                            </div>
                            <span class="font-extrabold text-white">€{{ t.amount }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Review Submission Modal -->
        <div v-if="reviewModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-md">
            <div class="w-full max-w-lg p-6 sm:p-8 rounded-3xl bg-[#0B1117] border border-white/10 shadow-2xl space-y-5">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-lg font-black text-white">Rate & Review Your Artisan</h3>
                        <p class="text-xs text-slate-400 mt-0.5">{{ booking.artisan.business_name }} &bull; {{ booking.service_title }}</p>
                    </div>
                    <button @click="reviewModalOpen = false" class="text-slate-400 hover:text-white p-1 rounded-lg hover:bg-white/[0.05]">
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <form @submit.prevent="submitReview" class="space-y-4">
                    <!-- Interactive Star Selector -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-2">Overall Experience</label>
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
                                {{ ['Poor', 'Fair', 'Good', 'Very Good', 'Exceptional!'][(hoverRating || reviewForm.rating) - 1] }}
                            </span>
                        </div>
                    </div>

                    <!-- Comment textarea -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">Your Detailed Feedback</label>
                        <textarea
                            v-model="reviewForm.comment"
                            rows="4"
                            required
                            placeholder="Share how the artisan performed, punctuality, and the quality of their work..."
                            class="w-full py-3 px-4 rounded-2xl bg-white/[0.04] border border-white/10 text-white text-xs placeholder-slate-500 focus:outline-none focus:border-brand-orange-500 transition-colors"
                        ></textarea>
                    </div>

                    <div class="flex justify-end gap-3 pt-2">
                        <button
                            type="button"
                            @click="reviewModalOpen = false"
                            class="px-4 py-2 text-xs font-semibold text-slate-400 hover:text-white"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="reviewForm.processing || !reviewForm.comment.trim()"
                            class="px-6 py-2.5 rounded-xl text-xs font-bold text-white bg-gradient-to-r from-amber-500 to-brand-orange-500 hover:from-amber-600 hover:to-brand-orange-600 disabled:opacity-40 shadow-lg"
                        >
                            Publish Verified Review
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Dispute Modal -->
        <div v-if="disputeModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-md">
            <div class="w-full max-w-lg p-6 sm:p-8 rounded-3xl bg-[#0B1117] border border-white/10 shadow-2xl space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-bold text-white">Open Payment Dispute</h3>
                    <button @click="disputeModalOpen = false" class="text-slate-400 hover:text-white"><X class="w-5 h-5" /></button>
                </div>
                <p class="text-xs text-slate-300">
                    Opening a dispute immediately freezes the artisan payout release. Our Admin team will inspect the case and arbitrate a resolution.
                </p>

                <form @submit.prevent="submitDispute" class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">Reason for Dispute</label>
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
                        <textarea v-model="disputeForm.description" rows="3" required minlength="10" placeholder="Describe what went wrong..." class="w-full py-2 px-3 rounded-xl bg-white/[0.04] border border-white/10 text-white text-xs"></textarea>
                        <p v-if="disputeForm.errors.description" class="text-[11px] text-rose-400 mt-1">{{ disputeForm.errors.description }}</p>
                    </div>

                    <div class="flex justify-end gap-3 pt-2">
                        <button type="button" @click="disputeModalOpen = false" class="px-4 py-2 text-xs font-semibold text-slate-400 hover:text-white">Cancel</button>
                        <button type="submit" :disabled="disputeForm.processing" class="px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-rose-600 hover:bg-rose-700 disabled:opacity-50">
                            {{ disputeForm.processing ? 'Submitting...' : 'Submit Issue / Dispute' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
