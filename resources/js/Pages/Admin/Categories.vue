<script setup>
import { ref, computed } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import {
    Layers,
    Plus,
    Edit,
    Trash2,
    Search,
    CheckCircle2,
    EyeOff,
    X,
    Check,
    Sparkles
} from 'lucide-vue-next';

const props = defineProps({
    categories: {
        type: Array,
        default: () => [],
    },
});

const ICON_OPTIONS = [
    'Sparkles',
    'Utensils',
    'Scissors',
    'Shirt',
    'Truck',
    'Hammer',
    'Heart',
    'Music',
    'Car',
    'Home',
    'Briefcase',
    'Camera',
    'Palette',
    'Wrench',
];

const searchQuery = ref('');
const statusFilter = ref('ALL');
const isModalOpen = ref(false);
const editingCategory = ref(null);
const slugManuallyEdited = ref(false);

const form = useForm({
    name: '',
    slug: '',
    tagline: '',
    icon: 'Sparkles',
    description: '',
    sort_order: 0,
    starting_price: 25,
    is_active: true,
});

const filteredCategories = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();

    return props.categories.filter((cat) => {
        if (statusFilter.value === 'ACTIVE' && !cat.is_active) return false;
        if (statusFilter.value === 'HIDDEN' && cat.is_active) return false;

        if (!q) return true;
        return (
            cat.name.toLowerCase().includes(q) ||
            cat.slug.toLowerCase().includes(q) ||
            (cat.tagline && cat.tagline.toLowerCase().includes(q))
        );
    });
});

const summaryStats = computed(() => ({
    total: props.categories.length,
    active: props.categories.filter((c) => c.is_active).length,
    hidden: props.categories.filter((c) => !c.is_active).length,
    services: props.categories.reduce((acc, c) => acc + (c.services_count || 0), 0),
}));

const slugify = (val) =>
    String(val || '')
        .toLowerCase()
        .trim()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '');

const handleNameInput = () => {
    if (!editingCategory.value && !slugManuallyEdited.value) {
        form.slug = slugify(form.name);
    }
};

const openCreateModal = () => {
    editingCategory.value = null;
    slugManuallyEdited.value = false;
    form.reset();
    form.clearErrors();
    form.icon = 'Sparkles';
    form.starting_price = 25;
    form.sort_order = props.categories.length;
    form.is_active = true;
    isModalOpen.value = true;
};

const openEditModal = (cat) => {
    editingCategory.value = cat;
    slugManuallyEdited.value = true;
    form.clearErrors();
    form.name = cat.name;
    form.slug = cat.slug;
    form.tagline = cat.tagline || '';
    form.icon = cat.icon || 'Sparkles';
    form.description = cat.description || '';
    form.sort_order = cat.sort_order ?? 0;
    form.starting_price = cat.starting_price ?? 25;
    form.is_active = Boolean(cat.is_active);
    isModalOpen.value = true;
};

const submitForm = () => {
    if (editingCategory.value) {
        form.put(route('admin.categories.update', editingCategory.value.id), {
            preserveScroll: true,
            onSuccess: () => {
                isModalOpen.value = false;
                editingCategory.value = null;
            },
        });
        return;
    }

    form.post(route('admin.categories.store'), {
        preserveScroll: true,
        onSuccess: () => {
            isModalOpen.value = false;
            form.reset();
        },
    });
};

const toggleStatus = (cat) => {
    router.post(route('admin.categories.toggle', cat.id), {}, {
        preserveScroll: true,
    });
};

const deleteCategory = (cat) => {
    const warning = cat.services_count > 0
        ? `Delete "${cat.name}"? Warning: ${cat.services_count} artisan service(s) linked to this category will also be removed.`
        : `Are you sure you want to delete the category "${cat.name}"?`;

    if (confirm(warning)) {
        router.delete(route('admin.categories.delete', cat.id), {
            preserveScroll: true,
        });
    }
};
</script>

<template>
    <AdminLayout title="Artisan Categories">
        <div class="space-y-6">
            <!-- Header -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h2 class="text-xl font-black text-white font-display flex items-center gap-2">
                        <Layers class="w-5 h-5 text-amber-400" />
                        <span>Artisan Service Categories</span>
                    </h2>
                    <p class="text-xs text-slate-400 mt-1">
                        Add, edit, reorder, hide, or remove marketplace categories available to artisans during onboarding and directory search.
                    </p>
                </div>

                <button
                    type="button"
                    @click="openCreateModal"
                    class="px-4 py-2.5 rounded-xl bg-gradient-to-r from-brand-orange-500 to-amber-500 hover:from-brand-orange-600 text-xs font-bold text-white shadow-lg shadow-brand-orange-500/20 flex items-center gap-1.5 self-start sm:self-auto"
                >
                    <Plus class="w-4 h-4" />
                    <span>Add Category</span>
                </button>
            </div>

            <!-- Summary Cards -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                <div class="p-4 rounded-2xl bg-[#070D12] border border-white/10">
                    <span class="text-[11px] text-slate-400 block">Total Categories</span>
                    <span class="text-xl font-black text-white mt-1 block">{{ summaryStats.total }}</span>
                </div>
                <div class="p-4 rounded-2xl bg-[#070D12] border border-white/10">
                    <span class="text-[11px] text-slate-400 block">Active on Directory</span>
                    <span class="text-xl font-black text-emerald-400 mt-1 block">{{ summaryStats.active }}</span>
                </div>
                <div class="p-4 rounded-2xl bg-[#070D12] border border-white/10">
                    <span class="text-[11px] text-slate-400 block">Hidden</span>
                    <span class="text-xl font-black text-slate-300 mt-1 block">{{ summaryStats.hidden }}</span>
                </div>
                <div class="p-4 rounded-2xl bg-[#070D12] border border-white/10">
                    <span class="text-[11px] text-slate-400 block">Linked Services</span>
                    <span class="text-xl font-black text-brand-cyan-400 mt-1 block">{{ summaryStats.services }}</span>
                </div>
            </div>

            <!-- Search & Filter Bar -->
            <div class="p-4 rounded-2xl bg-[#070D12] border border-white/10 flex flex-col sm:flex-row items-center gap-4">
                <div class="relative flex-1 w-full">
                    <Search class="w-4 h-4 text-slate-500 absolute left-3.5 top-3" />
                    <input
                        v-model="searchQuery"
                        type="text"
                        placeholder="Search categories by name, slug, or tagline..."
                        class="w-full pl-10 pr-4 py-2 bg-white/[0.04] border border-white/10 rounded-xl text-xs text-white placeholder-slate-500 focus:outline-none focus:border-amber-500"
                    />
                </div>

                <div class="flex items-center gap-1 bg-white/[0.03] p-1 rounded-xl border border-white/10 w-full sm:w-auto">
                    <button
                        v-for="tab in ['ALL', 'ACTIVE', 'HIDDEN']"
                        :key="tab"
                        type="button"
                        @click="statusFilter = tab"
                        :class="[
                            'px-3 py-1.5 rounded-lg text-xs font-bold transition-colors flex-1 sm:flex-none',
                            statusFilter === tab ? 'bg-amber-500/20 text-amber-300' : 'text-slate-400 hover:text-white'
                        ]"
                    >
                        {{ tab === 'ALL' ? 'All' : tab === 'ACTIVE' ? 'Active' : 'Hidden' }}
                    </button>
                </div>
            </div>

            <!-- Categories Table -->
            <div class="bg-[#070D12] border border-white/10 rounded-3xl overflow-hidden shadow-2xl">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-white/[0.08] text-slate-400 text-[11px] bg-white/[0.01]">
                                <th class="p-4 font-semibold">Category</th>
                                <th class="p-4 font-semibold">Slug &amp; Icon</th>
                                <th class="p-4 font-semibold">Starting Price</th>
                                <th class="p-4 font-semibold">Sort</th>
                                <th class="p-4 font-semibold">Services</th>
                                <th class="p-4 font-semibold">Status</th>
                                <th class="p-4 font-semibold text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/[0.05]">
                            <tr v-if="filteredCategories.length === 0">
                                <td colspan="7" class="p-8 text-center text-slate-500">
                                    No categories match your search filter.
                                </td>
                            </tr>

                            <tr v-for="cat in filteredCategories" :key="cat.id" class="hover:bg-white/[0.02]">
                                <td class="p-4">
                                    <div class="font-bold text-white text-sm">{{ cat.name }}</div>
                                    <div v-if="cat.tagline" class="text-[11px] text-slate-400 mt-0.5 max-w-xs truncate">
                                        {{ cat.tagline }}
                                    </div>
                                </td>

                                <td class="p-4">
                                    <div class="font-mono text-[11px] text-brand-teal-300">{{ cat.slug }}</div>
                                    <div class="text-[10px] text-slate-500 mt-0.5 flex items-center gap-1">
                                        <Sparkles class="w-3 h-3" />
                                        <span>{{ cat.icon }}</span>
                                    </div>
                                </td>

                                <td class="p-4 font-bold text-white">
                                    &euro;{{ cat.starting_price }}
                                </td>

                                <td class="p-4 font-mono text-slate-300">
                                    #{{ cat.sort_order }}
                                </td>

                                <td class="p-4">
                                    <span class="px-2 py-0.5 rounded-md bg-white/[0.05] border border-white/10 text-[11px] font-semibold text-slate-200">
                                        {{ cat.services_count }}
                                    </span>
                                </td>

                                <td class="p-4">
                                    <button
                                        type="button"
                                        @click="toggleStatus(cat)"
                                        :title="cat.is_active ? 'Click to hide category' : 'Click to activate category'"
                                        :class="[
                                            'px-2.5 py-1 rounded-full text-[10px] font-bold border inline-flex items-center gap-1 transition-colors',
                                            cat.is_active
                                                ? 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30 hover:bg-emerald-500/25'
                                                : 'bg-slate-700/30 text-slate-400 border-slate-600/40 hover:bg-slate-700/50'
                                        ]"
                                    >
                                        <CheckCircle2 v-if="cat.is_active" class="w-3 h-3" />
                                        <EyeOff v-else class="w-3 h-3" />
                                        <span>{{ cat.is_active ? 'Active' : 'Hidden' }}</span>
                                    </button>
                                </td>

                                <td class="p-4 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <button
                                            type="button"
                                            @click="openEditModal(cat)"
                                            class="p-2 rounded-xl bg-white/[0.05] hover:bg-white/[0.1] text-slate-200 transition-colors"
                                            title="Edit Category"
                                        >
                                            <Edit class="w-3.5 h-3.5" />
                                        </button>
                                        <button
                                            type="button"
                                            @click="deleteCategory(cat)"
                                            class="p-2 rounded-xl bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 transition-colors"
                                            title="Delete Category"
                                        >
                                            <Trash2 class="w-3.5 h-3.5" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Create / Edit Modal -->
        <div v-if="isModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/85 backdrop-blur-md">
            <div class="w-full max-w-xl max-h-[90vh] overflow-y-auto p-6 sm:p-8 rounded-3xl bg-[#0B1117] border border-white/10 shadow-2xl space-y-5">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-black text-white">
                        {{ editingCategory ? `Edit Category: ${editingCategory.name}` : 'Create Artisan Category' }}
                    </h3>
                    <button type="button" @click="isModalOpen = false" class="text-slate-400 hover:text-white">
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <form @submit.prevent="submitForm" class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-300 mb-1">Category Name *</label>
                            <input
                                v-model="form.name"
                                @input="handleNameInput"
                                type="text"
                                required
                                placeholder="e.g. Native Cooks & Caterers"
                                class="w-full p-2.5 rounded-xl bg-[#070D12] border border-white/10 text-xs text-white focus:border-amber-500 focus:outline-none"
                            />
                            <p v-if="form.errors.name" class="text-[11px] text-rose-400 mt-1">{{ form.errors.name }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-300 mb-1">URL Slug</label>
                            <input
                                v-model="form.slug"
                                @input="slugManuallyEdited = true"
                                type="text"
                                placeholder="auto-generated-from-name"
                                class="w-full p-2.5 rounded-xl bg-[#070D12] border border-white/10 text-xs font-mono text-white focus:border-amber-500 focus:outline-none"
                            />
                            <p v-if="form.errors.slug" class="text-[11px] text-rose-400 mt-1">{{ form.errors.slug }}</p>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">Tagline</label>
                        <input
                            v-model="form.tagline"
                            type="text"
                            placeholder="e.g. Jollof, Ndolé, Suya & bespoke party catering"
                            class="w-full p-2.5 rounded-xl bg-[#070D12] border border-white/10 text-xs text-white focus:border-amber-500 focus:outline-none"
                        />
                        <p v-if="form.errors.tagline" class="text-[11px] text-rose-400 mt-1">{{ form.errors.tagline }}</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-300 mb-1">Icon</label>
                            <select
                                v-model="form.icon"
                                class="w-full p-2.5 rounded-xl bg-[#070D12] border border-white/10 text-xs text-white focus:border-amber-500 focus:outline-none"
                            >
                                <option v-for="iconName in ICON_OPTIONS" :key="iconName" :value="iconName">
                                    {{ iconName }}
                                </option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-300 mb-1">Starting Price (&euro;)</label>
                            <input
                                v-model.number="form.starting_price"
                                type="number"
                                min="0"
                                class="w-full p-2.5 rounded-xl bg-[#070D12] border border-white/10 text-xs text-white focus:border-amber-500 focus:outline-none"
                            />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-300 mb-1">Sort Order</label>
                            <input
                                v-model.number="form.sort_order"
                                type="number"
                                min="0"
                                class="w-full p-2.5 rounded-xl bg-[#070D12] border border-white/10 text-xs text-white focus:border-amber-500 focus:outline-none"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">Description</label>
                        <textarea
                            v-model="form.description"
                            rows="3"
                            placeholder="Detailed overview of services under this artisan category..."
                            class="w-full p-3 rounded-xl bg-[#070D12] border border-white/10 text-xs text-white focus:border-amber-500 focus:outline-none"
                        ></textarea>
                    </div>

                    <div class="flex items-center gap-2.5">
                        <input id="cat_active" type="checkbox" v-model="form.is_active" class="rounded text-amber-500 bg-[#070D12] border-white/20" />
                        <label for="cat_active" class="text-xs text-slate-300">Active &amp; visible to artisans and customers</label>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-white/10">
                        <button
                            type="button"
                            @click="isModalOpen = false"
                            class="px-4 py-2 text-xs font-semibold text-slate-400 hover:text-white"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="px-5 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-xs font-bold text-white flex items-center gap-1.5 disabled:opacity-50"
                        >
                            <Check class="w-3.5 h-3.5" />
                            <span>{{ editingCategory ? 'Update Category' : 'Create Category' }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AdminLayout>
</template>
