<script setup>
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { 
    Lock, 
    ShieldCheck, 
    Calendar, 
    Clock, 
    MapPin, 
    Sparkles, 
    ArrowRight,
    CreditCard,
    ArrowLeft,
    CheckCircle2,
    Zap,
    Globe
} from 'lucide-vue-next';

const props = defineProps({
    service: {
        type: Object,
        required: true,
    },
    artisan: {
        type: Object,
        required: true,
    },
    pricing: {
        type: Object,
        required: true,
    },
    activeGateway: {
        type: String,
        default: 'STRIPE',
    },
    enabledGateways: {
        type: Array,
        default: () => [
            { id: 'STRIPE', name: 'Stripe Connect', description: 'Credit/Debit Card, Apple Pay, SEPA' },
            { id: 'PAYSTACK', name: 'Paystack', description: 'International Cards, Mobile Money, Bank Transfer' },
            { id: 'FLUTTERWAVE', name: 'Flutterwave', description: 'Global Cards, Mobile Money, Accounts' },
        ],
    },
    prefill: {
        type: Object,
        default: () => ({}),
    },
});

const calculateInitialStart = () => {
    if (props.prefill?.date && props.prefill?.time) {
        try {
            const rawTime = String(props.prefill.time).trim();
            if (/^\d{2}:\d{2}$/.test(rawTime)) {
                return `${props.prefill.date}T${rawTime}`;
            }

            const [timePart, modifier] = rawTime.split(' ');
            let [hours, minutes] = timePart.split(':');
            if (modifier === 'PM' && hours !== '12') hours = String(parseInt(hours, 10) + 12).padStart(2, '0');
            if (modifier === 'AM' && hours === '12') hours = '00';
            return `${props.prefill.date}T${String(hours).padStart(2, '0')}:${minutes}`;
        } catch (e) {
            return '';
        }
    }
    return '';
};

const form = useForm({
    service_id: props.service.id,
    scheduled_start_at: calculateInitialStart(),
    service_address: props.prefill?.address || '',
    client_notes: '',
    gateway: props.activeGateway || 'STRIPE',
});

const submitBooking = () => {
    form.post(route('bookings.store'));
};
</script>

<template>
    <Head :title="`Protected Booking Checkout - ${service.title}`" />

    <AuthenticatedLayout>
        <div class="py-10 max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
            <!-- Back to artisan -->
            <Link 
                :href="route('explore')" 
                class="inline-flex items-center gap-2 text-xs font-semibold text-slate-400 hover:text-white transition-colors mb-6"
            >
                <ArrowLeft class="w-4 h-4" />
                <span>Cancel & Return to Directory</span>
            </Link>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                <!-- Left: Booking Form (Col 7) -->
                <div class="lg:col-span-7 p-8 rounded-3xl glass-panel border border-white/10 space-y-6">
                    <div class="flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-500/15 border border-emerald-500/30 text-xs font-bold text-emerald-400 w-max">
                        <Lock class="w-3.5 h-3.5" />
                        <span>Secure Payment Protection &bull; {{ form.gateway }}</span>
                    </div>

                    <div>
                        <h1 class="text-2xl font-extrabold text-white font-display">
                            Schedule Your Booking
                        </h1>
                        <p class="text-xs text-slate-300 mt-1">
                            With <strong>{{ artisan.business_name }}</strong> in {{ artisan.city }}
                        </p>
                    </div>

                    <div
                        v-if="form.errors.gateway || $page.props.errors?.gateway"
                        class="p-4 rounded-2xl bg-rose-500/15 border border-rose-500/40 text-xs font-semibold text-rose-300"
                    >
                        {{ form.errors.gateway || $page.props.errors?.gateway }}
                    </div>

                    <form @submit.prevent="submitBooking" class="space-y-5">
                        <!-- Date & Time -->
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                                Preferred Date & Start Time
                            </label>
                            <input 
                                v-model="form.scheduled_start_at" 
                                type="datetime-local" 
                                required
                                class="w-full px-4 py-3 rounded-xl bg-white/[0.04] border border-white/10 text-white text-sm focus:border-brand-orange-500 focus:ring-1 focus:ring-brand-orange-500 [color-scheme:dark]"
                            />
                            <p class="text-[11px] text-slate-400 mt-1">
                                Duration: {{ service.duration }}. The artisan will confirm within 24 hours.
                            </p>
                        </div>

                        <!-- Service Address -->
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                                Service Location Address
                            </label>
                            <div class="relative">
                                <MapPin class="w-4 h-4 text-slate-400 absolute left-3.5 top-3.5" />
                                <input 
                                    v-model="form.service_address" 
                                    type="text" 
                                    required
                                    placeholder="e.g. 14 Rue de Belleville, 75020 Paris"
                                    class="w-full pl-10 pr-4 py-3 rounded-xl bg-white/[0.04] border border-white/10 text-white text-sm focus:border-brand-orange-500 focus:ring-1 focus:ring-brand-orange-500"
                                />
                            </div>
                        </div>

                        <!-- Client Notes -->
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                                Instructions or Preferences (Optional)
                            </label>
                            <textarea 
                                v-model="form.client_notes" 
                                rows="3"
                                placeholder="Specific styling instructions, dietary preferences, access gate codes, or luggage descriptions..."
                                class="w-full px-4 py-3 rounded-xl bg-white/[0.04] border border-white/10 text-white text-sm focus:border-brand-orange-500 focus:ring-1 focus:ring-brand-orange-500 leading-relaxed"
                            ></textarea>
                        </div>

                        <!-- Multi-Gateway Payment Selector -->
                        <div class="space-y-3">
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300">
                                Select Payment Gateway
                            </label>

                            <div class="space-y-2">
                                <label
                                    v-for="gw in enabledGateways"
                                    :key="gw.id"
                                    :class="[
                                        'p-3.5 rounded-2xl border cursor-pointer block transition-all',
                                        form.gateway === gw.id
                                            ? 'bg-[#0E1520] border-brand-orange-500 ring-1 ring-brand-orange-500/40'
                                            : 'bg-white/[0.02] border-white/10 hover:bg-white/[0.05]'
                                    ]"
                                >
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center gap-3">
                                            <input 
                                                type="radio" 
                                                name="gateway" 
                                                :value="gw.id" 
                                                v-model="form.gateway"
                                                class="accent-brand-orange-500 w-4 h-4 cursor-pointer" 
                                            />
                                            <div class="flex items-center gap-2">
                                                <CreditCard v-if="gw.id === 'STRIPE'" class="w-4 h-4 text-[#635BFF]" />
                                                <Zap v-else-if="gw.id === 'PAYSTACK'" class="w-4 h-4 text-[#00C3F7]" />
                                                <Globe v-else class="w-4 h-4 text-[#F5A623]" />
                                                <span class="text-xs font-bold text-white">{{ gw.name }}</span>
                                            </div>
                                        </div>

                                        <span 
                                            v-if="gw.id === activeGateway" 
                                            class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-400 border border-emerald-500/30"
                                        >
                                            Platform Default
                                        </span>
                                    </div>

                                    <p class="text-[11px] text-slate-400 mt-1 ml-7">
                                        {{ gw.description }}
                                    </p>
                                </label>
                            </div>

                            <p class="text-[10px] text-slate-400 italic">
                                Your payment is held under Secure Payment Protection (funds held safely until job completion) via {{ form.gateway }}.
                            </p>
                        </div>

                        <button 
                            type="submit" 
                            :disabled="form.processing"
                            class="w-full py-4 rounded-xl font-bold text-sm text-white bg-gradient-to-r from-brand-orange-500 via-orange-500 to-amber-500 hover:from-brand-orange-600 transition-all shadow-xl shadow-brand-orange-500/25 flex items-center justify-center gap-2 disabled:opacity-50"
                        >
                            <span v-if="!form.processing">Authorize Protected Payment with {{ form.gateway }} (€{{ pricing.total }})</span>
                            <span v-else>Securing Payment...</span>
                            <ArrowRight class="w-4 h-4" />
                        </button>
                    </form>
                </div>

                <!-- Right: Summary Card (Col 5) -->
                <div class="lg:col-span-5 p-8 rounded-3xl glass-panel border border-white/10 space-y-6">
                    <h3 class="text-lg font-bold text-white font-display">Booking Summary</h3>

                    <div class="flex items-start gap-4 pb-6 border-b border-white/[0.08]">
                        <div class="w-14 h-14 rounded-2xl overflow-hidden ring-2 ring-white/10 flex-shrink-0">
                            <img :src="artisan.avatar" :alt="artisan.business_name" class="w-full h-full object-cover" />
                        </div>
                        <div>
                            <h4 class="text-sm font-bold text-white">{{ service.title }}</h4>
                            <p class="text-xs text-slate-400 mt-0.5">{{ artisan.business_name }} &bull; {{ artisan.city }}</p>
                            <span class="inline-block mt-2 px-2 py-0.5 rounded text-[10px] font-semibold bg-white/[0.06] text-slate-300">
                                {{ service.duration }}
                            </span>
                        </div>
                    </div>

                    <!-- Price breakdown -->
                    <div class="space-y-3 text-xs">
                        <div class="flex justify-between text-slate-300">
                            <span>Service Subtotal</span>
                            <span class="font-bold text-white">€{{ pricing.subtotal }}</span>
                        </div>

                        <div class="flex justify-between items-center text-slate-300">
                            <div class="flex items-center gap-1.5">
                                <span>Platform Protection Fee ({{ pricing.platform_fee_percent ?? 0 }}%)</span>
                                <span v-if="pricing.is_subscriber" class="text-[10px] px-1.5 py-0.2 rounded bg-emerald-500/20 text-emerald-400 font-bold">
                                    0% VIP
                                </span>
                            </div>
                            <span :class="(pricing.is_subscriber || pricing.platform_fee === 0) ? 'text-emerald-400 font-bold' : 'text-white font-bold'">
                                {{ pricing.is_subscriber ? '€0 (Waived)' : (pricing.platform_fee === 0 ? '€0 (Free)' : `€${pricing.platform_fee}`) }}
                            </span>
                        </div>

                        <div v-if="pricing.savings > 0" class="flex justify-between text-brand-orange-400 font-semibold bg-brand-orange-500/10 p-2.5 rounded-xl border border-brand-orange-500/20">
                            <span class="flex items-center gap-1">
                                <Sparkles class="w-3.5 h-3.5" />
                                <span>VIP Founding Member Savings</span>
                            </span>
                            <span>Save €{{ pricing.savings }}</span>
                        </div>

                        <div class="pt-3 border-t border-white/[0.08] flex justify-between items-baseline text-sm">
                            <span class="font-bold text-white">Total Amount Due</span>
                            <div class="text-right">
                                <span class="text-xl font-extrabold text-white">€{{ pricing.total }}</span>
                                <span class="block text-[10px] text-slate-400 font-normal">Includes payment protection</span>
                            </div>
                        </div>
                    </div>

                    <!-- Security badges -->
                    <div class="pt-4 border-t border-white/[0.08] space-y-2 text-xs text-slate-400">
                        <div class="flex items-center gap-2">
                            <ShieldCheck class="w-4 h-4 text-emerald-400 flex-shrink-0" />
                            <span>Secure Payment Protection (funds held safely until job completion)</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <CheckCircle2 class="w-4 h-4 text-brand-teal-400 flex-shrink-0" />
                            <span>Free cancellation up to 24h prior</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <Lock class="w-4 h-4 text-brand-orange-400 flex-shrink-0" />
                            <span>Encrypted payment via {{ form.gateway }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
