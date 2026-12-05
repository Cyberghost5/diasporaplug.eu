<script setup>
import { ref, computed } from 'vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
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
    HelpCircle
} from 'lucide-vue-next';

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

const form = useForm({
    business_name: props.profile.business_name || '',
    category_id: props.categories[0]?.id || 1,
    city: props.profile.city || 'Paris',
    bio: props.profile.bio || '',
    hourly_rate: props.profile.hourly_rate || 35,
    id_doc: null,
    address_doc: null,
});

const hasValidationErrors = computed(() => Object.keys(form.errors).length > 0);
const hasIdDocument = computed(() => Boolean(form.id_doc || props.profile?.kyc_id_doc_path));
const hasAddressDocument = computed(() => Boolean(form.address_doc || props.profile?.kyc_address_doc_path));
const canSubmitKyc = computed(() => hasIdDocument.value && hasAddressDocument.value);

const idFileName = ref('');
const addressFileName = ref('');
const stepError = ref('');

const goToKycStep = () => {
    stepError.value = '';
    if (!form.business_name?.trim() || !form.city?.trim() || !form.bio?.trim()) {
        stepError.value = 'Please fill in your Business Name, Primary City, and Professional Bio before continuing.';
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

const handleAddressFile = (e) => {
    const file = e.target.files[0];
    if (file) {
        form.address_doc = file;
        addressFileName.value = file.name;
        form.clearErrors('address_doc');
        stepError.value = '';
    }
};

const submitKyc = () => {
    stepError.value = '';
    if (!canSubmitKyc.value) {
        stepError.value = 'You must upload both your Government-Issued Photo ID and Proof of European Residential Address before submitting for Compliance Review.';
        return;
    }

    form.post(route('artisan.kyc.submit'), {
        forceFormData: true,
        onError: (errors) => {
            if (errors.business_name || errors.category_id || errors.city || errors.bio || errors.hourly_rate) {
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
    <Head title="Artisan KYC Verification & Storefront Setup" />

    <div class="min-h-screen bg-[#04080C] text-slate-100 py-12 px-4 sm:px-6 lg:px-8 relative overflow-hidden">
        <!-- Ambient Background Lights -->
        <div class="absolute -top-32 left-1/2 -translate-x-1/2 w-[700px] h-[350px] bg-brand-teal-700/15 rounded-full blur-[140px] pointer-events-none"></div>

        <div class="max-w-3xl mx-auto relative z-10">
            <!-- Header Brand -->
            <div class="flex items-center justify-between pb-8 mb-8 border-b border-white/[0.08]">
                <Link :href="route('home')">
                    <ApplicationLogo size="md" />
                </Link>
                <div class="flex items-center gap-2 text-xs font-semibold text-brand-teal-300">
                    <ShieldCheck class="w-4 h-4 text-emerald-400" />
                    <span>Provider Onboarding Portal</span>
                </div>
            </div>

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
                    <span class="text-[10px] font-bold uppercase tracking-wider block">Step 1</span>
                    <span class="text-xs sm:text-sm font-semibold truncate block">Storefront Setup</span>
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
                    <span class="text-[10px] font-bold uppercase tracking-wider block">Step 2</span>
                    <span class="text-xs sm:text-sm font-semibold truncate block">KYC Document Upload</span>
                </div>

                <div 
                    :class="[
                        'p-3 sm:p-4 rounded-2xl border text-center transition-all',
                        currentStep === 3 
                            ? 'bg-brand-teal-900/40 border-brand-teal-500 text-white' 
                            : 'bg-white/[0.02] border-white/5 text-slate-500'
                    ]"
                >
                    <span class="text-[10px] font-bold uppercase tracking-wider block">Step 3</span>
                    <span class="text-xs sm:text-sm font-semibold truncate block">Compliance Review</span>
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
                        <span>{{ stepError || 'Please review the highlighted fields before submitting:' }}</span>
                    </div>
                    <ul v-if="hasValidationErrors" class="list-disc pl-5 space-y-0.5">
                        <li v-for="(msg, field) in form.errors" :key="field">{{ msg }}</li>
                    </ul>
                </div>

                <!-- STEP 1: BUSINESS PROFILE & RATES -->
                <div v-if="currentStep === 1" class="space-y-6">
                    <div>
                        <h2 class="text-2xl font-bold text-white font-display">Tell Us About Your Craft</h2>
                        <p class="text-xs sm:text-sm text-slate-300 mt-1">
                            This information is displayed publicly on your DiasporaPlug EU storefront.
                        </p>
                    </div>

                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">Business / Brand Name</label>
                            <input 
                                v-model="form.business_name" 
                                type="text" 
                                required
                                placeholder="e.g. Chef Kofi Authentic Afro-Fusion" 
                                class="w-full px-4 py-3 rounded-xl bg-white/[0.04] border border-white/10 text-white text-sm focus:border-brand-teal-500 focus:ring-1 focus:ring-brand-teal-500"
                            />
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">Primary Trade Category</label>
                                <select 
                                    v-model="form.category_id" 
                                    class="w-full px-4 py-3 rounded-xl bg-[#111A22] border border-white/10 text-white text-sm focus:border-brand-teal-500 focus:ring-1 focus:ring-brand-teal-500"
                                >
                                    <option v-for="cat in categories" :key="cat.id" :value="cat.id">
                                        {{ cat.name }}
                                    </option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">Primary City</label>
                                <input 
                                    v-model="form.city" 
                                    type="text" 
                                    required
                                    placeholder="e.g. Paris, France" 
                                    class="w-full px-4 py-3 rounded-xl bg-white/[0.04] border border-white/10 text-white text-sm focus:border-brand-teal-500 focus:ring-1 focus:ring-brand-teal-500"
                                />
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">Standard Hourly Rate (€ EUR)</label>
                            <div class="flex items-center gap-3">
                                <input 
                                    v-model.number="form.hourly_rate" 
                                    type="number" 
                                    min="15" 
                                    max="500" 
                                    class="w-36 px-4 py-3 rounded-xl bg-white/[0.04] border border-white/10 text-white text-sm focus:border-brand-teal-500 focus:ring-1 focus:ring-brand-teal-500 font-bold"
                                />
                                <span class="text-xs text-slate-400">
                                    Founding members receive a 15% discount (€{{ Math.round(form.hourly_rate * 0.85) }}/hr) with 0% platform fees.
                                </span>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">Professional Bio & Cultural Background</label>
                            <textarea 
                                v-model="form.bio" 
                                rows="4" 
                                required
                                placeholder="Describe your experience, specialities (e.g. Authentic Jollof, Knotless Braids, Bespoke Agbada), and why clients in your city should book you..." 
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
                            <span>Continue to KYC Upload</span>
                            <ArrowRight class="w-4 h-4" />
                        </button>
                    </div>
                </div>

                <!-- STEP 2: KYC DOCUMENT UPLOAD -->
                <div v-else-if="currentStep === 2" class="space-y-6">
                    <div>
                        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-500/15 border border-emerald-500/30 text-xs font-bold text-emerald-400 mb-2">
                            <Lock class="w-3.5 h-3.5" />
                            <span>Encrypted Private Storage</span>
                        </div>
                        <h2 class="text-2xl font-bold text-white font-display">Government ID &amp; Proof of Address</h2>
                        <p class="text-xs sm:text-sm text-slate-300 mt-1">
                            To ensure 100% trust and Secure Payment Protection (funds held safely until job completion), both documents below are mandatory before submitting for Compliance Review.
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
                                <h4 class="text-sm font-bold text-white">Government-Issued Photo ID</h4>
                                <span
                                    :class="hasIdDocument ? 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40' : 'bg-amber-500/15 text-amber-300 border-amber-500/30'"
                                    class="px-2 py-0.5 rounded-full text-[10px] font-bold border uppercase"
                                >
                                    {{ idFileName ? 'Selected' : (profile.kyc_id_doc_path ? 'On File' : 'Required') }}
                                </span>
                            </div>
                            <p class="text-xs text-slate-400 mt-1 mb-3">Passport, EU National ID Card, or Residence Permit (PDF, JPG, PNG up to 10MB)</p>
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
                                {{ idFileName ? 'Change: ' + idFileName : (profile.kyc_id_doc_path ? 'Replace Uploaded ID Document' : 'Browse ID Document') }}
                            </label>
                            <p v-if="form.errors.id_doc" class="text-xs text-rose-400 mt-2 font-semibold">{{ form.errors.id_doc }}</p>
                        </div>

                        <!-- Proof of Address Upload -->
                        <div
                            :class="[
                                'p-6 rounded-2xl border border-dashed text-center transition-colors',
                                hasAddressDocument
                                    ? 'bg-emerald-500/5 border-emerald-500/40'
                                    : 'bg-white/[0.03] border-white/20'
                            ]"
                        >
                            <FileText class="w-8 h-8 mx-auto text-brand-orange-400 mb-2" />
                            <div class="flex items-center justify-center gap-2 flex-wrap">
                                <h4 class="text-sm font-bold text-white">Proof of European Residential Address</h4>
                                <span
                                    :class="hasAddressDocument ? 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40' : 'bg-amber-500/15 text-amber-300 border-amber-500/30'"
                                    class="px-2 py-0.5 rounded-full text-[10px] font-bold border uppercase"
                                >
                                    {{ addressFileName ? 'Selected' : (profile.kyc_address_doc_path ? 'On File' : 'Required') }}
                                </span>
                            </div>
                            <p class="text-xs text-slate-400 mt-1 mb-3">Recent Utility bill, Bank statement, or Tenancy agreement within last 3 months</p>
                            <input 
                                type="file" 
                                id="address_doc_file" 
                                @change="handleAddressFile" 
                                accept=".pdf,.jpg,.jpeg,.png"
                                class="hidden" 
                            />
                            <label 
                                for="address_doc_file" 
                                class="inline-block px-4 py-2 rounded-xl text-xs font-bold text-white bg-white/10 hover:bg-white/20 cursor-pointer transition-colors"
                            >
                                {{ addressFileName ? 'Change: ' + addressFileName : (profile.kyc_address_doc_path ? 'Replace Uploaded Proof of Address' : 'Browse Proof of Address') }}
                            </label>
                            <p v-if="form.errors.address_doc" class="text-xs text-rose-400 mt-2 font-semibold">{{ form.errors.address_doc }}</p>
                        </div>
                    </div>

                    <div
                        v-if="!canSubmitKyc"
                        class="p-3.5 rounded-2xl bg-amber-500/10 border border-amber-500/30 text-xs text-amber-200 flex items-center gap-2"
                    >
                        <AlertCircle class="w-4 h-4 text-amber-400 flex-shrink-0" />
                        <span>Upload both required documents above to enable <strong>Submit for Compliance Review</strong>.</span>
                    </div>

                    <div class="pt-4 flex items-center justify-between border-t border-white/[0.08]">
                        <button 
                            type="button" 
                            @click="currentStep = 1" 
                            class="px-5 py-2.5 rounded-xl text-xs font-semibold text-slate-400 hover:text-white"
                        >
                            Back
                        </button>

                        <button 
                            type="button" 
                            @click="submitKyc" 
                            :disabled="form.processing || !canSubmitKyc"
                            class="px-6 py-3.5 rounded-xl font-bold text-sm text-white bg-gradient-to-r from-brand-orange-500 via-orange-500 to-amber-500 hover:from-brand-orange-600 transition-all flex items-center gap-2 shadow-lg shadow-brand-orange-500/25 disabled:opacity-40 disabled:cursor-not-allowed"
                        >
                            <span v-if="!form.processing">Submit for Compliance Review</span>
                            <span v-else>Uploading &amp; Encrypting...</span>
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
                            KYC Status: {{ (profile.kyc_status || 'PENDING_REVIEW').replace(/_/g, ' ') }}
                        </span>
                        <h2 class="text-2xl font-bold text-white font-display">
                            {{
                                profile.kyc_status === 'APPROVED'
                                    ? 'Your Artisan Profile Is KYC-Verified!'
                                    : profile.kyc_status === 'REJECTED'
                                        ? 'Additional Verification Required'
                                        : 'Documents Submitted for Compliance Review'
                            }}
                        </h2>
                        <p v-if="profile.kyc_status === 'REJECTED' && profile.kyc_rejection_reason" class="text-xs sm:text-sm text-rose-300 leading-relaxed">
                            Compliance Note: {{ profile.kyc_rejection_reason }}
                        </p>
                        <p v-else-if="profile.kyc_status === 'APPROVED'" class="text-xs sm:text-sm text-slate-300 leading-relaxed">
                            Congratulations! Your storefront is verified and ready to accept protected bookings.
                        </p>
                        <p v-else class="text-xs sm:text-sm text-slate-300 leading-relaxed">
                            Our Admin Compliance officers are reviewing your Government ID and Proof of European Address (typically 24–48 hours). You can update your details or documents anytime below.
                        </p>
                    </div>

                    <div class="pt-4 flex flex-wrap items-center justify-center gap-3 border-t border-white/[0.08]">
                        <button
                            type="button"
                            @click="currentStep = 1"
                            class="px-5 py-2.5 rounded-xl text-xs font-semibold text-slate-300 hover:text-white bg-white/[0.06] hover:bg-white/[0.12] border border-white/10 transition-colors"
                        >
                            Update Storefront / Resubmit KYC Docs
                        </button>
                        <Link
                            :href="route('artisan.dashboard')"
                            class="px-6 py-2.5 rounded-xl text-xs font-bold text-white bg-gradient-to-r from-brand-teal-600 to-cyan-600 hover:from-brand-teal-700 transition-all inline-flex items-center gap-1.5"
                        >
                            <span>Go to Artisan Studio</span>
                            <ArrowRight class="w-4 h-4" />
                        </Link>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
