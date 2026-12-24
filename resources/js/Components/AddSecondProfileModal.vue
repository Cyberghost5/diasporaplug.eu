<script setup>
import { computed, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { useLocale } from '@/composables/useLocale';
import {
    X,
    Crown,
    Sparkles,
    Store,
    Truck,
    Plus,
    AlertCircle,
    ArrowRight
} from 'lucide-vue-next';

const props = defineProps({
    open: {
        type: Boolean,
        default: false,
    },
    categories: {
        type: Array,
        default: () => [],
    },
    defaultCity: {
        type: String,
        default: 'Paris',
    },
});

const emit = defineEmits(['close']);
const { t, tCategory } = useLocale();
const showFirstItem = ref(false);
const logoPreview = ref(null);

const form = useForm({
    business_type: 'PHYSICAL_STORE',
    business_name: '',
    category_id: props.categories[0]?.id || 1,
    city: props.defaultCity || 'Paris',
    address_line: '',
    offers_pickup: true,
    offers_delivery: true,
    prep_time_minutes: 30,
    hourly_rate: 45,
    first_item_title: '',
    first_item_price: '',
    bio: '',
    avatar: null,
});

const isPhysicalStoreMode = computed(() => ['PHYSICAL_STORE', 'HYBRID'].includes(form.business_type));

const isHybrid = computed({
    get: () => form.business_type === 'HYBRID',
    set: (checked) => {
        form.business_type = checked ? 'HYBRID' : 'PHYSICAL_STORE';
    },
});

const selectPath = (path) => {
    if (path === 'STORE') {
        if (form.business_type === 'MOBILE_ARTISAN') {
            form.business_type = 'PHYSICAL_STORE';
        }
    } else {
        form.business_type = 'MOBILE_ARTISAN';
    }
};

const onLogoChange = (e) => {
    const file = e.target.files?.[0];
    if (!file) return;
    form.avatar = file;
    logoPreview.value = URL.createObjectURL(file);
};

const submitProfile = () => {
    form
        .transform((data) => ({
            ...data,
            hourly_rate: isPhysicalStoreMode.value ? null : data.hourly_rate,
            prep_time_minutes: isPhysicalStoreMode.value ? data.prep_time_minutes : null,
        }))
        .post(route('artisan.profiles.store'), {
            forceFormData: true,
            onSuccess: () => {
                form.reset();
                logoPreview.value = null;
                emit('close');
            },
        });
};
</script>

<template>
    <div v-if="open" class="fixed inset-0 z-50 flex items-center justify-center p-4 overflow-y-auto">
        <div class="fixed inset-0 bg-black/80 backdrop-blur-md" @click="emit('close')"></div>

        <div class="relative w-full max-w-2xl rounded-3xl bg-[#0B1117] border border-white/15 shadow-2xl p-6 sm:p-8 z-10 my-8 max-h-[90vh] overflow-y-auto">
            <div class="flex items-start justify-between gap-4 mb-5">
                <div>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-amber-500/15 border border-amber-500/35 text-[10px] font-bold uppercase tracking-wider text-amber-300 mb-2">
                        <Crown class="w-3 h-3" />
                        <span>{{ t('mp_modal_badge') }}</span>
                    </span>
                    <h2 class="text-xl font-extrabold text-white font-display">{{ t('mp_modal_title') }}</h2>
                    <p class="text-xs text-slate-400 mt-1">{{ t('mp_modal_subtitle') }}</p>
                </div>
                <button
                    type="button"
                    @click="emit('close')"
                    :aria-label="t('close_dialog_aria')"
                    class="p-2 rounded-xl text-slate-400 hover:text-white hover:bg-white/[0.06] transition-colors shrink-0"
                >
                    <X class="w-4 h-4" />
                </button>
            </div>

            <div
                v-if="Object.keys(form.errors).length > 0"
                class="p-3.5 rounded-2xl bg-rose-500/15 border border-rose-500/30 text-xs text-rose-200 mb-5 flex items-start gap-2"
            >
                <AlertCircle class="w-4 h-4 text-rose-400 shrink-0 mt-0.5" />
                <ul class="list-disc pl-4 space-y-0.5">
                    <li v-for="(msg, key) in form.errors" :key="key">{{ msg }}</li>
                </ul>
            </div>

            <form @submit.prevent="submitProfile" class="space-y-5">
                <!-- Business Type Selection -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <button
                        type="button"
                        @click="selectPath('MOBILE')"
                        :class="[
                            'p-4 rounded-2xl border text-left transition-all',
                            !isPhysicalStoreMode
                                ? 'bg-[#16222F] border-brand-teal-500 ring-1 ring-brand-teal-500/40 text-white'
                                : 'bg-white/[0.03] border-white/10 text-slate-300 hover:border-white/25'
                        ]"
                    >
                        <Sparkles class="w-4 h-4 text-brand-teal-400 mb-1.5" />
                        <span class="text-xs font-bold block">{{ t('onb_type_mobile_title') }}</span>
                        <span class="text-[11px] text-slate-400 mt-0.5 block">{{ t('onb_fast_mobile_pricing_note') }}</span>
                    </button>

                    <button
                        type="button"
                        @click="selectPath('STORE')"
                        :class="[
                            'p-4 rounded-2xl border text-left transition-all',
                            isPhysicalStoreMode
                                ? 'bg-[#16222F] border-brand-orange-500 ring-1 ring-brand-orange-500/40 text-white'
                                : 'bg-white/[0.03] border-white/10 text-slate-300 hover:border-white/25'
                        ]"
                    >
                        <Store class="w-4 h-4 text-brand-orange-400 mb-1.5" />
                        <span class="text-xs font-bold block">{{ t('onb_type_store_title') }}</span>
                        <span class="text-[11px] text-slate-400 mt-0.5 block">{{ t('onb_fast_store_pricing_note') }}</span>
                    </button>
                </div>

                <label v-if="isPhysicalStoreMode" class="flex items-center gap-2.5 text-xs text-slate-300 cursor-pointer">
                    <input type="checkbox" v-model="isHybrid" class="rounded accent-emerald-500 w-4 h-4" />
                    <Truck class="w-3.5 h-3.5 text-emerald-400" />
                    <span>{{ t('onb_fast_hybrid_toggle') }}</span>
                </label>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">{{ t('onb_label_business_name') }} *</label>
                        <input
                            v-model="form.business_name"
                            type="text"
                            required
                            :placeholder="t('mp_ph_business_name')"
                            class="w-full px-4 py-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white text-sm focus:border-brand-teal-500 focus:ring-1 focus:ring-brand-teal-500"
                        />
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">{{ t('onb_label_category') }} *</label>
                        <select
                            v-model="form.category_id"
                            class="w-full px-4 py-2.5 rounded-xl bg-[#111A22] border border-white/10 text-white text-sm"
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
                            class="w-full px-4 py-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white text-sm"
                        />
                    </div>
                </div>

                <!-- Physical Store Details -->
                <div v-if="isPhysicalStoreMode" class="p-4 rounded-2xl bg-white/[0.02] border border-brand-orange-500/25 space-y-3.5">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">{{ t('onb_label_store_address') }} *</label>
                        <input
                            v-model="form.address_line"
                            type="text"
                            required
                            :placeholder="t('onb_ph_store_address')"
                            class="w-full px-4 py-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white text-sm"
                        />
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-center">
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

                        <select
                            v-model.number="form.prep_time_minutes"
                            class="w-full px-3.5 py-2 rounded-xl bg-[#111A22] border border-white/10 text-white text-xs font-semibold"
                        >
                            <option :value="15">{{ t('prep_time_mins', { mins: 15 }) }}</option>
                            <option :value="30">{{ t('prep_time_mins', { mins: 30 }) }}</option>
                            <option :value="45">{{ t('prep_time_mins', { mins: 45 }) }}</option>
                            <option :value="60">{{ t('prep_time_mins', { mins: 60 }) }}</option>
                            <option :value="120">{{ t('prep_time_mins', { mins: 120 }) }}</option>
                        </select>
                    </div>

                    <div class="pt-2 border-t border-white/[0.08]">
                        <button
                            type="button"
                            @click="showFirstItem = !showFirstItem"
                            class="inline-flex items-center gap-1.5 text-xs font-bold text-brand-orange-300 hover:text-brand-orange-200"
                        >
                            <Plus class="w-3.5 h-3.5" />
                            <span>{{ t('onb_fast_add_first_item') }}</span>
                        </button>
                        <div v-if="showFirstItem" class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 mt-2.5">
                            <input
                                v-model="form.first_item_title"
                                type="text"
                                :placeholder="t('onb_fast_item_title_ph')"
                                class="sm:col-span-2 px-3 py-2 rounded-xl bg-white/[0.04] border border-white/10 text-white text-xs"
                            />
                            <input
                                v-model.number="form.first_item_price"
                                type="number"
                                min="1"
                                step="1"
                                :placeholder="t('onb_fast_item_price_ph')"
                                class="px-3 py-2 rounded-xl bg-white/[0.04] border border-white/10 text-white text-xs font-bold"
                            />
                        </div>
                    </div>
                </div>

                <!-- Mobile Rate -->
                <div v-else>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">{{ t('onb_label_hourly_rate') }} *</label>
                    <input
                        v-model.number="form.hourly_rate"
                        type="number"
                        min="5"
                        max="5000"
                        class="w-40 px-4 py-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white text-sm font-bold"
                    />
                </div>

                <!-- Optional Bio & Business Logo -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-start">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">{{ t('onb_fast_bio_optional') }}</label>
                        <textarea
                            v-model="form.bio"
                            rows="2"
                            :placeholder="t('onb_ph_bio')"
                            class="w-full px-3.5 py-2 rounded-xl bg-white/[0.04] border border-white/10 text-white text-xs"
                        ></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">{{ t('onb_label_avatar') }} ({{ t('onb_fast_optional_tag') }})</label>
                        <div class="flex items-center gap-3">
                            <img v-if="logoPreview" :src="logoPreview" alt="Logo preview" class="w-11 h-11 rounded-xl object-cover ring-1 ring-white/15 shrink-0" />
                            <input
                                type="file"
                                accept="image/jpeg,image/png,image/webp,image/jpg"
                                @change="onLogoChange"
                                class="text-[11px] text-slate-300 file:mr-2.5 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-white/10 file:text-white file:font-semibold file:cursor-pointer hover:file:bg-white/20"
                            />
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-t border-white/[0.08] flex items-center justify-end gap-3">
                    <button
                        type="button"
                        @click="emit('close')"
                        class="px-4 py-2.5 rounded-xl text-xs font-semibold text-slate-400 hover:text-white"
                    >
                        {{ t('cancel') }}
                    </button>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="px-6 py-3 rounded-xl text-xs font-extrabold text-white bg-gradient-to-r from-amber-500 to-brand-orange-500 hover:from-amber-600 shadow-lg shadow-brand-orange-500/20 inline-flex items-center gap-2 disabled:opacity-50"
                    >
                        <span>{{ form.processing ? t('mp_creating_btn') : t('mp_create_btn') }}</span>
                        <ArrowRight class="w-4 h-4" />
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>
