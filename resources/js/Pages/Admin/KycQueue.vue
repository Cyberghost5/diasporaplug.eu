<script setup>
import { ref, computed } from 'vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { useLocale } from '@/composables/useLocale';
import { 
    ShieldCheck, 
    ShieldAlert, 
    Check, 
    X, 
    Eye, 
    EyeOff,
    FileText, 
    MapPin, 
    Phone, 
    Mail, 
    Building,
    Calendar,
    ExternalLink,
    Download,
    Maximize2,
    AlertTriangle,
    Camera
} from 'lucide-vue-next';

const { t, tStatus, tCategory } = useLocale();

const props = defineProps({
    artisans: {
        type: Object,
        required: true,
    },
    filterStatus: {
        type: String,
        default: 'ALL',
    },
    counts: {
        type: Object,
        default: () => ({ pending: 0, approved: 0, rejected: 0 }),
    },
});

const inspectorArtisan = ref(null);
const previewDocument = ref(null);
const rejectModalArtisan = ref(null);

const rejectForm = useForm({
    reason: '',
});

const openInspector = (artisan) => {
    inspectorArtisan.value = artisan;
    previewDocument.value = null;
};

const uploadedDocCount = (artisan) => {
    let count = 0;
    if (artisan.kyc_id_document) count += 1;
    if (artisan.kyc_address_document) count += 1;
    return count;
};

const inspectorDocuments = computed(() => {
    if (!inspectorArtisan.value) return [];
    return [
        {
            key: 'id',
            title: t('adm_kyc_doc_id_title'),
            verifiedLabel: t('adm_kyc_doc_id_verified'),
            icon: FileText,
            iconClass: 'text-brand-orange-400',
            doc: inspectorArtisan.value.kyc_id_document,
        },
        {
            key: 'selfie',
            title: t('adm_kyc_doc_addr_title'),
            verifiedLabel: t('adm_kyc_doc_addr_verified'),
            icon: Camera,
            iconClass: 'text-brand-teal-400',
            doc: inspectorArtisan.value.kyc_address_document,
        },
    ];
});

const approveArtisan = (artisan) => {
    if (confirm(t('adm_kyc_confirm_approve', { name: artisan.business_name }))) {
        useForm({}).post(route('admin.kyc.approve', artisan.id), {
            onSuccess: () => {
                if (inspectorArtisan.value?.id === artisan.id) {
                    inspectorArtisan.value = null;
                }
            },
        });
    }
};

const openRejectModal = (artisan) => {
    rejectModalArtisan.value = artisan;
    rejectForm.reason = '';
};

const submitReject = () => {
    if (!rejectModalArtisan.value) return;
    rejectForm.post(route('admin.kyc.reject', rejectModalArtisan.value.id), {
        onSuccess: () => {
            rejectModalArtisan.value = null;
            if (inspectorArtisan.value?.id === rejectModalArtisan.value?.id) {
                inspectorArtisan.value = null;
            }
        },
    });
};

const changeFilter = (status) => {
    router.get(route('admin.kyc'), { status }, {
        preserveState: true,
        preserveScroll: true,
    });
};

const toggleDirectory = (artisan) => {
    const msg = artisan.is_active
        ? t('adm_kyc_confirm_hide_dir', { name: artisan.business_name })
        : t('adm_kyc_confirm_show_dir', { name: artisan.business_name });
    if (confirm(msg)) {
        useForm({}).post(route('admin.kyc.toggle-directory', artisan.id), {
            preserveScroll: true,
        });
    }
};
</script>

<template>
    <AdminLayout :title="t('adm_kyc_title')">
        <div class="space-y-6">
            <!-- Header & Filter Tabs -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h2 class="text-xl font-black text-white font-display flex items-center gap-2">
                        <ShieldCheck class="w-5 h-5 text-amber-400" />
                        <span>{{ t('adm_kyc_heading') }}</span>
                    </h2>
                    <p class="text-xs text-slate-400 mt-1">
                        {{ t('adm_kyc_subtitle') }}
                    </p>
                </div>

                <!-- Status Filter Badges -->
                <div class="flex flex-wrap items-center gap-1.5 bg-[#070D12] p-1 rounded-2xl border border-white/10">
                    <button
                        type="button"
                        @click="changeFilter('ALL')"
                        :class="[
                            'px-3 py-1.5 rounded-xl text-xs font-bold transition-all whitespace-nowrap shrink-0',
                            filterStatus === 'ALL' ? 'bg-white/10 text-white' : 'text-slate-400 hover:text-white'
                        ]"
                    >
                        {{ t('adm_kyc_filter_all') }}
                    </button>
                    <button
                        type="button"
                        @click="changeFilter('PENDING')"
                        :class="[
                            'px-3 py-1.5 rounded-xl text-xs font-bold transition-all inline-flex items-center gap-1.5 whitespace-nowrap shrink-0',
                            filterStatus === 'PENDING' ? 'bg-amber-500/20 text-amber-300 border border-amber-500/30' : 'text-slate-400 hover:text-white'
                        ]"
                    >
                        <span>{{ t('adm_kyc_filter_pending') }}</span>
                        <span class="px-1.5 py-0.2 rounded-full bg-amber-500/30 text-[10px] text-amber-200">{{ counts.pending }}</span>
                    </button>
                    <button
                        type="button"
                        @click="changeFilter('APPROVED')"
                        :class="[
                            'px-3 py-1.5 rounded-xl text-xs font-bold transition-all inline-flex items-center gap-1.5 whitespace-nowrap shrink-0',
                            filterStatus === 'APPROVED' ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30' : 'text-slate-400 hover:text-white'
                        ]"
                    >
                        <span>{{ t('adm_kyc_filter_approved') }}</span>
                        <span class="px-1.5 py-0.2 rounded-full bg-emerald-500/30 text-[10px] text-emerald-200">{{ counts.approved }}</span>
                    </button>
                    <button
                        type="button"
                        @click="changeFilter('REJECTED')"
                        :class="[
                            'px-3 py-1.5 rounded-xl text-xs font-bold transition-all inline-flex items-center gap-1.5 whitespace-nowrap shrink-0',
                            filterStatus === 'REJECTED' ? 'bg-rose-500/20 text-rose-300 border border-rose-500/30' : 'text-slate-400 hover:text-white'
                        ]"
                    >
                        <span>{{ t('adm_kyc_filter_rejected') }}</span>
                        <span class="px-1.5 py-0.2 rounded-full bg-rose-500/30 text-[10px] text-rose-200">{{ counts.rejected }}</span>
                    </button>
                </div>
            </div>

            <!-- Table of Artisans -->
            <div class="bg-[#070D12] border border-white/10 rounded-3xl overflow-hidden shadow-2xl">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-white/[0.08] text-slate-400 text-[11px] bg-white/[0.01]">
                                <th class="p-4 font-semibold">{{ t('adm_kyc_col_artisan') }}</th>
                                <th class="p-4 font-semibold">{{ t('adm_kyc_col_contact') }}</th>
                                <th class="p-4 font-semibold">{{ t('adm_kyc_col_categories') }}</th>
                                <th class="p-4 font-semibold">{{ t('adm_kyc_col_reg_no') }}</th>
                                <th class="p-4 font-semibold">{{ t('adm_kyc_col_documents') }}</th>
                                <th class="p-4 font-semibold">{{ t('adm_kyc_col_status') }}</th>
                                <th class="p-4 font-semibold">{{ t('adm_kyc_col_directory') }}</th>
                                <th class="p-4 font-semibold text-right">{{ t('adm_kyc_col_actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/[0.05]">
                            <tr v-if="artisans.data.length === 0">
                                <td colspan="8" class="p-8 text-center text-slate-500">
                                    {{ t('adm_kyc_empty', { status: filterStatus === 'ALL' ? t('adm_kyc_filter_all') : tStatus(filterStatus) }) }}
                                </td>
                            </tr>

                            <tr v-for="artisan in artisans.data" :key="artisan.id" class="hover:bg-white/[0.02]">
                                <td class="p-4">
                                    <div class="font-bold text-white text-sm">{{ artisan.business_name }}</div>
                                    <div class="text-slate-400 text-[11px] mt-0.5">{{ artisan.owner_name }}</div>
                                </td>

                                <td class="p-4">
                                    <div class="text-white font-medium flex items-center gap-1">
                                        <MapPin class="w-3.5 h-3.5 text-brand-teal-400 flex-shrink-0" />
                                        <span>{{ artisan.city }}, {{ artisan.country }}</span>
                                    </div>
                                    <div class="text-slate-400 text-[11px] mt-0.5">{{ artisan.owner_email }}</div>
                                </td>

                                <td class="p-4">
                                    <div class="flex flex-wrap gap-1.5">
                                        <span 
                                            v-for="cat in artisan.categories" 
                                            :key="cat"
                                            class="px-2.5 py-0.5 rounded-md bg-white/[0.04] border border-white/5 text-[10px] text-slate-300 whitespace-nowrap"
                                        >
                                            {{ tCategory(cat) }}
                                        </span>
                                    </div>
                                </td>

                                <td class="p-4 font-mono text-slate-300 whitespace-nowrap">
                                    {{ artisan.business_registration_number || t('adm_kyc_na_sole_trader') }}
                                </td>

                                <td class="p-4">
                                    <button
                                        type="button"
                                        @click="openInspector(artisan)"
                                        class="px-3 py-1.5 rounded-xl bg-white/[0.05] hover:bg-white/[0.1] text-brand-cyan-400 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors whitespace-nowrap shrink-0"
                                    >
                                        <Eye class="w-3.5 h-3.5 shrink-0" />
                                        <span>{{ t('adm_kyc_inspect_files', { count: uploadedDocCount(artisan) }) }}</span>
                                    </button>
                                </td>

                                <td class="p-4">
                                    <span 
                                        :class="[
                                            'px-2.5 py-0.5 rounded-full text-[10px] font-bold border inline-block whitespace-nowrap',
                                            artisan.kyc_status === 'APPROVED' ? 'bg-emerald-500/15 border-emerald-500/30 text-emerald-300' :
                                            artisan.kyc_status === 'PENDING' ? 'bg-amber-500/15 border-amber-500/30 text-amber-300' :
                                            artisan.kyc_status === 'REJECTED' ? 'bg-rose-500/15 border-rose-500/30 text-rose-300' :
                                            'bg-white/10 text-slate-300'
                                        ]"
                                    >
                                        {{ tStatus(artisan.kyc_status) }}
                                    </span>
                                </td>

                                <td class="p-4">
                                    <span
                                        v-if="artisan.kyc_status === 'APPROVED' && artisan.is_active && !artisan.is_suspended"
                                        class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border bg-brand-teal-500/15 border-brand-teal-500/30 text-brand-teal-300 inline-flex items-center gap-1 whitespace-nowrap"
                                    >
                                        {{ t('adm_kyc_dir_listed') }}
                                    </span>
                                    <span
                                        v-else-if="!artisan.is_active"
                                        class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border bg-rose-500/15 border-rose-500/30 text-rose-300 inline-flex items-center gap-1 whitespace-nowrap"
                                    >
                                        {{ t('adm_kyc_dir_hidden') }}
                                    </span>
                                    <span
                                        v-else
                                        class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border bg-white/10 border-white/10 text-slate-400 inline-flex items-center gap-1 whitespace-nowrap"
                                    >
                                        {{ t('adm_kyc_dir_unverified') }}
                                    </span>
                                </td>

                                <td class="p-4 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <button
                                            type="button"
                                            @click="toggleDirectory(artisan)"
                                            :class="[
                                                'px-2.5 py-1.5 rounded-xl text-[11px] font-semibold border transition-colors inline-flex items-center gap-1 whitespace-nowrap shrink-0',
                                                artisan.is_active
                                                    ? 'bg-white/[0.05] hover:bg-rose-500/15 border-white/10 hover:border-rose-500/30 text-slate-300 hover:text-rose-300'
                                                    : 'bg-brand-teal-500/15 hover:bg-brand-teal-500/25 border-brand-teal-500/30 text-brand-teal-300'
                                            ]"
                                            :title="artisan.is_active ? t('adm_kyc_hide_dir_title') : t('adm_kyc_show_dir_title')"
                                        >
                                            <EyeOff v-if="artisan.is_active" class="w-3.5 h-3.5 shrink-0" />
                                            <Eye v-else class="w-3.5 h-3.5 shrink-0" />
                                            <span>{{ artisan.is_active ? t('adm_kyc_hide_dir_btn') : t('adm_kyc_show_dir_btn') }}</span>
                                        </button>

                                        <button
                                            v-if="artisan.kyc_status !== 'APPROVED'"
                                            type="button"
                                            @click="approveArtisan(artisan)"
                                            class="p-2 rounded-xl bg-emerald-600/20 hover:bg-emerald-600/30 border border-emerald-500/40 text-emerald-400 transition-colors"
                                            :title="t('adm_kyc_approve_title')"
                                        >
                                            <Check class="w-4 h-4" />
                                        </button>

                                        <button
                                            v-if="artisan.kyc_status !== 'REJECTED'"
                                            type="button"
                                            @click="openRejectModal(artisan)"
                                            class="p-2 rounded-xl bg-rose-600/20 hover:bg-rose-600/30 border border-rose-500/40 text-rose-400 transition-colors"
                                            :title="t('adm_kyc_reject_title')"
                                        >
                                            <X class="w-4 h-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Document Inspector Modal -->
        <div v-if="inspectorArtisan" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/85 backdrop-blur-md">
            <div class="w-full max-w-4xl max-h-[90vh] overflow-y-auto p-6 sm:p-8 rounded-3xl bg-[#0B1117] border border-white/10 shadow-2xl space-y-6">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-lg font-black text-white">{{ t('adm_kyc_dossier_title') }}</h3>
                        <p class="text-xs text-slate-400">{{ inspectorArtisan.business_name }} &bull; {{ inspectorArtisan.owner_name }}</p>
                    </div>
                    <button @click="inspectorArtisan = null" class="text-slate-400 hover:text-white p-1 rounded-lg hover:bg-white/[0.05]">
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div
                        v-for="item in inspectorDocuments"
                        :key="item.key"
                        class="p-4 rounded-2xl bg-white/[0.03] border border-white/10 space-y-3 flex flex-col"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-white flex items-center gap-1.5">
                                <component :is="item.icon" :class="['w-4 h-4', item.iconClass]" />
                                <span>{{ item.title }}</span>
                            </span>
                            <span
                                v-if="item.doc"
                                class="px-2 py-0.5 rounded-md bg-white/[0.06] border border-white/10 text-[10px] font-bold uppercase text-slate-300"
                            >
                                {{ item.doc.extension || t('adm_kyc_file_fallback') }}
                            </span>
                        </div>

                        <!-- Uploaded & Available Preview -->
                        <template v-if="item.doc && item.doc.exists">
                            <div class="relative h-64 rounded-xl bg-black/50 border border-white/10 overflow-hidden flex items-center justify-center group">
                                <img
                                    v-if="item.doc.is_image"
                                    :src="item.doc.view_url"
                                    :alt="item.title"
                                    @click="previewDocument = item"
                                    class="w-full h-full object-contain cursor-zoom-in"
                                />
                                <iframe
                                    v-else-if="item.doc.is_pdf"
                                    :src="item.doc.view_url"
                                    :title="item.title"
                                    class="w-full h-full bg-white"
                                />
                                <div v-else class="text-center p-4">
                                    <FileText class="w-8 h-8 text-slate-400 mx-auto mb-1" />
                                    <span class="text-[11px] text-slate-300 font-mono break-all">{{ item.doc.name }}</span>
                                </div>
                            </div>

                            <div class="flex items-center justify-between gap-2 text-[11px] text-slate-400">
                                <span class="font-mono truncate" :title="item.doc.name">{{ item.doc.name }}</span>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 pt-1 mt-auto">
                                <button
                                    type="button"
                                    @click="previewDocument = item"
                                    class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-white/[0.06] hover:bg-white/[0.12] border border-white/10 text-xs font-semibold text-white transition-colors"
                                >
                                    <Maximize2 class="w-3.5 h-3.5 text-brand-cyan-400" />
                                    <span>{{ t('adm_kyc_view_large') }}</span>
                                </button>
                                <a
                                    :href="item.doc.view_url"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-white/[0.06] hover:bg-white/[0.12] border border-white/10 text-xs font-semibold text-slate-200 transition-colors"
                                    :title="t('adm_kyc_open_new_tab_title')"
                                >
                                    <ExternalLink class="w-3.5 h-3.5" />
                                    <span>{{ t('adm_kyc_open_tab') }}</span>
                                </a>
                                <a
                                    :href="item.doc.download_url"
                                    class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-brand-teal-600/25 hover:bg-brand-teal-600/40 border border-brand-teal-500/40 text-xs font-bold text-brand-teal-200 transition-colors"
                                >
                                    <Download class="w-3.5 h-3.5" />
                                    <span>{{ t('adm_kyc_download') }}</span>
                                </a>
                            </div>

                            <div class="text-[10px] text-emerald-400 font-semibold flex items-center gap-1">
                                <ShieldCheck class="w-3.5 h-3.5" />
                                <span>{{ item.verifiedLabel }}</span>
                            </div>
                        </template>

                        <!-- Path stored in DB but file missing from storage -->
                        <template v-else-if="item.doc && !item.doc.exists">
                            <div class="h-44 rounded-xl bg-amber-500/5 border border-dashed border-amber-500/30 flex flex-col items-center justify-center p-4 text-center">
                                <AlertTriangle class="w-7 h-7 text-amber-400 mb-2" />
                                <span class="text-xs font-semibold text-amber-300">{{ t('adm_kyc_file_missing') }}</span>
                                <span class="text-[11px] text-slate-400 font-mono truncate max-w-full mt-1">
                                    {{ item.doc.name }}
                                </span>
                            </div>
                        </template>

                        <!-- Not uploaded yet -->
                        <template v-else>
                            <div class="h-44 rounded-xl bg-black/40 border border-dashed border-white/10 flex flex-col items-center justify-center p-4 text-center">
                                <component :is="item.icon" class="w-8 h-8 text-slate-600 mb-1" />
                                <span class="text-xs text-slate-400 font-medium">{{ t('adm_kyc_no_doc') }}</span>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- Registration & Compliance Meta -->
                <div class="p-4 rounded-2xl bg-white/[0.02] border border-white/5 text-xs space-y-1.5 text-slate-300">
                    <div><strong>{{ t('adm_kyc_city_country') }}:</strong> {{ inspectorArtisan.city }}, {{ inspectorArtisan.country }}</div>
                    <div><strong>{{ t('adm_kyc_tax_reg') }}:</strong> {{ inspectorArtisan.business_registration_number || t('adm_kyc_sole_proprietor') }}</div>
                    <div><strong>{{ t('adm_kyc_current_status') }}:</strong> {{ tStatus(inspectorArtisan.kyc_status) }}</div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-2 border-t border-white/10">
                    <button
                        type="button"
                        @click="inspectorArtisan = null"
                        class="px-4 py-2 text-xs font-semibold text-slate-400 hover:text-white"
                    >
                        {{ t('adm_kyc_close') }}
                    </button>
                    <button
                        v-if="inspectorArtisan.kyc_status !== 'REJECTED'"
                        type="button"
                        @click="openRejectModal(inspectorArtisan)"
                        class="px-4 py-2 rounded-xl text-xs font-semibold text-rose-300 bg-rose-500/10 hover:bg-rose-500/20 border border-rose-500/30"
                    >
                        {{ t('adm_kyc_reject_btn') }}
                    </button>
                    <button
                        v-if="inspectorArtisan.kyc_status !== 'APPROVED'"
                        type="button"
                        @click="approveArtisan(inspectorArtisan)"
                        class="px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-lg shadow-emerald-600/20"
                    >
                        {{ t('adm_kyc_approve_btn') }}
                    </button>
                </div>
            </div>
        </div>

        <!-- Full-Screen Document Preview Modal -->
        <div v-if="previewDocument && previewDocument.doc" class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-black/90 backdrop-blur-md">
            <div class="w-full max-w-5xl h-[88vh] flex flex-col rounded-3xl bg-[#0B1117] border border-white/10 shadow-2xl overflow-hidden">
                <div class="flex items-center justify-between gap-4 px-6 py-4 border-b border-white/10 bg-[#070D12]">
                    <div class="min-w-0">
                        <h4 class="text-sm font-bold text-white truncate">{{ previewDocument.title }}</h4>
                        <p class="text-[11px] text-slate-400 font-mono truncate">{{ previewDocument.doc.name }}</p>
                    </div>
                    <div class="flex items-center gap-2 flex-shrink-0">
                        <a
                            :href="previewDocument.doc.view_url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-white/[0.06] hover:bg-white/[0.12] border border-white/10 text-xs font-semibold text-slate-200 transition-colors"
                        >
                            <ExternalLink class="w-3.5 h-3.5" />
                            <span>{{ t('adm_kyc_open_new_tab') }}</span>
                        </a>
                        <a
                            :href="previewDocument.doc.download_url"
                            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-brand-teal-600/30 hover:bg-brand-teal-600/45 border border-brand-teal-500/40 text-xs font-bold text-brand-teal-200 transition-colors"
                        >
                            <Download class="w-3.5 h-3.5" />
                            <span>{{ t('adm_kyc_download') }}</span>
                        </a>
                        <button
                            type="button"
                            @click="previewDocument = null"
                            class="p-2 rounded-xl text-slate-400 hover:text-white hover:bg-white/[0.06]"
                        >
                            <X class="w-5 h-5" />
                        </button>
                    </div>
                </div>

                <div class="flex-1 bg-black/60 flex items-center justify-center p-4 overflow-auto">
                    <img
                        v-if="previewDocument.doc.is_image"
                        :src="previewDocument.doc.view_url"
                        :alt="previewDocument.title"
                        class="max-w-full max-h-full object-contain rounded-xl shadow-2xl"
                    />
                    <iframe
                        v-else-if="previewDocument.doc.is_pdf"
                        :src="previewDocument.doc.view_url"
                        :title="previewDocument.title"
                        class="w-full h-full rounded-xl bg-white"
                    />
                    <div v-else class="text-center space-y-3">
                        <FileText class="w-12 h-12 text-slate-400 mx-auto" />
                        <p class="text-xs text-slate-300">{{ t('adm_kyc_preview_unavailable') }}</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Reject Modal -->
        <div v-if="rejectModalArtisan" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/85 backdrop-blur-md">
            <div class="w-full max-w-md p-6 rounded-3xl bg-[#0B1117] border border-white/10 shadow-2xl space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-bold text-white">{{ t('adm_kyc_reject_modal_title') }}</h3>
                    <button @click="rejectModalArtisan = null" class="text-slate-400 hover:text-white"><X class="w-5 h-5" /></button>
                </div>
                <p class="text-xs text-slate-300">
                    {{ t('adm_kyc_reject_confirm', { name: rejectModalArtisan.business_name }) }}
                </p>

                <form @submit.prevent="submitReject" class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">{{ t('adm_kyc_reject_reason_label') }}</label>
                        <textarea
                            v-model="rejectForm.reason"
                            rows="3"
                            :placeholder="t('adm_kyc_reject_reason_placeholder')"
                            class="w-full p-3 rounded-xl bg-white/[0.04] border border-white/10 text-xs text-white placeholder-slate-500"
                        ></textarea>
                    </div>

                    <div class="flex justify-end gap-2">
                        <button type="button" @click="rejectModalArtisan = null" class="px-4 py-2 text-xs text-slate-400 hover:text-white">{{ t('adm_kyc_cancel') }}</button>
                        <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-rose-600 hover:bg-rose-700">{{ t('adm_kyc_confirm_reject') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </AdminLayout>
</template>
