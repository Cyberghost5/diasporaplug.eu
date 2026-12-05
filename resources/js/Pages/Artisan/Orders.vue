<script setup>
import { ref } from 'vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import { 
    Calendar, 
    Clock, 
    MapPin, 
    Check, 
    X, 
    RotateCcw, 
    ArrowLeft,
    ShieldCheck,
    Lock,
    MessageSquare,
    Star,
    CornerDownRight,
    AlertCircle
} from 'lucide-vue-next';

const props = defineProps({
    orders: {
        type: Array,
        default: () => [],
    },
    profile: {
        type: Object,
        required: true,
    },
});

const replyingToReviewId = ref(null);
const replyForm = useForm({
    artisan_reply: '',
});

const disputeTargetOrder = ref(null);
const disputeForm = useForm({
    reason: 'Client No-Show / Unresponsive',
    description: '',
});

const openDisputeModal = (order) => {
    disputeTargetOrder.value = order;
    disputeForm.reset();
    disputeForm.clearErrors();
};

const submitDispute = () => {
    if (!disputeTargetOrder.value) return;
    disputeForm.post(route('bookings.dispute', disputeTargetOrder.value.reference), {
        onSuccess: () => {
            disputeTargetOrder.value = null;
            disputeForm.reset();
        },
    });
};

const respondToOrder = (reference, action) => {
    if (action === 'DECLINE' && !confirm('Are you sure you want to decline this booking? The client will receive a full refund.')) {
        return;
    }
    useForm({ action }).post(route('artisan.orders.respond', reference));
};

const chatWithClient = (bookingReference) => {
    router.post(route('messages.start'), {
        booking_reference: bookingReference,
    });
};

const openReplyModal = (review) => {
    replyingToReviewId.value = review.id;
    replyForm.artisan_reply = review.artisan_reply || '';
};

const submitReply = (reviewId) => {
    replyForm.post(route('reviews.reply', reviewId), {
        onSuccess: () => {
            replyingToReviewId.value = null;
            replyForm.reset();
        },
    });
};
</script>

<template>
    <Head title="Artisan Orders & Bookings Management" />

    <div class="min-h-screen bg-[#04080C] text-slate-100 pb-20">
        <!-- Top Nav -->
        <header class="border-b border-white/[0.08] bg-[#070D12]/80 backdrop-blur-xl px-4 sm:px-6 lg:px-8 py-4">
            <div class="max-w-7xl mx-auto flex items-center justify-between">
                <Link :href="route('artisan.dashboard')">
                    <ApplicationLogo size="sm" />
                </Link>
                <div class="flex items-center gap-3">
                    <Link :href="route('messages.index')" class="text-xs font-semibold text-brand-cyan-400 hover:text-brand-cyan-300 flex items-center gap-1.5">
                        <MessageSquare class="w-3.5 h-3.5" />
                        <span>Messages</span>
                    </Link>
                    <Link :href="route('artisan.dashboard')" class="text-xs font-semibold text-slate-400 hover:text-white">
                        &larr; Dashboard
                    </Link>
                </div>
            </div>
        </header>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-extrabold text-white font-display">Order Management</h1>
                    <p class="text-xs text-slate-400 mt-0.5">Manage client requests, accept bookings, and track protected payout settlements.</p>
                </div>
            </div>

            <div v-if="orders.length > 0" class="space-y-4">
                <div
                    v-for="order in orders"
                    :key="order.id"
                    class="p-6 rounded-3xl glass-panel border border-white/10 flex flex-col space-y-4 hover:border-white/20 transition-all"
                >
                    <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
                        <div class="space-y-2 flex-1">
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-bold text-white font-display">{{ order.reference }}</span>
                                <span 
                                    :class="[
                                        'px-2.5 py-0.5 rounded-full text-[10px] font-bold border',
                                        order.status === 'PENDING_ACCEPTANCE' ? 'bg-amber-500/15 border-amber-500/30 text-amber-300' :
                                        order.status === 'CONFIRMED' ? 'bg-emerald-500/15 border-emerald-500/30 text-emerald-400' :
                                        order.status === 'COMPLETED' ? 'bg-brand-teal-500/15 border-brand-teal-500/30 text-brand-teal-300' :
                                        'bg-white/10 text-slate-400'
                                    ]"
                                >
                                    {{ order.status }}
                                </span>
                            </div>

                            <h3 class="text-base font-bold text-white">{{ order.service_title }}</h3>
                            <p class="text-xs text-slate-300">Client: <strong>{{ order.client_name }}</strong> &bull; {{ order.scheduled_start_at }}</p>

                            <div class="text-xs text-slate-400 flex items-center gap-2">
                                <MapPin class="w-3.5 h-3.5 text-brand-orange-400 flex-shrink-0" />
                                <span>{{ order.service_address }}</span>
                            </div>

                            <div v-if="order.client_notes" class="text-xs text-slate-400 p-2.5 rounded-xl bg-white/[0.02] border border-white/5">
                                Note: {{ order.client_notes }}
                            </div>
                        </div>

                        <!-- Earnings & Action Buttons -->
                        <div class="flex flex-col sm:flex-row items-start sm:items-center gap-4 w-full md:w-auto pt-4 md:pt-0 border-t md:border-t-0 border-white/[0.08]">
                            <div class="text-left md:text-right pr-4">
                                <span class="text-[10px] uppercase tracking-wider text-slate-400 block">Payout Value</span>
                                <span class="text-lg font-extrabold text-white">€{{ order.subtotal_amount }}</span>
                                <span class="text-[10px] text-emerald-400 block font-semibold">Payment Protected</span>
                            </div>

                            <div class="flex items-center gap-2">
                                <!-- Chat with Client Button -->
                                <button
                                    type="button"
                                    @click="chatWithClient(order.reference)"
                                    class="px-3.5 py-2.5 rounded-xl text-xs font-semibold text-slate-300 bg-white/[0.05] hover:bg-white/[0.1] border border-white/10 transition-colors flex items-center gap-1.5"
                                >
                                    <MessageSquare class="w-3.5 h-3.5 text-brand-cyan-400" />
                                    <span>Chat</span>
                                </button>

                                <!-- Action buttons if pending -->
                                <template v-if="order.can_respond">
                                    <button
                                        type="button"
                                        @click="respondToOrder(order.reference, 'ACCEPT')"
                                        class="px-4 py-2.5 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 transition-colors flex items-center gap-1.5 shadow-md shadow-emerald-600/20"
                                    >
                                        <Check class="w-4 h-4" />
                                        <span>Accept</span>
                                    </button>

                                    <button
                                        type="button"
                                        @click="respondToOrder(order.reference, 'DECLINE')"
                                        class="px-3.5 py-2.5 rounded-xl text-xs font-semibold text-rose-300 bg-rose-500/10 hover:bg-rose-500/20 border border-rose-500/30 transition-colors"
                                    >
                                        Decline
                                    </button>
                                </template>

                                <button
                                    v-if="order.can_dispute"
                                    type="button"
                                    @click="openDisputeModal(order)"
                                    class="px-3.5 py-2.5 rounded-xl text-xs font-semibold text-rose-300 bg-rose-500/10 hover:bg-rose-500/20 border border-rose-500/30 transition-colors inline-flex items-center gap-1.5"
                                >
                                    <AlertCircle class="w-3.5 h-3.5" />
                                    <span>Report Issue / Dispute</span>
                                </button>
                                <span
                                    v-else-if="order.has_dispute"
                                    class="px-3 py-2 rounded-xl text-[11px] font-bold bg-rose-500/15 border border-rose-500/30 text-rose-300"
                                >
                                    Dispute Open
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Client Review Section (if client left a review) -->
                    <div v-if="order.review" class="mt-4 pt-4 border-t border-white/[0.06] bg-white/[0.01] p-4 rounded-2xl">
                        <div class="flex items-center justify-between mb-2">
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-bold text-white">Client Review:</span>
                                <div class="flex items-center">
                                    <Star 
                                        v-for="s in 5" 
                                        :key="s" 
                                        :class="['w-3.5 h-3.5', s <= order.review.rating ? 'fill-amber-400 text-amber-400' : 'text-slate-600']" 
                                    />
                                </div>
                            </div>
                            <button
                                v-if="!order.review.artisan_reply && replyingToReviewId !== order.review.id"
                                type="button"
                                @click="openReplyModal(order.review)"
                                class="text-xs text-brand-teal-400 hover:underline font-bold flex items-center gap-1"
                            >
                                <CornerDownRight class="w-3 h-3" />
                                <span>Reply to Review</span>
                            </button>
                        </div>

                        <p class="text-xs text-slate-300 italic">"{{ order.review.comment }}"</p>

                        <!-- Existing Artisan Reply -->
                        <div v-if="order.review.artisan_reply" class="mt-2.5 pl-3 border-l-2 border-brand-teal-500 text-xs">
                            <span class="text-brand-teal-400 font-bold block mb-0.5">Your Response:</span>
                            <span class="text-slate-300">{{ order.review.artisan_reply }}</span>
                        </div>

                        <!-- Reply Input Form -->
                        <div v-if="replyingToReviewId === order.review.id" class="mt-3 space-y-2">
                            <textarea
                                v-model="replyForm.artisan_reply"
                                rows="2"
                                placeholder="Write a courteous public reply to the client..."
                                class="w-full p-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-brand-teal-500"
                            ></textarea>
                            <div class="flex justify-end gap-2">
                                <button
                                    type="button"
                                    @click="replyingToReviewId = null"
                                    class="px-3 py-1.5 text-xs text-slate-400 hover:text-white"
                                >
                                    Cancel
                                </button>
                                <button
                                    type="button"
                                    @click="submitReply(order.review.id)"
                                    :disabled="replyForm.processing || !replyForm.artisan_reply.trim()"
                                    class="px-4 py-1.5 rounded-xl text-xs font-bold text-white bg-brand-teal-600 hover:bg-brand-teal-500 disabled:opacity-40"
                                >
                                    Submit Response
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Empty State -->
            <div v-else class="text-center py-16 rounded-3xl glass-panel p-8">
                <Calendar class="w-12 h-12 mx-auto text-slate-500 mb-3" />
                <h3 class="text-base font-bold text-white">No incoming orders yet</h3>
                <p class="text-xs text-slate-400 mt-1 max-w-sm mx-auto">
                    When clients book your services from your storefront, new requests will appear here for you to accept.
                </p>
            </div>
        </div>

        <!-- Report Issue / Dispute Modal -->
        <div v-if="disputeTargetOrder" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-md">
            <div class="w-full max-w-lg p-6 sm:p-8 rounded-3xl bg-[#0B1117] border border-white/10 shadow-2xl space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-lg font-bold text-white">Report an Issue / Open Dispute</h3>
                        <p class="text-xs text-slate-400 mt-0.5">{{ disputeTargetOrder.reference }} &bull; {{ disputeTargetOrder.service_title }}</p>
                    </div>
                    <button type="button" @click="disputeTargetOrder = null" class="text-slate-400 hover:text-white"><X class="w-5 h-5" /></button>
                </div>
                <p class="text-xs text-slate-300 leading-relaxed">
                    Submitting an issue logs a formal dispute with our Support &amp; Compliance team for review.
                </p>

                <form @submit.prevent="submitDispute" class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">Issue / Reason</label>
                        <select v-model="disputeForm.reason" class="w-full py-2.5 px-3 rounded-xl bg-[#111A22] border border-white/10 text-white text-xs">
                            <option value="Client No-Show / Unresponsive">Client No-Show / Unresponsive</option>
                            <option value="Scope or Requirements Changed">Scope or Requirements Changed</option>
                            <option value="Billing or Scheduling Issue">Billing or Scheduling Issue</option>
                            <option value="Safety or Conduct Issue">Safety or Conduct Issue</option>
                            <option value="Other Booking Issue">Other Booking Issue</option>
                        </select>
                        <p v-if="disputeForm.errors.reason" class="text-[11px] text-rose-400 mt-1">{{ disputeForm.errors.reason }}</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">Details &amp; Evidence Description</label>
                        <textarea v-model="disputeForm.description" rows="4" required minlength="10" placeholder="Describe the issue clearly for our Compliance team..." class="w-full py-2.5 px-3 rounded-xl bg-white/[0.04] border border-white/10 text-white text-xs"></textarea>
                        <p v-if="disputeForm.errors.description" class="text-[11px] text-rose-400 mt-1">{{ disputeForm.errors.description }}</p>
                    </div>

                    <div class="flex justify-end gap-3 pt-2">
                        <button type="button" @click="disputeTargetOrder = null" class="px-4 py-2 text-xs font-semibold text-slate-400 hover:text-white">Cancel</button>
                        <button type="submit" :disabled="disputeForm.processing" class="px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-rose-600 hover:bg-rose-700 disabled:opacity-50">
                            {{ disputeForm.processing ? 'Submitting...' : 'Submit Issue / Dispute' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>
