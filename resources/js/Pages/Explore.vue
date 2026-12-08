<script setup>
import { ref, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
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
        default: () => ({ category: 'all', city: '', min_rating: 0 }),
    },
});

const { t, tCategory } = useLocale();
const { formatFromEur } = useCurrency();

const searchQuery = ref(props.currentFilter.city || '');
const selectedCategory = ref(props.currentFilter.category || 'all');
const minRating = ref(props.currentFilter.min_rating || 0);
const sortBy = ref('rating_desc');
const viewMode = ref('grid'); // 'grid' or 'map'
const activeMapPin = ref(null);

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

// Filtered and sorted artisans list
const filteredArtisans = computed(() => {
    let list = [...props.artisans];

    if (selectedCategory.value !== 'all') {
        list = list.filter(a => a.category_slug === selectedCategory.value);
    }

    if (searchQuery.value.trim() !== '') {
        const q = searchQuery.value.toLowerCase();
        list = list.filter(a => 
            a.business_name.toLowerCase().includes(q) ||
            a.city.toLowerCase().includes(q) ||
            a.country.toLowerCase().includes(q) ||
            a.bio.toLowerCase().includes(q)
        );
    }

    if (minRating.value > 0) {
        list = list.filter(a => a.rating >= minRating.value);
    }

    if (sortBy.value === 'rating_desc') {
        list.sort((a, b) => (Number(b.is_pro || 0) - Number(a.is_pro || 0)) || (b.rating - a.rating));
    } else if (sortBy.value === 'reviews_desc') {
        list.sort((a, b) => b.total_reviews - a.total_reviews);
    } else if (sortBy.value === 'price_asc') {
        list.sort((a, b) => a.hourly_rate - b.hourly_rate);
    } else if (sortBy.value === 'price_desc') {
        list.sort((a, b) => b.hourly_rate - a.hourly_rate);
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
    sortBy.value = 'rating_desc';
    activeMapPin.value = null;
};

const cityMapPins = computed(() => {
    const groups = new Map();
    for (const artisan of filteredArtisans.value) {
        const key = artisan.city || artisan.country || 'Location';
        if (!groups.has(key)) {
            groups.set(key, {
                city: key,
                artisans: [],
                lats: [],
                lngs: [],
            });
        }
        const entry = groups.get(key);
        entry.artisans.push(artisan);
        if (artisan.latitude !== null && artisan.longitude !== null) {
            entry.lats.push(Number(artisan.latitude));
            entry.lngs.push(Number(artisan.longitude));
        }
    }

    const items = Array.from(groups.values());
    const coords = items.filter((g) => g.lats.length > 0 && g.lngs.length > 0);
    const minLat = coords.length ? Math.min(...coords.map((c) => c.lats[0])) : 40;
    const maxLat = coords.length ? Math.max(...coords.map((c) => c.lats[0])) : 56;
    const minLng = coords.length ? Math.min(...coords.map((c) => c.lngs[0])) : -4;
    const maxLng = coords.length ? Math.max(...coords.map((c) => c.lngs[0])) : 18;
    const latSpan = Math.max(2, maxLat - minLat);
    const lngSpan = Math.max(4, maxLng - minLng);

    return items.map((g, idx) => {
        let topPct;
        let leftPct;
        if (g.lats.length > 0 && g.lngs.length > 0) {
            const avgLat = g.lats.reduce((a, b) => a + b, 0) / g.lats.length;
            const avgLng = g.lngs.reduce((a, b) => a + b, 0) / g.lngs.length;
            leftPct = Math.min(82, Math.max(18, 18 + ((avgLng - minLng) / lngSpan) * 64));
            topPct = Math.min(78, Math.max(20, 78 - ((avgLat - minLat) / latSpan) * 58));
        } else {
            const cols = Math.min(4, Math.max(2, Math.ceil(Math.sqrt(items.length))));
            const row = Math.floor(idx / cols);
            const col = idx % cols;
            leftPct = 22 + (col * (56 / Math.max(1, cols - 1)));
            topPct = 28 + (row * 22);
        }

        return {
            city: g.city,
            count: g.artisans.length,
            artisans: g.artisans,
            primary: g.artisans[0],
            style: {
                top: `${topPct.toFixed(1)}%`,
                left: `${leftPct.toFixed(1)}%`,
            },
        };
    });
});

const selectCityPin = (pin) => {
    if (!pin.artisans.length) return;
    if (activeMapPin.value && pin.artisans.some((a) => a.id === activeMapPin.value.id)) {
        const currentIndex = pin.artisans.findIndex((a) => a.id === activeMapPin.value.id);
        activeMapPin.value = pin.artisans[(currentIndex + 1) % pin.artisans.length];
    } else {
        activeMapPin.value = pin.primary;
    }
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
                    <div class="flex flex-col md:flex-row gap-3 items-center justify-between">
                        <!-- Search input -->
                        <div class="relative w-full md:w-96">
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

                        <!-- Secondary Filters (Rating, Sort, View toggle) -->
                        <div class="flex flex-wrap items-center gap-3 w-full md:w-auto justify-between md:justify-end">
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
                        v-if="selectedCategory !== 'all' || searchQuery || minRating > 0" 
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
                                <div class="mt-4 pt-4 border-t border-white/[0.08] flex items-center justify-between">
                                    <div>
                                        <span class="text-[10px] text-slate-400 block uppercase tracking-wider">{{ t('explore_member_rate') }}</span>
                                        <div class="flex items-baseline gap-1">
                                            <span class="text-base font-extrabold text-white">
                                                {{ formatFromEur(artisan.hourly_rate) }}
                                            </span>
                                            <span v-if="!artisan.is_physical_store" class="text-xs text-slate-400">/{{ t('explore_per_hr') }}</span>
                                        </div>
                                    </div>

                                    <Link 
                                        :href="route('artisan.show', artisan.slug)"
                                        class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-gradient-to-r from-brand-orange-500 to-amber-500 hover:from-brand-orange-600 hover:to-orange-500 shadow-md shadow-brand-orange-500/20 transition-all flex items-center gap-1.5"
                                    >
                                        <span>{{ t('explore_view_storefront') }}</span>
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
                <div v-else class="grid grid-cols-1 lg:grid-cols-12 gap-6 h-[650px]">
                    <!-- Left list preview (Col 5) -->
                    <div class="lg:col-span-5 overflow-y-auto space-y-4 pr-1">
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
                                        <span class="text-brand-orange-400 font-semibold">{{ formatFromEur(artisan.hourly_rate) }}/{{ t('explore_per_hr') }}</span>
                                        <Link :href="route('artisan.show', artisan.slug)" class="text-white hover:underline text-[11px] font-bold">
                                            {{ t('explore_open_profile') }} →
                                        </Link>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right Map Area (Col 7) -->
                    <div class="lg:col-span-7 rounded-3xl glass-panel relative overflow-hidden flex items-center justify-center p-6 border border-white/10 bg-[#060B10]">
                        <!-- European Map Background Graphic -->
                        <div class="absolute inset-0 opacity-20 pointer-events-none bg-[radial-gradient(#0E6E85_1px,transparent_1px)] [background-size:16px_16px]"></div>

                        <!-- Europe Map Silhouette Label -->
                        <div class="absolute top-4 left-4 text-xs font-semibold text-slate-400 flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                            <span>{{ t('explore_map_label') }}</span>
                        </div>

                        <!-- Dynamic City Pins from Filtered Artisans -->
                        <div v-if="cityMapPins.length > 0" class="relative w-full h-full">
                            <div
                                v-for="pin in cityMapPins"
                                :key="pin.city"
                                @click="selectCityPin(pin)"
                                :style="pin.style"
                                class="absolute -translate-x-1/2 -translate-y-1/2 cursor-pointer group"
                            >
                                <div class="relative flex flex-col items-center">
                                    <span
                                        :class="[
                                            'px-2.5 py-0.5 rounded-md border text-[10px] font-bold mb-1 shadow-md group-hover:scale-110 transition-transform whitespace-nowrap',
                                            activeMapPin && pin.artisans.some(a => a.id === activeMapPin.id)
                                                ? 'bg-brand-orange-500 border-white text-white'
                                                : 'bg-[#0B1117] border-white/20 text-white'
                                        ]"
                                    >
                                        {{ pin.city }} ({{ pin.count }})
                                    </span>
                                    <div class="w-6 h-6 rounded-full bg-brand-orange-500 border-2 border-white shadow-lg flex items-center justify-center">
                                        <MapPin class="w-3 h-3 text-white" />
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div v-else class="text-center text-xs text-slate-400">
                            {{ t('explore_empty_title') }}
                        </div>

                        <!-- Active Pin Detail Popover -->
                        <div 
                            v-if="activeMapPin" 
                            class="absolute bottom-6 left-6 right-6 p-4 rounded-2xl bg-[#0B1117]/95 border border-brand-orange-500/50 shadow-2xl backdrop-blur-xl flex items-center justify-between animate-in slide-in-from-bottom-4 duration-300"
                        >
                            <div class="flex items-center gap-3">
                                <div class="w-12 h-12 rounded-xl overflow-hidden shrink-0 bg-[#0B1117]">
                                    <UserAvatar
                                        :src="activeMapPin.avatar"
                                        :name="activeMapPin.business_name || activeMapPin.owner_name"
                                        text-class="text-xs"
                                    />
                                </div>
                                <div>
                                    <h4 class="text-sm font-bold text-white">{{ activeMapPin.business_name }}</h4>
                                    <div class="text-xs text-slate-300">{{ activeMapPin.city }}, {{ activeMapPin.country }} • ★ {{ activeMapPin.rating }}</div>
                                </div>
                            </div>
                            <Link 
                                :href="route('artisan.show', activeMapPin.slug)" 
                                class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-brand-orange-500 hover:bg-brand-orange-600 transition-colors"
                            >
                                {{ t('explore_view_profile') }}
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </PublicLayout>
</template>
