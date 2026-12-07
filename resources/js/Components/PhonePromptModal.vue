<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import InputError from '@/Components/InputError.vue';
import PhoneInput from '@/Components/PhoneInput.vue';
import { DEFAULT_COUNTRY_ISO_BY_LOCALE } from '@/data/phoneCountryCodes';
import { useLocale } from '@/composables/useLocale';
import { Phone, ShieldCheck, X } from 'lucide-vue-next';

const page = usePage();
const { currentLocale, localeMeta, t } = useLocale();

const user = computed(() => page.props.auth?.user || null);
const needsPhoneUpdate = computed(() => Boolean(page.props.auth?.needs_phone_update));

const dismissedForSession = ref(false);
const modalOpen = ref(false);

const dismissStorageKey = computed(() =>
    user.value ? `dp_phone_prompt_dismissed_${user.value.id}` : 'dp_phone_prompt_dismissed'
);

const shouldSuppressRoute = () => {
    try {
        return (
            route().current('admin.*') ||
            route().current('profile.edit') ||
            route().current('verification.notice')
        );
    } catch {
        return false;
    }
};

const syncPromptVisibility = () => {
    if (!user.value || !needsPhoneUpdate.value) {
        modalOpen.value = false;
        dismissedForSession.value = false;
        return;
    }

    if (shouldSuppressRoute()) {
        modalOpen.value = false;
        return;
    }

    if (typeof window !== 'undefined') {
        dismissedForSession.value = sessionStorage.getItem(dismissStorageKey.value) === '1';
    }

    modalOpen.value = !dismissedForSession.value;
};

onMounted(syncPromptVisibility);

watch(
    [user, needsPhoneUpdate, () => page.url],
    () => {
        syncPromptVisibility();
    }
);

const defaultCountryIso = computed(
    () => localeMeta.value?.countryCode || DEFAULT_COUNTRY_ISO_BY_LOCALE[currentLocale.value] || 'FR'
);

const form = useForm({
    phone: user.value?.phone || '',
});

const submitPhone = () => {
    form.patch(route('profile.phone.update'), {
        preserveScroll: true,
        onSuccess: () => {
            if (typeof window !== 'undefined') {
                sessionStorage.removeItem(dismissStorageKey.value);
            }
            dismissedForSession.value = false;
            modalOpen.value = false;
        },
    });
};

const dismissLater = () => {
    dismissedForSession.value = true;
    modalOpen.value = false;
    if (typeof window !== 'undefined') {
        sessionStorage.setItem(dismissStorageKey.value, '1');
    }
};

const openModalManually = () => {
    dismissedForSession.value = false;
    modalOpen.value = true;
};
</script>

<template>
    <div v-if="user && needsPhoneUpdate">
        <!-- Non-blocking slim reminder bar if user postponed the modal in this session -->
        <div
            v-if="dismissedForSession && !modalOpen && !shouldSuppressRoute()"
            class="bg-amber-500/15 border-b border-amber-500/30 text-amber-100 px-4 py-2.5"
        >
            <div class="max-w-7xl mx-auto flex flex-wrap items-center justify-between gap-2 text-xs">
                <div class="flex items-center gap-2 min-w-0">
                    <Phone class="w-4 h-4 text-amber-400 shrink-0" />
                    <span>{{ t('phone_prompt_banner_text') }}</span>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <button
                        type="button"
                        @click="openModalManually"
                        class="px-3 py-1 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold transition-colors"
                    >
                        {{ t('phone_prompt_update_now_btn') }}
                    </button>
                    <Link
                        :href="route('profile.edit')"
                        class="px-2.5 py-1 rounded-lg border border-amber-400/40 text-amber-200 hover:bg-amber-500/20 font-semibold transition-colors"
                    >
                        {{ t('profile_settings') }}
                    </Link>
                </div>
            </div>
        </div>

        <!-- Post-Login Phone Update Modal -->
        <div
            v-if="modalOpen"
            role="dialog"
            aria-modal="true"
            aria-labelledby="phone-prompt-title"
            class="fixed inset-0 z-[70] flex items-center justify-center p-4 sm:p-6 overflow-y-auto"
        >
            <div
                @click="dismissLater"
                class="fixed inset-0 bg-black/80 backdrop-blur-md transition-opacity"
            ></div>

            <div class="relative z-10 w-full max-w-md rounded-3xl bg-[#0B1219] border border-white/15 shadow-2xl p-6 sm:p-8 text-slate-100">
                <button
                    type="button"
                    @click="dismissLater"
                    aria-label="Close"
                    class="absolute top-4 right-4 p-2 rounded-xl text-slate-400 hover:text-white hover:bg-white/[0.06] transition-colors"
                >
                    <X class="w-4 h-4" />
                </button>

                <div class="w-12 h-12 rounded-2xl bg-brand-orange-500/15 border border-brand-orange-500/30 flex items-center justify-center mb-4">
                    <Phone class="w-6 h-6 text-brand-orange-400" />
                </div>

                <h3 id="phone-prompt-title" class="text-xl font-extrabold text-white font-display">
                    {{ t('phone_prompt_title') }}
                </h3>
                <p class="mt-2 text-xs sm:text-sm text-slate-300 leading-relaxed">
                    {{ t('phone_prompt_desc') }}
                </p>

                <form @submit.prevent="submitPhone" class="mt-5 space-y-4">
                    <div>
                        <label for="prompt_phone" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                            {{ t('phone_number_label') }}
                        </label>
                        <PhoneInput
                            id="prompt_phone"
                            v-model="form.phone"
                            :default-country-iso="defaultCountryIso"
                            accent="orange"
                            :placeholder="t('phone_number_placeholder')"
                        />
                        <p class="mt-1.5 text-[11px] text-slate-400">
                            {{ t('phone_country_code_hint') }}
                        </p>
                        <InputError class="mt-1.5 text-xs text-rose-400" :message="form.errors.phone" />
                    </div>

                    <div class="flex items-start gap-2 rounded-2xl bg-white/[0.03] border border-white/10 p-3 text-[11px] text-slate-300">
                        <ShieldCheck class="w-4 h-4 text-brand-teal-400 shrink-0 mt-0.5" />
                        <span>{{ t('phone_prompt_privacy_note') }}</span>
                    </div>

                    <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2.5 pt-2">
                        <button
                            type="button"
                            @click="dismissLater"
                            class="px-4 py-2.5 rounded-xl text-xs font-semibold text-slate-300 hover:text-white hover:bg-white/[0.06] border border-white/10 transition-colors"
                        >
                            {{ t('phone_prompt_later_btn') }}
                        </button>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="px-5 py-2.5 rounded-xl text-xs sm:text-sm font-bold text-white bg-gradient-to-r from-brand-orange-500 to-amber-500 hover:from-brand-orange-600 shadow-lg shadow-brand-orange-500/25 disabled:opacity-50 transition-all"
                        >
                            {{ form.processing ? t('phone_prompt_saving') : t('phone_prompt_save_btn') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>
