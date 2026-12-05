<script setup>
import { ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { 
    CreditCard, 
    Zap, 
    Globe, 
    CheckCircle2, 
    ShieldCheck, 
    Lock, 
    Key, 
    Eye, 
    EyeOff, 
    Save,
    Sparkles,
    AlertCircle
} from 'lucide-vue-next';

const props = defineProps({
    activeGateway: {
        type: String,
        default: 'STRIPE',
    },
    gateways: {
        type: Object,
        required: true,
    },
    enabledGatewaysList: {
        type: Array,
        default: () => [],
    },
    clientBookingFeePercent: {
        type: Number,
        default: 10,
    },
});

const showStripeSecret = ref(false);
const showPaystackSecret = ref(false);
const showFlutterwaveSecret = ref(false);

const form = useForm({
    active_payment_gateway: props.activeGateway,
    client_booking_fee_percent: props.clientBookingFeePercent ?? 10,
    stripe_enabled: Boolean(props.gateways.stripe?.enabled),
    paystack_enabled: Boolean(props.gateways.paystack?.enabled),
    flutterwave_enabled: Boolean(props.gateways.flutterwave?.enabled),
    
    // Stripe
    stripe_publishable_key: props.gateways.stripe?.publishable_key || '',
    stripe_secret_key: props.gateways.stripe?.secret_key_preview || '',
    stripe_webhook_secret: props.gateways.stripe?.webhook_secret || '',

    // Paystack
    paystack_public_key: props.gateways.paystack?.public_key || '',
    paystack_secret_key: props.gateways.paystack?.secret_key_preview || '',

    // Flutterwave
    flutterwave_public_key: props.gateways.flutterwave?.public_key || '',
    flutterwave_secret_key: props.gateways.flutterwave?.secret_key_preview || '',
    flutterwave_encryption_key: props.gateways.flutterwave?.encryption_key || '',
});

const selectActiveGateway = (gatewayId) => {
    form.active_payment_gateway = gatewayId;
};

const submitSettings = () => {
    form.post(route('admin.settings.gateways'), {
        preserveScroll: true,
    });
};
</script>

<template>
    <AdminLayout title="Payment Gateways Configuration">
        <div class="space-y-8 max-w-5xl mx-auto">
            <!-- Header -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h2 class="text-xl font-black text-white font-display flex items-center gap-2">
                        <CreditCard class="w-5 h-5 text-amber-400" />
                        <span>Payment Gateways & Payout Routing</span>
                    </h2>
                    <p class="text-xs text-slate-400 mt-1">
                        Select the primary payment gateway for DiasporaPlug EU and configure API credentials for Stripe, Paystack, and Flutterwave.
                    </p>
                </div>

                <button
                    type="button"
                    @click="submitSettings"
                    :disabled="form.processing"
                    class="px-5 py-2.5 rounded-2xl bg-gradient-to-r from-amber-500 to-brand-orange-500 hover:from-amber-600 hover:to-brand-orange-600 text-white font-black text-xs flex items-center gap-2 shadow-lg shadow-brand-orange-500/20 disabled:opacity-50 self-start sm:self-auto transition-all"
                >
                    <Save class="w-4 h-4" />
                    <span>{{ form.processing ? 'Saving...' : 'Save Configuration' }}</span>
                </button>
            </div>

            <!-- Active Gateway Selection Grid -->
            <div>
                <label class="block text-xs font-black uppercase tracking-wider text-slate-300 mb-3">
                    Active Primary Gateway (Used by default in Booking Checkout & Subscriptions)
                </label>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                    <!-- STRIPE CARD -->
                    <div
                        @click="selectActiveGateway('STRIPE')"
                        :class="[
                            'p-6 rounded-3xl border transition-all cursor-pointer relative overflow-hidden flex flex-col justify-between',
                            form.active_payment_gateway === 'STRIPE'
                                ? 'bg-[#0E1520] border-emerald-500 shadow-xl shadow-emerald-500/10 ring-2 ring-emerald-500/30'
                                : 'bg-[#070D12] border-white/10 hover:border-white/20'
                        ]"
                    >
                        <div>
                            <div class="flex items-center justify-between mb-4">
                                <div class="w-10 h-10 rounded-2xl bg-[#635BFF]/15 text-[#635BFF] flex items-center justify-center font-black text-sm border border-[#635BFF]/30">
                                    <CreditCard class="w-5 h-5" />
                                </div>
                                <span
                                    v-if="form.active_payment_gateway === 'STRIPE'"
                                    class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-emerald-500/20 text-emerald-300 border border-emerald-500/40 flex items-center gap-1"
                                >
                                    <CheckCircle2 class="w-3 h-3" />
                                    <span>ACTIVE</span>
                                </span>
                            </div>

                            <h3 class="text-base font-extrabold text-white">Stripe Connect</h3>
                            <p class="text-xs text-slate-400 mt-1 leading-relaxed">
                                Standard European card rails, Apple Pay, Google Pay, and SEPA direct debit.
                            </p>

                            <div class="mt-4 pt-3 border-t border-white/[0.08] space-y-1.5 text-[11px] text-slate-300">
                                <div><strong>Currency:</strong> EUR (€)</div>
                                <div><strong>Payouts:</strong> Stripe Connect Custom/Express</div>
                                <div><strong>Protection Hold:</strong> PaymentIntent Authorization</div>
                            </div>
                        </div>

                        <button
                            type="button"
                            class="mt-5 w-full py-2 rounded-xl text-xs font-bold transition-colors"
                            :class="form.active_payment_gateway === 'STRIPE' ? 'bg-emerald-500 text-[#04080C]' : 'bg-white/[0.05] text-slate-300 hover:bg-white/[0.1]'"
                        >
                            {{ form.active_payment_gateway === 'STRIPE' ? 'Selected as Default' : 'Select Stripe' }}
                        </button>
                    </div>

                    <!-- PAYSTACK CARD -->
                    <div
                        @click="selectActiveGateway('PAYSTACK')"
                        :class="[
                            'p-6 rounded-3xl border transition-all cursor-pointer relative overflow-hidden flex flex-col justify-between',
                            form.active_payment_gateway === 'PAYSTACK'
                                ? 'bg-[#0E1520] border-[#00C3F7] shadow-xl shadow-[#00C3F7]/10 ring-2 ring-[#00C3F7]/30'
                                : 'bg-[#070D12] border-white/10 hover:border-white/20'
                        ]"
                    >
                        <div>
                            <div class="flex items-center justify-between mb-4">
                                <div class="w-10 h-10 rounded-2xl bg-[#00C3F7]/15 text-[#00C3F7] flex items-center justify-center font-black text-sm border border-[#00C3F7]/30">
                                    <Zap class="w-5 h-5" />
                                </div>
                                <span
                                    v-if="form.active_payment_gateway === 'PAYSTACK'"
                                    class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-[#00C3F7]/20 text-[#00C3F7] border border-[#00C3F7]/40 flex items-center gap-1"
                                >
                                    <CheckCircle2 class="w-3 h-3" />
                                    <span>ACTIVE</span>
                                </span>
                            </div>

                            <h3 class="text-base font-extrabold text-white">Paystack</h3>
                            <p class="text-xs text-slate-400 mt-1 leading-relaxed">
                                Direct integration for African diaspora & international cards, Apple Pay, and local bank transfers.
                            </p>

                            <div class="mt-4 pt-3 border-t border-white/[0.08] space-y-1.5 text-[11px] text-slate-300">
                                <div><strong>Currency:</strong> EUR (€)</div>
                                <div><strong>Payouts:</strong> Paystack Transfers API</div>
                                <div><strong>Protection Hold:</strong> Transaction Verification / Subaccount Split</div>
                            </div>
                        </div>

                        <button
                            type="button"
                            class="mt-5 w-full py-2 rounded-xl text-xs font-bold transition-colors"
                            :class="form.active_payment_gateway === 'PAYSTACK' ? 'bg-[#00C3F7] text-[#04080C]' : 'bg-white/[0.05] text-slate-300 hover:bg-white/[0.1]'"
                        >
                            {{ form.active_payment_gateway === 'PAYSTACK' ? 'Selected as Default' : 'Select Paystack' }}
                        </button>
                    </div>

                    <!-- FLUTTERWAVE CARD -->
                    <div
                        @click="selectActiveGateway('FLUTTERWAVE')"
                        :class="[
                            'p-6 rounded-3xl border transition-all cursor-pointer relative overflow-hidden flex flex-col justify-between',
                            form.active_payment_gateway === 'FLUTTERWAVE'
                                ? 'bg-[#0E1520] border-[#F5A623] shadow-xl shadow-[#F5A623]/10 ring-2 ring-[#F5A623]/30'
                                : 'bg-[#070D12] border-white/10 hover:border-white/20'
                        ]"
                    >
                        <div>
                            <div class="flex items-center justify-between mb-4">
                                <div class="w-10 h-10 rounded-2xl bg-[#F5A623]/15 text-[#F5A623] flex items-center justify-center font-black text-sm border border-[#F5A623]/30">
                                    <Globe class="w-5 h-5" />
                                </div>
                                <span
                                    v-if="form.active_payment_gateway === 'FLUTTERWAVE'"
                                    class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-[#F5A623]/20 text-[#F5A623] border border-[#F5A623]/40 flex items-center gap-1"
                                >
                                    <CheckCircle2 class="w-3 h-3" />
                                    <span>ACTIVE</span>
                                </span>
                            </div>

                            <h3 class="text-base font-extrabold text-white">Flutterwave</h3>
                            <p class="text-xs text-slate-400 mt-1 leading-relaxed">
                                Pan-African coverage, Mobile Money, global cards, and cross-border accounts billed in EUR (€).
                            </p>

                            <div class="mt-4 pt-3 border-t border-white/[0.08] space-y-1.5 text-[11px] text-slate-300">
                                <div><strong>Currency:</strong> EUR (€)</div>
                                <div><strong>Payouts:</strong> Flutterwave Transfers</div>
                                <div><strong>Protection Hold:</strong> Hosted Checkout & TX Ref Verification</div>
                            </div>
                        </div>

                        <button
                            type="button"
                            class="mt-5 w-full py-2 rounded-xl text-xs font-bold transition-colors"
                            :class="form.active_payment_gateway === 'FLUTTERWAVE' ? 'bg-[#F5A623] text-[#04080C]' : 'bg-white/[0.05] text-slate-300 hover:bg-white/[0.1]'"
                        >
                            {{ form.active_payment_gateway === 'FLUTTERWAVE' ? 'Selected as Default' : 'Select Flutterwave' }}
                        </button>
                    </div>
                </div>
            </div>

            <!-- Gateway Enablement Switches -->
            <div class="p-6 rounded-3xl bg-[#070D12] border border-white/10 space-y-4">
                <h3 class="text-sm font-black text-white uppercase tracking-wider">
                    Checkout Gateway Availability
                </h3>
                <p class="text-xs text-slate-400">
                    Enable or disable specific gateways shown as options on the client checkout page.
                </p>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2">
                    <label class="p-4 rounded-2xl bg-white/[0.02] border border-white/5 flex items-center justify-between cursor-pointer hover:bg-white/[0.04] transition-colors">
                        <div>
                            <span class="text-xs font-bold text-white block">Enable Stripe</span>
                            <span class="text-[10px] text-slate-400">Credit cards, Apple Pay, SEPA</span>
                        </div>
                        <input type="checkbox" v-model="form.stripe_enabled" class="rounded accent-emerald-500 w-4 h-4 cursor-pointer" />
                    </label>

                    <label class="p-4 rounded-2xl bg-white/[0.02] border border-white/5 flex items-center justify-between cursor-pointer hover:bg-white/[0.04] transition-colors">
                        <div>
                            <span class="text-xs font-bold text-white block">Enable Paystack</span>
                            <span class="text-[10px] text-slate-400">Cards, bank transfer, Apple Pay</span>
                        </div>
                        <input type="checkbox" v-model="form.paystack_enabled" class="rounded accent-[#00C3F7] w-4 h-4 cursor-pointer" />
                    </label>

                    <label class="p-4 rounded-2xl bg-white/[0.02] border border-white/5 flex items-center justify-between cursor-pointer hover:bg-white/[0.04] transition-colors">
                        <div>
                            <span class="text-xs font-bold text-white block">Enable Flutterwave</span>
                            <span class="text-[10px] text-slate-400">Mobile Money, cards, accounts</span>
                        </div>
                        <input type="checkbox" v-model="form.flutterwave_enabled" class="rounded accent-[#F5A623] w-4 h-4 cursor-pointer" />
                    </label>
                </div>
            </div>

            <!-- Client Checkout Fee Configuration -->
            <div class="p-6 rounded-3xl bg-[#070D12] border border-white/10 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-black text-white uppercase tracking-wider">
                            Client Booking Protection Fee (%)
                        </h3>
                        <p class="text-xs text-slate-400 mt-0.5">
                            Set the platform service fee percentage applied to Free Access client bookings at checkout (set to 0% for completely free checkout).
                        </p>
                    </div>
                    <span class="px-3 py-1 rounded-full bg-brand-teal-500/15 border border-brand-teal-500/30 text-xs font-bold text-brand-teal-300 w-max">
                        Current: {{ form.client_booking_fee_percent }}%
                    </span>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center gap-4 pt-2">
                    <div class="relative w-44">
                        <input
                            v-model.number="form.client_booking_fee_percent"
                            type="number"
                            min="0"
                            max="50"
                            step="0.5"
                            class="w-full p-3 pr-10 rounded-xl bg-white/[0.04] border border-white/10 text-white font-bold text-sm focus:border-brand-orange-500 focus:ring-1 focus:ring-brand-orange-500"
                        />
                        <span class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 font-bold text-sm">%</span>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <button
                            v-for="preset in [0, 5, 10, 15]"
                            :key="preset"
                            type="button"
                            @click="form.client_booking_fee_percent = preset"
                            :class="[
                                'px-3.5 py-2 rounded-xl font-bold border transition-colors',
                                Number(form.client_booking_fee_percent) === preset
                                    ? 'bg-brand-orange-500 border-brand-orange-500 text-white'
                                    : 'bg-white/[0.04] border-white/10 text-slate-300 hover:bg-white/[0.08]'
                            ]"
                        >
                            {{ preset === 0 ? '0% (Free)' : `${preset}%` }}
                        </button>
                    </div>
                </div>
            </div>

            <!-- API Credentials Configuration Panels -->
            <div class="space-y-6">
                <h3 class="text-sm font-black text-white uppercase tracking-wider">
                    API Credentials & Secret Keys
                </h3>

                <!-- 1. Stripe Credentials -->
                <div class="p-6 rounded-3xl bg-[#070D12] border border-white/10 space-y-4">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <CreditCard class="w-4 h-4 text-[#635BFF]" />
                            <h4 class="text-sm font-bold text-white">Stripe API Configuration</h4>
                        </div>
                        <span class="text-[10px] text-slate-400 font-mono">dashboard.stripe.com</span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">Publishable Key</label>
                            <input
                                v-model="form.stripe_publishable_key"
                                type="text"
                                placeholder="pk_test_..."
                                class="w-full p-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white font-mono text-xs focus:border-[#635BFF]"
                            />
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">Secret Key</label>
                            <div class="relative">
                                <input
                                    v-model="form.stripe_secret_key"
                                    :type="showStripeSecret ? 'text' : 'password'"
                                    placeholder="sk_test_..."
                                    class="w-full p-2.5 pr-10 rounded-xl bg-white/[0.04] border border-white/10 text-white font-mono text-xs focus:border-[#635BFF]"
                                />
                                <button
                                    type="button"
                                    @click="showStripeSecret = !showStripeSecret"
                                    class="absolute right-3 top-2.5 text-slate-400 hover:text-white"
                                >
                                    <EyeOff v-if="showStripeSecret" class="w-4 h-4" />
                                    <Eye v-else class="w-4 h-4" />
                                </button>
                            </div>
                        </div>

                        <div class="md:col-span-2">
                            <label class="block font-semibold text-slate-300 mb-1">Webhook Signing Secret</label>
                            <input
                                v-model="form.stripe_webhook_secret"
                                type="text"
                                placeholder="whsec_..."
                                class="w-full p-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white font-mono text-xs focus:border-[#635BFF]"
                            />
                        </div>
                    </div>
                </div>

                <!-- 2. Paystack Credentials -->
                <div class="p-6 rounded-3xl bg-[#070D12] border border-white/10 space-y-4">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <Zap class="w-4 h-4 text-[#00C3F7]" />
                            <h4 class="text-sm font-bold text-white">Paystack API Configuration</h4>
                        </div>
                        <span class="text-[10px] text-slate-400 font-mono">dashboard.paystack.com</span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">Public Key</label>
                            <input
                                v-model="form.paystack_public_key"
                                type="text"
                                placeholder="pk_test_..."
                                class="w-full p-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white font-mono text-xs focus:border-[#00C3F7]"
                            />
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">Secret Key</label>
                            <div class="relative">
                                <input
                                    v-model="form.paystack_secret_key"
                                    :type="showPaystackSecret ? 'text' : 'password'"
                                    placeholder="sk_test_..."
                                    class="w-full p-2.5 pr-10 rounded-xl bg-white/[0.04] border border-white/10 text-white font-mono text-xs focus:border-[#00C3F7]"
                                />
                                <button
                                    type="button"
                                    @click="showPaystackSecret = !showPaystackSecret"
                                    class="absolute right-3 top-2.5 text-slate-400 hover:text-white"
                                >
                                    <EyeOff v-if="showPaystackSecret" class="w-4 h-4" />
                                    <Eye v-else class="w-4 h-4" />
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 3. Flutterwave Credentials -->
                <div class="p-6 rounded-3xl bg-[#070D12] border border-white/10 space-y-4">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <Globe class="w-4 h-4 text-[#F5A623]" />
                            <h4 class="text-sm font-bold text-white">Flutterwave API Configuration</h4>
                        </div>
                        <span class="text-[10px] text-slate-400 font-mono">dashboard.flutterwave.com</span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">Public Key</label>
                            <input
                                v-model="form.flutterwave_public_key"
                                type="text"
                                placeholder="FLWPUBK_TEST-..."
                                class="w-full p-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white font-mono text-xs focus:border-[#F5A623]"
                            />
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">Secret Key</label>
                            <div class="relative">
                                <input
                                    v-model="form.flutterwave_secret_key"
                                    :type="showFlutterwaveSecret ? 'text' : 'password'"
                                    placeholder="FLWSECK_TEST-..."
                                    class="w-full p-2.5 pr-10 rounded-xl bg-white/[0.04] border border-white/10 text-white font-mono text-xs focus:border-[#F5A623]"
                                />
                                <button
                                    type="button"
                                    @click="showFlutterwaveSecret = !showFlutterwaveSecret"
                                    class="absolute right-3 top-2.5 text-slate-400 hover:text-white"
                                >
                                    <EyeOff v-if="showFlutterwaveSecret" class="w-4 h-4" />
                                    <Eye v-else class="w-4 h-4" />
                                </button>
                            </div>
                        </div>

                        <div class="md:col-span-2">
                            <label class="block font-semibold text-slate-300 mb-1">Encryption Key (Optional)</label>
                            <input
                                v-model="form.flutterwave_encryption_key"
                                type="text"
                                placeholder="FLWSECK_TEST_ENCR-..."
                                class="w-full p-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white font-mono text-xs focus:border-[#F5A623]"
                            />
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bottom Save Action Bar -->
            <div class="flex items-center justify-between p-6 rounded-3xl bg-[#070D12] border border-white/10">
                <div class="flex items-center gap-2 text-xs text-slate-400">
                    <ShieldCheck class="w-4 h-4 text-emerald-400" />
                    <span>Keys are encrypted and stored in DiasporaPlug platform settings.</span>
                </div>

                <button
                    type="button"
                    @click="submitSettings"
                    :disabled="form.processing"
                    class="px-6 py-2.5 rounded-2xl bg-gradient-to-r from-amber-500 to-brand-orange-500 hover:from-amber-600 hover:to-brand-orange-600 text-white font-black text-xs flex items-center gap-2 shadow-lg disabled:opacity-50"
                >
                    <Save class="w-4 h-4" />
                    <span>{{ form.processing ? 'Saving Changes...' : 'Save Configuration' }}</span>
                </button>
            </div>
        </div>
    </AdminLayout>
</template>
