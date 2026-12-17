<script setup>
import { ref, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { useLocale } from '@/composables/useLocale';
import { useCurrency } from '@/composables/useCurrency';
import { 
    Search, 
    Sparkles, 
    ShieldCheck, 
    Lock, 
    Star, 
    MapPin, 
    ArrowRight, 
    CheckCircle2, 
    Globe, 
    ChevronRight,
    Users,
    BadgePercent,
    Zap,
    Clock,
    Plus,
    Minus,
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
    Wrench,
    Laptop,
    Camera,
    GraduationCap,
    Dumbbell,
    Briefcase,
    Scale,
    Crown
} from 'lucide-vue-next';

const { t, tCategory } = useLocale();
const { formatFromEur } = useCurrency();

const props = defineProps({
    categories: {
        type: Array,
        default: () => [],
    },
    featuredArtisans: {
        type: Array,
        default: () => [],
    },
    waitlistCount: {
        type: Number,
        default: 0,
    },
    averageRating: {
        type: Number,
        default: null,
    },
    totalReviews: {
        type: Number,
        default: 0,
    },
    recentMembers: {
        type: Array,
        default: () => [],
    },
    canLogin: {
        type: Boolean,
        default: true,
    },
    canRegister: {
        type: Boolean,
        default: true,
    },
});

const heroPrimary = computed(() => props.featuredArtisans?.[0] || null);
const heroSecondary = computed(() => props.featuredArtisans?.[1] || null);

// Search form state
const searchCity = ref('');
const searchCategory = ref('all');

const handleSearch = () => {
    router.visit(route('explore', {
        city: searchCity.value,
        category: searchCategory.value !== 'all' ? searchCategory.value : undefined,
    }));
};

// FAQ Accordion state
const activeFaq = ref(0);
const toggleFaq = (index) => {
    activeFaq.value = activeFaq.value === index ? -1 : index;
};

const faqs = computed(() => [
    {
        q: t('welcome_faq_1_q'),
        a: t('welcome_faq_1_a'),
    },
    {
        q: t('welcome_faq_2_q'),
        a: t('welcome_faq_2_a'),
    },
    {
        q: t('welcome_faq_3_q'),
        a: t('welcome_faq_3_a'),
    },
    {
        q: t('welcome_faq_4_q'),
        a: t('welcome_faq_4_a'),
    },
    {
        q: t('welcome_faq_5_q'),
        a: t('welcome_faq_5_a'),
    },
]);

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
</script>

<template>
    <Head :title="t('welcome_head_title')" />

    <PublicLayout :can-login="canLogin" :can-register="canRegister">
        <!-- ========================================== -->
        <!-- 1. HERO SECTION -->
        <!-- ========================================== -->
        <section class="relative lg:min-h-[86vh] flex items-center pt-6 sm:pt-10 pb-14 sm:pb-20 overflow-hidden">
            <!-- Background mesh lighting blurs -->
            <div class="absolute top-10 left-1/2 -translate-x-1/2 w-[800px] h-[450px] bg-gradient-to-tr from-brand-teal-700/25 via-brand-orange-500/15 to-brand-cyan/15 rounded-full blur-[140px] pointer-events-none"></div>
            <div class="absolute -top-20 -left-20 w-72 h-72 bg-brand-teal-600/20 rounded-full blur-[100px] pointer-events-none"></div>
            <div class="absolute top-1/2 -right-20 w-80 h-80 bg-brand-orange-500/15 rounded-full blur-[120px] pointer-events-none"></div>

            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10 w-full">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-8 items-center">
                    <!-- Left Hero Copy -->
                    <div class="lg:col-span-7 text-center lg:text-left">
                        <!-- Eyebrow capsule -->
                        <div class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-white/[0.05] border border-white/10 text-[11px] sm:text-xs text-slate-300 mb-4 sm:mb-6 backdrop-blur-md">
                            <span class="flex h-2 w-2 relative">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-brand-orange-400 opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-2 w-2 bg-brand-orange-500"></span>
                            </span>
                            <span class="font-semibold text-white">{{ t('welcome_eyebrow_club') }}</span>
                            <span class="text-slate-500">&bull;</span>
                            <span class="text-brand-cyan font-medium">{{ t('hero_eyebrow_place') }}</span>
                        </div>

                        <!-- Main Headline -->
                        <h1 class="text-3xl sm:text-5xl lg:text-6xl font-extrabold text-white tracking-tight leading-[1.12] font-display">
                            {{ t('hero_title_1') }}
                            <br class="hidden sm:inline" />
                            <span class="gradient-text-orange">{{ t('hero_title_2') }}</span>
                            <span class="gradient-text-teal"> {{ t('hero_title_3') }}</span>
                        </h1>

                        <!-- Subheading -->
                        <p class="mt-4 sm:mt-5 text-sm sm:text-lg text-slate-300 max-w-2xl mx-auto lg:mx-0 leading-relaxed">
                            {{ t('welcome_hero_subtext') }}
                            <Link :href="route('how-it-works')" class="text-brand-teal-300 hover:text-white font-semibold underline decoration-brand-teal-500/50 underline-offset-4">{{ t('welcome_secure_payment_protection') }}</Link>.
                        </p>

                        <!-- Interactive Search Bar -->
                        <div class="mt-6 p-2 sm:p-2.5 rounded-2xl glass-panel border border-white/15 shadow-2xl max-w-xl mx-auto lg:mx-0">
                            <form @submit.prevent="handleSearch" class="flex flex-col sm:flex-row items-center gap-2">
                                <!-- City input -->
                                <div class="relative w-full sm:flex-1">
                                    <MapPin class="w-4 h-4 text-brand-orange-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                                    <input 
                                        v-model="searchCity"
                                        type="text" 
                                        :placeholder="t('hero_search_placeholder')" 
                                        class="w-full pl-10 pr-3 py-2.5 rounded-xl bg-white/[0.05] border border-white/5 text-white placeholder-slate-400 text-sm focus:ring-1 focus:ring-brand-orange-500"
                                    />
                                </div>

                                <!-- Category dropdown -->
                                <div class="relative w-full sm:w-44">
                                    <select 
                                        v-model="searchCategory"
                                        class="w-full py-2.5 px-3 rounded-xl bg-[#111A22] border border-white/5 text-white text-sm focus:ring-1 focus:ring-brand-orange-500"
                                    >
                                        <option value="all">{{ t('hero_all_services') }}</option>
                                        <option v-for="cat in categories" :key="cat.slug" :value="cat.slug">
                                            {{ tCategory(cat.slug, cat.name) }}
                                        </option>
                                    </select>
                                </div>

                                <!-- Search CTA -->
                                <button 
                                    type="submit"
                                    class="w-full sm:w-auto px-6 py-2.5 rounded-xl font-bold text-sm text-white bg-gradient-to-r from-brand-orange-500 to-amber-500 hover:from-brand-orange-600 hover:to-orange-500 shadow-lg shadow-brand-orange-500/25 transition-all flex items-center justify-center gap-2 whitespace-nowrap"
                                >
                                    <Search class="w-4 h-4" />
                                    <span>{{ t('hero_find') }}</span>
                                </button>
                            </form>
                        </div>

                        <!-- Quick Popular Category Shortcuts (Scannable & Mobile-Friendly) -->
                        <div v-if="categories.length" class="mt-4 flex flex-wrap items-center justify-center lg:justify-start gap-2 max-w-xl mx-auto lg:mx-0">
                            <Link
                                v-for="cat in categories.slice(0, 6)"
                                :key="cat.slug"
                                :href="route('explore', { category: cat.slug })"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white/[0.05] hover:bg-brand-teal-500/20 border border-white/10 hover:border-brand-teal-500/40 text-xs font-medium text-slate-200 hover:text-white transition-all"
                            >
                                <component :is="categoryIcons[cat.slug] || Sparkles" class="w-3.5 h-3.5 text-brand-orange-400" />
                                <span>{{ tCategory(cat.slug, cat.name) }}</span>
                            </Link>
                        </div>

                        <!-- Friendly Secondary Navigation Pills -->
                        <div class="mt-5 flex flex-wrap items-center justify-center lg:justify-start gap-2.5">
                            <Link
                                :href="route('explore')"
                                class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-white/[0.08] hover:bg-white/[0.14] border border-white/15 inline-flex items-center gap-1.5 transition-colors"
                            >
                                <span>{{ t('welcome_browse_all_artisans') }}</span>
                                <ArrowRight class="w-3.5 h-3.5 text-brand-orange-400" />
                            </Link>
                            <Link
                                v-if="$page.props.auth?.user?.role !== 'ARTISAN'"
                                :href="route('artisan.apply')"
                                class="px-4 py-2 rounded-xl text-xs font-bold text-brand-teal-300 hover:text-white bg-brand-teal-500/10 hover:bg-brand-teal-500/20 border border-brand-teal-500/30 inline-flex items-center gap-1.5 transition-colors"
                            >
                                <ShieldCheck class="w-3.5 h-3.5 text-brand-teal-400" />
                                <span>{{ t('welcome_apply_kyc_artisan') }}</span>
                            </Link>
                        </div>

                        <!-- Compact Trust & Social Proof Strip -->
                        <div class="mt-6 pt-5 border-t border-white/[0.08] flex flex-wrap items-center justify-center lg:justify-start gap-x-5 gap-y-3 text-xs text-slate-400">
                            <div class="flex items-center gap-2">
                                <div v-if="recentMembers.length > 0" class="flex -space-x-2">
                                    <div
                                        v-for="(member, idx) in recentMembers"
                                        :key="idx"
                                        class="h-7 w-7 rounded-full ring-2 ring-[#0B1117] overflow-hidden bg-[#111A22]"
                                    >
                                        <UserAvatar
                                            :src="member.avatar_url"
                                            :name="member.name"
                                            :alt="member.name"
                                            text-class="text-[10px]"
                                        />
                                    </div>
                                </div>
                                <div>
                                    <span class="font-bold text-white">{{ t('welcome_joined_count', { count: waitlistCount }) }}</span>
                                    <span class="block text-[11px] text-slate-400">{{ t('hero_community_members') }}</span>
                                </div>
                            </div>

                            <div v-if="averageRating" class="flex items-center gap-1.5">
                                <div class="flex text-amber-400">
                                    <Star v-for="i in 5" :key="i" class="w-3.5 h-3.5 fill-current" />
                                </div>
                                <span class="font-bold text-white">{{ averageRating }} / 5</span>
                            </div>

                            <div class="flex items-center gap-1.5 text-brand-teal-300">
                                <Lock class="w-3.5 h-3.5 text-emerald-400" />
                                <span>{{ t('welcome_funds_held_title') }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Right Hero Visual -->
                    <div class="lg:col-span-5 relative">
                        <!-- Main Featured Artisan Card (Live from DB) -->
                        <div v-if="heroPrimary" class="relative mx-auto max-w-sm rounded-3xl p-1 bg-gradient-to-b from-brand-orange-500/40 via-brand-teal-500/30 to-white/10 shadow-2xl shadow-brand-orange-500/10">
                            <div class="rounded-[22px] bg-[#0B1117] p-5 overflow-hidden">
                                <div class="relative h-48 rounded-xl overflow-hidden mb-4 bg-gradient-to-br from-[#0F2430] via-[#0B1520] to-[#1D1422]">
                                    <img
                                        v-if="heroPrimary.cover_image"
                                        :src="heroPrimary.cover_image"
                                        :alt="heroPrimary.business_name"
                                        class="w-full h-full object-cover transform hover:scale-105 transition-transform duration-500"
                                    />
                                    <div class="absolute top-3 left-3 px-2.5 py-1 rounded-full bg-black/60 backdrop-blur-md border border-white/20 text-xs font-semibold text-white flex items-center gap-1">
                                        <Sparkles class="w-3 h-3 text-brand-orange-400" />
                                        <span>{{ tCategory(heroPrimary.category_slug || heroPrimary.category_name, heroPrimary.category_name) }}</span>
                                    </div>
                                    <div v-if="heroPrimary.kyc_verified" class="absolute bottom-3 right-3 px-2.5 py-1 rounded-full bg-emerald-500/90 text-xs font-bold text-white flex items-center gap-1">
                                        <ShieldCheck class="w-3 h-3" />
                                        <span>{{ t('welcome_kyc_verified') }}</span>
                                    </div>
                                </div>

                                <div class="flex items-start justify-between">
                                    <div>
                                        <h3 class="text-lg font-bold text-white">{{ heroPrimary.business_name }}</h3>
                                        <p class="text-xs text-slate-400 flex items-center gap-1 mt-0.5">
                                            <MapPin class="w-3 h-3 text-brand-orange-400" />
                                            <span>{{ heroPrimary.city }}, {{ heroPrimary.country }}</span>
                                        </p>
                                    </div>
                                    <div class="flex items-center gap-1 px-2 py-1 rounded-lg bg-white/[0.05] border border-white/10 text-xs font-bold text-amber-300">
                                        <Star class="w-3.5 h-3.5 fill-current" />
                                        <span>{{ heroPrimary.rating }} ({{ heroPrimary.total_reviews }})</span>
                                    </div>
                                </div>

                                <div class="mt-3 pt-3 border-t border-white/[0.08] flex items-center justify-between text-xs">
                                    <div v-if="heroPrimary.is_physical_store">
                                        <span class="text-brand-teal-300 block text-[11px]">
                                            {{ [heroPrimary.offers_pickup ? t('store_pickup_short') : null, heroPrimary.offers_delivery ? t('store_delivery_short') : null].filter(Boolean).join(' • ') }}
                                            <span class="text-slate-400"> &bull; ~{{ heroPrimary.prep_time_minutes || 30 }}m</span>
                                        </span>
                                        <span class="text-base font-extrabold text-white">
                                            {{ Number(heroPrimary.starting_price ?? heroPrimary.hourly_rate ?? 0) > 0 ? t('store_from_price', { price: formatFromEur(heroPrimary.starting_price ?? heroPrimary.hourly_rate) }) : t('store_browse_menu') }}
                                        </span>
                                    </div>
                                    <div v-else>
                                        <span class="text-slate-400 block text-[11px]">{{ t('welcome_member_price') }}</span>
                                        <span class="text-base font-extrabold text-white">{{ formatFromEur(heroPrimary.hourly_rate) }}<span class="text-xs font-normal text-slate-400">/{{ t('welcome_per_hr') }}</span></span>
                                    </div>
                                    <Link
                                        :href="route('artisan.show', heroPrimary.slug)"
                                        class="px-3.5 py-2 rounded-xl text-xs font-bold text-white bg-brand-orange-500 hover:bg-brand-orange-600 transition-colors flex items-center gap-1"
                                    >
                                        <span>{{ heroPrimary.is_physical_store ? t('explore_shop_menu') : t('welcome_view_store') }}</span>
                                        <ArrowRight class="w-3.5 h-3.5" />
                                    </Link>
                                </div>
                            </div>
                        </div>

                        <!-- Live Empty Directory Showcase Card (when no verified artisans exist yet) -->
                        <div v-else class="relative mx-auto max-w-sm rounded-3xl p-1 bg-gradient-to-b from-brand-orange-500/40 via-brand-teal-500/30 to-white/10 shadow-2xl">
                            <div class="rounded-[22px] bg-[#0B1117] p-6 space-y-4">
                                <div class="w-12 h-12 rounded-2xl bg-brand-teal-500/15 border border-brand-teal-500/30 flex items-center justify-center text-brand-teal-300">
                                    <ShieldCheck class="w-6 h-6" />
                                </div>
                                <h3 class="text-lg font-bold text-white font-display">{{ t('welcome_secure_payment_protection') }}</h3>
                                <p class="text-xs text-slate-400 leading-relaxed">{{ t('welcome_funds_held_lower') }}</p>
                                <div class="pt-2 flex gap-2">
                                    <Link
                                        :href="route('explore')"
                                        class="flex-1 py-2.5 px-3 rounded-xl text-xs font-bold text-center text-white bg-brand-orange-500 hover:bg-brand-orange-600 transition-colors"
                                    >
                                        {{ t('cli_explore_directory') }}
                                    </Link>
                                    <Link
                                        :href="route('artisan.apply')"
                                        class="flex-1 py-2.5 px-3 rounded-xl text-xs font-bold text-center text-white bg-white/[0.06] hover:bg-white/[0.12] border border-white/10 transition-colors"
                                    >
                                        {{ t('welcome_apply_kyc_artisan') }}
                                    </Link>
                                </div>
                            </div>
                        </div>

                        <!-- Floating Badge 1 (Second Featured Artisan from DB) -->
                        <Link
                            v-if="heroSecondary"
                            :href="route('artisan.show', heroSecondary.slug)"
                            class="absolute -bottom-6 -left-4 sm:-left-10 p-3.5 rounded-2xl glass-panel border border-white/15 shadow-2xl flex items-center gap-3 hover:border-brand-orange-500/40 transition-colors"
                        >
                            <div class="w-10 h-10 rounded-xl overflow-hidden ring-1 ring-white/20 bg-[#0B1117]">
                                <UserAvatar
                                    :src="heroSecondary.avatar"
                                    :name="heroSecondary.business_name || heroSecondary.owner_name"
                                    :alt="heroSecondary.owner_name"
                                    text-class="text-xs"
                                />
                            </div>
                            <div>
                                <div class="text-xs font-bold text-white flex items-center gap-1">
                                    <span>{{ heroSecondary.business_name }}</span>
                                    <span class="text-[10px] px-1.5 rounded bg-brand-teal-900/60 text-brand-teal-300 font-normal">{{ heroSecondary.city }}</span>
                                </div>
                                <div class="text-[11px] text-brand-orange-400 font-semibold mt-0.5">
                                    {{ tCategory(heroSecondary.category_slug || heroSecondary.category_name, heroSecondary.category_name) }}
                                </div>
                            </div>
                        </Link>

                        <!-- Floating Badge 2 (Payment Protection) -->
                        <div class="absolute -top-4 -right-2 sm:-right-6 p-3 rounded-2xl glass-panel border border-white/15 shadow-2xl flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl bg-brand-teal-600/30 border border-brand-teal-500/40 flex items-center justify-center">
                                <Lock class="w-4 h-4 text-brand-cyan" />
                            </div>
                            <div class="text-left">
                                <div class="text-[11px] font-bold text-white">{{ t('welcome_secure_payment_protection') }}</div>
                                <div class="text-[10px] text-emerald-400">{{ t('welcome_funds_held_lower') }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ========================================== -->
        <!-- 2. INFINITE ANIMATED CATEGORY MARQUEE -->
        <!-- ========================================== -->
        <section class="py-8 border-y border-white/[0.08] bg-[#020508]/60 overflow-hidden">
            <div class="max-w-7xl mx-auto px-4 mb-3 text-center">
                <span class="text-xs font-semibold uppercase tracking-widest text-slate-400">
                    {{ t('welcome_marquee_heading') }}
                </span>
            </div>

            <!-- Double-Track Marquee -->
            <div class="relative w-full overflow-hidden flex gap-4">
                <!-- Track 1: Scrolling Left -->
                <div class="animate-marquee-left flex items-center gap-4 py-2">
                    <div 
                        v-for="cat in [...categories, ...categories]" 
                        :key="cat.id + '-' + Math.random()"
                        class="px-5 py-2.5 rounded-full glass-panel-hover glass-panel flex items-center gap-2.5 whitespace-nowrap cursor-pointer"
                        @click="router.visit(route('explore', { category: cat.slug }))"
                    >
                        <component :is="categoryIcons[cat.slug] || Sparkles" class="w-4 h-4 text-brand-orange-400" />
                        <span class="text-sm font-semibold text-white">{{ tCategory(cat.slug, cat.name) }}</span>
                        <span class="text-xs px-2 py-0.5 rounded-full bg-white/[0.06] text-slate-400">{{ t('welcome_from_price', { price: formatFromEur(cat.starting_price) }) }}</span>
                    </div>
                </div>
            </div>
        </section>

        <!-- ========================================== -->
        <!-- 3. ASYMMETRIC BENTO GRID ("WHY DIASPORAPLUG") -->
        <!-- ========================================== -->
        <section class="py-24 relative overflow-hidden">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center max-w-2xl mx-auto mb-16">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-brand-teal-900/40 border border-brand-teal-700/40 text-xs font-semibold text-brand-teal-300 mb-3">
                        <Sparkles class="w-3.5 h-3.5" />
                        <span>{{ t('welcome_why_badge') }}</span>
                    </div>
                    <h2 class="text-3xl sm:text-4xl font-extrabold text-white font-display tracking-tight">
                        {{ t('welcome_why_title') }}
                    </h2>
                    <p class="mt-3 text-slate-400 text-sm sm:text-base">
                        {{ t('welcome_why_subtitle') }}
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-12 gap-6">
                    <!-- Bento 1: Subscription Value (Col 8) -->
                    <div class="md:col-span-8 p-8 rounded-3xl glass-panel relative overflow-hidden group hover:border-brand-orange-500/30 transition-all duration-300">
                        <div class="absolute top-0 right-0 w-80 h-80 bg-brand-orange-500/10 rounded-full blur-3xl pointer-events-none group-hover:bg-brand-orange-500/20 transition-all"></div>
                        <div class="w-12 h-12 rounded-2xl bg-brand-orange-500/15 border border-brand-orange-500/30 flex items-center justify-center mb-6">
                            <BadgePercent class="w-6 h-6 text-brand-orange-400" />
                        </div>
                        <span class="text-xs font-bold uppercase tracking-wider text-brand-orange-400">{{ t('welcome_bento1_eyebrow') }}</span>
                        <h3 class="text-2xl font-bold text-white mt-1 mb-3 font-display">
                            {{ t('welcome_bento1_title') }}
                        </h3>
                        <p class="text-slate-300 text-sm leading-relaxed max-w-xl">
                            {{ t('welcome_bento1_desc') }}
                        </p>
                        <div class="mt-6 flex flex-wrap gap-3">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-white/[0.05] text-xs font-medium text-slate-300">
                                <CheckCircle2 class="w-3.5 h-3.5 text-emerald-400" /> {{ t('welcome_bento1_pill1') }}
                            </span>
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-white/[0.05] text-xs font-medium text-slate-300">
                                <CheckCircle2 class="w-3.5 h-3.5 text-emerald-400" /> {{ t('welcome_bento1_pill2') }}
                            </span>
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-white/[0.05] text-xs font-medium text-slate-300">
                                <CheckCircle2 class="w-3.5 h-3.5 text-emerald-400" /> {{ t('welcome_bento1_pill3') }}
                            </span>
                        </div>
                    </div>

                    <!-- Bento 2: 100% KYC Vetted (Col 4) -->
                    <div class="md:col-span-4 p-8 rounded-3xl glass-panel relative overflow-hidden group hover:border-brand-teal-500/30 transition-all duration-300">
                        <div class="w-12 h-12 rounded-2xl bg-brand-teal-600/20 border border-brand-teal-500/30 flex items-center justify-center mb-6">
                            <ShieldCheck class="w-6 h-6 text-brand-cyan" />
                        </div>
                        <span class="text-xs font-bold uppercase tracking-wider text-brand-teal-300">{{ t('welcome_bento2_eyebrow') }}</span>
                        <h3 class="text-xl font-bold text-white mt-1 mb-2 font-display">
                            {{ t('welcome_bento2_title') }}
                        </h3>
                        <p class="text-slate-300 text-xs sm:text-sm leading-relaxed">
                            {{ t('welcome_bento2_desc') }}
                        </p>
                    </div>

                    <!-- Bento 3: Secure Payment Protection (Col 4) -->
                    <div class="md:col-span-4 p-8 rounded-3xl glass-panel relative overflow-hidden group hover:border-emerald-500/30 transition-all duration-300">
                        <div class="w-12 h-12 rounded-2xl bg-emerald-500/15 border border-emerald-500/30 flex items-center justify-center mb-6">
                            <Lock class="w-6 h-6 text-emerald-400" />
                        </div>
                        <span class="text-xs font-bold uppercase tracking-wider text-emerald-400">{{ t('welcome_bento3_eyebrow') }}</span>
                        <h3 class="text-xl font-bold text-white mt-1 mb-2 font-display">
                            {{ t('welcome_secure_payment_protection') }}
                        </h3>
                        <p class="text-slate-300 text-xs sm:text-sm leading-relaxed">
                            {{ t('welcome_bento3_desc') }}
                        </p>
                    </div>

                    <!-- Bento 4: Multi-Currency & Global Coverage (Col 8) -->
                    <div class="md:col-span-8 p-8 rounded-3xl glass-panel relative overflow-hidden group hover:border-brand-cyan/30 transition-all duration-300">
                        <div class="absolute top-0 right-0 w-80 h-80 bg-brand-teal-500/10 rounded-full blur-3xl pointer-events-none"></div>
                        <div class="w-12 h-12 rounded-2xl bg-brand-cyan/15 border border-brand-cyan/30 flex items-center justify-center mb-6">
                            <Globe class="w-6 h-6 text-brand-cyan" />
                        </div>
                        <span class="text-xs font-bold uppercase tracking-wider text-brand-cyan">{{ t('welcome_bento4_eyebrow') }}</span>
                        <h3 class="text-2xl font-bold text-white mt-1 mb-3 font-display">
                            {{ t('welcome_bento4_title') }}
                        </h3>
                        <p class="text-slate-300 text-sm leading-relaxed max-w-xl">
                            {{ t('welcome_bento4_desc') }}
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- ========================================== -->
        <!-- 4. FEATURED TOP-RATED ARTISANS -->
        <!-- ========================================== -->
        <section class="py-20 bg-[#020508]/80 border-t border-white/[0.08]">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-12">
                    <div>
                        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-brand-orange-500/15 border border-brand-orange-500/30 text-xs font-semibold text-brand-orange-400 mb-2">
                            <Star class="w-3.5 h-3.5 fill-current" />
                            <span>{{ t('welcome_featured_badge') }}</span>
                        </div>
                        <h2 class="text-3xl font-extrabold text-white font-display">
                            {{ t('welcome_featured_title') }}
                        </h2>
                        <p class="text-sm text-slate-400 mt-1">{{ t('welcome_featured_subtitle') }}</p>
                    </div>

                    <Link 
                        :href="route('explore')" 
                        class="inline-flex items-center gap-1.5 text-sm font-semibold text-brand-orange-400 hover:text-brand-orange-300 transition-colors"
                    >
                        <span>{{ t('welcome_browse_directory') }}</span>
                        <ArrowRight class="w-4 h-4" />
                    </Link>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                    <div 
                        v-for="artisan in featuredArtisans" 
                        :key="artisan.id"
                        :class="[
                            'rounded-3xl glass-panel overflow-hidden flex flex-col group transition-all duration-300',
                            artisan.is_pro
                                ? 'border-amber-400/50 ring-1 ring-amber-400/25 shadow-lg shadow-amber-500/10 hover:border-amber-300/70'
                                : artisan.is_standard
                                    ? 'border-blue-400/50 ring-1 ring-blue-400/25 shadow-lg shadow-blue-500/10 hover:border-blue-300/70'
                                    : 'hover:border-white/20'
                        ]"
                    >
                        <!-- Cover Image -->
                        <div class="relative">
                            <div class="relative h-44 overflow-hidden bg-gradient-to-br from-[#0F2430] via-[#0B1520] to-[#1D1422]">
                                <img 
                                    v-if="artisan.cover_image"
                                    :src="artisan.cover_image" 
                                    :alt="artisan.business_name" 
                                    class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                                />
                                <div class="absolute inset-0 bg-gradient-to-t from-[#0B1117] via-transparent to-transparent"></div>
                                
                                <!-- Category & Tier Pill -->
                                <div class="absolute top-3 left-3 flex flex-wrap items-center gap-1.5">
                                    <span class="px-2.5 py-1 rounded-full bg-black/60 backdrop-blur-md text-[11px] font-semibold text-white">
                                        {{ tCategory(artisan.category_slug || artisan.category_name, artisan.category_name) }}
                                    </span>
                                    <span
                                        v-if="artisan.is_pro"
                                        class="px-2 py-0.5 rounded-full bg-gradient-to-r from-amber-400 via-yellow-300 to-amber-500 text-[9px] font-black tracking-wide text-slate-950 shadow-md ring-1 ring-amber-200/70 inline-flex items-center gap-1"
                                    >
                                        <Crown class="w-2.5 h-2.5" />
                                        <span>{{ t('welcome_pro_business') }}</span>
                                    </span>
                                    <span
                                        v-else-if="artisan.is_standard"
                                        class="px-2 py-0.5 rounded-full bg-gradient-to-r from-blue-500 via-sky-400 to-blue-600 text-[9px] font-black tracking-wide text-white shadow-md ring-1 ring-blue-200/70 inline-flex items-center gap-1"
                                    >
                                        <Store class="w-2.5 h-2.5" />
                                        <span>{{ t('welcome_standard_business') }}</span>
                                    </span>
                                </div>

                                <!-- Rating -->
                                <div class="absolute top-3 right-3 px-2 py-1 rounded-lg bg-black/60 backdrop-blur-md text-xs font-bold text-amber-300 flex items-center gap-1">
                                    <Star class="w-3 h-3 fill-current" />
                                    <span>{{ artisan.rating }}</span>
                                </div>
                            </div>

                            <!-- Avatar -->
                            <div :class="['absolute -bottom-5 left-4 z-10 w-12 h-12 rounded-2xl overflow-hidden shadow-lg bg-[#0B1117]', artisan.is_pro ? 'ring-2 ring-amber-400' : artisan.is_standard ? 'ring-2 ring-blue-400' : 'ring-2 ring-[#0B1117]']">
                                <UserAvatar
                                    :src="artisan.avatar"
                                    :name="artisan.business_name || artisan.owner_name"
                                    :alt="artisan.owner_name"
                                    text-class="text-xs"
                                />
                            </div>
                        </div>

                        <!-- Card Body -->
                        <div class="p-5 pt-7 flex-1 flex flex-col justify-between">
                            <div>
                                <div class="flex items-center gap-1.5 mb-1">
                                    <h3 class="font-bold text-white text-base truncate group-hover:text-brand-orange-400 transition-colors">
                                        {{ artisan.business_name }}
                                    </h3>
                                    <ShieldCheck class="w-4 h-4 text-emerald-400 flex-shrink-0" :title="t('welcome_kyc_verified')" />
                                    <span
                                        v-if="artisan.is_pro"
                                        class="px-1.5 py-0.5 rounded-md bg-amber-400/15 border border-amber-400/40 text-amber-300 text-[9px] font-black uppercase tracking-wider inline-flex items-center gap-0.5 flex-shrink-0"
                                    >
                                        <Crown class="w-2.5 h-2.5" />
                                        <span>{{ t('explore_pro_short') }}</span>
                                    </span>
                                    <span
                                        v-else-if="artisan.is_standard"
                                        class="px-1.5 py-0.5 rounded-md bg-blue-400/15 border border-blue-400/40 text-blue-300 text-[9px] font-black uppercase tracking-wider inline-flex items-center gap-0.5 flex-shrink-0"
                                    >
                                        <Store class="w-2.5 h-2.5" />
                                        <span>{{ t('explore_standard_short') }}</span>
                                    </span>
                                </div>
                                <p class="text-xs text-slate-400 flex items-center gap-1 mb-3">
                                    <MapPin class="w-3 h-3 text-brand-orange-400" />
                                    <span>{{ artisan.city }}, {{ artisan.country }}</span>
                                </p>
                                <p class="text-xs text-slate-300 line-clamp-2 leading-relaxed">
                                    {{ artisan.bio }}
                                </p>
                            </div>

                            <div class="mt-4 pt-3 border-t border-white/[0.08] flex items-center justify-between gap-2">
                                <div v-if="artisan.is_physical_store" class="min-w-0">
                                    <span class="text-[10px] text-brand-teal-300 font-semibold block truncate">
                                        {{ [artisan.offers_pickup ? t('store_pickup_short') : null, artisan.offers_delivery ? t('store_delivery_short') : null].filter(Boolean).join(' • ') }}
                                        <span class="text-slate-400"> &bull; ~{{ artisan.prep_time_minutes || 30 }}m</span>
                                    </span>
                                    <span class="text-sm font-extrabold text-white">
                                        {{ Number(artisan.starting_price ?? artisan.hourly_rate ?? 0) > 0 ? t('store_from_price', { price: formatFromEur(artisan.starting_price ?? artisan.hourly_rate) }) : t('store_browse_menu') }}
                                    </span>
                                </div>
                                <div v-else>
                                    <span class="text-[10px] text-slate-400 block uppercase tracking-wider">{{ t('welcome_member_rate') }}</span>
                                    <span class="text-sm font-extrabold text-white">
                                        {{ formatFromEur(artisan.hourly_rate) }}
                                        <span class="text-[11px] font-normal text-slate-400">/{{ t('welcome_per_hr') }}</span>
                                    </span>
                                </div>
                                <Link 
                                    :href="route('artisan.show', artisan.slug)"
                                    class="px-3 py-1.5 rounded-xl text-xs font-bold text-white bg-white/[0.08] hover:bg-brand-orange-500 transition-colors shrink-0"
                                >
                                    {{ artisan.is_physical_store ? t('explore_shop_menu') : t('welcome_view_store') }}
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ========================================== -->
        <!-- 5. HOW IT WORKS (3 SIMPLE STEPS) -->
        <!-- ========================================== -->
        <section class="py-24 relative overflow-hidden">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center max-w-xl mx-auto mb-16">
                    <span class="text-xs font-bold uppercase tracking-wider text-brand-cyan">{{ t('welcome_hiw_eyebrow') }}</span>
                    <h2 class="text-3xl sm:text-4xl font-extrabold text-white font-display mt-2">
                        {{ t('welcome_hiw_title') }}
                    </h2>
                    <p class="text-slate-400 text-sm mt-2">
                        {{ t('welcome_hiw_subtitle') }}
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-8 relative">
                    <!-- Step 1 -->
                    <div class="p-8 rounded-3xl glass-panel relative group hover:border-brand-teal-500/40 transition-all">
                        <div class="w-12 h-12 rounded-2xl bg-brand-teal-600/30 border border-brand-teal-500/40 flex items-center justify-center text-xl font-extrabold text-brand-cyan mb-6">
                            1
                        </div>
                        <h3 class="text-xl font-bold text-white mb-2 font-display">{{ t('welcome_hiw_step1_title') }}</h3>
                        <p class="text-slate-300 text-sm leading-relaxed">
                            {{ t('welcome_hiw_step1_desc') }}
                        </p>
                    </div>

                    <!-- Step 2 -->
                    <div class="p-8 rounded-3xl glass-panel relative group hover:border-brand-orange-500/40 transition-all">
                        <div class="w-12 h-12 rounded-2xl bg-brand-orange-500/20 border border-brand-orange-500/40 flex items-center justify-center text-xl font-extrabold text-brand-orange-400 mb-6">
                            2
                        </div>
                        <h3 class="text-xl font-bold text-white mb-2 font-display">{{ t('welcome_hiw_step2_title') }}</h3>
                        <p class="text-slate-300 text-sm leading-relaxed">
                            {{ t('welcome_hiw_step2_desc') }}
                        </p>
                    </div>

                    <!-- Step 3 -->
                    <div class="p-8 rounded-3xl glass-panel relative group hover:border-emerald-500/40 transition-all">
                        <div class="w-12 h-12 rounded-2xl bg-emerald-500/20 border border-emerald-500/40 flex items-center justify-center text-xl font-extrabold text-emerald-400 mb-6">
                            3
                        </div>
                        <h3 class="text-xl font-bold text-white mb-2 font-display">{{ t('welcome_hiw_step3_title') }}</h3>
                        <p class="text-slate-300 text-sm leading-relaxed">
                            {{ t('welcome_hiw_step3_desc') }}
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- ========================================== -->
        <!-- 6. FAQ ACCORDION -->
        <!-- ========================================== -->
        <section id="faq" class="py-20 bg-[#020508]/60 border-t border-white/[0.08]">
            <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center mb-12">
                    <span class="text-xs font-bold uppercase tracking-wider text-brand-orange-400">{{ t('welcome_faq_eyebrow') }}</span>
                    <h2 class="text-3xl font-extrabold text-white font-display mt-2">
                        {{ t('welcome_faq_title') }}
                    </h2>
                </div>

                <div class="space-y-3">
                    <div 
                        v-for="(faq, idx) in faqs" 
                        :key="idx"
                        class="rounded-2xl glass-panel border border-white/[0.08] overflow-hidden transition-all duration-200"
                    >
                        <button
                            type="button"
                            @click="toggleFaq(idx)"
                            class="w-full p-5 text-left flex items-center justify-between text-white font-semibold text-base hover:text-brand-orange-400 transition-colors"
                        >
                            <span>{{ faq.q }}</span>
                            <Plus v-if="activeFaq !== idx" class="w-5 h-5 text-slate-400 flex-shrink-0" />
                            <Minus v-else class="w-5 h-5 text-brand-orange-400 flex-shrink-0" />
                        </button>
                        <div 
                            v-if="activeFaq === idx" 
                            class="px-5 pb-5 text-sm text-slate-300 leading-relaxed border-t border-white/[0.05] pt-4"
                        >
                            {{ faq.a }}
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
