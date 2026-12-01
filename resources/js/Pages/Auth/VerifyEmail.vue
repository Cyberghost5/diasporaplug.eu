<script setup>
import { computed } from 'vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { MailCheck, Sparkles, CheckCircle2, LogOut, ArrowRight } from 'lucide-vue-next';

const props = defineProps({
    status: {
        type: String,
    },
});

const form = useForm({});

const submit = () => {
    form.post(route('verification.send'));
};

const verificationLinkSent = computed(
    () => props.status === 'verification-link-sent',
);
</script>

<template>
    <GuestLayout>
        <Head title="Verify Your Email | DiasporaPlug EU" />

        <div class="text-center mb-6">
            <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-brand-teal-500/10 border border-brand-teal-500/20 text-brand-teal-400 mb-3 shadow-lg shadow-brand-teal-900/30">
                <MailCheck class="w-7 h-7" />
            </div>
            <h2 class="text-2xl font-extrabold text-white font-display">Verify Your Email Address</h2>
            <p class="text-xs text-slate-300 mt-2 max-w-sm mx-auto leading-relaxed">
                Thanks for creating your account! We’ve sent a secure verification link to your email. Please click the link to activate your access to DiasporaPlug.
            </p>
        </div>

        <div
            v-if="verificationLinkSent"
            class="mb-6 p-4 rounded-2xl bg-emerald-500/15 border border-emerald-500/30 flex items-start gap-3 text-xs text-emerald-300"
        >
            <CheckCircle2 class="w-5 h-5 text-emerald-400 flex-shrink-0 mt-0.5" />
            <div>
                <span class="font-bold block text-white">Fresh verification link sent!</span>
                <span>A new verification link has been delivered to the email address you provided during registration.</span>
            </div>
        </div>

        <form @submit.prevent="submit" class="space-y-4">
            <button
                type="submit"
                :disabled="form.processing"
                class="w-full py-3.5 px-4 rounded-xl text-xs font-bold text-white bg-gradient-to-r from-brand-orange-500 via-orange-500 to-amber-500 hover:from-brand-orange-600 hover:to-orange-500 shadow-lg shadow-brand-orange-500/25 transition-all flex items-center justify-center gap-2 disabled:opacity-50"
            >
                <Sparkles class="w-4 h-4 text-amber-200" />
                <span v-if="!form.processing">Resend Verification Email</span>
                <span v-else>Sending Email...</span>
            </button>

            <div class="pt-2 flex items-center justify-between text-xs border-t border-white/[0.08]">
                <Link
                    :href="route('home')"
                    class="text-slate-400 hover:text-white transition-colors"
                >
                    Back to Home
                </Link>

                <Link
                    :href="route('logout')"
                    method="post"
                    as="button"
                    class="text-slate-400 hover:text-rose-400 flex items-center gap-1.5 transition-colors font-semibold"
                >
                    <LogOut class="w-3.5 h-3.5" />
                    <span>Log Out</span>
                </Link>
            </div>
        </form>
    </GuestLayout>
</template>
