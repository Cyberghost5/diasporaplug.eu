<script setup>
import { ref, computed } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { useLocale } from '@/composables/useLocale';
import { useCurrency } from '@/composables/useCurrency';
import {
    ArrowLeft,
    ArrowRight,
    Building2,
    Eye,
    ImagePlus,
    Images,
    MapPin,
    Sparkles,
    Store,
    Trash2,
    Truck,
    Globe,
    Clock,
    CheckCircle2,
    Crown,
    Link2,
    Lock,
    Plus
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
    portfolioItems: {
        type: Array,
        default: () => [],
    },
});

const { t, tCategory } = useLocale();
const { formatFromEur } = useCurrency();

const countryOptions = [
    { name: 'France', code: 'FR' },
    { name: 'Italy', code: 'IT' },
    { name: 'Germany', code: 'DE' },
    { name: 'United Kingdom', code: 'GB' },
    { name: 'Netherlands', code: 'NL' },
    { name: 'Belgium', code: 'BE' },
    { name: 'Spain', code: 'ES' },
    { name: 'Portugal', code: 'PT' },
    { name: 'Ireland', code: 'IE' },
    { name: 'Switzerland', code: 'CH' },
    { name: 'Austria', code: 'AT' },
    { name: 'Sweden', code: 'SE' },
    { name: 'Denmark', code: 'DK' },
    { name: 'Poland', code: 'PL' },
    { name: 'United States', code: 'US' },
    { name: 'Canada', code: 'CA' },
    { name: 'Nigeria', code: 'NG' },
    { name: 'Ghana', code: 'GH' },
];

const initialCountryMatch = countryOptions.find(
    (c) => c.name.toLowerCase() === String(props.profile.country || '').toLowerCase()
);

const selectedCountryOption = ref(initialCountryMatch ? initialCountryMatch.name : 'OTHER');

const maxSocialLinks = computed(() => Number(props.profile?.max_social_links ?? 0));

const buildSocialSlots = (savedLinks, limit) => {
    const clean = Array.isArray(savedLinks) ? savedLinks.filter(Boolean).slice(0, limit) : [];
    if (limit <= 0) return [];
    const targetCount = limit >= 3 ? Math.max(3, clean.length) : 1;
    while (clean.length < targetCount && clean.length < limit) {
        clean.push('');
    }
    return clean;
};

const form = useForm({
    business_name: props.profile.business_name || '',
    business_type: props.profile.business_type || 'MOBILE_ARTISAN',
    category_id: props.profile.category_id || (props.categories?.[0]?.id ?? ''),
    bio: props.profile.bio || '',
    city: props.profile.city || '',
    country: props.profile.country || 'France',
    country_code: props.profile.country_code || 'FR',
    address_line: props.profile.address_line || '',
    offers_pickup: Boolean(props.profile.offers_pickup),
    offers_delivery: Boolean(props.profile.offers_delivery),
    prep_time_minutes: Number(props.profile.prep_time_minutes ?? 30),
    service_radius_km: Number(props.profile.service_radius_km ?? 25),
    hourly_rate: Number(props.profile.hourly_rate ?? 35),
    years_active: Number(props.profile.years_active ?? 1),
    response_time: props.profile.response_time || '< 30 mins',
    languages: Array.isArray(props.profile.languages) ? props.profile.languages.join(', ') : 'English',
    social_links: buildSocialSlots(props.profile.social_links, Number(props.profile?.max_social_links ?? 0)),
    avatar: null,
    remove_avatar: false,
    cover_image: null,
    remove_cover: false,
});

const addSocialSlot = () => {
    if (form.social_links.length < maxSocialLinks.value) {
        form.social_links.push('');
    }
};

const removeSocialSlot = (index) => {
    if (form.social_links.length > 1) {
        form.social_links.splice(index, 1);
    } else if (form.social_links.length === 1) {
        form.social_links[0] = '';
    }
};

const avatarInput = ref(null);
const coverInput = ref(null);
const avatarPreviewUrl = ref(null);
const coverPreviewUrl = ref(null);

const isPhysicalStoreMode = computed(() => ['PHYSICAL_STORE', 'HYBRID'].includes(form.business_type));

const displayLogo = computed(() => {
    if (avatarPreviewUrl.value) return avatarPreviewUrl.value;
    if (form.remove_avatar) return null;
    return props.profile.avatar_url || null;
});

const displayCover = computed(() => {
    if (coverPreviewUrl.value) return coverPreviewUrl.value;
    if (form.remove_cover) return null;
    return props.profile.cover_image || null;
});

const onCountryChange = () => {
    if (selectedCountryOption.value === 'OTHER') {
        return;
    }
    const found = countryOptions.find((c) => c.name === selectedCountryOption.value);
    if (found) {
        form.country = found.name;
        form.country_code = found.code;
    }
};

const handleLogoSelected = (e) => {
    const file = e.target.files?.[0] || null;
    if (!file) return;
    form.avatar = file;
    form.remove_avatar = false;
    avatarPreviewUrl.value = URL.createObjectURL(file);
};

const clearLogo = () => {
    form.avatar = null;
    form.remove_avatar = true;
    avatarPreviewUrl.value = null;
    if (avatarInput.value) avatarInput.value.value = '';
};

const handleCoverSelected = (e) => {
    const file = e.target.files?.[0] || null;
    if (!file) return;
    form.cover_image = file;
    form.remove_cover = false;
    coverPreviewUrl.value = URL.createObjectURL(file);
};

const clearCover = () => {
    form.cover_image = null;
    form.remove_cover = true;
    coverPreviewUrl.value = null;
    if (coverInput.value) coverInput.value.value = '';
};

const submitBusiness = () => {
    form
        .transform((data) => {
            const payload = {
                ...data,
                hourly_rate: isPhysicalStoreMode.value ? null : data.hourly_rate,
            };
            if (maxSocialLinks.value <= 0) {
                delete payload.social_links;
            }
            return payload;
        })
        .post(route('artisan.business.update'), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                form.avatar = null;
                form.cover_image = null;
                form.remove_avatar = false;
                form.remove_cover = false;
                if (maxSocialLinks.value > 0) {
                    form.social_links = buildSocialSlots(props.profile.social_links, maxSocialLinks.value);
                }
            },
        });
};

const portfolioInput = ref(null);
const portfolioForm = useForm({
    image: null,
    caption: '',
});

const uploadPortfolioItem = () => {
    if (!portfolioForm.image) return;
    portfolioForm.post(route('artisan.portfolio.store'), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            portfolioForm.reset();
            if (portfolioInput.value) {
                portfolioInput.value.value = '';
            }
        },
    });
};

const removePortfolioItem = (item) => {
    router.delete(route('artisan.portfolio.delete', item.id), { preserveScroll: true });
};
</script>

<template>
    <Head :title="t('ebiz_head_title')" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-extrabold text-white font-display flex items-center gap-2">
                        <Building2 class="w-6 h-6 text-brand-teal-400" />
                        <span>{{ t('ebiz_title') }}</span>
                    </h1>
                    <p class="text-xs text-slate-400 mt-0.5">{{ t('ebiz_subtitle') }}</p>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <Link
                        :href="route('artisan.dashboard')"
                        class="text-xs font-semibold text-slate-400 hover:text-white inline-flex items-center gap-1.5"
                    >
                        <ArrowLeft class="w-3.5 h-3.5" />
                        <span>{{ t('srv_back_dashboard') }}</span>
                    </Link>
                    <Link
                        v-if="profile.slug"
                        :href="route('artisan.show', profile.slug)"
                        class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-white/[0.06] hover:bg-white/[0.12] border border-white/10 inline-flex items-center gap-1.5"
                    >
                        <Eye class="w-3.5 h-3.5" />
                        <span>{{ t('ebiz_preview_btn') }}</span>
                    </Link>
                </div>
            </div>
        </template>

        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 pb-20 space-y-8">
            <div
                v-if="$page.props.flash?.status"
                class="p-4 rounded-2xl bg-emerald-500/15 border border-emerald-500/30 text-xs font-semibold text-emerald-300 flex items-center gap-2"
            >
                <CheckCircle2 class="w-4 h-4 shrink-0" />
                <span>{{ $page.props.flash.status }}</span>
            </div>

            <!-- Live Visual Storefront Preview -->
            <div class="rounded-3xl glass-panel border border-white/10 overflow-hidden shadow-2xl">
                <div class="relative">
                    <div class="relative h-44 sm:h-52 overflow-hidden bg-gradient-to-br from-[#0F2430] via-[#0B1520] to-[#1D1422]">
                        <img
                            v-if="displayCover"
                            :src="displayCover"
                            :alt="form.business_name"
                            class="w-full h-full object-cover"
                        />
                        <div class="absolute inset-0 bg-gradient-to-t from-[#0B1117] via-transparent to-transparent"></div>
                    </div>

                    <div class="absolute -bottom-6 left-6 z-10 w-16 h-16 rounded-2xl overflow-hidden ring-2 ring-[#0B1117] shadow-xl bg-[#0B1117]">
                        <UserAvatar
                            :src="displayLogo"
                            :name="form.business_name || 'B'"
                            text-class="text-lg"
                        />
                    </div>
                </div>

                <div class="p-6 pt-9 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-extrabold text-white font-display">{{ form.business_name || t('onb_ph_business_name') }}</h2>
                        <p class="text-xs text-slate-400 flex items-center gap-1.5 mt-0.5">
                            <MapPin class="w-3.5 h-3.5 text-brand-orange-400" />
                            <span>{{ [form.address_line, form.city, form.country].filter(Boolean).join(', ') }}</span>
                        </p>
                    </div>
                    <div class="text-right">
                        <template v-if="isPhysicalStoreMode">
                            <span class="text-[11px] uppercase tracking-wider text-brand-teal-300 font-semibold block">
                                {{ t('prep_time_mins', { mins: form.prep_time_minutes || 30 }) }}
                            </span>
                            <span class="text-base font-black text-white">
                                {{ Number(profile.starting_price || 0) > 0 ? t('store_from_price', { price: formatFromEur(profile.starting_price) }) : t('store_browse_menu') }}
                            </span>
                        </template>
                        <template v-else>
                            <span class="text-[11px] uppercase tracking-wider text-slate-400 block">{{ t('onb_label_hourly_rate') }}</span>
                            <span class="text-xl font-black text-white">&euro;{{ form.hourly_rate }}</span>
                        </template>
                    </div>
                </div>
            </div>

            <form @submit.prevent="submitBusiness" class="space-y-8">
                <!-- 1. Branding, Logo & Background Cover -->
                <div class="p-6 sm:p-8 rounded-3xl glass-panel border border-white/10 space-y-6">
                    <h2 class="text-base font-extrabold text-white font-display flex items-center gap-2">
                        <ImagePlus class="w-4 h-4 text-brand-orange-400" />
                        <span>{{ t('ebiz_media_heading') }}</span>
                    </h2>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Business Logo / Avatar -->
                        <div class="p-4 rounded-2xl bg-white/[0.03] border border-white/10 space-y-3">
                            <div class="flex items-center gap-4">
                                <div class="w-16 h-16 rounded-2xl overflow-hidden ring-2 ring-white/10 shrink-0 bg-[#0B1117]">
                                    <UserAvatar
                                        :src="displayLogo"
                                        :name="form.business_name || 'B'"
                                        text-class="text-lg"
                                    />
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-white">{{ t('ebiz_logo_label') }}</label>
                                    <p class="text-[11px] text-slate-400 mt-0.5">{{ t('ebiz_logo_hint') }}</p>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <input
                                    ref="avatarInput"
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp,image/jpg"
                                    class="hidden"
                                    @change="handleLogoSelected"
                                />
                                <button
                                    type="button"
                                    @click="avatarInput?.click()"
                                    class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-white/[0.07] hover:bg-white/[0.14] border border-white/10 text-white transition-colors"
                                >
                                    {{ t('profile_avatar_upload_btn') }}
                                </button>
                                <button
                                    v-if="displayLogo"
                                    type="button"
                                    @click="clearLogo"
                                    class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-rose-500/10 hover:bg-rose-500/20 border border-rose-500/30 text-rose-300 transition-colors"
                                >
                                    {{ t('profile_avatar_remove_btn') }}
                                </button>
                            </div>
                            <p v-if="form.errors.avatar" class="text-[11px] text-rose-400">{{ form.errors.avatar }}</p>
                        </div>

                        <!-- Background Cover Image -->
                        <div class="p-4 rounded-2xl bg-white/[0.03] border border-white/10 space-y-3">
                            <div class="flex items-center gap-4">
                                <div class="w-24 h-16 rounded-2xl overflow-hidden border border-white/10 bg-[#0B1117] flex items-center justify-center shrink-0">
                                    <img v-if="displayCover" :src="displayCover" :alt="form.business_name" class="w-full h-full object-cover" />
                                    <span v-else class="text-[10px] text-slate-500 text-center px-1">{{ t('srv_cover_none') }}</span>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-white">{{ t('ebiz_cover_label') }}</label>
                                    <p class="text-[11px] text-slate-400 mt-0.5">{{ t('ebiz_cover_hint') }}</p>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <input
                                    ref="coverInput"
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp,image/jpg"
                                    class="hidden"
                                    @change="handleCoverSelected"
                                />
                                <button
                                    type="button"
                                    @click="coverInput?.click()"
                                    class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-white/[0.07] hover:bg-white/[0.14] border border-white/10 text-white transition-colors"
                                >
                                    {{ t('ebiz_cover_upload_btn') }}
                                </button>
                                <button
                                    v-if="displayCover"
                                    type="button"
                                    @click="clearCover"
                                    class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-rose-500/10 hover:bg-rose-500/20 border border-rose-500/30 text-rose-300 transition-colors"
                                >
                                    {{ t('ebiz_cover_remove_btn') }}
                                </button>
                            </div>
                            <p v-if="form.errors.cover_image" class="text-[11px] text-rose-400">{{ form.errors.cover_image }}</p>
                        </div>
                    </div>
                </div>

                <!-- 2. Business Identity, Mode & Description -->
                <div class="p-6 sm:p-8 rounded-3xl glass-panel border border-white/10 space-y-5">
                    <h2 class="text-base font-extrabold text-white font-display flex items-center gap-2">
                        <Sparkles class="w-4 h-4 text-brand-teal-400" />
                        <span>{{ t('ebiz_identity_heading') }}</span>
                    </h2>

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

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">{{ t('onb_label_business_name') }}</label>
                            <input
                                v-model="form.business_name"
                                type="text"
                                required
                                :placeholder="t('onb_ph_business_name')"
                                class="w-full px-4 py-3 rounded-xl bg-white/[0.04] border border-white/10 text-white text-sm focus:border-brand-teal-500 focus:ring-1 focus:ring-brand-teal-500"
                            />
                            <p v-if="form.errors.business_name" class="text-[11px] text-rose-400 mt-1">{{ form.errors.business_name }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">{{ t('ebiz_category_label') }}</label>
                            <select
                                v-model="form.category_id"
                                required
                                class="w-full px-4 py-3 rounded-xl bg-[#111A22] border border-white/10 text-white text-sm focus:border-brand-teal-500 focus:ring-1 focus:ring-brand-teal-500"
                            >
                                <option value="" disabled>{{ t('ebiz_category_placeholder') }}</option>
                                <option v-for="cat in categories" :key="cat.id" :value="cat.id">
                                    {{ tCategory(cat.slug, cat.name) }}
                                </option>
                            </select>
                            <p v-if="form.errors.category_id" class="text-[11px] text-rose-400 mt-1">{{ form.errors.category_id }}</p>
                        </div>

                        <div v-if="!isPhysicalStoreMode">
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                                {{ t('onb_label_hourly_rate') }}
                            </label>
                            <input
                                v-model.number="form.hourly_rate"
                                type="number"
                                min="5"
                                max="5000"
                                required
                                class="w-full px-4 py-3 rounded-xl bg-white/[0.04] border border-white/10 text-white text-sm font-bold focus:border-brand-teal-500 focus:ring-1 focus:ring-brand-teal-500"
                            />
                            <p v-if="form.errors.hourly_rate" class="text-[11px] text-rose-400 mt-1">{{ form.errors.hourly_rate }}</p>
                        </div>

                        <div v-else>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                                {{ t('ebiz_prep_time_label') }}
                            </label>
                            <select
                                v-model.number="form.prep_time_minutes"
                                class="w-full px-4 py-3 rounded-xl bg-[#111A22] border border-white/10 text-white text-sm font-bold focus:border-brand-orange-500 focus:ring-1 focus:ring-brand-orange-500"
                            >
                                <option :value="15">{{ t('prep_time_mins', { mins: 15 }) }}</option>
                                <option :value="30">{{ t('prep_time_mins', { mins: 30 }) }}</option>
                                <option :value="45">{{ t('prep_time_mins', { mins: 45 }) }}</option>
                                <option :value="60">{{ t('prep_time_mins', { mins: 60 }) }}</option>
                                <option :value="120">{{ t('prep_time_mins', { mins: 120 }) }}</option>
                            </select>
                            <p class="text-[11px] text-slate-400 mt-1">{{ t('ebiz_prep_time_hint') }}</p>
                        </div>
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
                        <p v-if="form.errors.bio" class="text-[11px] text-rose-400 mt-1">{{ form.errors.bio }}</p>
                    </div>
                </div>

                <!-- 3. Location, Country & Fulfillment -->
                <div class="p-6 sm:p-8 rounded-3xl glass-panel border border-white/10 space-y-5">
                    <h2 class="text-base font-extrabold text-white font-display flex items-center gap-2">
                        <Globe class="w-4 h-4 text-brand-orange-400" />
                        <span>{{ t('ebiz_location_heading') }}</span>
                    </h2>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">{{ t('ebiz_country_label') }}</label>
                            <select
                                v-model="selectedCountryOption"
                                @change="onCountryChange"
                                class="w-full px-4 py-3 rounded-xl bg-[#111A22] border border-white/10 text-white text-sm"
                            >
                                <option v-for="c in countryOptions" :key="c.code" :value="c.name">
                                    {{ c.name }} ({{ c.code }})
                                </option>
                                <option value="OTHER">{{ t('ebiz_country_other') }}</option>
                            </select>

                            <input
                                v-if="selectedCountryOption === 'OTHER'"
                                v-model="form.country"
                                type="text"
                                required
                                :placeholder="t('ebiz_custom_country_ph')"
                                class="w-full mt-2 px-4 py-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white text-sm"
                            />
                            <p v-if="form.errors.country" class="text-[11px] text-rose-400 mt-1">{{ form.errors.country }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">{{ t('onb_label_city') }}</label>
                            <input
                                v-model="form.city"
                                type="text"
                                required
                                :placeholder="t('onb_ph_city')"
                                class="w-full px-4 py-3 rounded-xl bg-white/[0.04] border border-white/10 text-white text-sm"
                            />
                            <p v-if="form.errors.city" class="text-[11px] text-rose-400 mt-1">{{ form.errors.city }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">{{ t('ebiz_radius_label') }}</label>
                            <input
                                v-model.number="form.service_radius_km"
                                type="number"
                                min="1"
                                max="500"
                                class="w-full px-4 py-3 rounded-xl bg-white/[0.04] border border-white/10 text-white text-sm"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">{{ t('ebiz_address_label') }}</label>
                        <input
                            v-model="form.address_line"
                            type="text"
                            :required="isPhysicalStoreMode"
                            :placeholder="t('onb_ph_store_address')"
                            class="w-full px-4 py-3 rounded-xl bg-white/[0.04] border border-white/10 text-white text-sm"
                        />
                        <p class="text-[11px] text-slate-400 mt-1">{{ t('ebiz_address_optional_hint') }}</p>
                        <p v-if="form.errors.address_line" class="text-[11px] text-rose-400 mt-1">{{ form.errors.address_line }}</p>
                    </div>

                    <div v-if="isPhysicalStoreMode" class="flex flex-wrap gap-5 pt-1 text-xs text-slate-200">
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

                <!-- 4. Experience & Languages -->
                <div class="p-6 sm:p-8 rounded-3xl glass-panel border border-white/10 space-y-5">
                    <h2 class="text-base font-extrabold text-white font-display flex items-center gap-2">
                        <Clock class="w-4 h-4 text-emerald-400" />
                        <span>{{ t('ebiz_ops_heading') }}</span>
                    </h2>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">{{ t('ebiz_years_label') }}</label>
                            <input
                                v-model.number="form.years_active"
                                type="number"
                                min="0"
                                max="80"
                                class="w-full px-4 py-3 rounded-xl bg-white/[0.04] border border-white/10 text-white text-sm"
                            />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">{{ t('ebiz_response_label') }}</label>
                            <select
                                v-model="form.response_time"
                                class="w-full px-4 py-3 rounded-xl bg-[#111A22] border border-white/10 text-white text-sm"
                            >
                                <option value="< 15 mins">&lt; 15 mins</option>
                                <option value="< 30 mins">&lt; 30 mins</option>
                                <option value="< 1 hour">&lt; 1 hour</option>
                                <option value="< 3 hours">&lt; 3 hours</option>
                                <option value="Same day">Same day</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">{{ t('ebiz_languages_label') }}</label>
                            <input
                                v-model="form.languages"
                                type="text"
                                :placeholder="t('ebiz_languages_ph')"
                                class="w-full px-4 py-3 rounded-xl bg-white/[0.04] border border-white/10 text-white text-sm"
                            />
                        </div>
                    </div>
                </div>

                <!-- 4b. Website & Social Media Links (Tier-Gated) -->
                <div class="p-6 sm:p-8 rounded-3xl glass-panel border border-white/10 space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="text-base font-extrabold text-white font-display flex items-center gap-2">
                                <Link2 class="w-4 h-4 text-brand-teal-400" />
                                <span>{{ t('ebiz_social_heading') }}</span>
                            </h2>
                            <p class="text-xs text-slate-400 mt-0.5">{{ t('ebiz_social_subtitle') }}</p>
                        </div>

                        <span
                            v-if="maxSocialLinks >= 3"
                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold bg-amber-500/15 text-amber-300 border border-amber-500/30"
                        >
                            <Crown class="w-3.5 h-3.5" />
                            <span>{{ t('ebiz_social_badge_pro', { max: maxSocialLinks }) }}</span>
                        </span>
                        <span
                            v-else-if="maxSocialLinks === 1"
                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold bg-sky-500/15 text-sky-300 border border-sky-500/30"
                        >
                            <Link2 class="w-3.5 h-3.5" />
                            <span>{{ t('ebiz_social_badge_std') }}</span>
                        </span>
                        <span
                            v-else
                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold bg-white/[0.06] text-slate-400 border border-white/10"
                        >
                            <Lock class="w-3.5 h-3.5" />
                            <span>{{ t('ebiz_social_badge_free') }}</span>
                        </span>
                    </div>

                    <!-- Normal / Free Tier Locked Notice -->
                    <div
                        v-if="maxSocialLinks <= 0"
                        class="p-4 sm:p-5 rounded-2xl bg-white/[0.02] border border-dashed border-white/15 flex flex-col sm:flex-row sm:items-center justify-between gap-4"
                    >
                        <div class="flex items-start gap-3">
                            <div class="w-9 h-9 rounded-xl bg-amber-500/15 text-amber-400 flex items-center justify-center flex-shrink-0">
                                <Lock class="w-4 h-4" />
                            </div>
                            <div>
                                <p class="text-sm font-bold text-white">{{ t('ebiz_social_locked_title') }}</p>
                                <p class="text-xs text-slate-400 mt-0.5 leading-relaxed">{{ t('ebiz_social_locked_desc') }}</p>
                            </div>
                        </div>
                        <Link
                            :href="route('subscription.show')"
                            class="px-4 py-2.5 rounded-xl text-xs font-bold text-white bg-gradient-to-r from-brand-orange-500 to-amber-500 hover:from-brand-orange-600 shadow-lg shadow-brand-orange-500/20 inline-flex items-center justify-center gap-1.5 whitespace-nowrap flex-shrink-0"
                        >
                            <Crown class="w-3.5 h-3.5" />
                            <span>{{ t('ebiz_social_upgrade_btn') }}</span>
                        </Link>
                    </div>

                    <!-- Standard / Pro Editable Inputs -->
                    <div v-else class="space-y-3">
                        <div
                            v-for="(linkValue, idx) in form.social_links"
                            :key="idx"
                            class="flex items-center gap-2.5"
                        >
                            <div class="relative flex-1">
                                <Globe class="w-4 h-4 text-slate-500 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                                <input
                                    v-model="form.social_links[idx]"
                                    type="text"
                                    :placeholder="t('ebiz_social_ph', { num: idx + 1 })"
                                    class="w-full pl-10 pr-4 py-3 rounded-xl bg-white/[0.04] border border-white/10 text-white placeholder-slate-500 text-sm focus:border-brand-teal-500 focus:ring-brand-teal-500"
                                />
                            </div>
                            <button
                                v-if="form.social_links.length > 1 || form.social_links[idx]"
                                type="button"
                                @click="removeSocialSlot(idx)"
                                class="p-3 rounded-xl bg-white/[0.04] hover:bg-rose-500/15 border border-white/10 hover:border-rose-500/30 text-slate-400 hover:text-rose-300 transition-colors"
                                :title="t('ebiz_social_remove')"
                            >
                                <Trash2 class="w-4 h-4" />
                            </button>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                            <button
                                v-if="maxSocialLinks > 1 && form.social_links.length < maxSocialLinks"
                                type="button"
                                @click="addSocialSlot"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold text-brand-teal-300 bg-brand-teal-500/10 hover:bg-brand-teal-500/20 border border-brand-teal-500/30 transition-colors"
                            >
                                <Plus class="w-3.5 h-3.5" />
                                <span>{{ t('ebiz_social_add_btn', { current: form.social_links.length, max: maxSocialLinks }) }}</span>
                            </button>
                            <p v-else-if="maxSocialLinks === 1" class="text-[11px] text-slate-400">
                                {{ t('ebiz_social_std_hint') }}
                                <Link :href="route('subscription.show')" class="text-brand-orange-400 hover:text-brand-orange-300 font-semibold ml-1 underline">
                                    {{ t('ebiz_social_upgrade_pro_inline') }}
                                </Link>
                            </p>
                            <p v-else class="text-[11px] text-slate-400">
                                {{ t('ebiz_social_pro_hint', { max: maxSocialLinks }) }}
                            </p>
                        </div>

                        <p v-if="form.errors.social_links" class="text-xs text-rose-400 font-medium">{{ form.errors.social_links }}</p>
                    </div>
                </div>

                <div class="flex justify-end">
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="px-7 py-3.5 rounded-2xl font-extrabold text-sm text-white bg-gradient-to-r from-brand-orange-500 to-amber-500 hover:from-brand-orange-600 shadow-xl shadow-brand-orange-500/25 disabled:opacity-50 inline-flex items-center gap-2 transition-all"
                    >
                        <span>{{ form.processing ? t('ebiz_saving') : t('ebiz_save_btn') }}</span>
                        <ArrowRight class="w-4 h-4" />
                    </button>
                </div>
            </form>

            <!-- 5. Work Samples / Portfolio Gallery (Independent from Business Form) -->
            <div class="p-6 sm:p-8 rounded-3xl glass-panel border border-white/10 space-y-5">
                <div>
                    <h2 class="text-base font-extrabold text-white font-display flex items-center gap-2">
                        <Images class="w-4 h-4 text-brand-teal-400" />
                        <span>{{ t('srv_portfolio_title') }}</span>
                    </h2>
                    <p class="text-xs text-slate-400 mt-0.5">{{ t('srv_portfolio_desc') }}</p>
                </div>

                <form @submit.prevent="uploadPortfolioItem" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
                    <div class="sm:col-span-5">
                        <input
                            ref="portfolioInput"
                            type="file"
                            accept="image/png,image/jpeg,image/webp"
                            @change="(e) => portfolioForm.image = e.target.files?.[0] || null"
                            class="block w-full text-xs text-slate-300 file:mr-2 file:py-2 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-white/10 file:text-white hover:file:bg-white/20"
                        />
                    </div>
                    <div class="sm:col-span-4">
                        <input
                            v-model="portfolioForm.caption"
                            type="text"
                            :placeholder="t('srv_portfolio_caption_placeholder')"
                            class="w-full px-3.5 py-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white text-xs"
                        />
                    </div>
                    <div class="sm:col-span-3">
                        <button
                            type="submit"
                            :disabled="!portfolioForm.image || portfolioForm.processing"
                            class="w-full py-2.5 rounded-xl text-xs font-bold text-white bg-brand-teal-600 hover:bg-brand-teal-700 disabled:opacity-40 transition-colors"
                        >
                            {{ t('srv_portfolio_add_btn') }}
                        </button>
                    </div>
                </form>
                <p v-if="portfolioForm.errors.image" class="text-[11px] text-rose-400">{{ portfolioForm.errors.image }}</p>

                <div v-if="portfolioItems.length > 0" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3 pt-1">
                    <div
                        v-for="item in portfolioItems"
                        :key="item.id"
                        class="relative group h-32 rounded-2xl overflow-hidden border border-white/10 bg-[#0B1117]"
                    >
                        <img :src="item.media_url" :alt="item.caption || profile.business_name" class="w-full h-full object-cover" />
                        <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-transparent to-transparent flex items-end justify-between p-2.5">
                            <span class="text-[11px] text-white truncate pr-2">{{ item.caption }}</span>
                            <button
                                type="button"
                                @click="removePortfolioItem(item)"
                                class="p-1.5 rounded-lg bg-rose-500/80 hover:bg-rose-600 text-white transition-colors"
                                :title="t('srv_delete')"
                            >
                                <Trash2 class="w-3.5 h-3.5" />
                            </button>
                        </div>
                    </div>
                </div>
                <p v-else class="text-xs text-slate-400 py-4 text-center">{{ t('srv_portfolio_empty') }}</p>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
