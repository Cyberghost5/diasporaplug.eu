<script setup>
import { computed, ref, watch } from 'vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import PhoneInput from '@/Components/PhoneInput.vue';
import {
    DEFAULT_COUNTRY_ISO_BY_LOCALE,
    findPhoneCountryByName,
} from '@/data/phoneCountryCodes';
import { useLocale } from '@/composables/useLocale';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { 
    User, 
    Mail, 
    Lock, 
    Building2, 
    MapPin, 
    Globe,
    Sparkles, 
    ArrowRight,
    Users,
    Briefcase,
    ShieldCheck,
    Eye,
    EyeOff
} from 'lucide-vue-next';

const urlParams = typeof window !== 'undefined' ? new URLSearchParams(window.location.search) : null;
const { currentLocale, localeMeta, t } = useLocale();
const showPassword = ref(false);
const showConfirmPassword = ref(false);

const COUNTRY_TO_LOCALE = {
    france: 'fr',
    frankreich: 'fr',
    frankrijk: 'fr',
    francia: 'fr',
    frança: 'fr',
    belgium: 'fr',
    belgique: 'fr',
    luxembourg: 'fr',
    germany: 'de',
    deutschland: 'de',
    allemagne: 'de',
    austria: 'de',
    switzerland: 'de',
    netherlands: 'nl',
    nederland: 'nl',
    holland: 'nl',
    spain: 'es',
    españa: 'es',
    espana: 'es',
    portugal: 'pt',
    italy: 'it',
    italia: 'it',
    'united kingdom': 'en',
    uk: 'en',
    ireland: 'en',
};

const form = useForm({
    role: (urlParams?.get('role') === 'ARTISAN' ? 'ARTISAN' : 'CLIENT'),
    name: '',
    email: urlParams?.get('email') || '',
    phone: '',
    password: '',
    password_confirmation: '',
    preferred_currency: 'EUR',
    preferred_locale: currentLocale.value || 'en',
    business_name: '',
    country: '',
    terms: false,
});

const defaultPhoneCountryIso = computed(() => {
    if (form.role === 'ARTISAN' && form.country) {
        const matched = findPhoneCountryByName(form.country);
        if (matched) return matched.iso;
    }
    return localeMeta.value?.countryCode || DEFAULT_COUNTRY_ISO_BY_LOCALE[currentLocale.value] || 'FR';
});

watch(
    () => form.country,
    (newCountry) => {
        const matched = COUNTRY_TO_LOCALE[String(newCountry || '').trim().toLowerCase()];
        if (form.role === 'ARTISAN' && matched) {
            form.preferred_locale = matched;
        }
    }
);

const submit = () => {
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};

const googleSignupUrl = () => {
    const params = new URLSearchParams({
        role: form.role,
    });
    if (form.preferred_locale) {
        params.set('preferred_locale', form.preferred_locale);
    }
    if (form.role === 'ARTISAN') {
        if (form.business_name) params.set('business_name', form.business_name);
        if (form.country) params.set('country', form.country);
    }
    return `${route('auth.google.redirect')}?${params.toString()}`;
};
</script>

<template>
    <GuestLayout>
        <Head :title="`${t('register_head_title')} | DiasporaPlug EU`" />

        <div class="mb-6">
            <h2 class="text-2xl font-extrabold text-white font-display">{{ t('join_title') }}</h2>
            <p class="text-xs text-slate-300 mt-1">
                {{ t('register_subtitle') }}
            </p>
        </div>

        <!-- Role Toggle Selector -->
        <div class="mb-5 p-1.5 rounded-2xl bg-white/[0.04] border border-white/10 grid grid-cols-2 gap-1.5">
            <button
                type="button"
                @click="form.role = 'CLIENT'"
                :class="[
                    'py-2.5 px-3 rounded-xl text-left transition-all flex items-center gap-2.5',
                    form.role === 'CLIENT' 
                        ? 'bg-gradient-to-r from-brand-orange-500 to-amber-500 text-white shadow-md' 
                        : 'text-slate-400 hover:text-white'
                ]"
            >
                <Users class="w-4 h-4 shrink-0" />
                <div class="min-w-0">
                    <span class="block text-xs font-bold leading-tight truncate">{{ t('role_client') }}</span>
                    <span :class="['block text-[10px] leading-tight truncate mt-0.5', form.role === 'CLIENT' ? 'text-white/85' : 'text-slate-500']">{{ t('role_client_hint') }}</span>
                </div>
            </button>
            <button
                type="button"
                @click="form.role = 'ARTISAN'"
                :class="[
                    'py-2.5 px-3 rounded-xl text-left transition-all flex items-center gap-2.5',
                    form.role === 'ARTISAN' 
                        ? 'bg-brand-teal-600 text-white shadow-md' 
                        : 'text-slate-400 hover:text-white'
                ]"
            >
                <Briefcase class="w-4 h-4 shrink-0" />
                <div class="min-w-0">
                    <span class="block text-xs font-bold leading-tight truncate">{{ t('role_service_artisan') }}</span>
                    <span :class="['block text-[10px] leading-tight truncate mt-0.5', form.role === 'ARTISAN' ? 'text-white/85' : 'text-slate-500']">{{ t('role_artisan_hint') }}</span>
                </div>
            </button>
        </div>

        <p
            v-if="form.role === 'ARTISAN'"
            class="mb-4 px-3.5 py-2.5 rounded-xl bg-brand-teal-900/20 border border-brand-teal-500/25 flex items-center gap-2 text-[11px] text-slate-300"
        >
            <ShieldCheck class="w-4 h-4 text-brand-teal-300 flex-shrink-0" />
            <span>
                {{ t('register_kyc_desc') }}
                <Link :href="route('artisan.apply')" class="text-brand-teal-300 hover:text-white underline font-semibold ml-1">{{ t('view_full_guide') }}</Link>
            </span>
        </p>

        <!-- Google Sign Up -->
        <a
            :href="googleSignupUrl()"
            class="w-full py-3 px-4 rounded-xl font-bold text-xs sm:text-sm text-slate-900 bg-white hover:bg-slate-100 shadow-lg transition-all flex items-center justify-center gap-2.5 mb-5"
        >
            <svg class="w-4 h-4" viewBox="0 0 24 24" aria-hidden="true">
                <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17Z"/>
                <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.14C3.26 21.3 7.37 24 12 24Z"/>
                <path fill="#FBBC05" d="M5.28 14.24c-.24-.72-.38-1.49-.38-2.24s.14-1.52.38-2.24V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.99-3.14Z"/>
                <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.37 0 3.26 2.7 1.29 6.62l3.99 3.14c.95-2.85 3.6-4.96 6.72-4.96Z"/>
            </svg>
            <span>{{ form.role === 'ARTISAN' ? t('signup_google_vendor') : t('signup_google_client') }}</span>
        </a>

        <div class="relative flex items-center justify-center mb-5">
            <div class="border-t border-white/10 w-full"></div>
            <span class="px-3 text-[11px] uppercase tracking-wider text-slate-400 bg-[#0B1117] whitespace-nowrap">{{ t('or_register_email') }}</span>
            <div class="border-t border-white/10 w-full"></div>
        </div>

        <form @submit.prevent="submit" class="space-y-4">
            <!-- Full Name -->
            <div>
                <label for="name" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                    {{ form.role === 'ARTISAN' ? t('primary_contact_name') : t('full_name') }}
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
                        :placeholder="t('name_placeholder_example')"
                        class="w-full pl-10 pr-4 py-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white placeholder-slate-400 text-sm focus:border-brand-orange-500 focus:ring-1 focus:ring-brand-orange-500"
                    />
                </div>
                <InputError class="mt-1 text-xs text-rose-400" :message="form.errors.name" />
            </div>

            <!-- Artisan Specific Fields: Business Name & Country -->
            <template v-if="form.role === 'ARTISAN'">
                <div>
                    <label for="business_name" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                        {{ t('business_brand_name') }}
                    </label>
                    <div class="relative">
                        <Building2 class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                        <input
                            id="business_name"
                            type="text"
                            v-model="form.business_name"
                            required
                            :placeholder="t('business_placeholder_example')"
                            class="w-full pl-10 pr-4 py-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white placeholder-slate-400 text-sm focus:border-brand-teal-500 focus:ring-1 focus:ring-brand-teal-500"
                        />
                    </div>
                    <InputError class="mt-1 text-xs text-rose-400" :message="form.errors.business_name" />
                </div>

                <div>
                    <label for="country" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                        {{ t('register_country_label') }}
                    </label>
                    <div class="relative">
                        <MapPin class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                        <input
                            id="country"
                            type="text"
                            v-model="form.country"
                            required
                            autocomplete="country-name"
                            :placeholder="t('register_country_placeholder')"
                            class="w-full pl-10 pr-4 py-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white placeholder-slate-400 text-sm focus:border-brand-teal-500 focus:ring-1 focus:ring-brand-teal-500"
                        />
                    </div>
                    <InputError class="mt-1 text-xs text-rose-400" :message="form.errors.country" />
                </div>
            </template>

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
                        autocomplete="username"
                        :placeholder="t('email_placeholder_you')"
                        class="w-full pl-10 pr-4 py-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white placeholder-slate-400 text-sm focus:border-brand-orange-500 focus:ring-1 focus:ring-brand-orange-500"
                    />
                </div>
                <InputError class="mt-1 text-xs text-rose-400" :message="form.errors.email" />
            </div>

            <!-- Phone Number (with Country Code) -->
            <div>
                <label for="phone" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                    {{ t('phone_number_label') }}
                </label>
                <PhoneInput
                    id="phone"
                    v-model="form.phone"
                    :default-country-iso="defaultPhoneCountryIso"
                    :accent="form.role === 'ARTISAN' ? 'teal' : 'orange'"
                    :placeholder="t('phone_number_placeholder')"
                />
                <p class="mt-1 text-[11px] text-slate-400">
                    {{ t('phone_country_code_hint') }}
                </p>
                <InputError class="mt-1 text-xs text-rose-400" :message="form.errors.phone" />
            </div>

            <!-- Password -->
            <div>
                <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                    {{ t('password') }}
                </label>
                <div class="relative">
                    <Lock class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                    <input
                        id="password"
                        :type="showPassword ? 'text' : 'password'"
                        v-model="form.password"
                        required
                        autocomplete="new-password"
                        placeholder="••••••••"
                        class="w-full pl-10 pr-10 py-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white placeholder-slate-400 text-sm focus:border-brand-orange-500 focus:ring-1 focus:ring-brand-orange-500"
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
                <InputError class="mt-1 text-xs text-rose-400" :message="form.errors.password" />
            </div>

            <!-- Password Confirmation -->
            <div>
                <label for="password_confirmation" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                    {{ t('confirm_password') }}
                </label>
                <div class="relative">
                    <Lock class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                    <input
                        id="password_confirmation"
                        :type="showConfirmPassword ? 'text' : 'password'"
                        v-model="form.password_confirmation"
                        required
                        autocomplete="new-password"
                        placeholder="••••••••"
                        class="w-full pl-10 pr-10 py-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white placeholder-slate-400 text-sm focus:border-brand-orange-500 focus:ring-1 focus:ring-brand-orange-500"
                    />
                    <button
                        type="button"
                        @click="showConfirmPassword = !showConfirmPassword"
                        :aria-label="showConfirmPassword ? t('hide_password') : t('show_password')"
                        class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-white transition-colors"
                    >
                        <EyeOff v-if="showConfirmPassword" class="w-4 h-4" />
                        <Eye v-else class="w-4 h-4" />
                    </button>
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
                    {{ form.role === 'ARTISAN' ? t('register_submit_artisan') : t('register_submit_client') }}
                </span>
                <span v-else>{{ t('creating_account') }}</span>
                <ArrowRight class="w-4 h-4" />
            </button>

            <!-- Login redirect -->
            <div class="text-center pt-4 border-t border-white/[0.08] text-xs text-slate-400">
                {{ t('already_have_account') }}
                <Link :href="route('login')" class="text-brand-orange-400 font-semibold hover:underline ml-1">
                    {{ t('sign_in') }}
                </Link>
            </div>
        </form>
    </GuestLayout>
</template>
