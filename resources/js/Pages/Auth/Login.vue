<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Mail, Lock, ArrowRight, Sparkles } from 'lucide-vue-next';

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

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Sign In | DiasporaPlug EU" />

        <div class="mb-6">
            <h2 class="text-2xl font-extrabold text-white font-display">Welcome Back</h2>
            <p class="text-xs text-slate-300 mt-1">
                Sign in to manage your bookings, membership, or artisan storefront.
            </p>
        </div>

        <div v-if="status" class="mb-4 p-3 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-xs font-semibold text-emerald-400">
            {{ status }}
        </div>

        <form @submit.prevent="submit" class="space-y-4">
            <!-- Email -->
            <div>
                <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                    Email Address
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
                        placeholder="you@example.com"
                        class="w-full pl-10 pr-4 py-3 rounded-xl bg-white/[0.04] border border-white/10 text-white placeholder-slate-400 text-sm focus:border-brand-orange-500 focus:ring-1 focus:ring-brand-orange-500"
                    />
                </div>
                <InputError class="mt-1.5 text-xs text-rose-400" :message="form.errors.email" />
            </div>

            <!-- Password -->
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-slate-300">
                        Password
                    </label>
                    <Link
                        v-if="canResetPassword"
                        :href="route('password.request')"
                        class="text-xs text-brand-orange-400 hover:text-brand-orange-300 transition-colors"
                    >
                        Forgot password?
                    </Link>
                </div>
                <div class="relative">
                    <Lock class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                    <input
                        id="password"
                        type="password"
                        v-model="form.password"
                        required
                        autocomplete="current-password"
                        placeholder="••••••••"
                        class="w-full pl-10 pr-4 py-3 rounded-xl bg-white/[0.04] border border-white/10 text-white placeholder-slate-400 text-sm focus:border-brand-orange-500 focus:ring-1 focus:ring-brand-orange-500"
                    />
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
                    <span class="text-xs text-slate-300">Remember me on this device</span>
                </label>
            </div>

            <!-- Submit -->
            <button
                type="submit"
                :disabled="form.processing"
                class="w-full py-3.5 rounded-xl font-bold text-sm text-white bg-gradient-to-r from-brand-orange-500 via-orange-500 to-amber-500 hover:from-brand-orange-600 hover:to-orange-500 shadow-xl shadow-brand-orange-500/25 transition-all flex items-center justify-center gap-2 disabled:opacity-50 mt-2"
            >
                <span v-if="!form.processing">Sign In</span>
                <span v-else>Signing in...</span>
                <ArrowRight class="w-4 h-4" />
            </button>

            <!-- Register link -->
            <div class="text-center pt-4 border-t border-white/[0.08] text-xs text-slate-400">
                Don't have an account yet?
                <Link :href="route('register')" class="text-brand-orange-400 font-semibold hover:underline ml-1">
                    Sign up as Client or Artisan
                </Link>
            </div>
        </form>
    </GuestLayout>
</template>
