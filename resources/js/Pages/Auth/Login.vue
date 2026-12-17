<script setup>
import { ref } from 'vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import { useLocale } from '@/composables/useLocale';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Mail, Lock, ArrowRight, Sparkles, Eye, EyeOff } from 'lucide-vue-next';

const { t } = useLocale();
const showPassword = ref(false);

defineProps({
    canResetPassword: {
        type: Boolean,
        default: true,
    },
    status: {
        type: String,
        default: '',
    },
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const clearDismissedPhonePrompt = () => {
    if (typeof window === 'undefined') return;
    Object.keys(sessionStorage)
        .filter((k) => k.startsWith('dp_phone_prompt_dismissed'))
        .forEach((k) => sessionStorage.removeItem(k));
};

const submit = () => {
    clearDismissedPhonePrompt();
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head :title="`${t('sign_in')} | DiasporaPlug EU`" />

        <div class="mb-6">
            <h2 class="text-2xl font-extrabold text-white font-display">{{ t('welcome_back') }}</h2>
            <p class="text-xs text-slate-300 mt-1">
                {{ t('login_subtitle') }}
            </p>
        </div>

        <div v-if="status" class="mb-4 p-3 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-xs font-semibold text-emerald-400">
            {{ status }}
        </div>

        <!-- Google Sign In -->
        <a
            :href="route('auth.google.redirect')"
            class="w-full py-3 px-4 rounded-xl font-bold text-xs sm:text-sm text-slate-900 bg-white hover:bg-slate-100 shadow-lg transition-all flex items-center justify-center gap-2.5 mb-5"
        >
            <svg class="w-4 h-4" viewBox="0 0 24 24" aria-hidden="true">
                <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17Z"/>
                <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.14C3.26 21.3 7.37 24 12 24Z"/>
                <path fill="#FBBC05" d="M5.28 14.24c-.24-.72-.38-1.49-.38-2.24s.14-1.52.38-2.24V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.99-3.14Z"/>
                <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.37 0 3.26 2.7 1.29 6.62l3.99 3.14c.95-2.85 3.6-4.96 6.72-4.96Z"/>
            </svg>
            <span>{{ t('continue_google') }}</span>
        </a>

        <div class="relative flex items-center justify-center mb-5">
            <div class="border-t border-white/10 w-full"></div>
            <span class="px-3 text-[11px] uppercase tracking-wider text-slate-400 bg-[#0B1117] whitespace-nowrap">{{ t('or_sign_in_email') }}</span>
            <div class="border-t border-white/10 w-full"></div>
        </div>

        <form @submit.prevent="submit" class="space-y-4">
            <!-- Email -->
            <div>
                <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                    {{ t('email_address') }}
                </label>
                <div class="relative">
                    <Mail class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                    <input
                        id="email"
                        type="email"
                        v-model="form.email"
                        required
                        autofocus
                        autocomplete="username"
                        :placeholder="t('email_placeholder_you')"
                        class="w-full pl-10 pr-4 py-3 rounded-xl bg-white/[0.04] border border-white/10 text-white placeholder-slate-400 text-sm focus:border-brand-orange-500 focus:ring-1 focus:ring-brand-orange-500"
                    />
                </div>
                <InputError class="mt-1.5 text-xs text-rose-400" :message="form.errors.email" />
            </div>

            <!-- Password -->
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-slate-300">
                        {{ t('password') }}
                    </label>
                    <Link
                        v-if="canResetPassword"
                        :href="route('password.request')"
                        class="text-xs text-brand-orange-400 hover:text-brand-orange-300 transition-colors"
                    >
                        {{ t('forgot_password_link') }}
                    </Link>
                </div>
                <div class="relative">
                    <Lock class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                    <input
                        id="password"
                        :type="showPassword ? 'text' : 'password'"
                        v-model="form.password"
                        required
                        autocomplete="current-password"
                        placeholder="••••••••"
                        class="w-full pl-10 pr-10 py-3 rounded-xl bg-white/[0.04] border border-white/10 text-white placeholder-slate-400 text-sm focus:border-brand-orange-500 focus:ring-1 focus:ring-brand-orange-500"
                    />
                    <button
                        type="button"
                        @click="showPassword = !showPassword"
                        :aria-label="showPassword ? t('hide_password') : t('show_password')"
                        class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-white transition-colors"
                    >
                        <EyeOff v-if="showPassword" class="w-4 h-4" />
                        <Eye v-else class="w-4 h-4" />
                    </button>
                </div>
                <InputError class="mt-1.5 text-xs text-rose-400" :message="form.errors.password" />
            </div>

            <!-- Remember me -->
            <div class="flex items-center pt-1">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input
                        type="checkbox"
                        v-model="form.remember"
                        class="rounded border-white/20 bg-white/[0.05] text-brand-orange-500 focus:ring-brand-orange-500 focus:ring-offset-0"
                    />
                    <span class="text-xs text-slate-300">{{ t('remember_me') }}</span>
                </label>
            </div>

            <!-- Submit -->
            <button
                type="submit"
                :disabled="form.processing"
                class="w-full py-3.5 rounded-xl font-bold text-sm text-white bg-gradient-to-r from-brand-orange-500 via-orange-500 to-amber-500 hover:from-brand-orange-600 hover:to-orange-500 shadow-xl shadow-brand-orange-500/25 transition-all flex items-center justify-center gap-2 disabled:opacity-50 mt-2"
            >
                <span v-if="!form.processing">{{ t('sign_in') }}</span>
                <span v-else>{{ t('signing_in') }}</span>
                <ArrowRight class="w-4 h-4" />
            </button>

            <!-- Register link -->
            <div class="text-center pt-4 border-t border-white/[0.08] text-xs text-slate-400">
                {{ t('no_account_yet') }}
                <Link :href="route('register')" class="text-brand-orange-400 font-semibold hover:underline ml-1">
                    {{ t('sign_up_client_or_artisan') }}
                </Link>
            </div>
        </form>
    </GuestLayout>
</template>
