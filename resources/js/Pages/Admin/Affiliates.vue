<script setup>
import { ref, computed } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import {
    Link2,
    Plus,
    Edit,
    Check,
    X,
    BadgeEuro,
    Users,
    CheckCircle2,
    EyeOff,
    Coins,
    Copy
} from 'lucide-vue-next';

const props = defineProps({
    affiliates: {
        type: Array,
        default: () => [],
    },
    referrals: {
        type: Array,
        default: () => [],
    },
    promotableUsers: {
        type: Array,
        default: () => [],
    },
    settings: {
        type: Object,
        required: true,
    },
});

const activeTab = ref('affiliates'); // 'affiliates' | 'referrals'
const isModalOpen = ref(false);
const editingAffiliate = ref(null);
const copiedId = ref(null);

const settingsForm = useForm({
    default_client_commission_eur: props.settings.default_client_commission_eur,
    default_artisan_commission_eur: props.settings.default_artisan_commission_eur,
});

const form = useForm({
    mode: 'new',
    user_id: '',
    name: '',
    email: '',
    phone: '',
    password: '',
    code: '',
    client_commission_eur: '',
    artisan_commission_eur: '',
    notes: '',
    is_active: true,
});

const totalApprovedOutstanding = computed(() =>
    props.affiliates.reduce((sum, a) => sum + parseFloat(a.approved_earnings_eur || 0), 0).toFixed(2)
);

const totalPaidOut = computed(() =>
    props.affiliates.reduce((sum, a) => sum + parseFloat(a.paid_earnings_eur || 0), 0).toFixed(2)
);

const saveGlobalSettings = () => {
    settingsForm.post(route('admin.affiliates.settings'), { preserveScroll: true });
};

const openCreateModal = () => {
    editingAffiliate.value = null;
    form.reset();
    form.clearErrors();
    form.mode = 'new';
    form.is_active = true;
    isModalOpen.value = true;
};

const openEditModal = (aff) => {
    editingAffiliate.value = aff;
    form.clearErrors();
    form.name = aff.name;
    form.email = aff.email;
    form.phone = aff.phone || '';
    form.password = '';
    form.code = aff.code;
    form.client_commission_eur = aff.client_commission_eur ?? '';
    form.artisan_commission_eur = aff.artisan_commission_eur ?? '';
    form.notes = aff.notes || '';
    form.is_active = Boolean(aff.is_active);
    isModalOpen.value = true;
};

const submitForm = () => {
    form.transform((data) => ({
        ...data,
        client_commission_eur: data.client_commission_eur === '' ? null : data.client_commission_eur,
        artisan_commission_eur: data.artisan_commission_eur === '' ? null : data.artisan_commission_eur,
    }));

    if (editingAffiliate.value) {
        form.put(route('admin.affiliates.update', editingAffiliate.value.id), {
            preserveScroll: true,
            onSuccess: () => {
                isModalOpen.value = false;
                editingAffiliate.value = null;
            },
        });
        return;
    }

    form.post(route('admin.affiliates.store'), {
        preserveScroll: true,
        onSuccess: () => {
            isModalOpen.value = false;
            form.reset();
        },
    });
};

const toggleAffiliate = (aff) => {
    router.post(route('admin.affiliates.toggle', aff.id), {}, { preserveScroll: true });
};

const settleAffiliate = (aff) => {
    if (confirm(`Mark all approved commissions (€${aff.approved_earnings_eur}) as Paid for ${aff.name}?`)) {
        router.post(route('admin.affiliates.settle', aff.id), {}, { preserveScroll: true });
    }
};

const markReferralPaid = (refItem) => {
    router.post(route('admin.affiliates.referrals.paid', refItem.id), {}, { preserveScroll: true });
};

const copyInviteUrl = async (aff) => {
    try {
        await navigator.clipboard.writeText(aff.invite_url);
        copiedId.value = aff.id;
        setTimeout(() => {
            if (copiedId.value === aff.id) copiedId.value = null;
        }, 1800);
    } catch {
        // Ignored
    }
};

const statusBadge = (status) => {
    switch (status) {
        case 'PAID':
            return 'bg-emerald-500/15 border-emerald-500/30 text-emerald-300';
        case 'APPROVED':
            return 'bg-brand-cyan-500/15 border-brand-cyan-500/30 text-brand-cyan-300';
        case 'PENDING':
            return 'bg-amber-500/15 border-amber-500/30 text-amber-300';
        default:
            return 'bg-rose-500/15 border-rose-500/30 text-rose-300';
    }
};
</script>

<template>
    <AdminLayout title="Affiliate Program">
        <div class="space-y-6">
            <!-- Header -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h2 class="text-xl font-black text-white font-display flex items-center gap-2">
                        <Link2 class="w-5 h-5 text-amber-400" />
                        <span>Affiliate Partners &amp; Invite Pricing</span>
                    </h2>
                    <p class="text-xs text-slate-400 mt-1">
                        Only Admins can add or promote affiliates. Configure invite EUR prices globally or per partner and settle payouts.
                    </p>
                </div>

                <button
                    type="button"
                    @click="openCreateModal"
                    class="px-4 py-2.5 rounded-xl bg-gradient-to-r from-brand-orange-500 to-amber-500 hover:from-brand-orange-600 text-xs font-bold text-white shadow-lg shadow-brand-orange-500/20 flex items-center gap-1.5 self-start sm:self-auto"
                >
                    <Plus class="w-4 h-4" />
                    <span>Add Affiliate</span>
                </button>
            </div>

            <!-- Global Pricing Config & Payout Overview -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                <form
                    @submit.prevent="saveGlobalSettings"
                    class="lg:col-span-7 p-5 rounded-3xl bg-[#070D12] border border-white/10 space-y-4"
                >
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-sm font-black text-white flex items-center gap-2">
                                <BadgeEuro class="w-4 h-4 text-brand-teal-400" />
                                <span>Default Invite Reward Prices (EUR)</span>
                            </h3>
                            <p class="text-[11px] text-slate-400 mt-0.5">
                                Applied automatically unless a partner has custom EUR overrides.
                            </p>
                        </div>
                        <span v-if="settingsForm.recentlySuccessful" class="text-xs font-semibold text-emerald-400">
                            Saved!
                        </span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-300 mb-1">Per Verified Client (&euro;)</label>
                            <input
                                v-model="settingsForm.default_client_commission_eur"
                                type="number"
                                step="0.01"
                                min="0"
                                required
                                class="w-full p-2.5 rounded-xl bg-[#04080C] border border-white/10 text-xs text-white focus:border-amber-500 focus:outline-none"
                            />
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-300 mb-1">Per Qualified Artisan (&euro;)</label>
                            <input
                                v-model="settingsForm.default_artisan_commission_eur"
                                type="number"
                                step="0.01"
                                min="0"
                                required
                                class="w-full p-2.5 rounded-xl bg-[#04080C] border border-white/10 text-xs text-white focus:border-amber-500 focus:outline-none"
                            />
                        </div>
                        <button
                            type="submit"
                            :disabled="settingsForm.processing"
                            class="px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-xs font-bold text-white transition-colors"
                        >
                            Save Default Prices
                        </button>
                    </div>
                </form>

                <div class="lg:col-span-5 grid grid-cols-2 gap-4">
                    <div class="p-5 rounded-3xl bg-[#070D12] border border-white/10 flex flex-col justify-between">
                        <span class="text-xs text-slate-400">Approved Payable</span>
                        <div class="text-2xl font-black text-brand-cyan-300">&euro;{{ totalApprovedOutstanding }}</div>
                        <span class="text-[11px] text-slate-500">Across {{ affiliates.length }} affiliate(s)</span>
                    </div>
                    <div class="p-5 rounded-3xl bg-[#070D12] border border-white/10 flex flex-col justify-between">
                        <span class="text-xs text-slate-400">Total Settled / Paid</span>
                        <div class="text-2xl font-black text-emerald-300">&euro;{{ totalPaidOut }}</div>
                        <span class="text-[11px] text-slate-500">{{ referrals.length }} total referrals</span>
                    </div>
                </div>
            </div>

            <!-- Section Tabs -->
            <div class="flex items-center gap-2 border-b border-white/[0.08] pb-3">
                <button
                    type="button"
                    @click="activeTab = 'affiliates'"
                    :class="[
                        'px-4 py-2 rounded-xl text-xs font-bold transition-colors flex items-center gap-2',
                        activeTab === 'affiliates'
                            ? 'bg-amber-500/15 text-amber-300 border border-amber-500/30'
                            : 'text-slate-400 hover:text-white bg-white/[0.03]'
                    ]"
                >
                    <Users class="w-4 h-4" />
                    <span>Affiliate Partners ({{ affiliates.length }})</span>
                </button>
                <button
                    type="button"
                    @click="activeTab = 'referrals'"
                    :class="[
                        'px-4 py-2 rounded-xl text-xs font-bold transition-colors flex items-center gap-2',
                        activeTab === 'referrals'
                            ? 'bg-amber-500/15 text-amber-300 border border-amber-500/30'
                            : 'text-slate-400 hover:text-white bg-white/[0.03]'
                    ]"
                >
                    <Coins class="w-4 h-4" />
                    <span>All Referrals ({{ referrals.length }})</span>
                </button>
            </div>

            <!-- TAB 1: AFFILIATE PARTNERS -->
            <div v-if="activeTab === 'affiliates'" class="bg-[#070D12] border border-white/10 rounded-3xl overflow-hidden shadow-2xl">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-white/[0.08] text-slate-400 text-[11px] bg-white/[0.01]">
                                <th class="p-4 font-semibold">Partner</th>
                                <th class="p-4 font-semibold">Invite Link</th>
                                <th class="p-4 font-semibold">Prices (Client / Artisan)</th>
                                <th class="p-4 font-semibold">Clicks &amp; Signups</th>
                                <th class="p-4 font-semibold">Balances (EUR)</th>
                                <th class="p-4 font-semibold">Status</th>
                                <th class="p-4 font-semibold text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/[0.05]">
                            <tr v-if="affiliates.length === 0">
                                <td colspan="7" class="p-8 text-center text-slate-500">
                                    No affiliates created yet. Click "Add Affiliate" above to invite your first partner.
                                </td>
                            </tr>

                            <tr v-for="aff in affiliates" :key="aff.id" class="hover:bg-white/[0.02]">
                                <td class="p-4">
                                    <div class="font-bold text-white">{{ aff.name }}</div>
                                    <div class="text-[11px] text-slate-400">{{ aff.email }}</div>
                                </td>

                                <td class="p-4">
                                    <div class="flex items-center gap-1.5">
                                        <span class="font-mono text-[11px] text-brand-teal-300">/affiliate/{{ aff.code }}</span>
                                        <button
                                            type="button"
                                            @click="copyInviteUrl(aff)"
                                            class="p-1 rounded hover:bg-white/10 text-slate-400 hover:text-white"
                                            title="Copy full URL"
                                        >
                                            <Check v-if="copiedId === aff.id" class="w-3.5 h-3.5 text-emerald-400" />
                                            <Copy v-else class="w-3.5 h-3.5" />
                                        </button>
                                    </div>
                                </td>

                                <td class="p-4">
                                    <div class="text-white font-semibold">
                                        &euro;{{ aff.effective_client_commission_eur }} / &euro;{{ aff.effective_artisan_commission_eur }}
                                    </div>
                                    <div class="text-[10px] text-slate-500">
                                        {{ aff.client_commission_eur !== null || aff.artisan_commission_eur !== null ? 'Custom override' : 'Global default' }}
                                    </div>
                                </td>

                                <td class="p-4">
                                    <div class="text-white font-bold">{{ aff.clicks_count }} clicks &bull; {{ aff.total_referrals }} signups</div>
                                    <div class="text-[10px] text-slate-400">
                                        {{ aff.client_referrals }} client(s) &bull; {{ aff.artisan_referrals }} artisan(s)
                                    </div>
                                </td>

                                <td class="p-4">
                                    <div class="text-[11px] space-y-0.5">
                                        <div class="text-amber-300">Pending: &euro;{{ aff.pending_earnings_eur }}</div>
                                        <div class="text-brand-cyan-300 font-bold">Approved: &euro;{{ aff.approved_earnings_eur }}</div>
                                        <div class="text-emerald-400">Paid: &euro;{{ aff.paid_earnings_eur }}</div>
                                    </div>
                                </td>

                                <td class="p-4">
                                    <button
                                        type="button"
                                        @click="toggleAffiliate(aff)"
                                        :class="[
                                            'px-2.5 py-1 rounded-full text-[10px] font-bold border inline-flex items-center gap-1',
                                            aff.is_active
                                                ? 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30'
                                                : 'bg-slate-700/30 text-slate-400 border-slate-600/40'
                                        ]"
                                    >
                                        <CheckCircle2 v-if="aff.is_active" class="w-3 h-3" />
                                        <EyeOff v-else class="w-3 h-3" />
                                        <span>{{ aff.is_active ? 'Active' : 'Paused' }}</span>
                                    </button>
                                </td>

                                <td class="p-4 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <button
                                            v-if="parseFloat(aff.approved_earnings_eur) > 0"
                                            type="button"
                                            @click="settleAffiliate(aff)"
                                            class="px-2.5 py-1.5 rounded-xl bg-emerald-600/20 hover:bg-emerald-600/35 border border-emerald-500/30 text-[11px] font-bold text-emerald-300"
                                        >
                                            Settle Paid
                                        </button>
                                        <button
                                            type="button"
                                            @click="openEditModal(aff)"
                                            class="p-2 rounded-xl bg-white/[0.05] hover:bg-white/[0.1] text-slate-200"
                                            title="Edit Affiliate & Rates"
                                        >
                                            <Edit class="w-3.5 h-3.5" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 2: REFERRALS LOG -->
            <div v-else class="bg-[#070D12] border border-white/10 rounded-3xl overflow-hidden shadow-2xl">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-white/[0.08] text-slate-400 text-[11px] bg-white/[0.01]">
                                <th class="p-4 font-semibold">Invited User / Artisan</th>
                                <th class="p-4 font-semibold">Partner</th>
                                <th class="p-4 font-semibold">Role</th>
                                <th class="p-4 font-semibold">Commission</th>
                                <th class="p-4 font-semibold">Status</th>
                                <th class="p-4 font-semibold text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/[0.05]">
                            <tr v-if="referrals.length === 0">
                                <td colspan="6" class="p-8 text-center text-slate-500">
                                    No affiliate referrals recorded yet.
                                </td>
                            </tr>
                            <tr v-for="refItem in referrals" :key="refItem.id" class="hover:bg-white/[0.02]">
                                <td class="p-4">
                                    <div class="font-bold text-white">{{ refItem.referred_name }}</div>
                                    <div class="text-[11px] text-slate-400">{{ refItem.referred_email }}</div>
                                </td>
                                <td class="p-4">
                                    <div class="font-semibold text-slate-200">{{ refItem.affiliate_name }}</div>
                                    <div class="text-[10px] font-mono text-brand-teal-300">/affiliate/{{ refItem.affiliate_code }}</div>
                                </td>
                                <td class="p-4 font-semibold text-slate-300">{{ refItem.referred_role }}</td>
                                <td class="p-4 font-bold text-white">&euro;{{ refItem.commission_amount_eur }}</td>
                                <td class="p-4">
                                    <span :class="['px-2.5 py-0.5 rounded-full text-[10px] font-bold border', statusBadge(refItem.status)]">
                                        {{ refItem.status }}
                                    </span>
                                    <div v-if="refItem.conversion_trigger" class="text-[10px] text-slate-500 mt-0.5">
                                        {{ refItem.conversion_trigger }}
                                    </div>
                                </td>
                                <td class="p-4 text-right">
                                    <button
                                        v-if="refItem.status === 'APPROVED'"
                                        type="button"
                                        @click="markReferralPaid(refItem)"
                                        class="px-3 py-1.5 rounded-xl bg-emerald-600/20 hover:bg-emerald-600/35 border border-emerald-500/30 text-[11px] font-bold text-emerald-300"
                                    >
                                        Mark Paid
                                    </button>
                                    <span v-else-if="refItem.paid_at" class="text-[10px] text-slate-500">Paid {{ refItem.paid_at }}</span>
                                    <span v-else class="text-[10px] text-slate-500">&mdash;</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ADD / EDIT AFFILIATE MODAL -->
        <div v-if="isModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/85 backdrop-blur-md">
            <div class="w-full max-w-xl max-h-[90vh] overflow-y-auto p-6 sm:p-8 rounded-3xl bg-[#0B1117] border border-white/10 shadow-2xl space-y-5">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-black text-white">
                        {{ editingAffiliate ? `Edit Affiliate: ${editingAffiliate.name}` : 'Add Affiliate Partner' }}
                    </h3>
                    <button type="button" @click="isModalOpen = false" class="text-slate-400 hover:text-white">
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <form @submit.prevent="submitForm" class="space-y-4">
                    <!-- Create vs Promote toggle (Create mode only) -->
                    <div v-if="!editingAffiliate" class="grid grid-cols-2 gap-2 p-1 rounded-2xl bg-[#070D12] border border-white/10">
                        <button
                            type="button"
                            @click="form.mode = 'new'"
                            :class="[
                                'py-2 rounded-xl text-xs font-bold transition-colors',
                                form.mode === 'new' ? 'bg-amber-500 text-white' : 'text-slate-400 hover:text-white'
                            ]"
                        >
                            Create New Affiliate
                        </button>
                        <button
                            type="button"
                            @click="form.mode = 'promote'"
                            :class="[
                                'py-2 rounded-xl text-xs font-bold transition-colors',
                                form.mode === 'promote' ? 'bg-amber-500 text-white' : 'text-slate-400 hover:text-white'
                            ]"
                        >
                            Promote Existing User
                        </button>
                    </div>

                    <!-- Promote existing user dropdown -->
                    <div v-if="!editingAffiliate && form.mode === 'promote'">
                        <label class="block text-xs font-semibold text-slate-300 mb-1">Select User *</label>
                        <select
                            v-model="form.user_id"
                            required
                            class="w-full p-2.5 rounded-xl bg-[#070D12] border border-white/10 text-xs text-white focus:border-amber-500 focus:outline-none"
                        >
                            <option value="">Choose a Client or Artisan user...</option>
                            <option v-for="u in promotableUsers" :key="u.id" :value="u.id">
                                {{ u.name }} ({{ u.email }}) — {{ u.role }}
                            </option>
                        </select>
                        <p v-if="form.errors.user_id" class="text-[11px] text-rose-400 mt-1">{{ form.errors.user_id }}</p>
                    </div>

                    <!-- New / Edit User fields -->
                    <template v-if="editingAffiliate || form.mode === 'new'">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-300 mb-1">Partner Name *</label>
                                <input
                                    v-model="form.name"
                                    type="text"
                                    required
                                    placeholder="e.g. Kofi Mensah"
                                    class="w-full p-2.5 rounded-xl bg-[#070D12] border border-white/10 text-xs text-white focus:border-amber-500 focus:outline-none"
                                />
                                <p v-if="form.errors.name" class="text-[11px] text-rose-400 mt-1">{{ form.errors.name }}</p>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-300 mb-1">Email *</label>
                                <input
                                    v-model="form.email"
                                    type="email"
                                    required
                                    placeholder="partner@example.com"
                                    class="w-full p-2.5 rounded-xl bg-[#070D12] border border-white/10 text-xs text-white focus:border-amber-500 focus:outline-none"
                                />
                                <p v-if="form.errors.email" class="text-[11px] text-rose-400 mt-1">{{ form.errors.email }}</p>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-300 mb-1">
                                {{ editingAffiliate ? 'New Password (optional)' : 'Password *' }}
                            </label>
                            <input
                                v-model="form.password"
                                type="password"
                                :required="!editingAffiliate"
                                placeholder="Min. 8 characters"
                                class="w-full p-2.5 rounded-xl bg-[#070D12] border border-white/10 text-xs text-white focus:border-amber-500 focus:outline-none"
                            />
                            <p v-if="form.errors.password" class="text-[11px] text-rose-400 mt-1">{{ form.errors.password }}</p>
                        </div>
                    </template>

                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">
                            Unique Invite Code (/affiliate/{code})
                        </label>
                        <input
                            v-model="form.code"
                            type="text"
                            :required="Boolean(editingAffiliate)"
                            placeholder="Leave blank to auto-generate (e.g. kofi-mensah)"
                            class="w-full p-2.5 rounded-xl bg-[#070D12] border border-white/10 text-xs font-mono text-white focus:border-amber-500 focus:outline-none"
                        />
                        <p v-if="form.errors.code" class="text-[11px] text-rose-400 mt-1">{{ form.errors.code }}</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-300 mb-1">
                                Client Invite Price (&euro; override)
                            </label>
                            <input
                                v-model="form.client_commission_eur"
                                type="number"
                                step="0.01"
                                min="0"
                                :placeholder="`Default: €${settings.default_client_commission_eur}`"
                                class="w-full p-2.5 rounded-xl bg-[#070D12] border border-white/10 text-xs text-white focus:border-amber-500 focus:outline-none"
                            />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-300 mb-1">
                                Artisan Invite Price (&euro; override)
                            </label>
                            <input
                                v-model="form.artisan_commission_eur"
                                type="number"
                                step="0.01"
                                min="0"
                                :placeholder="`Default: €${settings.default_artisan_commission_eur}`"
                                class="w-full p-2.5 rounded-xl bg-[#070D12] border border-white/10 text-xs text-white focus:border-amber-500 focus:outline-none"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">Admin Notes (internal)</label>
                        <textarea
                            v-model="form.notes"
                            rows="2"
                            placeholder="Optional partner campaign notes..."
                            class="w-full p-2.5 rounded-xl bg-[#070D12] border border-white/10 text-xs text-white focus:border-amber-500 focus:outline-none"
                        ></textarea>
                    </div>

                    <div class="flex items-center gap-2">
                        <input id="aff_active" type="checkbox" v-model="form.is_active" class="rounded text-amber-500 bg-[#070D12] border-white/20" />
                        <label for="aff_active" class="text-xs text-slate-300">Affiliate active (invite link &amp; portal enabled)</label>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-white/10">
                        <button type="button" @click="isModalOpen = false" class="px-4 py-2 text-xs text-slate-400 hover:text-white">
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="px-5 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-xs font-bold text-white flex items-center gap-1.5"
                        >
                            <Check class="w-3.5 h-3.5" />
                            <span>{{ editingAffiliate ? 'Update Affiliate' : 'Save Affiliate' }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AdminLayout>
</template>
