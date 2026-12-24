<script setup>
import { ref } from 'vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { useLocale } from '@/composables/useLocale';
import {
    Briefcase,
    Plus,
    Pencil,
    Trash2,
    Clock,
    CheckCircle2,
    PauseCircle,
    ArrowLeft,
    ArrowRight,
    X,
    Images
} from 'lucide-vue-next';

const { t, tCategory } = useLocale();

const props = defineProps({
    services: {
        type: Array,
        default: () => [],
    },
    categories: {
        type: Array,
        default: () => [],
    },
    portfolioItems: {
        type: Array,
        default: () => [],
    },
    profile: {
        type: Object,
        required: true,
    },
});

const modalOpen = ref(false);
const editingService = ref(null);

const form = useForm({
    category_id: props.categories[0]?.id || 1,
    title: '',
    description: '',
    pricing_type: 'FIXED',
    price_amount: 50,
    duration_minutes: 60,
});

const openCreate = () => {
    editingService.value = null;
    form.reset();
    form.category_id = props.categories[0]?.id || 1;
    form.pricing_type = 'FIXED';
    form.price_amount = 50;
    form.duration_minutes = 60;
    form.clearErrors();
    modalOpen.value = true;
};

const openEdit = (service) => {
    editingService.value = service;
    form.category_id = service.category_id;
    form.title = service.title;
    form.description = service.description || '';
    form.pricing_type = service.pricing_type || 'FIXED';
    form.price_amount = service.price_amount;
    form.duration_minutes = service.duration_minutes || 60;
    form.clearErrors();
    modalOpen.value = true;
};

const saveService = () => {
    if (editingService.value) {
        form.put(route('artisan.services.update', editingService.value.id), {
            onSuccess: () => {
                modalOpen.value = false;
            },
        });
    } else {
        form.post(route('artisan.services.store'), {
            onSuccess: () => {
                modalOpen.value = false;
            },
        });
    }
};

const toggleActive = (service) => {
    router.put(route('artisan.services.update', service.id), {
        toggle_active: true,
    });
};

const removeService = (service) => {
    if (!confirm(t('srv_delete_confirm', { title: service.title }))) return;
    router.delete(route('artisan.services.delete', service.id));
};
</script>

<template>
    <Head :title="t('srv_head_title')" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-extrabold text-white font-display">{{ t('srv_title') }}</h1>
                    <p class="text-xs text-slate-400 mt-0.5">{{ t('srv_subtitle', { business: profile.business_name }) }}</p>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <Link :href="route('artisan.dashboard')" class="text-xs font-semibold text-slate-400 hover:text-white inline-flex items-center gap-1.5">
                        <ArrowLeft class="w-3.5 h-3.5" />
                        <span>{{ t('srv_back_dashboard') }}</span>
                    </Link>
                    <button
                        type="button"
                        @click="openCreate"
                        class="px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-gradient-to-r from-brand-orange-500 to-amber-500 hover:from-brand-orange-600 shadow-lg shadow-brand-orange-500/20 inline-flex items-center gap-2"
                    >
                        <Plus class="w-4 h-4" />
                        <span>{{ t('srv_btn_add') }}</span>
                    </button>
                </div>
            </div>
        </template>

        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 pb-20 space-y-6">

            <div v-if="services.length > 0" class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div
                    v-for="srv in services"
                    :key="srv.id"
                    class="p-6 rounded-3xl glass-panel border border-white/10 flex flex-col justify-between space-y-4"
                >
                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-brand-teal-500/15 border border-brand-teal-500/30 text-brand-teal-300">
                                {{ tCategory(srv.category_slug, srv.category_name) }}
                            </span>
                            <span
                                :class="srv.is_active ? 'bg-emerald-500/15 border-emerald-500/30 text-emerald-400' : 'bg-slate-500/15 border-slate-500/30 text-slate-400'"
                                class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border"
                            >
                                {{ srv.is_active ? t('srv_status_active') : t('srv_status_paused') }}
                            </span>
                        </div>
                        <h3 class="text-base font-bold text-white">{{ srv.title }}</h3>
                        <p class="text-xs text-slate-300 leading-relaxed">{{ srv.description || t('srv_no_description') }}</p>
                    </div>

                    <div class="pt-4 border-t border-white/[0.08] flex items-center justify-between gap-3 flex-wrap">
                        <div class="flex items-center gap-3">
                            <span class="text-lg font-extrabold text-white">€{{ srv.price_amount }}</span>
                            <span class="text-[11px] text-slate-400 flex items-center gap-1">
                                <Clock class="w-3.5 h-3.5" />
                                {{ srv.duration }}
                            </span>
                        </div>

                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                @click="toggleActive(srv)"
                                class="p-2 rounded-xl bg-white/[0.05] hover:bg-white/[0.1] text-slate-300 hover:text-white border border-white/10 transition-colors"
                                :title="srv.is_active ? t('srv_pause') : t('srv_activate')"
                            >
                                <PauseCircle v-if="srv.is_active" class="w-4 h-4 text-amber-400" />
                                <CheckCircle2 v-else class="w-4 h-4 text-emerald-400" />
                            </button>
                            <button
                                type="button"
                                @click="openEdit(srv)"
                                class="p-2 rounded-xl bg-white/[0.05] hover:bg-white/[0.1] text-slate-300 hover:text-white border border-white/10 transition-colors"
                                :title="t('srv_edit')"
                            >
                                <Pencil class="w-4 h-4" />
                            </button>
                            <button
                                type="button"
                                @click="removeService(srv)"
                                class="p-2 rounded-xl bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 border border-rose-500/20 transition-colors"
                                :title="t('srv_delete')"
                            >
                                <Trash2 class="w-4 h-4" />
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div v-else class="text-center py-16 rounded-3xl glass-panel border border-white/10 p-8 space-y-3">
                <Briefcase class="w-12 h-12 mx-auto text-slate-500" />
                <h3 class="text-base font-bold text-white">{{ t('srv_empty_title') }}</h3>
                <p class="text-xs text-slate-400 max-w-sm mx-auto">{{ t('srv_empty_desc') }}</p>
            </div>

            <!-- Photos Shortcut Card (Managed inside Edit Business Page) -->
            <div class="p-6 rounded-3xl glass-panel border border-white/10 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-brand-teal-500/15 border border-brand-teal-500/30 flex items-center justify-center text-brand-teal-300 shrink-0">
                        <Images class="w-5 h-5" />
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-white">{{ t('srv_photos_moved_title') }}</h2>
                        <p class="text-xs text-slate-400 mt-0.5">{{ t('srv_photos_moved_desc') }}</p>
                    </div>
                </div>
                <Link
                    :href="route('artisan.business.edit')"
                    class="px-4 py-2.5 rounded-xl text-xs font-bold text-brand-teal-300 hover:text-white bg-brand-teal-600/20 hover:bg-brand-teal-600/30 border border-brand-teal-500/30 inline-flex items-center gap-1.5 whitespace-nowrap self-start sm:self-auto transition-colors"
                >
                    <span>{{ t('edit_business_page') }}</span>
                    <ArrowRight class="w-3.5 h-3.5" />
                </Link>
            </div>
        </div>

        <!-- Add/Edit Service Modal -->
        <div v-if="modalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-md">
            <div class="w-full max-w-lg p-6 sm:p-8 rounded-3xl bg-[#0B1117] border border-white/10 shadow-2xl space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-bold text-white">{{ editingService ? t('srv_modal_edit') : t('srv_modal_add') }}</h3>
                    <button type="button" @click="modalOpen = false" class="text-slate-400 hover:text-white"><X class="w-5 h-5" /></button>
                </div>

                <form @submit.prevent="saveService" class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">{{ t('srv_field_title') }}</label>
                        <input v-model="form.title" type="text" required class="w-full px-3.5 py-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white text-xs" />
                        <p v-if="form.errors.title" class="text-[11px] text-rose-400 mt-1">{{ form.errors.title }}</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-300 mb-1">{{ t('srv_field_category') }}</label>
                            <select v-model="form.category_id" class="w-full px-3 py-2.5 rounded-xl bg-[#111A22] border border-white/10 text-white text-xs">
                                <option v-for="cat in categories" :key="cat.id" :value="cat.id">
                                    {{ tCategory(cat.slug, cat.name) }}
                                </option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-300 mb-1">{{ t('srv_field_pricing_type') }}</label>
                            <select v-model="form.pricing_type" class="w-full px-3 py-2.5 rounded-xl bg-[#111A22] border border-white/10 text-white text-xs">
                                <option value="FIXED">{{ t('srv_type_fixed') }}</option>
                                <option value="HOURLY">{{ t('srv_type_hourly') }}</option>
                                <option value="STARTING_AT">{{ t('srv_type_starting') }}</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-300 mb-1">{{ t('srv_field_price') }}</label>
                            <input v-model.number="form.price_amount" type="number" min="5" required class="w-full px-3.5 py-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white text-xs" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-300 mb-1">{{ t('srv_field_duration') }}</label>
                            <input v-model.number="form.duration_minutes" type="number" min="15" step="15" required class="w-full px-3.5 py-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white text-xs" />
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">{{ t('srv_field_desc') }}</label>
                        <textarea v-model="form.description" rows="3" class="w-full px-3.5 py-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white text-xs"></textarea>
                    </div>

                    <div class="flex justify-end gap-3 pt-2">
                        <button type="button" @click="modalOpen = false" class="px-4 py-2 text-xs font-semibold text-slate-400 hover:text-white">{{ t('srv_btn_cancel') }}</button>
                        <button type="submit" :disabled="form.processing" class="px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-brand-orange-500 hover:bg-brand-orange-600 disabled:opacity-50">
                            {{ t('srv_btn_save') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
