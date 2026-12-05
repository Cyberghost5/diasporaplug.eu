<script setup>
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { useLocale } from '@/composables/useLocale';
import { 
    FileText, 
    Plus, 
    Edit, 
    Trash2, 
    HelpCircle, 
    Megaphone, 
    Sliders, 
    X, 
    Check,
    CheckCircle2
} from 'lucide-vue-next';

const { t } = useLocale();

const props = defineProps({
    contents: {
        type: Array,
        default: () => [],
    },
});

const isModalOpen = ref(false);

const form = useForm({
    id: null,
    type: 'FAQ',
    key: '',
    title: '',
    body: '',
    link_url: '',
    sort_order: 0,
    is_active: true,
});

const openCreateModal = () => {
    form.reset();
    form.id = null;
    form.type = 'FAQ';
    form.is_active = true;
    isModalOpen.value = true;
};

const openEditModal = (item) => {
    form.id = item.id;
    form.type = item.type;
    form.key = item.key || '';
    form.title = item.title;
    form.body = item.body || '';
    form.link_url = item.link_url || '';
    form.sort_order = item.sort_order || 0;
    form.is_active = Boolean(item.is_active);
    isModalOpen.value = true;
};

const submitForm = () => {
    form.post(route('admin.cms.save'), {
        onSuccess: () => {
            isModalOpen.value = false;
            form.reset();
        },
    });
};

const cmsTypeLabel = (type) => {
    const key = `adm_cms_type_${String(type || '').toLowerCase()}`;
    return t(key, type);
};

const deleteItem = (item) => {
    if (confirm(t('adm_cms_confirm_delete', { title: item.title }))) {
        useForm({}).delete(route('admin.cms.delete', item.id));
    }
};
</script>

<template>
    <AdminLayout :title="t('adm_cms_title')">
        <div class="space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h2 class="text-xl font-black text-white font-display flex items-center gap-2">
                        <FileText class="w-5 h-5 text-amber-400" />
                        <span>{{ t('adm_cms_heading') }}</span>
                    </h2>
                    <p class="text-xs text-slate-400 mt-1">
                        {{ t('adm_cms_subtitle') }}
                    </p>
                </div>

                <button
                    type="button"
                    @click="openCreateModal"
                    class="px-4 py-2.5 rounded-2xl bg-amber-500 hover:bg-amber-600 text-[#04080C] font-extrabold text-xs flex items-center gap-2 shadow-lg shadow-amber-500/20 transition-all self-start sm:self-auto"
                >
                    <Plus class="w-4 h-4" />
                    <span>{{ t('adm_cms_create_btn') }}</span>
                </button>
            </div>

            <!-- List of CMS entries -->
            <div class="bg-[#070D12] border border-white/10 rounded-3xl overflow-hidden shadow-2xl">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-white/[0.08] text-slate-400 text-[11px] bg-white/[0.01]">
                                <th class="p-4 font-semibold">{{ t('adm_cms_th_type') }}</th>
                                <th class="p-4 font-semibold">{{ t('adm_cms_th_title') }}</th>
                                <th class="p-4 font-semibold">{{ t('adm_cms_th_summary') }}</th>
                                <th class="p-4 font-semibold">{{ t('adm_cms_th_order') }}</th>
                                <th class="p-4 font-semibold">{{ t('adm_cms_th_status') }}</th>
                                <th class="p-4 font-semibold text-right">{{ t('adm_cms_th_actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/[0.05]">
                            <tr v-if="contents.length === 0">
                                <td colspan="6" class="p-8 text-center text-slate-500">
                                    {{ t('adm_cms_empty') }}
                                </td>
                            </tr>

                            <tr v-for="item in contents" :key="item.id" class="hover:bg-white/[0.02]">
                                <td class="p-4">
                                    <span 
                                        :class="[
                                            'px-2.5 py-0.5 rounded-full text-[10px] font-bold border inline-flex items-center gap-1',
                                            item.type === 'FAQ' ? 'bg-brand-teal-500/15 border-brand-teal-500/30 text-brand-teal-300' :
                                            item.type === 'BANNER' ? 'bg-brand-orange-500/15 border-brand-orange-500/30 text-brand-orange-300' :
                                            'bg-purple-500/15 border-purple-500/30 text-purple-300'
                                        ]"
                                    >
                                        <HelpCircle v-if="item.type === 'FAQ'" class="w-3 h-3" />
                                        <Megaphone v-else-if="item.type === 'BANNER'" class="w-3 h-3" />
                                        <Sliders v-else class="w-3 h-3" />
                                        <span>{{ cmsTypeLabel(item.type) }}</span>
                                    </span>
                                </td>

                                <td class="p-4 font-bold text-white max-w-[240px]">
                                    {{ item.title }}
                                </td>

                                <td class="p-4 text-slate-400 max-w-sm truncate">
                                    {{ item.body || '—' }}
                                </td>

                                <td class="p-4 font-mono text-slate-400">
                                    {{ item.sort_order }}
                                </td>

                                <td class="p-4">
                                    <span 
                                        :class="[
                                            'px-2 py-0.5 rounded-full text-[10px] font-bold',
                                            item.is_active ? 'bg-emerald-500/20 text-emerald-300' : 'bg-slate-700 text-slate-400'
                                        ]"
                                    >
                                        {{ item.is_active ? t('adm_cms_status_active') : t('adm_cms_status_draft') }}
                                    </span>
                                </td>

                                <td class="p-4 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <button
                                            type="button"
                                            @click="openEditModal(item)"
                                            class="p-2 rounded-xl bg-white/[0.05] hover:bg-white/[0.1] text-slate-300 transition-colors"
                                            :title="t('adm_cms_edit_title')"
                                        >
                                            <Edit class="w-4 h-4" />
                                        </button>
                                        <button
                                            type="button"
                                            @click="deleteItem(item)"
                                            class="p-2 rounded-xl bg-rose-600/10 hover:bg-rose-600/20 text-rose-400 border border-rose-500/20 transition-colors"
                                            :title="t('adm_cms_delete_title')"
                                        >
                                            <Trash2 class="w-4 h-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Add / Edit Modal -->
        <div v-if="isModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/85 backdrop-blur-md">
            <div class="w-full max-w-lg p-6 sm:p-8 rounded-3xl bg-[#0B1117] border border-white/10 shadow-2xl space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-black text-white">
                        {{ form.id ? t('adm_cms_modal_edit_title') : t('adm_cms_modal_create_title') }}
                    </h3>
                    <button @click="isModalOpen = false" class="text-slate-400 hover:text-white"><X class="w-5 h-5" /></button>
                </div>

                <form @submit.prevent="submitForm" class="space-y-4 text-xs">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">{{ t('adm_cms_label_type') }}</label>
                            <select v-model="form.type" class="w-full p-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white">
                                <option value="FAQ">{{ t('adm_cms_opt_faq') }}</option>
                                <option value="BANNER">{{ t('adm_cms_opt_banner') }}</option>
                                <option value="SETTING">{{ t('adm_cms_opt_setting') }}</option>
                            </select>
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">{{ t('adm_cms_label_order') }}</label>
                            <input v-model="form.sort_order" type="number" class="w-full p-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white" />
                        </div>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-300 mb-1">{{ t('adm_cms_label_title') }}</label>
                        <input v-model="form.title" type="text" required :placeholder="t('adm_cms_placeholder_title')" class="w-full p-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white" />
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-300 mb-1">{{ t('adm_cms_label_body') }}</label>
                        <textarea v-model="form.body" rows="4" :placeholder="t('adm_cms_placeholder_body')" class="w-full p-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white"></textarea>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-300 mb-1">{{ t('adm_cms_label_link_url') }}</label>
                        <input v-model="form.link_url" type="text" :placeholder="t('adm_cms_placeholder_link_url')" class="w-full p-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white" />
                    </div>

                    <div class="flex items-center gap-2 pt-1">
                        <input type="checkbox" id="isActive" v-model="form.is_active" class="rounded accent-amber-500" />
                        <label for="isActive" class="font-semibold text-slate-200">{{ t('adm_cms_label_active') }}</label>
                    </div>

                    <div class="flex justify-end gap-3 pt-3 border-t border-white/10">
                        <button type="button" @click="isModalOpen = false" class="px-4 py-2 font-semibold text-slate-400 hover:text-white">{{ t('adm_cms_cancel') }}</button>
                        <button type="submit" class="px-5 py-2.5 rounded-xl font-bold text-white bg-amber-500 hover:bg-amber-600 text-[#04080C]">
                            {{ form.id ? t('adm_cms_btn_save') : t('adm_cms_btn_publish') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AdminLayout>
</template>
