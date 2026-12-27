<script setup>
import { computed, ref, watch } from 'vue';
import { Phone } from 'lucide-vue-next';
import {
    PHONE_COUNTRIES,
    findPhoneCountryByIso,
    splitInternationalPhone,
} from '@/data/phoneCountryCodes';

const props = defineProps({
    modelValue: {
        type: String,
        default: '',
    },
    defaultCountryIso: {
        type: String,
        default: 'FR',
    },
    id: {
        type: String,
        default: 'phone',
    },
    required: {
        type: Boolean,
        default: true,
    },
    placeholder: {
        type: String,
        default: '6 12 34 56 78',
    },
    variant: {
        type: String,
        default: 'auth', // 'auth' | 'profile'
    },
    accent: {
        type: String,
        default: 'orange', // 'orange' | 'teal'
    },
});

const emit = defineEmits(['update:modelValue']);

const manuallySelectedIso = ref(false);
const initialParsed = splitInternationalPhone(props.modelValue, props.defaultCountryIso);
const selectedIso = ref(initialParsed.country.iso);
const localNumber = ref(initialParsed.localNumber);

const selectedCountry = computed(
    () => findPhoneCountryByIso(selectedIso.value) || PHONE_COUNTRIES[0]
);

const emitCombined = () => {
    const digits = String(localNumber.value || '').replace(/\D/g, '');
    if (!digits) {
        emit('update:modelValue', '');
        return;
    }
    emit('update:modelValue', `${selectedCountry.value.dialCode}${digits}`);
};

watch(
    () => props.defaultCountryIso,
    (newIso) => {
        if (manuallySelectedIso.value || localNumber.value) {
            return;
        }
        const found = findPhoneCountryByIso(newIso);
        if (found) {
            selectedIso.value = found.iso;
        }
    }
);

watch(
    () => props.modelValue,
    (newVal) => {
        const currentCombined = localNumber.value
            ? `${selectedCountry.value.dialCode}${String(localNumber.value).replace(/\D/g, '')}`
            : '';

        if (String(newVal || '') === currentCombined) {
            return;
        }

        const parsed = splitInternationalPhone(newVal, selectedIso.value || props.defaultCountryIso);
        if (String(newVal || '').startsWith('+')) {
            if (selectedCountry.value.dialCode !== parsed.country.dialCode) {
                selectedIso.value = parsed.country.iso;
            }
        }
        localNumber.value = parsed.localNumber;
    }
);

const onCountryChange = () => {
    manuallySelectedIso.value = true;
    emitCombined();
};

const onLocalInput = (event) => {
    const raw = String(event.target.value || '');
    const trimmed = raw.trim();

    if (trimmed.startsWith('+')) {
        const parsed = splitInternationalPhone(trimmed, selectedIso.value);
        selectedIso.value = parsed.country.iso;
        manuallySelectedIso.value = true;
        localNumber.value = parsed.localNumber;
        emitCombined();
        return;
    }

    localNumber.value = raw.replace(/[^\d\s-]/g, '');
    emitCombined();
};

const selectClasses = computed(() => {
    if (props.variant === 'profile') {
        return 'w-40 sm:w-48 shrink-0 rounded-md border-gray-300 shadow-sm text-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:focus:border-indigo-600 dark:focus:ring-indigo-600';
    }
    const focusRing =
        props.accent === 'teal'
            ? 'focus:border-brand-teal-500 focus:ring-1 focus:ring-brand-teal-500'
            : 'focus:border-brand-orange-500 focus:ring-1 focus:ring-brand-orange-500';
    return `w-40 sm:w-48 shrink-0 pl-2.5 pr-7 py-2.5 rounded-xl bg-[#111A22] border border-white/10 text-white text-sm ${focusRing}`;
});

const inputClasses = computed(() => {
    if (props.variant === 'profile') {
        return 'block w-full pl-9 rounded-md border-gray-300 shadow-sm text-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:focus:border-indigo-600 dark:focus:ring-indigo-600';
    }
    const focusRing =
        props.accent === 'teal'
            ? 'focus:border-brand-teal-500 focus:ring-1 focus:ring-brand-teal-500'
            : 'focus:border-brand-orange-500 focus:ring-1 focus:ring-brand-orange-500';
    return `w-full pl-9 pr-4 py-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white placeholder-slate-400 text-sm ${focusRing}`;
});
</script>

<template>
    <div class="flex items-stretch gap-2">
        <select
            :id="`${id}_country_code`"
            v-model="selectedIso"
            @change="onCountryChange"
            aria-label="Country code"
            :class="selectClasses"
        >
            <option
                v-for="country in PHONE_COUNTRIES"
                :key="country.iso"
                :value="country.iso"
            >
                {{ country.flag }} {{ country.name }} ({{ country.dialCode }})
            </option>
        </select>

        <div class="relative flex-1 min-w-0">
            <Phone class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
            <input
                :id="id"
                type="tel"
                inputmode="tel"
                autocomplete="tel"
                :value="localNumber"
                @input="onLocalInput"
                :required="required"
                :placeholder="placeholder"
                :class="inputClasses"
            />
        </div>
    </div>
</template>
