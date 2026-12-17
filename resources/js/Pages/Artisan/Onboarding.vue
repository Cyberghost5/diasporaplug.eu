<script setup>
import { ref, computed } from 'vue';
import { Head, useForm, usePage, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { useLocale } from '@/composables/useLocale';
import {
    ShieldCheck,
    Upload,
    CheckCircle2,
    AlertCircle,
    Clock,
    ArrowRight,
    ArrowLeft,
    Sparkles,
    Lock,
    Store,
    Truck,
    Camera,
    Plus
} from 'lucide-vue-next';

const { t, tStatus, tCategory } = useLocale();

const kycStatusLabel = (status) => {
    const map = {
        PENDING: t('art_kyc_status_pending'),
        PENDING_REVIEW: t('art_kyc_status_pending_review'),
        APPROVED: t('art_kyc_status_approved'),
        REJECTED: t('art_kyc_status_rejected'),
        NOT_SUBMITTED: t('art_kyc_status_not_submitted'),
    };
    return tStatus(status, map[status] || String(status).replace(/_/g, ' '));
};

const props = defineProps({
    profile: {
        type: Object,
        required: true,
    },
    categories: {
        type: Array,
        default: () => [],
    },
    initialCategoryId: {
        type: [Number, String, null],
        default: null,
    },
    initialVerifyStep: {
        type: Boolean,
        default: false,
    },
});

const hasSubmittedKyc = ['PENDING', 'PENDING_REVIEW', 'APPROVED', 'REJECTED'].includes(props.profile?.kyc_status);
const initialStep = hasSubmittedKyc ? 4 : (props.initialVerifyStep ? 3 : 1);
const currentStep = ref(initialStep); // 1: Choose Mode, 2: Quick Essentials, 3: Verify Now or Skip, 4: Review Status

const page = usePage();
const authUser = computed(() => page.props.auth?.user);
const avatarPreview = ref(null);
const avatarInput = ref(null);
const showFirstItemForm = ref(false);

const form = useForm({
    business_name: props.profile.business_name || '',
    business_type: props.profile.business_type || 'MOBILE_ARTISAN',
    category_id: props.initialCategoryId || props.categories[0]?.id || 1,
    city: props.profile.city || 'Paris',
    address_line: props.profile.address_line || '',
    offers_pickup: props.profile.offers_pickup ?? true,
    offers_delivery: props.profile.offers_delivery ?? true,
    prep_time_minutes: Number(props.profile.prep_time_minutes ?? 30),
    bio: props.profile.bio || '',
    hourly_rate: Number(props.profile.hourly_rate || 35),
    first_item_title: '',
    first_item_price: '',
    avatar: null,
    remove_avatar: false,
    id_doc: null,
    selfie_doc: null,
});

const isPhysicalStoreMode = computed(() => ['PHYSICAL_STORE', 'HYBRID'].includes(form.business_type));
const isHybridMode = computed({
    get: () => form.business_type === 'HYBRID',
    set: (checked) => {
        if (checked) {
            form.business_type = 'HYBRID';
        } else {
            form.business_type = 'PHYSICAL_STORE';
        }
    },
});

const selectPrimaryPath = (path) => {
    if (path === 'STORE') {
        if (form.business_type === 'MOBILE_ARTISAN') {
            form.business_type = 'PHYSICAL_STORE';
        }
    } else {
        form.business_type = 'MOBILE_ARTISAN';
    }
};

const displayBusinessAvatar = computed(() => {
    if (form.remove_avatar) return null;
    return avatarPreview.value || authUser.value?.avatar_url || null;
});

const handleBusinessAvatar = (e) => {
    const file = e.target.files?.[0];
    if (!file) return;
    form.avatar = file;
    form.remove_avatar = false;
    form.clearErrors('avatar');
    avatarPreview.value = URL.createObjectURL(file);
};

const clearBusinessAvatar = () => {
    form.avatar = null;
    form.remove_avatar = true;
    avatarPreview.value = null;
    if (avatarInput.value) {
        avatarInput.value.value = '';
    }
};

const hasValidationErrors = computed(() => Object.keys(form.errors).length > 0);
const hasIdDocument = computed(() => Boolean(form.id_doc || props.profile?.kyc_id_doc_path));
const hasSelfieDocument = computed(() => Boolean(form.selfie_doc || props.profile?.kyc_address_doc_path));
const canSubmitKyc = computed(() => hasIdDocument.value && hasSelfieDocument.value);

const idFileName = ref('');
const selfieFileName = ref('');
const selfiePreviewUrl = ref(null);
const stepError = ref('');

const goToVerifyStep = () => {
    stepError.value = '';
    if (!form.business_name?.trim() || !form.city?.trim()) {
        stepError.value = t('onb_fast_err_basics');
        return;
    }
    if (isPhysicalStoreMode.value && !form.address_line?.trim()) {
        stepError.value = t('onb_err_store_address_required');
        return;
    }
    currentStep.value = 3;
};

const handleIdFile = (e) => {
    const file = e.target.files[0];
    if (file) {
        form.id_doc = file;
        idFileName.value = file.name;
        form.clearErrors('id_doc');
        stepError.value = '';
    }
};

const handleSelfieFile = (e) => {
    const file = e.target.files[0];
    if (file) {
        form.selfie_doc = file;
        selfieFileName.value = file.name;
        selfiePreviewUrl.value = URL.createObjectURL(file);
        form.clearErrors('selfie_doc');
        stepError.value = '';
    }
};

const handlePostErrors = (errors) => {
    if (errors.business_name || errors.business_type || errors.category_id || errors.city || errors.address_line || errors.bio || errors.hourly_rate || errors.prep_time_minutes || errors.first_item_title || errors.first_item_price) {
        currentStep.value = 2;
    } else {
        currentStep.value = 3;
    }
};

const buildSubmitTransform = (data) => ({
    ...data,
    hourly_rate: isPhysicalStoreMode.value ? null : data.hourly_rate,
    prep_time_minutes: isPhysicalStoreMode.value ? data.prep_time_minutes : null,
});

const saveAndSkipToDashboard = () => {
    stepError.value = '';
    form
        .transform(buildSubmitTransform)
        .post(route('artisan.onboarding.draft'), {
            forceFormData: true,
            onError: handlePostErrors,
        });
};

const submitKyc = () => {
    stepError.value = '';
    if (!canSubmitKyc.value) {
        stepError.value = t('onb_err_docs_required');
        return;
    }

    form
        .transform(buildSubmitTransform)
        .post(route('artisan.kyc.submit'), {
            forceFormData: true,
            onError: handlePostErrors,
            onSuccess: () => {
                currentStep.value = 4;
            },
        });
};
</script>

<template>
    <Head :title="t('onb_head_title')" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h1 class="text-xl font-extrabold text-white font-display">{{ t('onb_head_title') }}</h1>
                </div>
                <div class="flex items-center gap-2 text-xs font-semibold text-brand-teal-300">
                    <ShieldCheck class="w-4 h-4 text-emerald-400" />
                    <span>{{ t('onb_portal_badge') }}</span>
                </div>
            </div>
        </template>

        <div class="py-10 px-4 sm:px-6 lg:px-8 relative">
            <div class="max-w-3xl mx-auto relative z-10">

                <!-- 3-Step Visual Progress Bar (hidden on Review screen) -->
                <div v-if="currentStep <= 3" class="grid grid-cols-3 gap-2 sm:gap-4 mb-8">
                    <button
                        type="button"
                        @click="currentStep = 1"
                        :class="[
                            'p-3 sm:p-4 rounded-2xl border text-center transition-all',
                            currentStep === 1
                                ? 'bg-brand-teal-900/40 border-brand-teal-500 text-white'
                                : 'bg-white/[0.05] border-white/10 text-slate-300 hover:border-white/20'
                        ]"
                    >
                        <span class="text-[10px] font-bold uppercase tracking-wider block">{{ t('onb_step_1') }}</span>
                        <span class="text-xs sm:text-sm font-semibold truncate block">{{ t('onb_fast_s1_tab') }}</span>
                    </button>

                    <button
                        type="button"
                        @click="currentStep > 1 && (currentStep = 2)"
                        :disabled="currentStep < 2"
                        :class="[
                            'p-3 sm:p-4 rounded-2xl border text-center transition-all',
                            currentStep === 2
                                ? 'bg-brand-teal-900/40 border-brand-teal-500 text-white'
                                : currentStep > 2
                                    ? 'bg-white/[0.05] border-white/10 text-slate-300 hover:border-white/20'
                                    : 'bg-white/[0.02] border-white/5 text-slate-500 cursor-not-allowed'
                        ]"
                    >
                        <span class="text-[10px] font-bold uppercase tracking-wider block">{{ t('onb_step_2') }}</span>
                        <span class="text-xs sm:text-sm font-semibold truncate block">{{ t('onb_fast_s2_tab') }}</span>
                    </button>

                    <div
                        :class="[
                            'p-3 sm:p-4 rounded-2xl border text-center transition-all',
                            currentStep === 3
                                ? 'bg-brand-teal-900/40 border-brand-teal-500 text-white'
                                : 'bg-white/[0.02] border-white/5 text-slate-500'
                        ]"
                    >
                        <span class="text-[10px] font-bold uppercase tracking-wider block">{{ t('onb_step_3') }}</span>
                        <span class="text-xs sm:text-sm font-semibold truncate block">{{ t('onb_fast_s3_tab') }}</span>
                    </div>
                </div>

                <!-- Form Card -->
                <div class="p-6 sm:p-10 rounded-3xl glass-panel border border-white/10 shadow-2xl space-y-6">
                    <div
                        v-if="hasValidationErrors || stepError"
                        class="p-4 rounded-2xl bg-rose-500/15 border border-rose-500/30 text-xs text-rose-200 space-y-1"
                    >
                        <div class="font-bold text-rose-300 flex items-center gap-1.5">
                            <AlertCircle class="w-4 h-4" />
                            <span>{{ stepError || t('onb_err_review_fields') }}</span>
                        </div>
                        <ul v-if="hasValidationErrors" class="list-disc pl-5 space-y-0.5">
                            <li v-for="(msg, field) in form.errors" :key="field">{{ msg }}</li>
                        </ul>
                    </div>

                    <!-- STEP 1: CHOOSE YOUR PATH -->
                    <div v-if="currentStep === 1" class="space-y-6">
                        <div>
                            <h2 class="text-2xl font-bold text-white font-display">{{ t('onb_fast_s1_heading') }}</h2>
                            <p class="text-xs sm:text-sm text-slate-300 mt-1">
                                {{ t('onb_fast_s1_subtitle') }}
                            </p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <button
                                type="button"
                                @click="selectPrimaryPath('MOBILE')"
                                :class="[
                                    'p-5 rounded-2xl border text-left transition-all flex flex-col justify-between gap-3',
                                    !isPhysicalStoreMode
                                        ? 'bg-[#16222F] border-brand-teal-500 ring-2 ring-brand-teal-500/30 text-white shadow-lg'
                                        : 'bg-white/[0.03] border-white/10 text-slate-300 hover:border-white/25'
                                ]"
                            >
                                <div>
                                    <div class="w-10 h-10 rounded-xl bg-brand-teal-500/15 text-brand-teal-400 flex items-center justify-center mb-3">
                                        <Sparkles class="w-5 h-5" />
                                    </div>
                                    <span class="text-base font-bold block">{{ t('onb_type_mobile_title') }}</span>
                                    <span class="text-xs text-slate-400 mt-1 block leading-relaxed">{{ t('onb_type_mobile_desc') }}</span>
                                </div>
                                <span class="text-[11px] font-semibold text-brand-teal-300">{{ t('onb_fast_mobile_pricing_note') }}</span>
                            </button>

                            <button
                                type="button"
                                @click="selectPrimaryPath('STORE')"
                                :class="[
                                    'p-5 rounded-2xl border text-left transition-all flex flex-col justify-between gap-3',
                                    isPhysicalStoreMode
                                        ? 'bg-[#16222F] border-brand-orange-500 ring-2 ring-brand-orange-500/30 text-white shadow-lg'
                                        : 'bg-white/[0.03] border-white/10 text-slate-300 hover:border-white/25'
                                ]"
                            >
                                <div>
                                    <div class="w-10 h-10 rounded-xl bg-brand-orange-500/15 text-brand-orange-400 flex items-center justify-center mb-3">
                                        <Store class="w-5 h-5" />
                                    </div>
                                    <span class="text-base font-bold block">{{ t('onb_type_store_title') }}</span>
                                    <span class="text-xs text-slate-400 mt-1 block leading-relaxed">{{ t('onb_type_store_desc') }}</span>
                                </div>
                                <span class="text-[11px] font-semibold text-brand-orange-300">{{ t('onb_fast_store_pricing_note') }}</span>
                            </button>
                        </div>

                        <!-- Optional Hybrid checkbox when Store path is selected -->
                        <label
                            v-if="isPhysicalStoreMode"
                            class="flex items-start gap-3 p-4 rounded-2xl bg-white/[0.03] border border-white/10 cursor-pointer hover:border-emerald-500/30 transition-colors"
                        >
                            <input type="checkbox" v-model="isHybridMode" class="mt-0.5 rounded accent-emerald-500 w-4 h-4" />
                            <div>
                                <span class="text-xs font-bold text-white flex items-center gap-1.5">
                                    <Truck class="w-3.5 h-3.5 text-emerald-400" />
                                    <span>{{ t('onb_fast_hybrid_toggle') }}</span>
                                </span>
                                <span class="text-[11px] text-slate-400 block mt-0.5">{{ t('onb_type_hybrid_desc') }}</span>
                            </div>
                        </label>

                        <div class="pt-2 flex justify-end">
                            <button
                                type="button"
                                @click="currentStep = 2"
                                class="px-6 py-3.5 rounded-xl font-bold text-sm text-white bg-gradient-to-r from-brand-teal-600 to-cyan-600 hover:from-brand-teal-700 transition-all flex items-center gap-2 shadow-lg shadow-brand-teal-600/30"
                            >
                                <span>{{ t('onb_fast_continue') }}</span>
                                <ArrowRight class="w-4 h-4" />
                            </button>
                        </div>
                    </div>

                    <!-- STEP 2: TAILORED QUICK ESSENTIALS -->
                    <div v-else-if="currentStep === 2" class="space-y-5">
                        <div>
                            <h2 class="text-2xl font-bold text-white font-display">
                                {{ isPhysicalStoreMode ? t('onb_fast_s2_store_heading') : t('onb_fast_s2_mobile_heading') }}
                            </h2>
                            <p class="text-xs sm:text-sm text-slate-300 mt-1">
                                {{ t('onb_fast_s2_subtitle') }}
                            </p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">{{ t('onb_label_business_name') }} *</label>
                            <input
                                v-model="form.business_name"
                                type="text"
                                required
                                :placeholder="t('onb_ph_business_name')"
                                class="w-full px-4 py-3 rounded-xl bg-white/[0.04] border border-white/10 text-white text-sm focus:border-brand-teal-500 focus:ring-1 focus:ring-brand-teal-500"
                            />
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">{{ t('onb_label_category') }} *</label>
                                <select
                                    v-model="form.category_id"
                                    class="w-full px-4 py-3 rounded-xl bg-[#111A22] border border-white/10 text-white text-sm focus:border-brand-teal-500 focus:ring-1 focus:ring-brand-teal-500"
                                >
                                    <option v-for="cat in categories" :key="cat.id" :value="cat.id">
                                        {{ tCategory(cat.slug || cat.name, cat.name) }}
                                    </option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">{{ t('onb_label_city') }} *</label>
                                <input
                                    v-model="form.city"
                                    type="text"
                                    required
                                    :placeholder="t('onb_ph_city')"
                                    class="w-full px-4 py-3 rounded-xl bg-white/[0.04] border border-white/10 text-white text-sm focus:border-brand-teal-500 focus:ring-1 focus:ring-brand-teal-500"
                                />
                            </div>
                        </div>

                        <!-- Physical Store / Hybrid fields (NO hourly_rate!) -->
                        <div v-if="isPhysicalStoreMode" class="space-y-4 p-4 rounded-2xl bg-white/[0.02] border border-brand-orange-500/25">
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">{{ t('onb_label_store_address') }} *</label>
                                <input
                                    v-model="form.address_line"
                                    type="text"
                                    required
                                    :placeholder="t('onb_ph_store_address')"
                                    class="w-full px-4 py-3 rounded-xl bg-white/[0.04] border border-white/10 text-white text-sm focus:border-brand-orange-500 focus:ring-1 focus:ring-brand-orange-500"
                                />
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-end">
                                <div class="flex flex-wrap gap-4 text-xs text-slate-200 py-2">
                                    <label class="inline-flex items-center gap-2 cursor-pointer">
                                        <input type="checkbox" v-model="form.offers_pickup" class="rounded accent-brand-orange-500 w-4 h-4" />
                                        <span>{{ t('onb_offers_pickup') }}</span>
                                    </label>
                                    <label class="inline-flex items-center gap-2 cursor-pointer">
                                        <input type="checkbox" v-model="form.offers_delivery" class="rounded accent-brand-orange-500 w-4 h-4" />
                                        <span>{{ t('onb_offers_delivery') }}</span>
                                    </label>
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">{{ t('ebiz_prep_time_label') }}</label>
                                    <select
                                        v-model.number="form.prep_time_minutes"
                                        class="w-full px-4 py-2.5 rounded-xl bg-[#111A22] border border-white/10 text-white text-sm font-semibold focus:border-brand-orange-500"
                                    >
                                        <option :value="15">{{ t('prep_time_mins', { mins: 15 }) }}</option>
                                        <option :value="30">{{ t('prep_time_mins', { mins: 30 }) }}</option>
                                        <option :value="45">{{ t('prep_time_mins', { mins: 45 }) }}</option>
                                        <option :value="60">{{ t('prep_time_mins', { mins: 60 }) }}</option>
                                        <option :value="120">{{ t('prep_time_mins', { mins: 120 }) }}</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Optional first menu/store item -->
                            <div class="pt-2 border-t border-white/[0.08]">
                                <button
                                    type="button"
                                    @click="showFirstItemForm = !showFirstItemForm"
                                    class="inline-flex items-center gap-1.5 text-xs font-bold text-brand-orange-300 hover:text-brand-orange-200"
                                >
                                    <Plus class="w-3.5 h-3.5" />
                                    <span>{{ t('onb_fast_add_first_item') }}</span>
                                </button>
                                <div v-if="showFirstItemForm" class="grid grid-cols-1 sm:grid-cols-3 gap-3 mt-3">
                                    <input
                                        v-model="form.first_item_title"
                                        type="text"
                                        :placeholder="t('onb_fast_item_title_ph')"
                                        class="sm:col-span-2 px-3.5 py-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white text-sm"
                                    />
                                    <input
                                        v-model.number="form.first_item_price"
                                        type="number"
                                        min="1"
                                        step="1"
                                        :placeholder="t('onb_fast_item_price_ph')"
                                        class="px-3.5 py-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white text-sm font-bold"
                                    />
                                </div>
                            </div>
                        </div>

                        <!-- Mobile Artisan Hourly Rate -->
                        <div v-else>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                                {{ t('onb_label_hourly_rate') }} *
                            </label>
                            <input
                                v-model.number="form.hourly_rate"
                                type="number"
                                min="5"
                                max="5000"
                                class="w-40 px-4 py-3 rounded-xl bg-white/[0.04] border border-white/10 text-white text-sm focus:border-brand-teal-500 focus:ring-1 focus:ring-brand-teal-500 font-bold"
                            />
                        </div>

                        <!-- Optional Bio & Logo (low pressure, editable anytime) -->
                        <div class="space-y-4 pt-2 border-t border-white/[0.08]">
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                                    {{ t('onb_fast_bio_optional') }}
                                </label>
                                <textarea
                                    v-model="form.bio"
                                    rows="2"
                                    :placeholder="t('onb_ph_bio')"
                                    class="w-full px-4 py-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white text-sm focus:border-brand-teal-500 focus:ring-1 focus:ring-brand-teal-500 leading-relaxed"
                                ></textarea>
                            </div>

                            <div class="p-3.5 rounded-2xl bg-white/[0.02] border border-white/10 flex flex-wrap items-center gap-3">
                                <div class="w-12 h-12 rounded-xl overflow-hidden ring-1 ring-white/10 shrink-0">
                                    <UserAvatar
                                        :src="displayBusinessAvatar"
                                        :name="form.business_name || authUser?.name || ''"
                                        text-class="text-sm"
                                    />
                                </div>
                                <div class="flex-1 min-w-[180px]">
                                    <span class="text-xs font-semibold text-slate-300 block">{{ t('onb_label_avatar') }} <span class="text-slate-500 font-normal">({{ t('onb_fast_optional_tag') }})</span></span>
                                    <div class="flex flex-wrap items-center gap-2 mt-1.5">
                                        <input
                                            ref="avatarInput"
                                            type="file"
                                            accept="image/jpeg,image/png,image/webp,image/jpg"
                                            class="hidden"
                                            @change="handleBusinessAvatar"
                                        />
                                        <button
                                            type="button"
                                            @click="avatarInput?.click()"
                                            class="px-3 py-1 rounded-lg text-[11px] font-semibold bg-white/[0.06] hover:bg-white/[0.12] border border-white/10 text-white transition-colors"
                                        >
                                            {{ t('profile_avatar_upload_btn') }}
                                        </button>
                                        <button
                                            v-if="displayBusinessAvatar"
                                            type="button"
                                            @click="clearBusinessAvatar"
                                            class="px-3 py-1 rounded-lg text-[11px] font-semibold bg-rose-500/10 hover:bg-rose-500/20 border border-rose-500/30 text-rose-300 transition-colors"
                                        >
                                            {{ t('profile_avatar_remove_btn') }}
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="pt-4 flex items-center justify-between border-t border-white/[0.08]">
                            <button
                                type="button"
                                @click="currentStep = 1"
                                class="px-4 py-2.5 rounded-xl text-xs font-semibold text-slate-400 hover:text-white inline-flex items-center gap-1.5"
                            >
                                <ArrowLeft class="w-3.5 h-3.5" />
                                <span>{{ t('onb_btn_back') }}</span>
                            </button>

                            <button
                                type="button"
                                @click="goToVerifyStep"
                                class="px-6 py-3.5 rounded-xl font-bold text-sm text-white bg-gradient-to-r from-brand-teal-600 to-cyan-600 hover:from-brand-teal-700 transition-all flex items-center gap-2 shadow-lg shadow-brand-teal-600/30"
                            >
                                <span>{{ t('onb_fast_continue') }}</span>
                                <ArrowRight class="w-4 h-4" />
                            </button>
                        </div>
                    </div>

                    <!-- STEP 3: VERIFY NOW OR FINISH ON DASHBOARD -->
                    <div v-else-if="currentStep === 3" class="space-y-6">
                        <div>
                            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-500/15 border border-emerald-500/30 text-xs font-bold text-emerald-400 mb-2">
                                <Lock class="w-3.5 h-3.5" />
                                <span>{{ t('onb_encrypted_badge') }}</span>
                            </div>
                            <h2 class="text-2xl font-bold text-white font-display">{{ t('onb_fast_s3_heading') }}</h2>
                            <p class="text-xs sm:text-sm text-slate-300 mt-1">
                                {{ t('onb_fast_s3_subtitle') }}
                            </p>
                        </div>

                        <div class="space-y-5">
                            <!-- ID Document Upload -->
                            <div
                                :class="[
                                    'p-5 rounded-2xl border border-dashed text-center transition-colors',
                                    hasIdDocument
                                        ? 'bg-emerald-500/5 border-emerald-500/40'
                                        : 'bg-white/[0.03] border-white/20'
                                ]"
                            >
                                <Upload class="w-7 h-7 mx-auto text-brand-teal-400 mb-2" />
                                <div class="flex items-center justify-center gap-2 flex-wrap">
                                    <h4 class="text-sm font-bold text-white">{{ t('onb_id_title') }}</h4>
                                    <span
                                        :class="hasIdDocument ? 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40' : 'bg-amber-500/15 text-amber-300 border-amber-500/30'"
                                        class="px-2 py-0.5 rounded-full text-[10px] font-bold border uppercase"
                                    >
                                        {{ idFileName ? t('onb_badge_selected') : (profile.kyc_id_doc_path ? t('onb_badge_on_file') : t('onb_badge_required')) }}
                                    </span>
                                </div>
                                <p class="text-xs text-slate-400 mt-1 mb-3">{{ t('onb_id_desc') }}</p>
                                <input
                                    type="file"
                                    id="id_doc_file"
                                    @change="handleIdFile"
                                    accept=".pdf,.jpg,.jpeg,.png"
                                    class="hidden"
                                />
                                <label
                                    for="id_doc_file"
                                    class="inline-block px-4 py-2 rounded-xl text-xs font-bold text-white bg-white/10 hover:bg-white/20 cursor-pointer transition-colors"
                                >
                                    {{ idFileName ? t('onb_change_file', { filename: idFileName }) : (profile.kyc_id_doc_path ? t('onb_id_replace') : t('onb_id_browse')) }}
                                </label>
                                <p v-if="form.errors.id_doc" class="text-xs text-rose-400 mt-2 font-semibold">{{ form.errors.id_doc }}</p>
                            </div>

                            <!-- Selfie Verification Upload -->
                            <div
                                :class="[
                                    'p-5 rounded-2xl border border-dashed text-center transition-colors',
                                    hasSelfieDocument
                                        ? 'bg-emerald-500/5 border-emerald-500/40'
                                        : 'bg-white/[0.03] border-white/20'
                                ]"
                            >
                                <img
                                    v-if="selfiePreviewUrl"
                                    :src="selfiePreviewUrl"
                                    alt="Selfie preview"
                                    class="w-16 h-16 rounded-full object-cover mx-auto mb-2.5 border-2 border-emerald-500/50 shadow-lg"
                                />
                                <Camera v-else class="w-7 h-7 mx-auto text-brand-orange-400 mb-2" />
                                <div class="flex items-center justify-center gap-2 flex-wrap">
                                    <h4 class="text-sm font-bold text-white">{{ t('onb_addr_title') }}</h4>
                                    <span
                                        :class="hasSelfieDocument ? 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40' : 'bg-amber-500/15 text-amber-300 border-amber-500/30'"
                                        class="px-2 py-0.5 rounded-full text-[10px] font-bold border uppercase"
                                    >
                                        {{ selfieFileName ? t('onb_badge_selected') : (profile.kyc_address_doc_path ? t('onb_badge_on_file') : t('onb_badge_required')) }}
                                    </span>
                                </div>
                                <p class="text-xs text-slate-400 mt-1 mb-3">{{ t('onb_addr_desc') }}</p>
                                <input
                                    type="file"
                                    id="selfie_doc_file"
                                    @change="handleSelfieFile"
                                    accept="image/*,.jpg,.jpeg,.png,.webp"
                                    capture="user"
                                    class="hidden"
                                />
                                <label
                                    for="selfie_doc_file"
                                    class="inline-block px-4 py-2 rounded-xl text-xs font-bold text-white bg-white/10 hover:bg-white/20 cursor-pointer transition-colors"
                                >
                                    {{ selfieFileName ? t('onb_change_file', { filename: selfieFileName }) : (profile.kyc_address_doc_path ? t('onb_addr_replace') : t('onb_addr_browse')) }}
                                </label>
                                <p v-if="form.errors.selfie_doc" class="text-xs text-rose-400 mt-2 font-semibold">{{ form.errors.selfie_doc }}</p>
                            </div>
                        </div>

                        <div class="pt-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-t border-white/[0.08]">
                            <button
                                type="button"
                                @click="currentStep = 2"
                                class="px-4 py-2.5 rounded-xl text-xs font-semibold text-slate-400 hover:text-white inline-flex items-center justify-center gap-1.5"
                            >
                                <ArrowLeft class="w-3.5 h-3.5" />
                                <span>{{ t('onb_btn_back') }}</span>
                            </button>

                            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
                                <button
                                    type="button"
                                    @click="saveAndSkipToDashboard"
                                    :disabled="form.processing"
                                    class="px-5 py-3 rounded-xl text-xs font-bold text-slate-200 bg-white/[0.06] hover:bg-white/[0.12] border border-white/15 transition-colors text-center"
                                >
                                    {{ t('onb_fast_skip_dashboard') }}
                                </button>

                                <button
                                    type="button"
                                    @click="submitKyc"
                                    :disabled="form.processing || !canSubmitKyc"
                                    class="px-6 py-3 rounded-xl font-bold text-sm text-white bg-gradient-to-r from-brand-orange-500 via-orange-500 to-amber-500 hover:from-brand-orange-600 transition-all flex items-center justify-center gap-2 shadow-lg shadow-brand-orange-500/25 disabled:opacity-40 disabled:cursor-not-allowed"
                                >
                                    <span v-if="!form.processing">{{ t('onb_submit_cta') }}</span>
                                    <span v-else>{{ t('onb_submitting') }}</span>
                                    <CheckCircle2 class="w-4 h-4" />
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- STEP 4: COMPLIANCE REVIEW STATUS -->
                    <div v-else-if="currentStep === 4" class="space-y-6 text-center py-4">
                        <div
                            class="w-16 h-16 mx-auto rounded-2xl border flex items-center justify-center"
                            :class="
                                profile.kyc_status === 'APPROVED'
                                    ? 'bg-emerald-500/15 border-emerald-500/40 text-emerald-400'
                                    : profile.kyc_status === 'REJECTED'
                                        ? 'bg-rose-500/15 border-rose-500/40 text-rose-400'
                                        : 'bg-amber-500/15 border-amber-500/40 text-amber-300'
                            "
                        >
                            <CheckCircle2 v-if="profile.kyc_status === 'APPROVED'" class="w-8 h-8" />
                            <AlertCircle v-else-if="profile.kyc_status === 'REJECTED'" class="w-8 h-8" />
                            <Clock v-else class="w-8 h-8" />
                        </div>

                        <div class="space-y-2 max-w-lg mx-auto">
                            <span class="inline-block px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-white/[0.06] border border-white/10 text-slate-300">
                                {{ t('onb_s3_status_badge', { status: kycStatusLabel(profile.kyc_status || 'PENDING_REVIEW') }) }}
                            </span>
                            <h2 class="text-2xl font-bold text-white font-display">
                                {{
                                    profile.kyc_status === 'APPROVED'
                                        ? t('onb_s3_approved_title')
                                        : profile.kyc_status === 'REJECTED'
                                            ? t('onb_s3_rejected_title')
                                            : t('onb_s3_pending_title')
                                }}
                            </h2>
                            <p v-if="profile.kyc_status === 'REJECTED' && profile.kyc_rejection_reason" class="text-xs sm:text-sm text-rose-300 leading-relaxed">
                                {{ t('onb_s3_compliance_note', { note: profile.kyc_rejection_reason }) }}
                            </p>
                            <p v-else-if="profile.kyc_status === 'APPROVED'" class="text-xs sm:text-sm text-slate-300 leading-relaxed">
                                {{ t('onb_s3_approved_desc') }}
                            </p>
                            <p v-else class="text-xs sm:text-sm text-slate-300 leading-relaxed">
                                {{ t('onb_s3_pending_desc') }}
                            </p>
                        </div>

                        <div class="pt-4 flex flex-wrap items-center justify-center gap-3 border-t border-white/[0.08]">
                            <button
                                type="button"
                                @click="currentStep = 1"
                                class="px-5 py-2.5 rounded-xl text-xs font-semibold text-slate-300 hover:text-white bg-white/[0.06] hover:bg-white/[0.12] border border-white/10 transition-colors"
                            >
                                {{ t('onb_btn_update_docs') }}
                            </button>
                            <Link
                                :href="route('artisan.dashboard')"
                                class="px-6 py-2.5 rounded-xl text-xs font-bold text-white bg-gradient-to-r from-brand-teal-600 to-cyan-600 hover:from-brand-teal-700 transition-all inline-flex items-center gap-1.5"
                            >
                                <span>{{ t('onb_btn_go_studio') }}</span>
                                <ArrowRight class="w-4 h-4" />
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
