<script setup>
import { ref } from 'vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { 
    User, 
    Mail, 
    Lock, 
    Building2, 
    MapPin, 
    Sparkles, 
    ArrowRight,
    Users,
    Briefcase,
    ShieldCheck
} from 'lucide-vue-next';

const form = useForm({
    role: 'CLIENT', // 'CLIENT' or 'ARTISAN'
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    preferred_currency: 'EUR',
    business_name: '',
    city: 'Paris',
    terms: false,
});

const submit = () => {
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Create Your Account | DiasporaPlug EU" />

        <div class="mb-6">
            <h2 class="text-2xl font-extrabold text-white font-display">Join DiasporaPlug EU</h2>
            <p class="text-xs text-slate-300 mt-1">
                Connecting the African & Caribbean diaspora with vetted cultural specialists.
            </p>
        </div>

        <!-- Role Toggle Selector -->
        <div class="mb-6 p-1 rounded-2xl bg-white/[0.04] border border-white/10 grid grid-cols-2 gap-1.5">
            <button
                type="button"
                @click="form.role = 'CLIENT'"
                :class="[
                    'py-2.5 px-3 rounded-xl text-xs font-bold transition-all flex items-center justify-center gap-2',
                    form.role === 'CLIENT' 
                        ? 'bg-gradient-to-r from-brand-orange-500 to-amber-500 text-white shadow-md' 
                        : 'text-slate-400 hover:text-white'
                ]"
            >
                <Users class="w-4 h-4" />
                <span>Diaspora Client</span>
            </button>
            <button
                type="button"
                @click="form.role = 'ARTISAN'"
                :class="[
                    'py-2.5 px-3 rounded-xl text-xs font-bold transition-all flex items-center justify-center gap-2',
                    form.role === 'ARTISAN' 
                        ? 'bg-brand-teal-600 text-white shadow-md' 
                        : 'text-slate-400 hover:text-white'
                ]"
            >
                <Briefcase class="w-4 h-4" />
                <span>Service Artisan</span>
            </button>
        </div>

        <form @submit.prevent="submit" class="space-y-4">
            <!-- Full Name -->
            <div>
                <label for="name" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                    {{ form.role === 'ARTISAN' ? 'Primary Contact Name' : 'Full Name' }}
                </label>
                <div class="relative">
                    <User class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                    <input
                        id="name"
                        type="text"
                        v-model="form.name"
                        required
                        autofocus
                        autocomplete="name"
                        placeholder="e.g. Covenant Adebisi"
                        class="w-full pl-10 pr-4 py-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white placeholder-slate-400 text-sm focus:border-brand-orange-500 focus:ring-1 focus:ring-brand-orange-500"
                    />
                </div>
                <InputError class="mt-1 text-xs text-rose-400" :message="form.errors.name" />
            </div>

            <!-- Artisan Specific Fields: Business Name & City -->
            <template v-if="form.role === 'ARTISAN'">
                <div>
                    <label for="business_name" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                        Business / Brand Name
                    </label>
                    <div class="relative">
                        <Building2 class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                        <input
                            id="business_name"
                            type="text"
                            v-model="form.business_name"
                            required
                            placeholder="e.g. Crown & Blade Barbershop"
                            class="w-full pl-10 pr-4 py-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white placeholder-slate-400 text-sm focus:border-brand-teal-500 focus:ring-1 focus:ring-brand-teal-500"
                        />
                    </div>
                    <InputError class="mt-1 text-xs text-rose-400" :message="form.errors.business_name" />
                </div>

                <div>
                    <label for="city" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                        Operating European City
                    </label>
                    <div class="relative">
                        <MapPin class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                        <select
                            id="city"
                            v-model="form.city"
                            class="w-full pl-10 pr-4 py-2.5 rounded-xl bg-[#111A22] border border-white/10 text-white text-sm focus:border-brand-teal-500 focus:ring-1 focus:ring-brand-teal-500"
                        >
                            <option value="Paris">Paris, France</option>
                            <option value="London">London, United Kingdom</option>
                            <option value="Berlin">Berlin, Germany</option>
                            <option value="Amsterdam">Amsterdam, Netherlands</option>
                            <option value="Brussels">Brussels, Belgium</option>
                            <option value="Frankfurt">Frankfurt, Germany</option>
                            <option value="Dublin">Dublin, Ireland</option>
                            <option value="Other">Other Global City</option>
                        </select>
                    </div>
                </div>
            </template>

            <!-- Preferred Currency (for Clients) -->
            <div v-if="form.role === 'CLIENT'">
                <label for="currency" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                    Preferred Currency
                </label>
                <select
                    id="currency"
                    v-model="form.preferred_currency"
                    class="w-full py-2.5 px-4 rounded-xl bg-[#111A22] border border-white/10 text-white text-sm focus:border-brand-orange-500 focus:ring-1 focus:ring-brand-orange-500"
                >
                    <option value="EUR">EUR (€) - Euro (France, Germany, Netherlands, etc.)</option>
                    <option value="GBP">GBP (£) - British Pound (UK)</option>
                    <option value="USD">USD ($) - US Dollar (Worldwide)</option>
                </select>
            </div>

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
                        autocomplete="username"
                        placeholder="you@example.com"
                        class="w-full pl-10 pr-4 py-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white placeholder-slate-400 text-sm focus:border-brand-orange-500 focus:ring-1 focus:ring-brand-orange-500"
                    />
                </div>
                <InputError class="mt-1 text-xs text-rose-400" :message="form.errors.email" />
            </div>

            <!-- Password -->
            <div>
                <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                    Password
                </label>
                <div class="relative">
                    <Lock class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                    <input
                        id="password"
                        type="password"
                        v-model="form.password"
                        required
                        autocomplete="new-password"
                        placeholder="••••••••"
                        class="w-full pl-10 pr-4 py-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white placeholder-slate-400 text-sm focus:border-brand-orange-500 focus:ring-1 focus:ring-brand-orange-500"
                    />
                </div>
                <InputError class="mt-1 text-xs text-rose-400" :message="form.errors.password" />
            </div>

            <!-- Password Confirmation -->
            <div>
                <label for="password_confirmation" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                    Confirm Password
                </label>
                <div class="relative">
                    <Lock class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                    <input
                        id="password_confirmation"
                        type="password"
                        v-model="form.password_confirmation"
                        required
                        autocomplete="new-password"
                        placeholder="••••••••"
                        class="w-full pl-10 pr-4 py-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white placeholder-slate-400 text-sm focus:border-brand-orange-500 focus:ring-1 focus:ring-brand-orange-500"
                    />
                </div>
                <InputError class="mt-1 text-xs text-rose-400" :message="form.errors.password_confirmation" />
            </div>

            <!-- Submit -->
            <button
                type="submit"
                :disabled="form.processing"
                :class="[
                    'w-full py-3.5 rounded-xl font-bold text-sm text-white shadow-xl transition-all flex items-center justify-center gap-2 disabled:opacity-50 mt-4',
                    form.role === 'ARTISAN' 
                        ? 'bg-gradient-to-r from-brand-teal-600 to-cyan-600 hover:from-brand-teal-700 shadow-brand-teal-600/30' 
                        : 'bg-gradient-to-r from-brand-orange-500 via-orange-500 to-amber-500 hover:from-brand-orange-600 shadow-brand-orange-500/30'
                ]"
            >
                <span v-if="!form.processing">
                    {{ form.role === 'ARTISAN' ? 'Register As Artisan & Start KYC' : 'Create Client Account' }}
                </span>
                <span v-else>Creating account...</span>
                <ArrowRight class="w-4 h-4" />
            </button>

            <!-- Login redirect -->
            <div class="text-center pt-4 border-t border-white/[0.08] text-xs text-slate-400">
                Already have an account?
                <Link :href="route('login')" class="text-brand-orange-400 font-semibold hover:underline ml-1">
                    Sign in
                </Link>
            </div>
        </form>
    </GuestLayout>
</template>
