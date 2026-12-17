<script setup>
import { ref, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import ExploreMap from '@/Components/ExploreMap.vue';
import { useLocale } from '@/composables/useLocale';
import { useCurrency } from '@/composables/useCurrency';
import { 
    Search, 
    Filter, 
    MapPin, 
    Star, 
    ShieldCheck, 
    Crown,
    Grid, 
    Map as MapIcon, 
    ArrowRight, 
    X,
    SlidersHorizontal,
    Sparkles,
    CheckCircle2,
    Utensils,
    Scissors,
    Shirt,
    Truck,
    Hammer,
    Heart,
    Music,
    Car,
    Home,
    Store,
    Zap,
    Globe,
    Wrench,
    Laptop,
    Camera,
    GraduationCap,
    Dumbbell,
    Briefcase,
    Scale
} from 'lucide-vue-next';

const props = defineProps({
    categories: {
        type: Array,
        default: () => [],
    },
    artisans: {
        type: Array,
        default: () => [],
    },
    currentFilter: {
        type: Object,
        default: () => ({ category: 'all', city: '', min_rating: 0, country: 'all', fulfillment: 'all', tier: 'all' }),
    },
});

const { t, tCategory } = useLocale();
const { formatFromEur } = useCurrency();

const searchQuery = ref(props.currentFilter.city || '');
const selectedCategory = ref(props.currentFilter.category || 'all');
const minRating = ref(props.currentFilter.min_rating || 0);
const selectedCountry = ref(props.currentFilter.country || 'all');
const selectedFulfillment = ref(props.currentFilter.fulfillment || 'all');
const selectedTier = ref(props.currentFilter.tier || 'all');
const sortBy = ref('rating_desc');
const viewMode = ref('grid'); // 'grid' or 'map'
const activeMapPin = ref(null);

const availableCountries = computed(() => {
    const map = new Map();
    for (const artisan of props.artisans) {
        const name = (artisan.country || '').trim();
        if (!name) continue;
        if (!map.has(name)) {
            map.set(name, { name, count: 0 });
        }
        map.get(name).count += 1;
    }

    return Array.from(map.values()).sort((a, b) => a.name.localeCompare(b.name));
});

const hasActiveFilters = computed(() =>
    selectedCategory.value !== 'all' ||
    searchQuery.value.trim() !== '' ||
    minRating.value > 0 ||
    selectedCountry.value !== 'all' ||
    selectedFulfillment.value !== 'all' ||
    selectedTier.value !== 'all'
);

const categoryIcons = {
    'cooks': Utensils,
    'barbers': Scissors,
    'braiders': Sparkles,
    'tailors': Shirt,
    'makeup-beauty': Heart,
    'event-media': Music,
    'logistics': Truck,
    'carpenters': Hammer,
    'drivers': Car,
    'cleaners': Home,
    'restaurants': Utensils,
    'grocery': Store,
    'bakeries': Sparkles,
    'plumbers-hvac': Wrench,
    'electricians': Zap,
    'auto-mechanics': Wrench,
    'painters-decorators': Sparkles,
    'it-software': Laptop,
    'graphic-branding': Sparkles,
    'photography-video': Camera,
    'tutors-language': GraduationCap,
    'childcare-nannies': Heart,
    'eldercare-nursing': Heart,
    'fitness-wellness': Dumbbell,
    'accounting-tax': Briefcase,
    'legal-immigration': Scale,
    'translation-admin': Globe,
    'event-planners': Music,
    'gardening-landscaping': Home,
    'security-stewards': ShieldCheck,
};

const tierRank = (artisan) => (artisan.is_pro ? 2 : (artisan.is_standard ? 1 : 0));

// Filtered and sorted artisans list
const filteredArtisans = computed(() => {
    let list = [...props.artisans];

    if (selectedCategory.value !== 'all') {
        list = list.filter(a => a.category_slug === selectedCategory.value);
    }

    if (selectedCountry.value !== 'all') {
        const wanted = selectedCountry.value.toLowerCase();
        list = list.filter(a =>
            (a.country || '').toLowerCase() === wanted ||
            (a.country_code || '').toLowerCase() === wanted
        );
    }

    if (selectedFulfillment.value === 'physical') {
        list = list.filter(a => a.is_physical_store);
    } else if (selectedFulfillment.value === 'mobile') {
        list = list.filter(a => a.business_type === 'MOBILE_ARTISAN' || a.business_type === 'HYBRID');
    } else if (selectedFulfillment.value === 'pickup') {
        list = list.filter(a => Boolean(a.offers_pickup));
    } else if (selectedFulfillment.value === 'delivery') {
        list = list.filter(a => Boolean(a.offers_delivery));
    }

    if (selectedTier.value === 'pro') {
        list = list.filter(a => Boolean(a.is_pro));
    } else if (selectedTier.value === 'standard') {
        list = list.filter(a => Boolean(a.is_standard));
    }

    if (searchQuery.value.trim() !== '') {
        const q = searchQuery.value.toLowerCase();
        list = list.filter(a => 
            a.business_name.toLowerCase().includes(q) ||
            a.city.toLowerCase().includes(q) ||
            a.country.toLowerCase().includes(q) ||
            a.bio.toLowerCase().includes(q) ||
            (a.category_name || '').toLowerCase().includes(q) ||
            (a.address_line || '').toLowerCase().includes(q)
        );
    }

    if (minRating.value > 0) {
        list = list.filter(a => a.rating >= minRating.value);
    }

    if (sortBy.value === 'rating_desc') {
        list.sort((a, b) =>
            (tierRank(b) - tierRank(a)) ||
            (Number(b.rating || 0) - Number(a.rating || 0)) ||
            (Number(b.total_reviews || 0) - Number(a.total_reviews || 0))
        );
    } else if (sortBy.value === 'reviews_desc') {
        list.sort((a, b) => b.total_reviews - a.total_reviews);
    } else if (sortBy.value === 'price_asc') {
        list.sort((a, b) => Number(a.starting_price ?? a.hourly_rate ?? 0) - Number(b.starting_price ?? b.hourly_rate ?? 0));
    } else if (sortBy.value === 'price_desc') {
        list.sort((a, b) => Number(b.starting_price ?? b.hourly_rate ?? 0) - Number(a.starting_price ?? a.hourly_rate ?? 0));
    }

    return list;
});

const selectCategory = (slug) => {
    selectedCategory.value = slug;
    activeMapPin.value = null;
};

const resetFilters = () => {
    searchQuery.value = '';
    selectedCategory.value = 'all';
    minRating.value = 0;
    selectedCountry.value = 'all';
    selectedFulfillment.value = 'all';
    selectedTier.value = 'all';
    sortBy.value = 'rating_desc';
    activeMapPin.value = null;
};
</script>

<template>
    <Head :title="t('explore_head_title')" />

    <PublicLayout>
        <div class="min-h-screen py-10">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <!-- Header Title & Tagline -->
                <div class="mb-8">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-brand-teal-900/40 border border-brand-teal-700/40 text-xs font-semibold text-brand-teal-300 mb-2">
                        <Sparkles class="w-3.5 h-3.5" />
                        <span>{{ t('explore_badge') }}</span>
                    </div>
                    <h1 class="text-3xl sm:text-4xl font-extrabold text-white font-display">
                        {{ t('explore_title') }}
                    </h1>
                    <p class="text-slate-400 text-sm mt-1 max-w-2xl">
                        {{ t('explore_subtitle') }}
                    </p>
                </div>

                <!-- Search & Filters Strip -->
                <div class="p-4 rounded-3xl glass-panel mb-8 space-y-4">
                    <div class="flex flex-col xl:flex-row gap-3 items-stretch xl:items-center justify-between">
                        <!-- Search input -->
                        <div class="relative w-full xl:w-80 shrink-0">
                            <Search class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                            <input 
                                v-model="searchQuery"
                                type="text"
                                :placeholder="t('explore_search_placeholder')"
                                class="w-full pl-10 pr-4 py-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white placeholder-slate-400 text-sm focus:ring-1 focus:ring-brand-orange-500"
                            />
                            <button 
                                v-if="searchQuery" 
                                @click="searchQuery = ''" 
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-white"
                            >
                                <X class="w-4 h-4" />
                            </button>
                        </div>

                        <!-- Secondary Filters (Country, Fulfillment, Tier, Rating, Sort, View toggle) -->
                        <div class="flex flex-wrap items-center gap-2.5 w-full xl:w-auto justify-between xl:justify-end">
                            <!-- Country filter -->
                            <select
                                v-model="selectedCountry"
                                @change="activeMapPin = null"
                                class="py-2.5 px-3 rounded-xl bg-[#111A22] border border-white/10 text-white text-xs focus:ring-1 focus:ring-brand-orange-500"
                            >
                                <option value="all">{{ t('explore_all_countries') }}</option>
                                <option v-for="country in availableCountries" :key="country.name" :value="country.name">
                                    {{ country.name }} ({{ country.count }})
                                </option>
                            </select>

                            <!-- Service Mode / Fulfillment filter -->
                            <select
                                v-model="selectedFulfillment"
                                @change="activeMapPin = null"
                                class="py-2.5 px-3 rounded-xl bg-[#111A22] border border-white/10 text-white text-xs focus:ring-1 focus:ring-brand-orange-500"
                            >
                                <option value="all">{{ t('explore_all_fulfillment') }}</option>
                                <option value="physical">{{ t('explore_mode_physical') }}</option>
                                <option value="mobile">{{ t('explore_mode_mobile') }}</option>
                                <option value="pickup">{{ t('explore_mode_pickup') }}</option>
                                <option value="delivery">{{ t('explore_mode_delivery') }}</option>
                            </select>

                            <!-- Business Tier filter -->
                            <select
                                v-model="selectedTier"
                                @change="activeMapPin = null"
                                class="py-2.5 px-3 rounded-xl bg-[#111A22] border border-white/10 text-white text-xs focus:ring-1 focus:ring-brand-orange-500"
                            >
                                <option value="all">{{ t('explore_all_tiers') }}</option>
                                <option value="pro">{{ t('explore_tier_pro') }}</option>
                                <option value="standard">{{ t('explore_tier_standard') }}</option>
                            </select>

                            <!-- Rating filter -->
                            <select 
                                v-model="minRating"
                                class="py-2.5 px-3 rounded-xl bg-[#111A22] border border-white/10 text-white text-xs focus:ring-1 focus:ring-brand-orange-500"
                            >
                                <option :value="0">{{ t('explore_all_ratings') }}</option>
                                <option :value="4.5">{{ t('explore_stars_45') }}</option>
                                <option :value="4.9">{{ t('explore_stars_49') }}</option>
                            </select>

                            <!-- Sort dropdown -->
                            <select 
                                v-model="sortBy"
                                class="py-2.5 px-3 rounded-xl bg-[#111A22] border border-white/10 text-white text-xs focus:ring-1 focus:ring-brand-orange-500"
                            >
                                <option value="rating_desc">{{ t('explore_sort_rating') }}</option>
                                <option value="reviews_desc">{{ t('explore_sort_reviews') }}</option>
                                <option value="price_asc">{{ t('explore_sort_price_asc') }}</option>
                                <option value="price_desc">{{ t('explore_sort_price_desc') }}</option>
                            </select>

                            <!-- View Mode Toggle -->
                            <div class="flex items-center p-1 rounded-xl bg-black/40 border border-white/10">
                                <button
                                    type="button"
                                    @click="viewMode = 'grid'"
                                    :class="[
                                        'p-1.5 rounded-lg text-xs font-semibold flex items-center gap-1 transition-colors',
                                        viewMode === 'grid' ? 'bg-brand-orange-500 text-white' : 'text-slate-400 hover:text-white'
                                    ]"
                                    :title="t('explore_grid_view')"
                                >
                                    <Grid class="w-4 h-4" />
                                </button>
                                <button
                                    type="button"
                                    @click="viewMode = 'map'"
                                    :class="[
                                        'p-1.5 rounded-lg text-xs font-semibold flex items-center gap-1 transition-colors',
                                        viewMode === 'map' ? 'bg-brand-teal-600 text-white' : 'text-slate-400 hover:text-white'
                                    ]"
                                    :title="t('explore_map_view')"
                                >
                                    <MapIcon class="w-4 h-4" />
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Category Pills Scrollable -->
                    <div class="flex items-center gap-2 overflow-x-auto pb-1 pt-1 no-scrollbar">
                        <button
                            type="button"
                            @click="selectCategory('all')"
                            :class="[
                                'px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition-all',
                                selectedCategory === 'all' 
                                    ? 'bg-brand-orange-500 text-white shadow-md shadow-brand-orange-500/25' 
                                    : 'bg-white/[0.04] text-slate-300 hover:bg-white/[0.08] hover:text-white border border-white/10'
                            ]"
                        >
                            {{ t('explore_all_categories', { count: artisans.length }) }}
                        </button>
                        <button
                            v-for="cat in categories"
                            :key="cat.slug"
                            type="button"
                            @click="selectCategory(cat.slug)"
                            :class="[
                                'px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition-all flex items-center gap-1.5',
                                selectedCategory === cat.slug 
                                    ? 'bg-brand-teal-600 text-white shadow-md shadow-brand-teal-600/25' 
                                    : 'bg-white/[0.04] text-slate-300 hover:bg-white/[0.08] hover:text-white border border-white/10'
                            ]"
                        >
                            <component :is="categoryIcons[cat.slug] || Sparkles" class="w-3.5 h-3.5" />
                            <span>{{ tCategory(cat.slug, cat.name) }}</span>
                        </button>
                    </div>
                </div>

                <!-- Active Filter Tags & Count -->
                <div class="flex items-center justify-between text-xs text-slate-400 mb-6">
                    <div>
                        {{ t('explore_showing_prefix') }} <strong class="text-white">{{ filteredArtisans.length }}</strong> {{ t('explore_showing_suffix') }}
                    </div>
                    <button 
                        v-if="hasActiveFilters" 
                        @click="resetFilters" 
                        class="text-brand-orange-400 hover:underline"
                    >
                        {{ t('explore_reset_all_filters') }}
                    </button>
                </div>

                <!-- ========================================== -->
                <!-- VIEW 1: GRID MODE -->
                <!-- ========================================== -->
                <div v-if="viewMode === 'grid'">
                    <div v-if="filteredArtisans.length > 0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <div 
                            v-for="artisan in filteredArtisans" 
                            :key="artisan.id"
                            :class="[
                                'rounded-3xl glass-panel overflow-hidden flex flex-col group transition-all duration-300 shadow-xl',
                                artisan.is_pro
                                    ? 'border-amber-400/50 ring-1 ring-amber-400/25 shadow-amber-500/10 hover:border-amber-300/70'
                                    : artisan.is_standard
                                        ? 'border-blue-400/50 ring-1 ring-blue-400/25 shadow-blue-500/10 hover:border-blue-300/70'
                                        : 'hover:border-white/25'
                            ]"
                        >
                            <!-- Cover & Badges -->
                            <div class="relative">
                                <div class="relative h-48 overflow-hidden bg-gradient-to-br from-[#0F2430] via-[#0B1520] to-[#1D1422]">
                                    <img 
                                        v-if="artisan.cover_image"
                                        :src="artisan.cover_image" 
                                        :alt="artisan.business_name" 
                                        class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                                    />
                                    <div class="absolute inset-0 bg-gradient-to-t from-[#0B1117] via-transparent to-transparent"></div>

                                    <!-- Category & Pro Business Badge -->
                                    <div class="absolute top-3 left-3 flex flex-wrap items-center gap-1.5">
                                        <span class="px-2.5 py-1 rounded-full bg-black/60 backdrop-blur-md text-[11px] font-semibold text-white">
                                            {{ tCategory(artisan.category_slug || artisan.category_name, artisan.category_name) }}
                                        </span>
                                        <span
                                            v-if="artisan.is_pro"
                                            class="px-2.5 py-1 rounded-full bg-gradient-to-r from-amber-400 via-yellow-300 to-amber-500 text-[10px] font-black tracking-wide text-slate-950 shadow-lg shadow-amber-500/30 ring-1 ring-amber-200/70 inline-flex items-center gap-1"
                                            :title="t('explore_pro_subscriber_verified')"
                                        >
                                            <Crown class="w-3 h-3 text-slate-950 fill-amber-600/30" />
                                            <span>{{ t('explore_pro_business') }}</span>
                                        </span>
                                        <span
                                            v-else-if="artisan.is_standard"
                                            class="px-2.5 py-1 rounded-full bg-gradient-to-r from-blue-500 via-sky-400 to-blue-600 text-[10px] font-black tracking-wide text-white shadow-lg shadow-blue-500/30 ring-1 ring-blue-200/70 inline-flex items-center gap-1"
                                            :title="t('explore_standard_subscriber_verified')"
                                        >
                                            <Store class="w-3 h-3 text-white" />
                                            <span>{{ t('explore_standard_business') }}</span>
                                        </span>
                                    </div>

                                    <div class="absolute top-3 right-3 px-2 py-1 rounded-lg bg-black/60 backdrop-blur-md text-xs font-bold text-amber-300 flex items-center gap-1">
                                        <Star class="w-3 h-3 fill-current" />
                                        <span>{{ artisan.rating }} ({{ artisan.total_reviews }})</span>
                                    </div>
                                </div>

                                <!-- Avatar -->
                                <div :class="['absolute -bottom-5 left-5 z-10 w-14 h-14 rounded-2xl overflow-hidden shadow-xl bg-[#0B1117]', artisan.is_pro ? 'ring-2 ring-amber-400' : artisan.is_standard ? 'ring-2 ring-blue-400' : 'ring-2 ring-[#0B1117]']">
                                    <UserAvatar
                                        :src="artisan.avatar"
                                        :name="artisan.business_name || artisan.owner_name"
                                        :alt="artisan.owner_name"
                                        text-class="text-sm"
                                    />
                                </div>
                            </div>

                            <!-- Card Body -->
                            <div class="p-6 pt-8 flex-1 flex flex-col justify-between">
                                <div>
                                    <div class="flex items-center gap-2 mb-1">
                                        <h3 class="font-bold text-white text-lg truncate group-hover:text-brand-orange-400 transition-colors">
                                            {{ artisan.business_name }}
                                        </h3>
                                        <ShieldCheck class="w-4 h-4 text-emerald-400 flex-shrink-0" :title="t('explore_kyc_doc_verified')" />
                                        <span
                                            v-if="artisan.is_pro"
                                            class="px-1.5 py-0.5 rounded-md bg-amber-400/15 border border-amber-400/40 text-amber-300 text-[9px] font-black uppercase tracking-wider inline-flex items-center gap-0.5 flex-shrink-0"
                                            :title="t('explore_pro_subscriber')"
                                        >
                                            <Crown class="w-2.5 h-2.5" />
                                            <span>{{ t('explore_pro_short') }}</span>
                                        </span>
                                        <span
                                            v-else-if="artisan.is_standard"
                                            class="px-1.5 py-0.5 rounded-md bg-blue-400/15 border border-blue-400/40 text-blue-300 text-[9px] font-black uppercase tracking-wider inline-flex items-center gap-0.5 flex-shrink-0"
                                            :title="t('explore_standard_subscriber')"
                                        >
                                            <Store class="w-2.5 h-2.5" />
                                            <span>{{ t('explore_standard_short') }}</span>
                                        </span>
                                    </div>

                                    <p class="text-xs text-slate-400 flex items-center gap-1 mb-3">
                                        <MapPin class="w-3.5 h-3.5 text-brand-orange-400" />
                                        <span>{{ artisan.city }}, {{ artisan.country }}</span>
                                        <span class="text-slate-600">•</span>
                                        <span class="text-brand-teal-300">{{ artisan.response_time }}</span>
                                    </p>

                                    <p class="text-xs text-slate-300 line-clamp-2 leading-relaxed mb-4">
                                        {{ artisan.bio }}
                                    </p>

                                    <!-- Spoken languages -->
                                    <div class="flex flex-wrap gap-1.5 mb-2">
                                        <span 
                                            v-for="lang in artisan.languages" 
                                            :key="lang"
                                            class="px-2 py-0.5 rounded-md bg-white/[0.04] text-[10px] text-slate-400"
                                        >
                                            {{ lang }}
                                        </span>
                                    </div>
                                </div>

                                <!-- Price & Action -->
                                <div class="mt-4 pt-4 border-t border-white/[0.08] flex items-center justify-between gap-3">
                                    <div v-if="artisan.is_physical_store" class="min-w-0">
                                        <span class="text-[10px] text-brand-teal-300 font-semibold block truncate">
                                            {{ [artisan.offers_pickup ? t('store_pickup_short') : null, artisan.offers_delivery ? t('store_delivery_short') : null].filter(Boolean).join(' • ') }}
                                            <span class="text-slate-400"> &bull; ~{{ artisan.prep_time_minutes || 30 }}m</span>
                                        </span>
                                        <div class="text-base font-extrabold text-white">
                                            {{ Number(artisan.starting_price ?? artisan.hourly_rate ?? 0) > 0 ? t('store_from_price', { price: formatFromEur(artisan.starting_price ?? artisan.hourly_rate) }) : t('store_browse_menu') }}
                                        </div>
                                    </div>
                                    <div v-else>
                                        <span class="text-[10px] text-slate-400 block uppercase tracking-wider">{{ t('explore_member_rate') }}</span>
                                        <div class="flex items-baseline gap-1">
                                            <span class="text-base font-extrabold text-white">
                                                {{ formatFromEur(artisan.hourly_rate) }}
                                            </span>
                                            <span class="text-xs text-slate-400">/{{ t('explore_per_hr') }}</span>
                                        </div>
                                    </div>

                                    <Link 
                                        :href="route('artisan.show', artisan.slug)"
                                        class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-gradient-to-r from-brand-orange-500 to-amber-500 hover:from-brand-orange-600 hover:to-orange-500 shadow-md shadow-brand-orange-500/20 transition-all flex items-center gap-1.5 shrink-0"
                                    >
                                        <span>{{ artisan.is_physical_store ? t('explore_shop_menu') : t('explore_view_storefront') }}</span>
                                        <ArrowRight class="w-3.5 h-3.5" />
                                    </Link>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Empty State -->
                    <div v-else class="text-center py-20 rounded-3xl glass-panel p-8">
                        <div class="w-16 h-16 mx-auto rounded-2xl bg-white/[0.05] border border-white/10 flex items-center justify-center text-slate-400 mb-4">
                            <Search class="w-8 h-8" />
                        </div>
                        <h3 class="text-xl font-bold text-white font-display">{{ t('explore_empty_title') }}</h3>
                        <p class="text-slate-400 text-sm mt-1 max-w-md mx-auto">
                            {{ t('explore_empty_desc') }}
                        </p>
                        <button 
                            @click="resetFilters" 
                            class="mt-6 px-6 py-2.5 rounded-xl font-bold text-sm text-white bg-brand-orange-500 hover:bg-brand-orange-600 transition-colors"
                        >
                            {{ t('explore_reset_filters') }}
                        </button>
                    </div>
                </div>

                <!-- ========================================== -->
                <!-- VIEW 2: INTERACTIVE MAP VIEW -->
                <!-- ========================================== -->
                <div v-else class="flex flex-col lg:grid lg:grid-cols-12 gap-6 lg:h-[650px]">
                    <!-- Left list preview (Col 5) -->
                    <div class="lg:col-span-5 max-h-[340px] lg:max-h-full overflow-y-auto space-y-4 pr-1">
                        <div 
                            v-for="artisan in filteredArtisans" 
                            :key="artisan.id"
                            @click="activeMapPin = artisan"
                            :class="[
                                'p-4 rounded-2xl glass-panel cursor-pointer transition-all border',
                                activeMapPin?.id === artisan.id 
                                    ? 'border-brand-orange-500 bg-[#16222F]' 
                                    : 'border-white/10 hover:border-white/20'
                            ]"
                        >
                            <div class="flex items-center gap-3">
                                <div class="w-12 h-12 rounded-xl overflow-hidden shrink-0 bg-[#0B1117]">
                                    <UserAvatar
                                        :src="artisan.avatar"
                                        :name="artisan.business_name || artisan.owner_name"
                                        :alt="artisan.owner_name"
                                        text-class="text-xs"
                                    />
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center justify-between gap-2">
                                        <div class="flex items-center gap-1.5 min-w-0">
                                            <h4 class="text-sm font-bold text-white truncate">{{ artisan.business_name }}</h4>
                                            <span
                                                v-if="artisan.is_pro"
                                                class="px-1.5 py-0.5 rounded-md bg-gradient-to-r from-amber-400 to-amber-500 text-slate-950 text-[9px] font-black uppercase tracking-wider inline-flex items-center gap-0.5 flex-shrink-0"
                                            >
                                                <Crown class="w-2.5 h-2.5" />
                                                <span>{{ t('explore_pro_short') }}</span>
                                            </span>
                                            <span
                                                v-else-if="artisan.is_standard"
                                                class="px-1.5 py-0.5 rounded-md bg-gradient-to-r from-blue-500 to-sky-500 text-white text-[9px] font-black uppercase tracking-wider inline-flex items-center gap-0.5 flex-shrink-0"
                                            >
                                                <Store class="w-2.5 h-2.5" />
                                                <span>{{ t('explore_standard_short') }}</span>
                                            </span>
                                        </div>
                                        <span class="text-xs font-bold text-amber-300 flex-shrink-0">★ {{ artisan.rating }}</span>
                                    </div>
                                    <p class="text-xs text-slate-400 flex items-center gap-1 mt-0.5">
                                        <MapPin class="w-3 h-3 text-brand-orange-400" />
                                        <span>{{ artisan.city }}, {{ artisan.country }}</span>
                                    </p>
                                    <div class="mt-2 flex items-center justify-between text-xs">
                                        <span v-if="artisan.is_physical_store" class="text-brand-orange-400 font-semibold">
                                            {{ Number(artisan.starting_price ?? artisan.hourly_rate ?? 0) > 0 ? t('store_from_price', { price: formatFromEur(artisan.starting_price ?? artisan.hourly_rate) }) : t('store_browse_menu') }}
                                            <span class="text-slate-400 font-normal"> • ~{{ artisan.prep_time_minutes || 30 }}m</span>
                                        </span>
                                        <span v-else class="text-brand-orange-400 font-semibold">{{ formatFromEur(artisan.hourly_rate) }}/{{ t('explore_per_hr') }}</span>
                                        <Link :href="route('artisan.show', artisan.slug)" class="text-white hover:underline text-[11px] font-bold">
                                            {{ artisan.is_physical_store ? t('explore_shop_menu') : t('explore_open_profile') }} →
                                        </Link>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right Interactive Map Area (Col 7) -->
                    <div class="lg:col-span-7 h-[430px] lg:h-full rounded-3xl glass-panel relative overflow-hidden border border-white/10 bg-[#060B10]">
                        <ExploreMap
                            :artisans="filteredArtisans"
                            :active-artisan-id="activeMapPin?.id ?? null"
                            @select="activeMapPin = $event"
                        />

                        <!-- Active Pin Detail Popover -->
                        <div 
                            v-if="activeMapPin" 
                            class="absolute bottom-4 left-4 right-4 z-[450] p-4 rounded-2xl bg-[#0B1117]/95 border border-brand-orange-500/50 shadow-2xl backdrop-blur-xl flex flex-wrap items-center justify-between gap-3 animate-in slide-in-from-bottom-4 duration-300"
                        >
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-12 h-12 rounded-xl overflow-hidden shrink-0 bg-[#0B1117]">
                                    <UserAvatar
                                        :src="activeMapPin.avatar"
                                        :name="activeMapPin.business_name || activeMapPin.owner_name"
                                        text-class="text-xs"
                                    />
                                </div>
                                <div class="min-w-0">
                                    <h4 class="text-sm font-bold text-white truncate">{{ activeMapPin.business_name }}</h4>
                                    <div class="text-xs text-slate-300 truncate">{{ activeMapPin.city }}, {{ activeMapPin.country }} • ★ {{ activeMapPin.rating }}</div>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 ml-auto">
                                <Link 
                                    :href="route('artisan.show', activeMapPin.slug)" 
                                    class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-brand-orange-500 hover:bg-brand-orange-600 transition-colors"
                                >
                                    {{ t('explore_view_profile') }}
                                </Link>
                                <button
                                    type="button"
                                    @click="activeMapPin = null"
                                    class="p-2 rounded-xl text-slate-400 hover:text-white hover:bg-white/10 transition-colors"
                                    aria-label="Close"
                                >
                                    <X class="w-4 h-4" />
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </PublicLayout>
</template>
