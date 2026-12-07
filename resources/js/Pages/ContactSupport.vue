<script setup>
import { computed } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import InputError from '@/Components/InputError.vue';
import { useLocale } from '@/composables/useLocale';
import {
    Headphones,
    MessageCircle,
    Radio,
    Mail,
    Clock,
    ExternalLink,
    Send,
    CheckCircle2,
    Globe,
    ArrowRight,
} from 'lucide-vue-next';

const props = defineProps({
    contact: {
        type: Object,
        required: true,
    },
});

const page = usePage();
const { t } = useLocale();
const authUser = computed(() => page.props.auth?.user);

const form = useForm({
    name: authUser.value?.name || '',
    email: authUser.value?.email || '',
    subject: '',
    message: '',
});

const submitMessage = () => {
    form.post(route('contact.submit'), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset('subject', 'message');
        },
    });
};

const socialLinks = computed(() => [
    {
        id: 'instagram',
        name: 'Instagram',
        handle: '@diasporaplug.eu',
        url: props.contact?.social_instagram || '',
        badgeClass: 'from-pink-500/20 to-amber-500/20 border-pink-500/30 text-pink-300',
    },
    {
        id: 'facebook',
        name: 'Facebook',
        handle: 'DiasporaPlug EU',
        url: props.contact?.social_facebook || '',
        badgeClass: 'from-blue-500/20 to-indigo-500/20 border-blue-500/30 text-blue-300',
    },
    {
        id: 'x',
        name: 'X (Twitter)',
        handle: '@diasporaplug_eu',
        url: props.contact?.social_x || '',
        badgeClass: 'from-slate-500/20 to-slate-700/20 border-white/20 text-slate-200',
    },
    {
        id: 'tiktok',
        name: 'TikTok',
        handle: '@diasporaplug.eu',
        url: props.contact?.social_tiktok || '',
        badgeClass: 'from-cyan-500/20 to-rose-500/20 border-cyan-400/30 text-cyan-200',
    },
    {
        id: 'youtube',
        name: 'YouTube',
        handle: 'DiasporaPlug',
        url: props.contact?.social_youtube || '',
        badgeClass: 'from-red-500/20 to-rose-600/20 border-red-500/30 text-red-300',
    },
    {
        id: 'linkedin',
        name: 'LinkedIn',
        handle: 'DiasporaPlug EU',
        url: props.contact?.social_linkedin || '',
        badgeClass: 'from-sky-500/20 to-blue-600/20 border-sky-400/30 text-sky-300',
    },
].filter((item) => Boolean(item.url)));
</script>

<template>
    <Head :title="t('contact_head_title')" />

    <PublicLayout>
        <div class="min-h-screen py-14 sm:py-20">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-12">
                <!-- Hero Header -->
                <div class="text-center max-w-3xl mx-auto space-y-4">
                    <div class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-brand-teal-900/40 border border-brand-teal-700/40 text-xs font-bold text-brand-teal-300">
                        <Headphones class="w-4 h-4 text-emerald-400" />
                        <span>{{ t('contact_badge') }}</span>
                    </div>

                    <h1 class="text-4xl sm:text-5xl font-extrabold text-white font-display tracking-tight">
                        {{ t('contact_title') }}
                    </h1>

                    <p class="text-sm sm:text-base text-slate-300 leading-relaxed">
                        {{ t('contact_subtitle') }}
                    </p>
                </div>

                <!-- Primary Support Channels -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <!-- Direct WhatsApp Contact -->
                    <div class="p-7 rounded-3xl glass-panel border border-emerald-500/30 bg-emerald-500/[0.04] flex flex-col justify-between space-y-5">
                        <div class="space-y-3">
                            <div class="w-12 h-12 rounded-2xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-400 flex items-center justify-center">
                                <MessageCircle class="w-6 h-6" />
                            </div>
                            <h2 class="text-lg font-extrabold text-white font-display">{{ t('contact_wa_direct_title') }}</h2>
                            <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
                                {{ t('contact_wa_direct_desc') }}
                            </p>
                            <div v-if="contact.whatsapp_direct_contact" class="text-xs font-mono text-emerald-300 font-bold break-all">
                                {{ contact.whatsapp_direct_contact }}
                            </div>
                        </div>

                        <div>
                            <a
                                v-if="contact.whatsapp_direct_url"
                                :href="contact.whatsapp_direct_url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="w-full py-3 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs inline-flex items-center justify-center gap-2 transition-colors shadow-lg shadow-emerald-600/20"
                            >
                                <MessageCircle class="w-4 h-4" />
                                <span>{{ t('contact_wa_direct_btn') }}</span>
                                <ExternalLink class="w-3.5 h-3.5" />
                            </a>
                            <span v-else class="text-xs text-slate-500">{{ t('contact_not_configured') }}</span>
                        </div>
                    </div>

                    <!-- WhatsApp Channel -->
                    <div class="p-7 rounded-3xl glass-panel border border-brand-teal-500/30 bg-brand-teal-500/[0.04] flex flex-col justify-between space-y-5">
                        <div class="space-y-3">
                            <div class="w-12 h-12 rounded-2xl bg-brand-teal-500/15 border border-brand-teal-500/30 text-brand-teal-300 flex items-center justify-center">
                                <Radio class="w-6 h-6" />
                            </div>
                            <h2 class="text-lg font-extrabold text-white font-display">{{ t('contact_wa_channel_title') }}</h2>
                            <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
                                {{ t('contact_wa_channel_desc') }}
                            </p>
                        </div>

                        <div>
                            <a
                                v-if="contact.whatsapp_channel_url"
                                :href="contact.whatsapp_channel_url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="w-full py-3 px-4 rounded-xl bg-brand-teal-600 hover:bg-brand-teal-500 text-white font-bold text-xs inline-flex items-center justify-center gap-2 transition-colors shadow-lg shadow-brand-teal-600/20"
                            >
                                <Radio class="w-4 h-4" />
                                <span>{{ t('contact_wa_channel_btn') }}</span>
                                <ExternalLink class="w-3.5 h-3.5" />
                            </a>
                            <span v-else class="text-xs text-slate-500">{{ t('contact_not_configured') }}</span>
                        </div>
                    </div>

                    <!-- Email & Support Hours -->
                    <div class="p-7 rounded-3xl glass-panel border border-brand-orange-500/30 bg-brand-orange-500/[0.04] flex flex-col justify-between space-y-5">
                        <div class="space-y-3">
                            <div class="w-12 h-12 rounded-2xl bg-brand-orange-500/15 border border-brand-orange-500/30 text-brand-orange-400 flex items-center justify-center">
                                <Mail class="w-6 h-6" />
                            </div>
                            <h2 class="text-lg font-extrabold text-white font-display">{{ t('contact_email_title') }}</h2>
                            <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
                                {{ t('contact_email_desc') }}
                            </p>
                            <div class="text-xs font-mono text-brand-orange-300 font-bold break-all">
                                {{ contact.support_email }}
                            </div>
                            <div v-if="contact.support_hours" class="flex items-center gap-1.5 text-[11px] text-slate-400">
                                <Clock class="w-3.5 h-3.5 text-slate-400 shrink-0" />
                                <span>{{ contact.support_hours }}</span>
                            </div>
                        </div>

                        <div>
                            <a
                                :href="`mailto:${contact.support_email}`"
                                class="w-full py-3 px-4 rounded-xl bg-gradient-to-r from-brand-orange-500 to-amber-500 hover:from-brand-orange-600 text-white font-bold text-xs inline-flex items-center justify-center gap-2 transition-all shadow-lg shadow-brand-orange-500/20"
                            >
                                <Mail class="w-4 h-4" />
                                <span>{{ t('contact_email_btn') }}</span>
                                <ArrowRight class="w-3.5 h-3.5" />
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Social Media + Direct Inquiry Form Grid -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                    <!-- Social Media Pages (Col 5) -->
                    <div class="lg:col-span-5 p-7 sm:p-8 rounded-3xl glass-panel border border-white/10 space-y-5">
                        <div class="flex items-center gap-2 text-brand-cyan text-xs font-bold uppercase tracking-wider">
                            <Globe class="w-4 h-4" />
                            <span>{{ t('contact_social_eyebrow') }}</span>
                        </div>
                        <h3 class="text-xl font-extrabold text-white font-display">{{ t('contact_social_title') }}</h3>
                        <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
                            {{ t('contact_social_desc') }}
                        </p>

                        <div v-if="socialLinks.length > 0" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-1 gap-3 pt-1">
                            <a
                                v-for="social in socialLinks"
                                :key="social.id"
                                :href="social.url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="p-3.5 rounded-2xl bg-white/[0.03] hover:bg-white/[0.07] border border-white/10 hover:border-white/25 transition-all flex items-center justify-between gap-3 group"
                            >
                                <div class="flex items-center gap-3 min-w-0">
                                    <div :class="['w-9 h-9 rounded-xl bg-gradient-to-br border flex items-center justify-center font-black text-xs shrink-0', social.badgeClass]">
                                        {{ social.name.slice(0, 2).toUpperCase() }}
                                    </div>
                                    <div class="min-w-0">
                                        <div class="text-sm font-bold text-white group-hover:text-brand-orange-300 transition-colors">{{ social.name }}</div>
                                        <div class="text-[11px] text-slate-400 truncate">{{ social.url }}</div>
                                    </div>
                                </div>
                                <ExternalLink class="w-4 h-4 text-slate-400 group-hover:text-white shrink-0" />
                            </a>
                        </div>

                        <div v-else class="p-4 rounded-2xl bg-white/[0.02] border border-white/5 text-xs text-slate-400">
                            {{ t('contact_social_empty') }}
                        </div>
                    </div>

                    <!-- Send Support Message Form (Col 7) -->
                    <div class="lg:col-span-7 p-7 sm:p-8 rounded-3xl glass-panel border border-white/10 space-y-5">
                        <div>
                            <h3 class="text-xl font-extrabold text-white font-display">{{ t('contact_form_title') }}</h3>
                            <p class="text-xs sm:text-sm text-slate-300 mt-1">{{ t('contact_form_subtitle') }}</p>
                        </div>

                        <div
                            v-if="$page.props.flash?.status"
                            class="p-4 rounded-2xl bg-emerald-500/15 border border-emerald-500/30 text-xs font-semibold text-emerald-300 flex items-center gap-2"
                        >
                            <CheckCircle2 class="w-4 h-4 text-emerald-400 shrink-0" />
                            <span>{{ $page.props.flash.status }}</span>
                        </div>

                        <form @submit.prevent="submitMessage" class="space-y-4">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label for="contact-name" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                                        {{ t('contact_label_name') }}
                                    </label>
                                    <input
                                        id="contact-name"
                                        v-model="form.name"
                                        type="text"
                                        required
                                        :placeholder="t('name_placeholder_example')"
                                        class="w-full px-4 py-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white placeholder-slate-400 text-sm focus:border-brand-teal-500 focus:ring-1 focus:ring-brand-teal-500"
                                    />
                                    <InputError class="mt-1 text-xs text-rose-400" :message="form.errors.name" />
                                </div>

                                <div>
                                    <label for="contact-email" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                                        {{ t('contact_label_email') }}
                                    </label>
                                    <input
                                        id="contact-email"
                                        v-model="form.email"
                                        type="email"
                                        required
                                        :placeholder="t('email_placeholder_you')"
                                        class="w-full px-4 py-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white placeholder-slate-400 text-sm focus:border-brand-teal-500 focus:ring-1 focus:ring-brand-teal-500"
                                    />
                                    <InputError class="mt-1 text-xs text-rose-400" :message="form.errors.email" />
                                </div>
                            </div>

                            <div>
                                <label for="contact-subject" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                                    {{ t('contact_label_subject') }}
                                </label>
                                <input
                                    id="contact-subject"
                                    v-model="form.subject"
                                    type="text"
                                    required
                                    :placeholder="t('contact_ph_subject')"
                                    class="w-full px-4 py-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white placeholder-slate-400 text-sm focus:border-brand-teal-500 focus:ring-1 focus:ring-brand-teal-500"
                                />
                                <InputError class="mt-1 text-xs text-rose-400" :message="form.errors.subject" />
                            </div>

                            <div>
                                <label for="contact-message" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                                    {{ t('contact_label_message') }}
                                </label>
                                <textarea
                                    id="contact-message"
                                    v-model="form.message"
                                    rows="5"
                                    required
                                    minlength="10"
                                    :placeholder="t('contact_ph_message')"
                                    class="w-full px-4 py-3 rounded-xl bg-white/[0.04] border border-white/10 text-white placeholder-slate-400 text-sm focus:border-brand-teal-500 focus:ring-1 focus:ring-brand-teal-500 leading-relaxed"
                                ></textarea>
                                <InputError class="mt-1 text-xs text-rose-400" :message="form.errors.message" />
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                                <Link :href="route('how-it-works')" class="text-xs text-slate-400 hover:text-white underline">
                                    {{ t('how_it_works') }}
                                </Link>
                                <button
                                    type="submit"
                                    :disabled="form.processing"
                                    class="px-6 py-3 rounded-xl bg-gradient-to-r from-brand-orange-500 to-amber-500 hover:from-brand-orange-600 text-white font-extrabold text-xs inline-flex items-center gap-2 shadow-lg shadow-brand-orange-500/20 transition-all disabled:opacity-50"
                                >
                                    <Send class="w-4 h-4" />
                                    <span>{{ form.processing ? t('contact_sending') : t('contact_send_btn') }}</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </PublicLayout>
</template>
