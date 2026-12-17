<script setup>
import { ref, computed, watch } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { useLocale } from '@/composables/useLocale';
import { useCurrency } from '@/composables/useCurrency';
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

const { t, tStatus } = useLocale();
const { formatExact } = useCurrency();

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
    schedule: {
        type: Object,
        default: () => ({ weekly: {}, blocked_dates: [] }),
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

const defaultFulfillment = () => {
    if (props.prefill?.fulfillment) return props.prefill.fulfillment;
    if (props.artisan?.is_physical_store) {
        return props.artisan.offers_pickup ? 'PICKUP' : 'DELIVERY';
    }
    return 'HOME_VISIT';
};

const form = useForm({
    service_id: props.service.id,
    scheduled_start_at: calculateInitialStart(),
    fulfillment_type: defaultFulfillment(),
    quantity: Math.max(1, Math.min(50, Number(props.prefill?.qty || 1))),
    service_address: props.prefill?.address || '',
    client_notes: '',
    gateway: props.activeGateway || 'STRIPE',
    currency: props.pricing?.currency || 'EUR',
});

const editingSchedule = ref(!form.scheduled_start_at);

const formattedScheduleLabel = computed(() => {
    if (!form.scheduled_start_at) return '';
    const parsed = new Date(form.scheduled_start_at);
    if (Number.isNaN(parsed.getTime())) return form.scheduled_start_at;
    return parsed.toLocaleString(undefined, {
        weekday: 'short',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
});

watch(
    () => [props.enabledGateways, props.activeGateway, props.pricing?.currency],
    ([gateways, activeGw, nextCurrency]) => {
        if (nextCurrency) {
            form.currency = nextCurrency;
        }
        const ids = (gateways || []).map((g) => g.id);
        if (ids.length > 0 && !ids.includes(form.gateway)) {
            form.gateway = ids.includes(activeGw) ? activeGw : ids[0];
        }
    }
);

const livePricing = computed(() => {
    const qty = Math.max(1, Math.min(50, Number(form.quantity || 1)));
    const unitPrice = Number(props.pricing.unit_price ?? props.service.price_amount ?? 0);
    const lineTotal = Math.round(unitPrice * qty * 100) / 100;
    const feePercent = Number(props.pricing.platform_fee_percent ?? 0);
    const platformFee = Math.round(lineTotal * (feePercent / 100) * 100) / 100;
    return {
        ...props.pricing,
        is_subscriber: false,
        quantity: qty,
        subtotal: lineTotal,
        platform_fee: platformFee,
        platform_fee_percent: feePercent,
        total: Math.round((lineTotal + platformFee) * 100) / 100,
        savings: 0,
    };
});

const gatewayDescription = (gw) => {
    const map = {
        STRIPE: t('chk_gw_stripe_desc'),
        PAYSTACK: t('chk_gw_paystack_desc'),
        FLUTTERWAVE: t('chk_gw_flutterwave_desc'),
    };
    return map[gw.id] || gw.description;
};

const submitBooking = () => {
    if (scheduleWarning.value) return;
    form.post(route('bookings.store'));
};

const scheduleWarning = computed(() => {
    if (!form.scheduled_start_at || !String(form.scheduled_start_at).includes('T')) return null;
    const [dateStr, timeRaw] = String(form.scheduled_start_at).split('T');
    const timeStr = String(timeRaw || '').slice(0, 5);
    if (!dateStr || !timeStr) return null;

    const blockedDates = props.schedule?.blocked_dates || [];
    if (blockedDates.includes(dateStr)) {
        return t('ap_slot_blocked_date');
    }

    const d = new Date(`${dateStr}T12:00:00`);
    const dayOfWeek = d.getDay();
    const rule = props.schedule?.weekly?.[dayOfWeek] || props.schedule?.weekly?.[String(dayOfWeek)];
    if (!rule) return null;

    if (rule.is_blocked) {
        return t('ap_slot_day_closed');
    }

    const startStr = rule.start_time || '09:00';
    const endStr = rule.end_time || '18:00';
    if (timeStr < startStr || timeStr >= endStr) {
        return t('chk_outside_hours', { start: startStr, end: endStr });
    }

    return null;
});

const formatAmount = (val) => {
    const num = Number(val || 0);
    return Number.isInteger(num) ? String(num) : num.toFixed(2);
};
</script>

<template>
    <Head :title="t('chk_page_title', { title: service.title })" />

    <AuthenticatedLayout>
        <div class="py-10 max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
            <!-- Back to artisan -->
            <Link 
                :href="route('explore')" 
                class="inline-flex items-center gap-2 text-xs font-semibold text-slate-400 hover:text-white transition-colors mb-6"
            >
                <ArrowLeft class="w-4 h-4" />
                <span>{{ t('chk_back_directory') }}</span>
            </Link>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                <!-- Left: Booking Form (Col 7) -->
                <div class="lg:col-span-7 p-8 rounded-3xl glass-panel border border-white/10 space-y-6">
                    <div class="flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-500/15 border border-emerald-500/30 text-xs font-bold text-emerald-400 w-max">
                        <Lock class="w-3.5 h-3.5" />
                        <span>{{ t('chk_protected_badge') }}</span>
                    </div>

                    <div>
                        <h1 class="text-2xl font-extrabold text-white font-display">
                            {{ artisan.is_physical_store ? t('chk_heading_order') : t('chk_heading_booking') }}
                        </h1>
                        <p class="text-xs text-slate-300 mt-1">
                            {{ t('chk_with_prefix') }} <strong>{{ artisan.business_name }}</strong> {{ t('chk_in_city') }} {{ artisan.city }}
                        </p>
                    </div>

                    <div
                        v-if="form.errors.gateway || $page.props.errors?.gateway"
                        class="p-4 rounded-2xl bg-rose-500/15 border border-rose-500/40 text-xs font-semibold text-rose-300"
                    >
                        {{ form.errors.gateway || $page.props.errors?.gateway }}
                    </div>

                    <form @submit.prevent="submitBooking" class="space-y-5">
                        <!-- Date & Time (Compact summary when pre-filled; expandable on click) -->
                        <div class="p-4 rounded-2xl bg-white/[0.03] border border-white/10">
                            <div class="flex items-center justify-between gap-3">
                                <label class="text-xs font-semibold uppercase tracking-wider text-slate-300 flex items-center gap-1.5">
                                    <Calendar class="w-3.5 h-3.5 text-brand-orange-400" />
                                    <span>{{ artisan.is_physical_store ? t('chk_order_timing_label') : t('chk_date_label') }}</span>
                                </label>
                                <button
                                    v-if="form.scheduled_start_at && !form.errors.scheduled_start_at && !scheduleWarning"
                                    type="button"
                                    @click="editingSchedule = !editingSchedule"
                                    class="text-xs font-bold text-brand-teal-300 hover:text-brand-teal-200 transition-colors"
                                >
                                    {{ editingSchedule ? t('done') : t('chk_change_time') }}
                                </button>
                            </div>

                            <div
                                v-if="!editingSchedule && form.scheduled_start_at && !form.errors.scheduled_start_at && !scheduleWarning"
                                class="mt-2 flex items-center justify-between gap-2 text-sm font-semibold text-white"
                            >
                                <span>{{ formattedScheduleLabel }}</span>
                                <span class="text-[11px] font-normal text-slate-400">{{ service.duration }}</span>
                            </div>

                            <div v-else class="mt-3">
                                <input 
                                    v-model="form.scheduled_start_at" 
                                    type="datetime-local" 
                                    :required="!artisan.is_physical_store"
                                    class="w-full px-4 py-3 rounded-xl bg-white/[0.04] border border-white/10 text-white text-sm focus:border-brand-orange-500 focus:ring-1 focus:ring-brand-orange-500 [color-scheme:dark]"
                                />
                                <p v-if="form.errors.scheduled_start_at || scheduleWarning" class="text-xs font-semibold text-rose-400 mt-1.5">
                                    {{ form.errors.scheduled_start_at || scheduleWarning }}
                                </p>
                                <p class="text-[11px] text-slate-400 mt-1">
                                    {{ t('chk_duration_hint', { duration: service.duration }) }}
                                </p>
                            </div>
                        </div>

                        <!-- Fulfillment & Quantity for Physical Stores / Fixed Items -->
                        <div v-if="artisan.is_physical_store" class="space-y-4">
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                                    {{ t('chk_fulfillment_label') }}
                                </label>
                                <div class="grid grid-cols-2 gap-2.5">
                                    <button
                                        v-if="artisan.offers_pickup"
                                        type="button"
                                        @click="form.fulfillment_type = 'PICKUP'"
                                        :class="[
                                            'p-3 rounded-xl border text-xs font-bold transition-all text-left',
                                            form.fulfillment_type === 'PICKUP'
                                                ? 'bg-brand-orange-500/15 border-brand-orange-500 text-white'
                                                : 'bg-white/[0.03] border-white/10 text-slate-300'
                                        ]"
                                    >
                                        {{ t('chk_fulfillment_pickup') }}
                                    </button>
                                    <button
                                        v-if="artisan.offers_delivery"
                                        type="button"
                                        @click="form.fulfillment_type = 'DELIVERY'"
                                        :class="[
                                            'p-3 rounded-xl border text-xs font-bold transition-all text-left',
                                            form.fulfillment_type === 'DELIVERY'
                                                ? 'bg-brand-orange-500/15 border-brand-orange-500 text-white'
                                                : 'bg-white/[0.03] border-white/10 text-slate-300'
                                        ]"
                                    >
                                        {{ t('chk_fulfillment_delivery') }}
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div v-if="artisan.is_physical_store || service.pricing_type === 'FIXED'">
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                                {{ t('chk_quantity_label') }}
                            </label>
                            <div class="inline-flex items-center gap-3 p-1.5 rounded-xl bg-white/[0.04] border border-white/10">
                                <button
                                    type="button"
                                    @click="form.quantity = Math.max(1, Number(form.quantity) - 1)"
                                    class="w-8 h-8 rounded-lg bg-white/[0.06] hover:bg-white/[0.12] text-white font-bold text-sm"
                                >-</button>
                                <span class="w-10 text-center text-sm font-extrabold text-white">{{ form.quantity }}</span>
                                <button
                                    type="button"
                                    @click="form.quantity = Math.min(50, Number(form.quantity) + 1)"
                                    class="w-8 h-8 rounded-lg bg-white/[0.06] hover:bg-white/[0.12] text-white font-bold text-sm"
                                >+</button>
                            </div>
                        </div>

                        <!-- Service / Pickup Address -->
                        <div v-if="form.fulfillment_type === 'PICKUP' && artisan.is_physical_store" class="p-4 rounded-2xl bg-brand-teal-900/15 border border-brand-teal-500/30 text-xs space-y-1">
                            <span class="font-bold text-brand-teal-300 uppercase tracking-wider text-[10px] block">{{ t('chk_pickup_location_title') }}</span>
                            <p class="font-semibold text-white">
                                {{ [artisan.address_line, artisan.city, artisan.country].filter(Boolean).join(', ') }}
                            </p>
                        </div>

                        <div v-else>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                                {{ form.fulfillment_type === 'DELIVERY' ? t('chk_delivery_address_label') : t('chk_address_label') }}
                            </label>
                            <div class="relative">
                                <MapPin class="w-4 h-4 text-slate-400 absolute left-3.5 top-3.5" />
                                <input 
                                    v-model="form.service_address" 
                                    type="text" 
                                    required
                                    :placeholder="t('chk_address_placeholder')"
                                    class="w-full pl-10 pr-4 py-3 rounded-xl bg-white/[0.04] border border-white/10 text-white text-sm focus:border-brand-orange-500 focus:ring-1 focus:ring-brand-orange-500"
                                />
                            </div>
                            <p v-if="form.errors.service_address" class="text-xs font-semibold text-rose-400 mt-1.5">
                                {{ form.errors.service_address }}
                            </p>
                        </div>

                        <!-- Client Notes -->
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                                {{ t('chk_notes_label') }}
                            </label>
                            <textarea 
                                v-model="form.client_notes" 
                                rows="3"
                                :placeholder="t('chk_notes_placeholder')"
                                class="w-full px-4 py-3 rounded-xl bg-white/[0.04] border border-white/10 text-white text-sm focus:border-brand-orange-500 focus:ring-1 focus:ring-brand-orange-500 leading-relaxed"
                            ></textarea>
                        </div>

                        <!-- Multi-Gateway Payment Selector -->
                        <div class="space-y-3">
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300">
                                {{ t('chk_gateway_label') }}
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
                                            {{ t('chk_platform_default') }}
                                        </span>
                                    </div>

                                    <p class="text-[11px] text-slate-400 mt-1 ml-7">
                                        {{ gatewayDescription(gw) }}
                                    </p>
                                </label>
                            </div>

                            <p class="text-[10px] text-slate-400 italic">
                                {{ t('chk_gateway_protection_note', { gateway: form.gateway }) }}
                            </p>
                        </div>

                        <button 
                            type="submit" 
                            :disabled="form.processing || Boolean(scheduleWarning) || enabledGateways.length === 0"
                            class="w-full py-4 rounded-xl font-bold text-sm text-white bg-gradient-to-r from-brand-orange-500 via-orange-500 to-amber-500 hover:from-brand-orange-600 transition-all shadow-xl shadow-brand-orange-500/25 flex items-center justify-center gap-2 disabled:opacity-50"
                        >
                            <span v-if="!form.processing">{{ t('chk_submit_clean', { amount: formatExact(livePricing.total, livePricing.currency) }) }}</span>
                            <span v-else>{{ t('chk_submitting') }}</span>
                            <ArrowRight class="w-4 h-4" />
                        </button>
                    </form>
                </div>

                <!-- Right: Summary Card (Col 5) -->
                <div class="lg:col-span-5 p-8 rounded-3xl glass-panel border border-white/10 space-y-6">
                    <h3 class="text-lg font-bold text-white font-display">{{ t('chk_summary_title') }}</h3>

                    <div class="flex items-start gap-4 pb-6 border-b border-white/[0.08]">
                        <div class="w-14 h-14 rounded-2xl overflow-hidden ring-2 ring-white/10 flex-shrink-0 bg-[#0B1117]">
                            <UserAvatar
                                :src="artisan.avatar"
                                :name="artisan.business_name"
                                :alt="artisan.business_name"
                                text-class="text-sm"
                            />
                        </div>
                        <div>
                            <h4 class="text-sm font-bold text-white">{{ service.title }} <span v-if="form.quantity > 1" class="text-brand-orange-400">× {{ form.quantity }}</span></h4>
                            <p class="text-xs text-slate-400 mt-0.5">{{ artisan.business_name }} &bull; {{ artisan.city }}</p>
                            <span class="inline-block mt-2 px-2 py-0.5 rounded text-[10px] font-semibold bg-white/[0.06] text-slate-300">
                                {{ service.duration }}
                            </span>
                        </div>
                    </div>

                    <!-- Price breakdown -->
                    <div class="space-y-3 text-xs">
                        <div class="flex justify-between text-slate-300">
                            <span>{{ t('chk_subtotal') }}</span>
                            <span class="font-bold text-white">{{ formatExact(livePricing.subtotal, livePricing.currency) }}</span>
                        </div>

                        <div class="flex justify-between items-center text-slate-300">
                            <div class="flex items-center gap-1.5">
                                <span>{{ t('chk_protection_fee', { percent: livePricing.platform_fee_percent ?? 0 }) }}</span>
                            </div>
                            <span :class="Number(livePricing.platform_fee) === 0 ? 'text-emerald-400 font-bold' : 'text-white font-bold'">
                                {{ Number(livePricing.platform_fee) === 0 ? t('chk_fee_free') : formatExact(livePricing.platform_fee, livePricing.currency) }}
                            </span>
                        </div>

                        <div class="pt-3 border-t border-white/[0.08] flex justify-between items-baseline text-sm">
                            <span class="font-bold text-white">{{ t('chk_total_due') }}</span>
                            <div class="text-right">
                                <span class="text-xl font-extrabold text-white">{{ formatExact(livePricing.total, livePricing.currency) }}</span>
                                <span v-if="livePricing.currency !== 'EUR' && livePricing.base_total_eur" class="block text-[10px] text-slate-400 font-normal">
                                    ≈ {{ formatExact(livePricing.base_total_eur, 'EUR') }}
                                </span>
                                <span class="block text-[10px] text-slate-400 font-normal">{{ t('chk_includes_protection') }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Security badges -->
                    <div class="pt-4 border-t border-white/[0.08] space-y-2 text-xs text-slate-400">
                        <div class="flex items-center gap-2">
                            <ShieldCheck class="w-4 h-4 text-emerald-400 flex-shrink-0" />
                            <span>{{ t('chk_badge_protection') }}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <CheckCircle2 class="w-4 h-4 text-brand-teal-400 flex-shrink-0" />
                            <span>{{ t('chk_badge_cancellation') }}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <Lock class="w-4 h-4 text-brand-orange-400 flex-shrink-0" />
                            <span>{{ t('chk_badge_encrypted', { gateway: form.gateway }) }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
