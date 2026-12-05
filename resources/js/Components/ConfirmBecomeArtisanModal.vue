<script setup>
import { ref, watch } from 'vue';
import { AlertTriangle, ShieldCheck, X, ArrowRight } from 'lucide-vue-next';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    processing: {
        type: Boolean,
        default: false,
    },
    error: {
        type: String,
        default: '',
    },
});

const emit = defineEmits(['close', 'confirm']);

const acknowledged = ref(false);

watch(
    () => props.show,
    (isOpen) => {
        if (isOpen) {
            acknowledged.value = false;
        }
    }
);

const handleConfirm = () => {
    if (!acknowledged.value || props.processing) return;
    emit('confirm');
};
</script>

<template>
    <div
        v-if="show"
        role="dialog"
        aria-modal="true"
        aria-label="Confirm permanent switch to Artisan account"
        class="fixed inset-0 z-[80] flex items-center justify-center p-4 bg-black/80 backdrop-blur-md"
    >
        <div class="w-full max-w-lg rounded-3xl bg-[#0B1117] border border-white/15 shadow-2xl p-6 sm:p-8 space-y-5">
            <div class="flex items-start justify-between gap-4">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-2xl bg-amber-500/15 border border-amber-500/35 flex items-center justify-center text-amber-400 flex-shrink-0">
                        <AlertTriangle class="w-5 h-5" />
                    </div>
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-amber-400 block">Are You Sure?</span>
                        <h3 class="text-lg font-extrabold text-white font-display">Switch to an Artisan Account</h3>
                    </div>
                </div>
                <button
                    type="button"
                    @click="emit('close')"
                    :disabled="processing"
                    class="p-1.5 rounded-xl text-slate-400 hover:text-white hover:bg-white/[0.05] transition-colors"
                    aria-label="Close confirmation dialog"
                >
                    <X class="w-5 h-5" />
                </button>
            </div>

            <div class="p-4 rounded-2xl bg-rose-500/10 border border-rose-500/35 space-y-2">
                <p class="text-xs sm:text-sm font-bold text-rose-200">
                    Permanent Account Change &mdash; Cannot Be Undone
                </p>
                <p class="text-xs text-rose-100/90 leading-relaxed">
                    Once you switch your account from <strong>Client</strong> to <strong>Artisan / Vendor</strong>, you <strong>cannot switch back to a Client account anymore</strong>.
                </p>
            </div>

            <div class="p-4 rounded-2xl bg-white/[0.03] border border-white/10 space-y-2 text-xs text-slate-300">
                <div class="flex items-center gap-2 font-semibold text-white">
                    <ShieldCheck class="w-4 h-4 text-brand-teal-400 flex-shrink-0" />
                    <span>What happens next:</span>
                </div>
                <ul class="list-disc pl-5 space-y-1 text-slate-300">
                    <li>Your role will permanently become an Artisan / Vendor account.</li>
                    <li>You must upload a valid <strong>Government Photo ID</strong> and <strong>Proof of European Address</strong> before submitting for KYC Compliance Review.</li>
                </ul>
            </div>

            <label class="flex items-start gap-3 p-3.5 rounded-2xl bg-white/[0.04] border border-white/10 cursor-pointer hover:border-white/20 transition-colors">
                <input
                    v-model="acknowledged"
                    type="checkbox"
                    class="mt-0.5 rounded border-white/20 bg-white/10 text-brand-orange-500 focus:ring-brand-orange-500"
                />
                <span class="text-xs text-slate-200 leading-relaxed">
                    I am sure I want to switch to an Artisan account, and I understand I <strong>cannot switch back to a Client account</strong>.
                </span>
            </label>

            <p v-if="error" class="text-xs text-rose-400 font-semibold">{{ error }}</p>

            <div class="pt-2 flex flex-col-reverse sm:flex-row sm:items-center justify-end gap-2.5 border-t border-white/[0.08]">
                <button
                    type="button"
                    @click="emit('close')"
                    :disabled="processing"
                    class="px-5 py-2.5 rounded-xl text-xs font-semibold text-slate-300 hover:text-white bg-white/[0.05] hover:bg-white/[0.1] border border-white/10 transition-colors"
                >
                    No, Keep Client Account
                </button>
                <button
                    type="button"
                    @click="handleConfirm"
                    :disabled="!acknowledged || processing"
                    class="px-5 py-2.5 rounded-xl text-xs font-black text-white bg-gradient-to-r from-brand-orange-500 to-amber-500 hover:from-brand-orange-600 shadow-lg shadow-brand-orange-500/20 inline-flex items-center justify-center gap-1.5 disabled:opacity-40 disabled:cursor-not-allowed transition-all"
                >
                    <span>{{ processing ? 'Switching Account...' : 'Yes, Switch Permanently to Artisan' }}</span>
                    <ArrowRight class="w-3.5 h-3.5" />
                </button>
            </div>
        </div>
    </div>
</template>
