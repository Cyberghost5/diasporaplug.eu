<script setup>
import { ref, watch } from 'vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { useLocale } from '@/composables/useLocale';
import { 
    Users, 
    Search, 
    ShieldCheck, 
    UserX, 
    UserCheck, 
    Crown, 
    Briefcase, 
    User,
    CheckCircle2,
    Eye,
    LogIn
} from 'lucide-vue-next';

const { t, tStatus, tCategory } = useLocale();

const props = defineProps({
    users: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({ search: '', role: '' }),
    },
});

const search = ref(props.filters.search || '');
const role = ref(props.filters.role || '');

let searchDebounce = null;

const applyFilters = () => {
    router.get(route('admin.users'), {
        search: search.value || undefined,
        role: role.value || undefined,
    }, {
        preserveState: true,
        preserveScroll: true,
    });
};

watch(search, () => {
    clearTimeout(searchDebounce);
    searchDebounce = setTimeout(applyFilters, 350);
});

watch(role, applyFilters);

const toggleSuspension = (user) => {
    const message = user.is_suspended
        ? t('adm_usr_confirm_reactivate', { name: user.name })
        : t('adm_usr_confirm_suspend', { name: user.name });
    if (confirm(message)) {
        useForm({}).post(route('admin.users.toggle-suspension', user.id));
    }
};

const impersonateUser = (user) => {
    if (confirm(t('adm_usr_confirm_impersonate', { name: user.name }))) {
        router.post(route('admin.users.impersonate', user.id));
    }
};

const roleLabel = (user) => {
    if (user.role === 'ADMIN') return user.admin_role_name || t('adm_usr_badge_admin');
    if (user.role === 'ARTISAN') return t('adm_usr_badge_artisan');
    if (user.role === 'CLIENT') return t('adm_usr_badge_client');
    return tStatus(user.role);
};
</script>

<template>
    <AdminLayout :title="t('adm_usr_title')">
        <div class="space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h2 class="text-xl font-black text-white font-display flex items-center gap-2">
                        <Users class="w-5 h-5 text-amber-400" />
                        <span>{{ t('adm_usr_heading') }}</span>
                    </h2>
                    <p class="text-xs text-slate-400 mt-1">
                        {{ t('adm_usr_subtitle') }}
                    </p>
                </div>
            </div>

            <!-- Search & Filter Controls -->
            <div class="p-4 rounded-2xl bg-[#070D12] border border-white/10 flex flex-col sm:flex-row items-center gap-4">
                <div class="relative flex-1 w-full">
                    <Search class="w-4 h-4 text-slate-500 absolute left-3.5 top-3" />
                    <input
                        v-model="search"
                        type="text"
                        :placeholder="t('adm_usr_search_placeholder')"
                        class="w-full pl-10 pr-4 py-2 bg-white/[0.04] border border-white/10 rounded-xl text-xs text-white placeholder-slate-500 focus:outline-none focus:border-amber-500"
                    />
                </div>

                <div class="w-full sm:w-auto">
                    <select
                        v-model="role"
                        class="w-full sm:w-auto px-4 py-2 bg-white/[0.04] border border-white/10 rounded-xl text-xs text-white focus:outline-none focus:border-amber-500"
                    >
                        <option value="">{{ t('adm_usr_role_all') }}</option>
                        <option value="CLIENT">{{ t('adm_usr_role_client') }}</option>
                        <option value="ARTISAN">{{ t('adm_usr_role_artisan') }}</option>
                        <option value="ADMIN">{{ t('adm_usr_role_admin') }}</option>
                    </select>
                </div>
            </div>

            <!-- Users Table -->
            <div class="bg-[#070D12] border border-white/10 rounded-3xl overflow-hidden shadow-2xl">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-white/[0.08] text-slate-400 text-[11px] bg-white/[0.01]">
                                <th class="p-4 font-semibold">{{ t('adm_usr_col_member') }}</th>
                                <th class="p-4 font-semibold">{{ t('adm_usr_col_role') }}</th>
                                <th class="p-4 font-semibold">{{ t('adm_usr_col_storefront') }}</th>
                                <th class="p-4 font-semibold">{{ t('adm_usr_col_subscription') }}</th>
                                <th class="p-4 font-semibold">{{ t('adm_usr_col_status') }}</th>
                                <th class="p-4 font-semibold">{{ t('adm_usr_col_joined') }}</th>
                                <th class="p-4 font-semibold text-right">{{ t('adm_usr_col_actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/[0.05]">
                            <tr v-if="users.data.length === 0">
                                <td colspan="7" class="p-8 text-center text-slate-500">
                                    {{ t('adm_usr_empty') }}
                                </td>
                            </tr>

                            <tr
                                v-for="user in users.data"
                                :key="user.id"
                                @click="router.visit(route('admin.users.show', user.id))"
                                class="hover:bg-white/[0.04] cursor-pointer transition-colors group"
                            >
                                <td class="p-4">
                                    <Link :href="route('admin.users.show', user.id)" @click.stop class="flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-xl overflow-hidden border border-white/10 shrink-0">
                                            <UserAvatar
                                                :src="user.avatar_url"
                                                :name="user.name"
                                                text-class="text-xs"
                                            />
                                        </div>
                                        <div>
                                            <div class="font-bold text-white group-hover:text-amber-300 transition-colors">{{ user.name }}</div>
                                            <div class="text-[11px] text-slate-400">{{ user.email }}</div>
                                        </div>
                                    </Link>
                                </td>

                                <td class="p-4">
                                    <span 
                                        :class="[
                                            'px-2.5 py-0.5 rounded-full text-[10px] font-bold border inline-flex items-center gap-1',
                                            user.role === 'ADMIN' ? 'bg-amber-500/15 border-amber-500/30 text-amber-300' :
                                            user.role === 'ARTISAN' ? 'bg-brand-teal-500/15 border-brand-teal-500/30 text-brand-teal-300' :
                                            'bg-white/10 text-slate-300'
                                        ]"
                                    >
                                        <Briefcase v-if="user.role === 'ARTISAN'" class="w-3 h-3" />
                                        <ShieldCheck v-else-if="user.role === 'ADMIN'" class="w-3 h-3" />
                                        <User v-else class="w-3 h-3" />
                                        <span>{{ roleLabel(user) }}</span>
                                    </span>
                                </td>

                                <td class="p-4">
                                    <template v-if="user.business_name">
                                        <div class="font-semibold text-white">{{ user.business_name }}</div>
                                        <div class="flex flex-wrap items-center gap-1.5 mt-0.5">
                                            <span class="text-[10px] text-emerald-400 font-bold whitespace-nowrap">{{ t('adm_usr_kyc_badge', { status: tStatus(user.kyc_status) }) }}</span>
                                            <span
                                                v-if="user.is_directory_visible === false"
                                                class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-500/15 border border-rose-500/30 text-rose-300 whitespace-nowrap"
                                            >
                                                {{ t('adm_kyc_dir_hidden') }}
                                            </span>
                                        </div>
                                    </template>
                                    <span v-else class="text-slate-500 text-[11px]">&mdash;</span>
                                </td>

                                <td class="p-4">
                                    <div v-if="user.has_active_subscription" class="space-y-0.5">
                                        <span class="px-2 py-0.5 rounded-md bg-brand-orange-500/15 border border-brand-orange-500/30 text-brand-orange-400 text-[10px] font-bold inline-flex items-center gap-1">
                                            <Crown class="w-3 h-3" />
                                            <span>{{ user.subscription_tier_name }}</span>
                                        </span>
                                        <div v-if="user.subscription_expires_at" class="text-[10px] text-slate-400">
                                            {{ t('adm_usr_exp', { date: user.subscription_expires_at }) }}
                                        </div>
                                    </div>
                                    <span v-else class="text-slate-500 text-[11px]">{{ t('adm_usr_free_access') }}</span>
                                </td>

                                <td class="p-4">
                                    <span 
                                        :class="[
                                            'px-2 py-0.5 rounded-full text-[10px] font-bold border',
                                            user.is_suspended 
                                                ? 'bg-rose-500/20 text-rose-300 border-rose-500/30' 
                                                : 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30'
                                        ]"
                                    >
                                        {{ user.is_suspended ? t('adm_usr_status_suspended') : t('adm_usr_status_active') }}
                                    </span>
                                </td>

                                <td class="p-4 text-slate-400 text-[11px]">
                                    {{ user.created_at }}
                                </td>

                                <td class="p-4 text-right" @click.stop>
                                    <div class="inline-flex items-center justify-end gap-2">
                                        <Link
                                            :href="route('admin.users.show', user.id)"
                                            class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-white/[0.05] hover:bg-white/[0.1] border border-white/10 text-slate-200 transition-colors inline-flex items-center gap-1.5 whitespace-nowrap shrink-0"
                                        >
                                            <Eye class="w-3.5 h-3.5 text-brand-cyan-400 shrink-0" />
                                            <span>{{ t('adm_usr_details') }}</span>
                                        </Link>

                                        <button
                                            v-if="user.role !== 'ADMIN'"
                                            type="button"
                                            @click="impersonateUser(user)"
                                            class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-amber-500/15 hover:bg-amber-500/25 border border-amber-500/30 text-amber-300 transition-colors inline-flex items-center gap-1.5 whitespace-nowrap shrink-0"
                                        >
                                            <LogIn class="w-3.5 h-3.5 shrink-0" />
                                            <span>{{ t('adm_usr_impersonate') }}</span>
                                        </button>

                                        <button
                                            v-if="user.role !== 'ADMIN'"
                                            type="button"
                                            @click="toggleSuspension(user)"
                                            :class="[
                                                'px-3 py-1.5 rounded-xl text-xs font-semibold transition-colors inline-flex items-center gap-1.5 whitespace-nowrap shrink-0',
                                                user.is_suspended 
                                                    ? 'bg-emerald-600/20 text-emerald-400 hover:bg-emerald-600/30 border border-emerald-500/30' 
                                                    : 'bg-rose-600/20 text-rose-400 hover:bg-rose-600/30 border border-rose-500/30'
                                            ]"
                                        >
                                            <UserCheck v-if="user.is_suspended" class="w-3.5 h-3.5 shrink-0" />
                                            <UserX v-else class="w-3.5 h-3.5 shrink-0" />
                                            <span>{{ user.is_suspended ? t('adm_usr_reactivate') : t('adm_usr_suspend') }}</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
