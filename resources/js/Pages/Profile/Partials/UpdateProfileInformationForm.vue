<script setup>
import { computed, ref } from 'vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PhoneInput from '@/Components/PhoneInput.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { DEFAULT_COUNTRY_ISO_BY_LOCALE } from '@/data/phoneCountryCodes';
import { useLocale } from '@/composables/useLocale';
import { Link, useForm, usePage } from '@inertiajs/vue3';

defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const page = usePage();
const user = computed(() => page.props.auth.user);
const needsPhoneUpdate = computed(() => Boolean(page.props.auth?.needs_phone_update));
const { currentLocale, localeMeta, t } = useLocale();

const defaultPhoneCountryIso = computed(
    () => localeMeta.value?.countryCode || DEFAULT_COUNTRY_ISO_BY_LOCALE[currentLocale.value] || 'FR'
);

const avatarPreview = ref(null);
const avatarInput = ref(null);

const form = useForm({
    _method: 'patch',
    name: user.value.name,
    email: user.value.email,
    phone: user.value.phone ?? '',
    preferred_locale: user.value.preferred_locale ?? '',
    avatar: null,
    remove_avatar: false,
});

const displayAvatarSrc = computed(() => {
    if (form.remove_avatar) return null;
    return avatarPreview.value || user.value.avatar_url || null;
});

const handleAvatarChange = (e) => {
    const file = e.target.files?.[0];
    if (!file) return;
    form.avatar = file;
    form.remove_avatar = false;
    form.clearErrors('avatar');
    avatarPreview.value = URL.createObjectURL(file);
};

const clearAvatar = () => {
    form.avatar = null;
    form.remove_avatar = true;
    avatarPreview.value = null;
    if (avatarInput.value) {
        avatarInput.value.value = '';
    }
};

const submitProfile = () => {
    form.post(route('profile.update'), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            form.avatar = null;
            form.remove_avatar = false;
            avatarPreview.value = null;
            if (avatarInput.value) {
                avatarInput.value.value = '';
            }
        },
    });
};
</script>

<template>
    <section>
        <header>
            <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                {{ t('profile_info') }}
            </h2>

            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                {{ t('profile_info_desc') }}
            </p>
        </header>

        <form
            @submit.prevent="submitProfile"
            class="mt-6 space-y-6"
        >
            <!-- Profile Avatar Upload -->
            <div>
                <InputLabel :value="t('profile_avatar_label')" />
                <div class="mt-2 flex flex-wrap items-center gap-4">
                    <div class="w-16 h-16 rounded-2xl overflow-hidden ring-2 ring-white/15 shrink-0">
                        <UserAvatar :src="displayAvatarSrc" :name="form.name || user.name" text-class="text-lg" />
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <input
                            ref="avatarInput"
                            type="file"
                            accept="image/jpeg,image/png,image/webp,image/jpg"
                            class="hidden"
                            @change="handleAvatarChange"
                        />
                        <button
                            type="button"
                            @click="avatarInput?.click()"
                            class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-white/[0.06] hover:bg-white/[0.12] border border-white/15 text-gray-200 transition-colors whitespace-nowrap"
                        >
                            {{ t('profile_avatar_upload_btn') }}
                        </button>
                        <button
                            v-if="displayAvatarSrc"
                            type="button"
                            @click="clearAvatar"
                            class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-rose-500/10 hover:bg-rose-500/20 border border-rose-500/30 text-rose-300 transition-colors whitespace-nowrap"
                        >
                            {{ t('profile_avatar_remove_btn') }}
                        </button>
                    </div>
                </div>
                <p class="mt-1.5 text-xs text-gray-500 dark:text-gray-400">
                    {{ t('profile_avatar_hint') }}
                </p>
                <InputError class="mt-2" :message="form.errors.avatar" />
            </div>
            <div>
                <InputLabel for="name" :value="t('name')" />

                <TextInput
                    id="name"
                    type="text"
                    class="mt-1 block w-full"
                    v-model="form.name"
                    required
                    autofocus
                    autocomplete="name"
                />

                <InputError class="mt-2" :message="form.errors.name" />
            </div>

            <div>
                <InputLabel for="email" :value="t('email')" />

                <TextInput
                    id="email"
                    type="email"
                    class="mt-1 block w-full"
                    v-model="form.email"
                    required
                    autocomplete="username"
                />

                <InputError class="mt-2" :message="form.errors.email" />
            </div>

            <div>
                <InputLabel for="phone" :value="t('phone_number_label')" />

                <div
                    v-if="needsPhoneUpdate"
                    class="mt-1.5 mb-2 rounded-lg border border-amber-500/40 bg-amber-500/10 px-3 py-2 text-xs text-amber-800 dark:text-amber-200"
                >
                    {{ t('phone_prompt_desc') }}
                </div>

                <div class="mt-1">
                    <PhoneInput
                        id="phone"
                        v-model="form.phone"
                        :default-country-iso="defaultPhoneCountryIso"
                        :required="false"
                        variant="profile"
                        :placeholder="t('phone_number_placeholder')"
                    />
                </div>
                <p class="mt-1.5 text-xs text-gray-500 dark:text-gray-400">
                    {{ t('phone_country_code_hint') }}
                </p>
                <InputError class="mt-2" :message="form.errors.phone" />
            </div>

            <div>
                <InputLabel for="preferred_locale" :value="t('preferred_language')" />

                <select
                    id="preferred_locale"
                    v-model="form.preferred_locale"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:focus:border-indigo-600 dark:focus:ring-indigo-600"
                >
                    <option value="">{{ t('reset_to_location') }}</option>
                    <option
                        v-for="lang in localeMeta.supported"
                        :key="lang.code"
                        :value="lang.code"
                    >
                        {{ lang.native }} ({{ lang.name }})
                    </option>
                </select>

                <InputError class="mt-2" :message="form.errors.preferred_locale" />
            </div>

            <div v-if="mustVerifyEmail && user.email_verified_at === null">
                <p class="mt-2 text-sm text-gray-800 dark:text-gray-200">
                    {{ t('email_unverified') }}
                    <Link
                        :href="route('verification.send')"
                        method="post"
                        as="button"
                        class="rounded-md text-sm text-gray-600 underline hover:text-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:text-gray-400 dark:hover:text-gray-100 dark:focus:ring-offset-gray-800"
                    >
                        {{ t('click_resend_verification') }}
                    </Link>
                </p>

                <div
                    v-show="status === 'verification-link-sent'"
                    class="mt-2 text-sm font-medium text-green-600 dark:text-green-400"
                >
                    {{ t('verification_link_sent_notice') }}
                </div>
            </div>

            <div class="flex items-center gap-4">
                <PrimaryButton :disabled="form.processing">{{ t('save') }}</PrimaryButton>

                <Transition
                    enter-active-class="transition ease-in-out"
                    enter-from-class="opacity-0"
                    leave-active-class="transition ease-in-out"
                    leave-to-class="opacity-0"
                >
                    <p
                        v-if="form.recentlySuccessful"
                        class="text-sm text-gray-600 dark:text-gray-400"
                    >
                        {{ t('saved_dot') }}
                    </p>
                </Transition>
            </div>
        </form>
    </section>
</template>
