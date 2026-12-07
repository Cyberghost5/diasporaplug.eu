<script setup>
import { ref, computed } from 'vue';
import { Head, useForm, usePage, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { useLocale } from '@/composables/useLocale';
import { 
    ShieldCheck, 
    Upload, 
    FileText, 
    CheckCircle2, 
    AlertCircle,
    Clock,
    ArrowRight, 
    Building2, 
    MapPin, 
    Sparkles, 
    Lock,
    Store,
    Truck,
    Camera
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
});

const initialStep = ['PENDING', 'PENDING_REVIEW', 'APPROVED', 'REJECTED'].includes(props.profile?.kyc_status) ? 3 : 1;
const currentStep = ref(initialStep); // 1: Business Info, 2: KYC Upload, 3: Review

const page = usePage();
const authUser = computed(() => page.props.auth?.user);
const avatarPreview = ref(null);
const avatarInput = ref(null);

const form = useForm({
    business_name: props.profile.business_name || '',
    business_type: props.profile.business_type || 'MOBILE_ARTISAN',
    category_id: props.categories[0]?.id || 1,
    city: props.profile.city || 'Paris',
    address_line: props.profile.address_line || '',
    offers_pickup: props.profile.offers_pickup ?? true,
    offers_delivery: props.profile.offers_delivery ?? true,
    bio: props.profile.bio || '',
    hourly_rate: props.profile.hourly_rate || 35,
    avatar: null,
    remove_avatar: false,
    id_doc: null,
    selfie_doc: null,
});

const isPhysicalStoreMode = computed(() => ['PHYSICAL_STORE', 'HYBRID'].includes(form.business_type));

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

const goToKycStep = () => {
    stepError.value = '';
    if (!form.business_name?.trim() || !form.city?.trim() || !form.bio?.trim()) {
        stepError.value = t('onb_err_step1_required');
        return;
    }
    if (isPhysicalStoreMode.value && !form.address_line?.trim()) {
        stepError.value = t('onb_err_store_address_required');
        return;
    }
    currentStep.value = 2;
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

const submitKyc = () => {
    stepError.value = '';
    if (!canSubmitKyc.value) {
        stepError.value = t('onb_err_docs_required');
        return;
    }

    form.post(route('artisan.kyc.submit'), {
        forceFormData: true,
        onError: (errors) => {
            if (errors.business_name || errors.business_type || errors.category_id || errors.city || errors.address_line || errors.bio || errors.hourly_rate) {
                currentStep.value = 1;
            } else {
                currentStep.value = 2;
            }
        },
        onSuccess: () => {
            currentStep.value = 3;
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

            <!-- Wizard Step Pills -->
            <div class="grid grid-cols-3 gap-2 sm:gap-4 mb-10">
                <div 
                    :class="[
                        'p-3 sm:p-4 rounded-2xl border text-center transition-all',
                        currentStep === 1 
                            ? 'bg-brand-teal-900/40 border-brand-teal-500 text-white' 
                            : currentStep > 1 
                                ? 'bg-white/[0.05] border-white/10 text-slate-300' 
                                : 'bg-white/[0.02] border-white/5 text-slate-500'
                    ]"
                >
                    <span class="text-[10px] font-bold uppercase tracking-wider block">{{ t('onb_step_1') }}</span>
                    <span class="text-xs sm:text-sm font-semibold truncate block">{{ t('onb_step_1_title') }}</span>
                </div>

                <div 
                    :class="[
                        'p-3 sm:p-4 rounded-2xl border text-center transition-all',
                        currentStep === 2 
                            ? 'bg-brand-teal-900/40 border-brand-teal-500 text-white' 
                            : currentStep > 2 
                                ? 'bg-white/[0.05] border-white/10 text-slate-300' 
                                : 'bg-white/[0.02] border-white/5 text-slate-500'
                    ]"
                >
                    <span class="text-[10px] font-bold uppercase tracking-wider block">{{ t('onb_step_2') }}</span>
                    <span class="text-xs sm:text-sm font-semibold truncate block">{{ t('onb_step_2_title') }}</span>
                </div>

                <div 
                    :class="[
                        'p-3 sm:p-4 rounded-2xl border text-center transition-all',
                        currentStep === 3 
                            ? 'bg-brand-teal-900/40 border-brand-teal-500 text-white' 
                            : 'bg-white/[0.02] border-white/5 text-slate-500'
                    ]"
                >
                    <span class="text-[10px] font-bold uppercase tracking-wider block">{{ t('onb_step_3') }}</span>
                    <span class="text-xs sm:text-sm font-semibold truncate block">{{ t('onb_step_3_title') }}</span>
                </div>
            </div>

            <!-- Form Card -->
            <div class="p-8 sm:p-10 rounded-3xl glass-panel border border-white/10 shadow-2xl space-y-6">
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

                <!-- STEP 1: BUSINESS PROFILE & RATES -->
                <div v-if="currentStep === 1" class="space-y-6">
                    <div>
                        <h2 class="text-2xl font-bold text-white font-display">{{ t('onb_s1_heading') }}</h2>
                        <p class="text-xs sm:text-sm text-slate-300 mt-1">
                            {{ t('onb_s1_subtitle') }}
                        </p>
                    </div>

                    <div class="space-y-4">
                        <div class="p-4 rounded-2xl bg-white/[0.03] border border-white/10 flex flex-wrap items-center gap-4">
                            <div class="w-16 h-16 rounded-2xl overflow-hidden ring-2 ring-white/10 shrink-0">
                                <UserAvatar
                                    :src="displayBusinessAvatar"
                                    :name="form.business_name || authUser?.name || ''"
                                    text-class="text-lg"
                                />
                            </div>
                            <div class="flex-1 min-w-[200px]">
                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300">
                                    {{ t('onb_label_avatar') }}
                                </label>
                                <p class="text-[11px] text-slate-400 mt-0.5">
                                    {{ t('onb_avatar_hint') }}
                                </p>
                                <div class="flex flex-wrap items-center gap-2 mt-2.5">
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
                                        class="px-3.5 py-1.5 rounded-xl text-xs font-semibold bg-white/[0.06] hover:bg-white/[0.12] border border-white/10 text-white transition-colors whitespace-nowrap"
                                    >
                                        {{ t('profile_avatar_upload_btn') }}
                                    </button>
                                    <button
                                        v-if="displayBusinessAvatar"
                                        type="button"
                                        @click="clearBusinessAvatar"
                                        class="px-3.5 py-1.5 rounded-xl text-xs font-semibold bg-rose-500/10 hover:bg-rose-500/20 border border-rose-500/30 text-rose-300 transition-colors whitespace-nowrap"
                                    >
                                        {{ t('profile_avatar_remove_btn') }}
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-2">{{ t('onb_label_business_type') }}</label>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <button
                                    type="button"
                                    @click="form.business_type = 'MOBILE_ARTISAN'"
                                    :class="[
                                        'p-3.5 rounded-2xl border text-left transition-all',
                                        form.business_type === 'MOBILE_ARTISAN'
                                            ? 'bg-[#16222F] border-brand-teal-500 ring-1 ring-brand-teal-500/40 text-white'
                                            : 'bg-white/[0.03] border-white/10 text-slate-300 hover:border-white/25'
                                    ]"
                                >
                                    <Sparkles class="w-4 h-4 text-brand-teal-400 mb-1.5" />
                                    <span class="text-xs font-bold block">{{ t('onb_type_mobile_title') }}</span>
                                    <span class="text-[11px] text-slate-400 mt-0.5 block">{{ t('onb_type_mobile_desc') }}</span>
                                </button>
                                <button
                                    type="button"
                                    @click="form.business_type = 'PHYSICAL_STORE'"
                                    :class="[
                                        'p-3.5 rounded-2xl border text-left transition-all',
                                        form.business_type === 'PHYSICAL_STORE'
                                            ? 'bg-[#16222F] border-brand-orange-500 ring-1 ring-brand-orange-500/40 text-white'
                                            : 'bg-white/[0.03] border-white/10 text-slate-300 hover:border-white/25'
                                    ]"
                                >
                                    <Store class="w-4 h-4 text-brand-orange-400 mb-1.5" />
                                    <span class="text-xs font-bold block">{{ t('onb_type_store_title') }}</span>
                                    <span class="text-[11px] text-slate-400 mt-0.5 block">{{ t('onb_type_store_desc') }}</span>
                                </button>
                                <button
                                    type="button"
                                    @click="form.business_type = 'HYBRID'"
                                    :class="[
                                        'p-3.5 rounded-2xl border text-left transition-all',
                                        form.business_type === 'HYBRID'
                                            ? 'bg-[#16222F] border-emerald-500 ring-1 ring-emerald-500/40 text-white'
                                            : 'bg-white/[0.03] border-white/10 text-slate-300 hover:border-white/25'
                                    ]"
                                >
                                    <Truck class="w-4 h-4 text-emerald-400 mb-1.5" />
                                    <span class="text-xs font-bold block">{{ t('onb_type_hybrid_title') }}</span>
                                    <span class="text-[11px] text-slate-400 mt-0.5 block">{{ t('onb_type_hybrid_desc') }}</span>
                                </button>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">{{ t('onb_label_business_name') }}</label>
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
                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">{{ t('onb_label_category') }}</label>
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
                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">{{ t('onb_label_city') }}</label>
                                <input 
                                    v-model="form.city" 
                                    type="text" 
                                    required
                                    :placeholder="t('onb_ph_city')" 
                                    class="w-full px-4 py-3 rounded-xl bg-white/[0.04] border border-white/10 text-white text-sm focus:border-brand-teal-500 focus:ring-1 focus:ring-brand-teal-500"
                                />
                            </div>
                        </div>

                        <div v-if="isPhysicalStoreMode" class="space-y-4 p-4 rounded-2xl bg-white/[0.02] border border-brand-orange-500/25">
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">{{ t('onb_label_store_address') }}</label>
                                <input
                                    v-model="form.address_line"
                                    type="text"
                                    required
                                    :placeholder="t('onb_ph_store_address')"
                                    class="w-full px-4 py-3 rounded-xl bg-white/[0.04] border border-white/10 text-white text-sm focus:border-brand-orange-500 focus:ring-1 focus:ring-brand-orange-500"
                                />
                            </div>
                            <div class="flex flex-wrap gap-4 text-xs text-slate-200">
                                <label class="inline-flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" v-model="form.offers_pickup" class="rounded accent-brand-orange-500 w-4 h-4" />
                                    <span>{{ t('onb_offers_pickup') }}</span>
                                </label>
                                <label class="inline-flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" v-model="form.offers_delivery" class="rounded accent-brand-orange-500 w-4 h-4" />
                                    <span>{{ t('onb_offers_delivery') }}</span>
                                </label>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                                {{ isPhysicalStoreMode ? t('onb_label_starting_price') : t('onb_label_hourly_rate') }}
                            </label>
                                <input 
                                    v-model.number="form.hourly_rate" 
                                    type="number" 
                                    min="5" 
                                    max="5000" 
                                    class="w-36 px-4 py-3 rounded-xl bg-white/[0.04] border border-white/10 text-white text-sm focus:border-brand-teal-500 focus:ring-1 focus:ring-brand-teal-500 font-bold"
                                />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">{{ t('onb_label_bio') }}</label>
                            <textarea 
                                v-model="form.bio" 
                                rows="4" 
                                required
                                :placeholder="t('onb_ph_bio')" 
                                class="w-full px-4 py-3 rounded-xl bg-white/[0.04] border border-white/10 text-white text-sm focus:border-brand-teal-500 focus:ring-1 focus:ring-brand-teal-500 leading-relaxed"
                            ></textarea>
                        </div>
                    </div>

                    <div class="pt-4 flex justify-end">
                        <button 
                            type="button" 
                            @click="goToKycStep" 
                            class="px-6 py-3.5 rounded-xl font-bold text-sm text-white bg-gradient-to-r from-brand-teal-600 to-cyan-600 hover:from-brand-teal-700 transition-all flex items-center gap-2 shadow-lg shadow-brand-teal-600/30"
                        >
                            <span>{{ t('onb_btn_continue_kyc') }}</span>
                            <ArrowRight class="w-4 h-4" />
                        </button>
                    </div>
                </div>

                <!-- STEP 2: KYC DOCUMENT UPLOAD -->
                <div v-else-if="currentStep === 2" class="space-y-6">
                    <div>
                        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-500/15 border border-emerald-500/30 text-xs font-bold text-emerald-400 mb-2">
                            <Lock class="w-3.5 h-3.5" />
                            <span>{{ t('onb_encrypted_badge') }}</span>
                        </div>
                        <h2 class="text-2xl font-bold text-white font-display">{{ t('onb_s2_heading') }}</h2>
                        <p class="text-xs sm:text-sm text-slate-300 mt-1">
                            {{ t('onb_s2_subtitle') }}
                        </p>
                    </div>

                    <div class="space-y-6">
                        <!-- ID Document Upload -->
                        <div
                            :class="[
                                'p-6 rounded-2xl border border-dashed text-center transition-colors',
                                hasIdDocument
                                    ? 'bg-emerald-500/5 border-emerald-500/40'
                                    : 'bg-white/[0.03] border-white/20'
                            ]"
                        >
                            <Upload class="w-8 h-8 mx-auto text-brand-teal-400 mb-2" />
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
                                'p-6 rounded-2xl border border-dashed text-center transition-colors',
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
                            <Camera v-else class="w-8 h-8 mx-auto text-brand-orange-400 mb-2" />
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

                    <div
                        v-if="!canSubmitKyc"
                        class="p-3.5 rounded-2xl bg-amber-500/10 border border-amber-500/30 text-xs text-amber-200 flex items-center gap-2"
                    >
                        <AlertCircle class="w-4 h-4 text-amber-400 flex-shrink-0" />
                        <span>{{ t('onb_upload_both_prefix') }} <strong>{{ t('onb_submit_cta') }}</strong>.</span>
                    </div>

                    <div class="pt-4 flex items-center justify-between border-t border-white/[0.08]">
                        <button 
                            type="button" 
                            @click="currentStep = 1" 
                            class="px-5 py-2.5 rounded-xl text-xs font-semibold text-slate-400 hover:text-white"
                        >
                            {{ t('onb_btn_back') }}
                        </button>

                        <button 
                            type="button" 
                            @click="submitKyc" 
                            :disabled="form.processing || !canSubmitKyc"
                            class="px-6 py-3.5 rounded-xl font-bold text-sm text-white bg-gradient-to-r from-brand-orange-500 via-orange-500 to-amber-500 hover:from-brand-orange-600 transition-all flex items-center gap-2 shadow-lg shadow-brand-orange-500/25 disabled:opacity-40 disabled:cursor-not-allowed"
                        >
                            <span v-if="!form.processing">{{ t('onb_submit_cta') }}</span>
                            <span v-else>{{ t('onb_submitting') }}</span>
                            <CheckCircle2 class="w-4 h-4" />
                        </button>
                    </div>
                </div>

                <!-- STEP 3: COMPLIANCE REVIEW STATUS -->
                <div v-else-if="currentStep === 3" class="space-y-6 text-center py-4">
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
