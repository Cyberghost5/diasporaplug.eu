<script setup>
import { ref, computed } from 'vue';
import { useForm, router, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { useLocale } from '@/composables/useLocale';
import {
    KeyRound,
    ShieldCheck,
    UserPlus,
    Plus,
    Edit,
    Trash2,
    X,
    Check,
    Users,
    Lock,
    CheckCircle2,
    AlertCircle
} from 'lucide-vue-next';

const { t } = useLocale();

const props = defineProps({
    roles: {
        type: Array,
        default: () => [],
    },
    admins: {
        type: Array,
        default: () => [],
    },
    availablePermissions: {
        type: Array,
        default: () => [],
    },
});

const page = usePage();
const activeTab = ref('roles'); // 'roles' | 'admins'

const isRoleModalOpen = ref(false);
const editingRole = ref(null);

const isAdminModalOpen = ref(false);
const editingAdmin = ref(null);

const roleForm = useForm({
    name: '',
    description: '',
    permissions: ['view_dashboard'],
    is_super_admin: false,
    is_active: true,
});

const adminForm = useForm({
    name: '',
    email: '',
    phone: '',
    password: '',
    admin_role_id: '',
    is_suspended: false,
});

const rolePresets = computed(() => [
    {
        key: 'kyc',
        label: t('adm_role_preset_kyc_label'),
        name: t('adm_role_preset_kyc_name'),
        description: t('adm_role_preset_kyc_desc'),
        permissions: ['view_dashboard', 'manage_kyc'],
        is_super_admin: false,
    },
    {
        key: 'dispute',
        label: t('adm_role_preset_dispute_label'),
        name: t('adm_role_preset_dispute_name'),
        description: t('adm_role_preset_dispute_desc'),
        permissions: ['view_dashboard', 'manage_disputes', 'manage_users'],
        is_super_admin: false,
    },
    {
        key: 'cms',
        label: t('adm_role_preset_cms_label'),
        name: t('adm_role_preset_cms_name'),
        description: t('adm_role_preset_cms_desc'),
        permissions: ['view_dashboard', 'manage_categories', 'manage_cms'],
        is_super_admin: false,
    },
    {
        key: 'finance',
        label: t('adm_role_preset_finance_label'),
        name: t('adm_role_preset_finance_name'),
        description: t('adm_role_preset_finance_desc'),
        permissions: ['view_dashboard', 'manage_users', 'manage_settings'],
        is_super_admin: false,
    },
]);

const permissionLabel = (key) => {
    const found = props.availablePermissions.find((p) => p.key === key);
    return t(`adm_role_perm_${key}_label`, found ? found.label : key);
};

const permissionDescription = (perm) => {
    return t(`adm_role_perm_${perm.key}_desc`, perm.description);
};

const applyPreset = (preset) => {
    if (!editingRole.value && !roleForm.name.trim()) {
        roleForm.name = preset.name;
    }
    if (!roleForm.description.trim()) {
        roleForm.description = preset.description;
    }
    roleForm.permissions = [...preset.permissions];
    roleForm.is_super_admin = preset.is_super_admin;
};

const openCreateRole = () => {
    editingRole.value = null;
    roleForm.reset();
    roleForm.clearErrors();
    roleForm.permissions = ['view_dashboard'];
    roleForm.is_super_admin = false;
    roleForm.is_active = true;
    isRoleModalOpen.value = true;
};

const openEditRole = (role) => {
    editingRole.value = role;
    roleForm.clearErrors();
    roleForm.name = role.name;
    roleForm.description = role.description || '';
    roleForm.permissions = [...(role.permissions || [])];
    roleForm.is_super_admin = Boolean(role.is_super_admin);
    roleForm.is_active = Boolean(role.is_active);
    isRoleModalOpen.value = true;
};

const togglePermission = (key) => {
    const idx = roleForm.permissions.indexOf(key);
    if (idx === -1) {
        roleForm.permissions.push(key);
    } else {
        roleForm.permissions.splice(idx, 1);
    }
};

const submitRole = () => {
    if (editingRole.value) {
        roleForm.put(route('admin.roles.update', editingRole.value.id), {
            preserveScroll: true,
            onSuccess: () => {
                isRoleModalOpen.value = false;
                editingRole.value = null;
            },
        });
        return;
    }

    roleForm.post(route('admin.roles.store'), {
        preserveScroll: true,
        onSuccess: () => {
            isRoleModalOpen.value = false;
            roleForm.reset();
        },
    });
};

const deleteRole = (role) => {
    if (confirm(t('adm_role_confirm_delete_role', { name: role.name }))) {
        router.delete(route('admin.roles.delete', role.id), { preserveScroll: true });
    }
};

const openCreateAdmin = () => {
    editingAdmin.value = null;
    adminForm.reset();
    adminForm.clearErrors();
    adminForm.admin_role_id = props.roles.length > 0 ? props.roles[0].id : '';
    adminForm.is_suspended = false;
    isAdminModalOpen.value = true;
};

const openEditAdmin = (admin) => {
    editingAdmin.value = admin;
    adminForm.clearErrors();
    adminForm.name = admin.name;
    adminForm.email = admin.email;
    adminForm.phone = admin.phone || '';
    adminForm.password = '';
    adminForm.admin_role_id = admin.admin_role_id ?? '';
    adminForm.is_suspended = Boolean(admin.is_suspended);
    isAdminModalOpen.value = true;
};

const submitAdmin = () => {
    adminForm
        .transform((data) => ({
            ...data,
            admin_role_id: data.admin_role_id === '' ? null : Number(data.admin_role_id),
        }));

    if (editingAdmin.value) {
        adminForm.put(route('admin.admins.update', editingAdmin.value.id), {
            preserveScroll: true,
            onSuccess: () => {
                isAdminModalOpen.value = false;
                editingAdmin.value = null;
            },
        });
        return;
    }

    adminForm.post(route('admin.admins.store'), {
        preserveScroll: true,
        onSuccess: () => {
            isAdminModalOpen.value = false;
            adminForm.reset();
        },
    });
};

const deleteAdmin = (admin) => {
    if (confirm(t('adm_role_confirm_delete_admin', { name: admin.name, email: admin.email }))) {
        router.delete(route('admin.admins.delete', admin.id), { preserveScroll: true });
    }
};
</script>

<template>
    <AdminLayout :title="t('adm_role_title')">
        <div class="space-y-6">
            <!-- Header -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h2 class="text-xl font-black text-white font-display flex items-center gap-2">
                        <KeyRound class="w-5 h-5 text-amber-400" />
                        <span>{{ t('adm_role_heading') }}</span>
                    </h2>
                    <p class="text-xs text-slate-400 mt-1">
                        {{ t('adm_role_subtitle') }}
                    </p>
                </div>

                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        @click="openCreateRole"
                        class="px-4 py-2 rounded-xl bg-white/[0.06] hover:bg-white/[0.12] border border-white/10 text-xs font-bold text-white flex items-center gap-1.5"
                    >
                        <Plus class="w-4 h-4 text-amber-400" />
                        <span>{{ t('adm_role_new_role_btn') }}</span>
                    </button>
                    <button
                        type="button"
                        @click="openCreateAdmin"
                        class="px-4 py-2 rounded-xl bg-gradient-to-r from-brand-orange-500 to-amber-500 hover:from-brand-orange-600 text-xs font-bold text-white shadow-lg shadow-brand-orange-500/20 flex items-center gap-1.5"
                    >
                        <UserPlus class="w-4 h-4" />
                        <span>{{ t('adm_role_create_admin_btn') }}</span>
                    </button>
                </div>
            </div>

            <!-- Validation / Flash Errors -->
            <div
                v-if="$page.props.errors?.error"
                class="p-3.5 rounded-2xl bg-rose-500/15 border border-rose-500/30 text-xs text-rose-300 flex items-center gap-2"
            >
                <AlertCircle class="w-4 h-4 flex-shrink-0" />
                <span>{{ $page.props.errors.error }}</span>
            </div>

            <!-- Section Tabs -->
            <div class="flex items-center gap-2 border-b border-white/[0.08] pb-3">
                <button
                    type="button"
                    @click="activeTab = 'roles'"
                    :class="[
                        'px-4 py-2 rounded-xl text-xs font-bold transition-colors flex items-center gap-2',
                        activeTab === 'roles'
                            ? 'bg-amber-500/15 text-amber-300 border border-amber-500/30'
                            : 'text-slate-400 hover:text-white bg-white/[0.03]'
                    ]"
                >
                    <ShieldCheck class="w-4 h-4" />
                    <span>{{ t('adm_role_tab_roles', { count: roles.length }) }}</span>
                </button>
                <button
                    type="button"
                    @click="activeTab = 'admins'"
                    :class="[
                        'px-4 py-2 rounded-xl text-xs font-bold transition-colors flex items-center gap-2',
                        activeTab === 'admins'
                            ? 'bg-amber-500/15 text-amber-300 border border-amber-500/30'
                            : 'text-slate-400 hover:text-white bg-white/[0.03]'
                    ]"
                >
                    <Users class="w-4 h-4" />
                    <span>{{ t('adm_role_tab_admins', { count: admins.length }) }}</span>
                </button>
            </div>

            <!-- TAB 1: ROLES & PERMISSIONS -->
            <div v-if="activeTab === 'roles'" class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div
                    v-if="roles.length === 0"
                    class="md:col-span-2 p-10 rounded-3xl bg-[#070D12] border border-white/10 text-center text-xs text-slate-400 space-y-3"
                >
                    <Lock class="w-8 h-8 text-slate-600 mx-auto" />
                    <p>{{ t('adm_role_empty_roles') }}</p>
                </div>

                <div
                    v-for="role in roles"
                    :key="role.id"
                    class="p-6 rounded-3xl bg-[#070D12] border border-white/10 shadow-xl flex flex-col justify-between gap-4"
                >
                    <div class="space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="flex items-center gap-2">
                                    <h3 class="text-base font-black text-white">{{ role.name }}</h3>
                                    <span
                                        v-if="role.is_super_admin"
                                        class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-500/20 text-amber-300 border border-amber-500/30"
                                    >
                                        {{ t('adm_role_badge_full_access') }}
                                    </span>
                                    <span
                                        v-if="!role.is_active"
                                        class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-500/15 text-rose-300 border border-rose-500/30"
                                    >
                                        {{ t('adm_role_badge_inactive') }}
                                    </span>
                                </div>
                                <p v-if="role.description" class="text-xs text-slate-400 mt-1">
                                    {{ role.description }}
                                </p>
                            </div>

                            <div class="flex items-center gap-1.5 flex-shrink-0">
                                <button
                                    type="button"
                                    @click="openEditRole(role)"
                                    class="p-2 rounded-xl bg-white/[0.05] hover:bg-white/[0.1] text-slate-200"
                                    :title="t('adm_role_edit_role_title')"
                                >
                                    <Edit class="w-3.5 h-3.5" />
                                </button>
                                <button
                                    type="button"
                                    @click="deleteRole(role)"
                                    class="p-2 rounded-xl bg-rose-500/10 hover:bg-rose-500/20 text-rose-400"
                                    :title="t('adm_role_delete_role_title')"
                                >
                                    <Trash2 class="w-3.5 h-3.5" />
                                </button>
                            </div>
                        </div>

                        <div class="flex flex-wrap gap-1.5">
                            <template v-if="role.is_super_admin">
                                <span class="px-2.5 py-1 rounded-lg bg-amber-500/10 border border-amber-500/20 text-[11px] font-semibold text-amber-300">
                                    {{ t('adm_role_all_permissions') }}
                                </span>
                            </template>
                            <template v-else-if="role.permissions.length > 0">
                                <span
                                    v-for="perm in role.permissions"
                                    :key="perm"
                                    class="px-2.5 py-1 rounded-lg bg-white/[0.05] border border-white/10 text-[11px] font-medium text-slate-200"
                                >
                                    {{ permissionLabel(perm) }}
                                </span>
                            </template>
                            <span v-else class="text-[11px] text-rose-400">{{ t('adm_role_no_permissions') }}</span>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-white/[0.08] flex items-center justify-between text-[11px] text-slate-400">
                        <span>{{ t('adm_role_admins_assigned', { count: role.users_count }) }}</span>
                        <span class="font-mono text-slate-500">{{ role.slug }}</span>
                    </div>
                </div>
            </div>

            <!-- TAB 2: ADMIN ACCOUNTS -->
            <div v-else class="bg-[#070D12] border border-white/10 rounded-3xl overflow-hidden shadow-2xl">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-white/[0.08] text-slate-400 text-[11px] bg-white/[0.01]">
                                <th class="p-4 font-semibold">{{ t('adm_role_th_admin') }}</th>
                                <th class="p-4 font-semibold">{{ t('adm_role_th_assigned_role') }}</th>
                                <th class="p-4 font-semibold">{{ t('adm_role_th_access_scope') }}</th>
                                <th class="p-4 font-semibold">{{ t('adm_role_th_status') }}</th>
                                <th class="p-4 font-semibold">{{ t('adm_role_th_created') }}</th>
                                <th class="p-4 font-semibold text-right">{{ t('adm_role_th_actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/[0.05]">
                            <tr v-for="admin in admins" :key="admin.id" class="hover:bg-white/[0.02]">
                                <td class="p-4">
                                    <div class="font-bold text-white flex items-center gap-1.5">
                                        <span>{{ admin.name }}</span>
                                        <span
                                            v-if="admin.id === page.props.auth?.user?.id"
                                            class="px-1.5 py-0.5 rounded bg-brand-teal-500/20 text-brand-teal-300 text-[9px] font-bold"
                                        >
                                            {{ t('adm_role_badge_you') }}
                                        </span>
                                    </div>
                                    <div class="text-[11px] text-slate-400">{{ admin.email }}</div>
                                </td>
                                <td class="p-4">
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-500/15 border border-amber-500/30 text-amber-300 inline-flex items-center gap-1">
                                        <ShieldCheck class="w-3 h-3" />
                                        <span>{{ admin.admin_role_name }}</span>
                                    </span>
                                </td>
                                <td class="p-4 text-slate-300">
                                    <span v-if="admin.is_super_admin" class="text-emerald-300 font-semibold">{{ t('adm_role_unrestricted') }}</span>
                                    <span v-else>{{ t('adm_role_permissions_count', { count: admin.permissions.length }) }}</span>
                                </td>
                                <td class="p-4">
                                    <span
                                        :class="[
                                            'px-2.5 py-0.5 rounded-full text-[10px] font-bold border',
                                            admin.is_suspended
                                                ? 'bg-rose-500/20 text-rose-300 border-rose-500/30'
                                                : 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30'
                                        ]"
                                    >
                                        {{ admin.is_suspended ? t('adm_role_status_suspended') : t('adm_role_status_active') }}
                                    </span>
                                </td>
                                <td class="p-4 text-slate-400 text-[11px]">{{ admin.created_at }}</td>
                                <td class="p-4 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <button
                                            type="button"
                                            @click="openEditAdmin(admin)"
                                            class="p-2 rounded-xl bg-white/[0.05] hover:bg-white/[0.1] text-slate-200"
                                            :title="t('adm_role_edit_admin_title')"
                                        >
                                            <Edit class="w-3.5 h-3.5" />
                                        </button>
                                        <button
                                            v-if="admin.id !== page.props.auth?.user?.id"
                                            type="button"
                                            @click="deleteAdmin(admin)"
                                            class="p-2 rounded-xl bg-rose-500/10 hover:bg-rose-500/20 text-rose-400"
                                            :title="t('adm_role_remove_admin_title')"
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

        <!-- CREATE / EDIT ROLE MODAL -->
        <div v-if="isRoleModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/85 backdrop-blur-md">
            <div class="w-full max-w-2xl max-h-[90vh] overflow-y-auto p-6 sm:p-8 rounded-3xl bg-[#0B1117] border border-white/10 shadow-2xl space-y-5">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-black text-white">
                        {{ editingRole ? t('adm_role_modal_edit_role', { name: editingRole.name }) : t('adm_role_modal_create_role') }}
                    </h3>
                    <button type="button" @click="isRoleModalOpen = false" class="text-slate-400 hover:text-white">
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <!-- Quick Templates -->
                <div>
                    <span class="block text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-2">{{ t('adm_role_quick_presets') }}</span>
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="preset in rolePresets"
                            :key="preset.key"
                            type="button"
                            @click="applyPreset(preset)"
                            class="px-3 py-1.5 rounded-xl bg-white/[0.05] hover:bg-amber-500/20 border border-white/10 text-[11px] font-semibold text-slate-200 transition-colors"
                        >
                            + {{ preset.label }}
                        </button>
                    </div>
                </div>

                <form @submit.prevent="submitRole" class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">{{ t('adm_role_label_role_name') }}</label>
                        <input
                            v-model="roleForm.name"
                            type="text"
                            required
                            :placeholder="t('adm_role_placeholder_role_name')"
                            class="w-full p-2.5 rounded-xl bg-[#070D12] border border-white/10 text-xs text-white focus:border-amber-500 focus:outline-none"
                        />
                        <p v-if="roleForm.errors.name" class="text-[11px] text-rose-400 mt-1">{{ roleForm.errors.name }}</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">{{ t('adm_role_label_purpose') }}</label>
                        <textarea
                            v-model="roleForm.description"
                            rows="2"
                            :placeholder="t('adm_role_placeholder_purpose')"
                            class="w-full p-2.5 rounded-xl bg-[#070D12] border border-white/10 text-xs text-white focus:border-amber-500 focus:outline-none"
                        ></textarea>
                    </div>

                    <div class="flex items-center gap-6 py-1">
                        <label class="flex items-center gap-2 text-xs text-amber-300 font-semibold cursor-pointer">
                            <input type="checkbox" v-model="roleForm.is_super_admin" class="rounded text-amber-500 bg-[#070D12] border-white/20" />
                            <span>{{ t('adm_role_label_super_admin') }}</span>
                        </label>
                        <label class="flex items-center gap-2 text-xs text-slate-300 cursor-pointer">
                            <input type="checkbox" v-model="roleForm.is_active" class="rounded text-emerald-500 bg-[#070D12] border-white/20" />
                            <span>{{ t('adm_role_label_role_active') }}</span>
                        </label>
                    </div>

                    <!-- Granular Permissions Grid -->
                    <div v-if="!roleForm.is_super_admin" class="space-y-2">
                        <label class="block text-xs font-semibold text-slate-300">{{ t('adm_role_label_sys_permissions') }}</label>
                        <p v-if="roleForm.errors.permissions" class="text-[11px] text-rose-400">{{ roleForm.errors.permissions }}</p>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <label
                                v-for="perm in availablePermissions"
                                :key="perm.key"
                                :class="[
                                    'p-3 rounded-2xl border cursor-pointer transition-colors flex items-start gap-2.5',
                                    roleForm.permissions.includes(perm.key)
                                        ? 'bg-amber-500/10 border-amber-500/40'
                                        : 'bg-[#070D12] border-white/10 hover:border-white/20'
                                ]"
                            >
                                <input
                                    type="checkbox"
                                    :checked="roleForm.permissions.includes(perm.key)"
                                    @change="togglePermission(perm.key)"
                                    class="mt-0.5 rounded text-amber-500 bg-[#0B1117] border-white/20"
                                />
                                <div>
                                    <div class="text-xs font-bold text-white">{{ permissionLabel(perm.key) }}</div>
                                    <div class="text-[10px] text-slate-400 mt-0.5 leading-snug">{{ permissionDescription(perm) }}</div>
                                </div>
                            </label>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-white/10">
                        <button type="button" @click="isRoleModalOpen = false" class="px-4 py-2 text-xs text-slate-400 hover:text-white">
                            {{ t('adm_role_cancel') }}
                        </button>
                        <button
                            type="submit"
                            :disabled="roleForm.processing"
                            class="px-5 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-xs font-bold text-white flex items-center gap-1.5"
                        >
                            <Check class="w-3.5 h-3.5" />
                            <span>{{ editingRole ? t('adm_role_btn_update_role') : t('adm_role_btn_create_role') }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- CREATE / EDIT ADMIN MODAL -->
        <div v-if="isAdminModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/85 backdrop-blur-md">
            <div class="w-full max-w-lg max-h-[90vh] overflow-y-auto p-6 sm:p-8 rounded-3xl bg-[#0B1117] border border-white/10 shadow-2xl space-y-5">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-black text-white">
                        {{ editingAdmin ? t('adm_role_modal_edit_admin', { name: editingAdmin.name }) : t('adm_role_modal_create_admin') }}
                    </h3>
                    <button type="button" @click="isAdminModalOpen = false" class="text-slate-400 hover:text-white">
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <form @submit.prevent="submitAdmin" class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">{{ t('adm_role_label_full_name') }}</label>
                        <input
                            v-model="adminForm.name"
                            type="text"
                            required
                            :placeholder="t('adm_role_placeholder_full_name')"
                            class="w-full p-2.5 rounded-xl bg-[#070D12] border border-white/10 text-xs text-white focus:border-amber-500 focus:outline-none"
                        />
                        <p v-if="adminForm.errors.name" class="text-[11px] text-rose-400 mt-1">{{ adminForm.errors.name }}</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">{{ t('adm_role_label_email') }}</label>
                        <input
                            v-model="adminForm.email"
                            type="email"
                            required
                            placeholder="admin@diasporaplug.eu"
                            class="w-full p-2.5 rounded-xl bg-[#070D12] border border-white/10 text-xs text-white focus:border-amber-500 focus:outline-none"
                        />
                        <p v-if="adminForm.errors.email" class="text-[11px] text-rose-400 mt-1">{{ adminForm.errors.email }}</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">
                            {{ editingAdmin ? t('adm_role_label_new_password') : t('adm_role_label_password') }}
                        </label>
                        <input
                            v-model="adminForm.password"
                            type="password"
                            :required="!editingAdmin"
                            :placeholder="t('adm_role_placeholder_password')"
                            class="w-full p-2.5 rounded-xl bg-[#070D12] border border-white/10 text-xs text-white focus:border-amber-500 focus:outline-none"
                        />
                        <p v-if="adminForm.errors.password" class="text-[11px] text-rose-400 mt-1">{{ adminForm.errors.password }}</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">{{ t('adm_role_label_assigned_role') }}</label>
                        <select
                            v-model="adminForm.admin_role_id"
                            class="w-full p-2.5 rounded-xl bg-[#070D12] border border-white/10 text-xs text-white focus:border-amber-500 focus:outline-none"
                        >
                            <option value="">{{ t('adm_role_opt_super_admin') }}</option>
                            <option v-for="r in roles" :key="r.id" :value="r.id">
                                {{ r.name }} ({{ r.is_super_admin ? t('adm_role_badge_full_access') : t('adm_role_opt_perms_short', { count: r.permissions.length }) }})
                            </option>
                        </select>
                        <p v-if="adminForm.errors.admin_role_id" class="text-[11px] text-rose-400 mt-1">{{ adminForm.errors.admin_role_id }}</p>
                    </div>

                    <div class="flex items-center gap-2.5">
                        <input id="adm_susp" type="checkbox" v-model="adminForm.is_suspended" class="rounded text-rose-500 bg-[#070D12] border-white/20" />
                        <label for="adm_susp" class="text-xs text-slate-300">{{ t('adm_role_label_suspend') }}</label>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-white/10">
                        <button type="button" @click="isAdminModalOpen = false" class="px-4 py-2 text-xs text-slate-400 hover:text-white">
                            {{ t('adm_role_cancel') }}
                        </button>
                        <button
                            type="submit"
                            :disabled="adminForm.processing"
                            class="px-5 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-xs font-bold text-white flex items-center gap-1.5"
                        >
                            <CheckCircle2 class="w-3.5 h-3.5" />
                            <span>{{ editingAdmin ? t('adm_role_btn_update_admin') : t('adm_role_btn_create_admin') }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AdminLayout>
</template>
