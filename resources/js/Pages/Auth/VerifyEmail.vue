<script setup>
import { computed } from 'vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { useLocale } from '@/composables/useLocale';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { MailCheck, Sparkles, CheckCircle2, LogOut, MessageCircle, ExternalLink } from 'lucide-vue-next';

const { t } = useLocale();
const page = usePage();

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

const userEmail = computed(() => page.props.auth?.user?.email || '');
const whatsappDirectUrl = computed(() => page.props.siteContact?.whatsapp_direct_url || '');
const whatsappSupportHref = computed(() => {
    if (!whatsappDirectUrl.value) return '';
    const message = t('verify_email_wa_message', { email: userEmail.value }).trim();
    const separator = whatsappDirectUrl.value.includes('?') ? '&' : '?';
    return `${whatsappDirectUrl.value}${separator}text=${encodeURIComponent(message)}`;
});
</script>

<template>
    <GuestLayout>
        <Head :title="`${t('verify_email_head')} | DiasporaPlug EU`" />

        <div class="text-center mb-6">
            <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-brand-teal-500/10 border border-brand-teal-500/20 text-brand-teal-400 mb-3 shadow-lg shadow-brand-teal-900/30">
                <MailCheck class="w-7 h-7" />
            </div>
            <h2 class="text-2xl font-extrabold text-white font-display">{{ t('verify_email_title') }}</h2>
            <p class="text-xs text-slate-300 mt-2 max-w-sm mx-auto leading-relaxed">
                {{ t('verify_email_desc') }}
            </p>
            <p v-if="userEmail" class="text-xs font-mono font-semibold text-brand-teal-300 mt-1.5 break-all">
                {{ userEmail }}
            </p>
        </div>

        <div
            v-if="verificationLinkSent"
            class="mb-6 p-4 rounded-2xl bg-emerald-500/15 border border-emerald-500/30 flex items-start gap-3 text-xs text-emerald-300"
        >
            <CheckCircle2 class="w-5 h-5 text-emerald-400 flex-shrink-0 mt-0.5" />
            <div>
                <span class="font-bold block text-white">{{ t('verify_email_sent_title') }}</span>
                <span>{{ t('verify_email_sent_desc') }}</span>
            </div>
        </div>

        <form @submit.prevent="submit" class="space-y-4">
            <button
                type="submit"
                :disabled="form.processing"
                class="w-full py-3.5 px-4 rounded-xl text-xs font-bold text-white bg-gradient-to-r from-brand-orange-500 via-orange-500 to-amber-500 hover:from-brand-orange-600 hover:to-orange-500 shadow-lg shadow-brand-orange-500/25 transition-all flex items-center justify-center gap-2 disabled:opacity-50"
            >
                <Sparkles class="w-4 h-4 text-amber-200" />
                <span v-if="!form.processing">{{ t('resend_verification_email') }}</span>
                <span v-else>{{ t('sending_email') }}</span>
            </button>

            <!-- WhatsApp / Support Assistance -->
            <div class="p-4 rounded-2xl bg-emerald-500/[0.06] border border-emerald-500/25 space-y-2.5 text-center">
                <p class="text-xs font-semibold text-slate-200">
                    {{ t('verify_email_help_title') }}
                </p>
                <a
                    v-if="whatsappSupportHref"
                    :href="whatsappSupportHref"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="w-full py-2.5 px-4 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-500 transition-colors inline-flex items-center justify-center gap-2 shadow-md shadow-emerald-600/20"
                >
                    <MessageCircle class="w-4 h-4 shrink-0" />
                    <span>{{ t('verify_email_wa_btn') }}</span>
                    <ExternalLink class="w-3.5 h-3.5 shrink-0" />
                </a>
                <Link
                    v-else
                    :href="route('contact')"
                    class="w-full py-2.5 px-4 rounded-xl text-xs font-bold text-white bg-white/[0.08] hover:bg-white/[0.14] border border-white/10 transition-colors inline-flex items-center justify-center gap-2"
                >
                    <MessageCircle class="w-4 h-4 text-emerald-400 shrink-0" />
                    <span>{{ t('contact_support_nav') }}</span>
                </Link>
            </div>

            <div class="pt-2 flex items-center justify-between text-xs border-t border-white/[0.08]">
                <Link
                    :href="route('home')"
                    class="text-slate-400 hover:text-white transition-colors"
                >
                    {{ t('back_to_home') }}
                </Link>

                <Link
                    :href="route('logout')"
                    method="post"
                    as="button"
                    class="text-slate-400 hover:text-rose-400 flex items-center gap-1.5 transition-colors font-semibold"
                >
                    <LogOut class="w-3.5 h-3.5" />
                    <span>{{ t('log_out') }}</span>
                </Link>
            </div>
        </form>
    </GuestLayout>
</template>
