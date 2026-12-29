<script setup>
import { ref, computed, watch } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { useLocale } from '@/composables/useLocale';
import { useCurrency } from '@/composables/useCurrency';
import { 
    Star, 
    ShieldCheck, 
    MapPin, 
    Clock, 
    Globe, 
    CheckCircle2, 
    Lock, 
    Sparkles, 
    Calendar, 
    MessageSquare, 
    Share2, 
    ArrowRight,
    ArrowLeft,
    Check,
    Crown,
    Store,
    X,
    ExternalLink,
    Link2
} from 'lucide-vue-next';

const props = defineProps({
    artisan: {
        type: Object,
        required: true,
    },
    reviews: {
        type: Array,
        default: () => [],
    },
    relatedArtisans: {
        type: Array,
        default: () => [],
    },
    clientBookingFeePercent: {
        type: Number,
        default: 10,
    },
    isBookingFeeWaived: {
        type: Boolean,
        default: false,
    },
    schedule: {
        type: Object,
        default: () => ({ weekly: {}, blocked_dates: [] }),
    },
});

const { t, tCategory } = useLocale();
const { formatFromEur } = useCurrency();

const selectedService = ref(props.artisan.services?.[0] || null);
const activeTab = ref('services'); // 'services', 'portfolio', 'reviews', 'about'
const activeLightbox = ref(null);

const formatSocialLink = (rawUrl) => {
    try {
        const parsed = new URL(rawUrl);
        const host = parsed.hostname.replace(/^www\./i, '').toLowerCase();
        const pathPart = parsed.pathname && parsed.pathname !== '/' ? parsed.pathname.replace(/\/$/, '') : '';
        let platform = t('ap_social_website');
        if (host.includes('instagram.com')) platform = 'Instagram';
        else if (host.includes('tiktok.com')) platform = 'TikTok';
        else if (host.includes('facebook.com') || host === 'fb.com') platform = 'Facebook';
        else if (host.includes('youtube.com') || host === 'youtu.be') platform = 'YouTube';
        else if (host.includes('linkedin.com')) platform = 'LinkedIn';
        else if (host === 'x.com' || host.includes('twitter.com')) platform = 'X';
        else if (host.includes('wa.me') || host.includes('whatsapp.com')) platform = 'WhatsApp';
        else if (host.includes('pinterest.')) platform = 'Pinterest';
        else if (host.includes('snapchat.com')) platform = 'Snapchat';

        return {
            url: rawUrl,
            platform,
            display: `${host}${pathPart}`.slice(0, 34),
        };
    } catch {
        return {
            url: rawUrl,
            platform: t('ap_social_website'),
            display: rawUrl.slice(0, 34),
        };
    }
};

const formattedSocialLinks = computed(() =>
    Array.isArray(props.artisan?.social_links)
        ? props.artisan.social_links.map(formatSocialLink)
        : []
);
const bookingModalOpen = ref(false);
const bookingStep = ref(1); // 1: Slot selection, 2: Confirmation

const profileTabs = computed(() => [
    { id: 'services', label: props.artisan.is_physical_store ? t('ap_tab_store_menu') : t('ap_tab_services') },
    { id: 'portfolio', label: t('ap_tab_portfolio', { count: props.artisan.portfolio?.length || 0 }) },
    { id: 'about', label: t('ap_tab_about') },
    { id: 'reviews', label: t('ap_tab_reviews', { count: props.reviews.length }) },
]);

// Interactive Booking Form State
const today = new Date();
const tomorrow = new Date(today);
tomorrow.setDate(tomorrow.getDate() + 1);
const selectedDate = ref(tomorrow.toISOString().split('T')[0]);
const minDate = today.toISOString().split('T')[0];
const selectedTime = ref('10:00');
const showStoreCustomTime = ref(false);
const bookingAddress = ref('');
const bookingQty = ref(1);
const bookingFulfillment = ref(props.artisan.is_physical_store ? (props.artisan.offers_pickup ? 'PICKUP' : 'DELIVERY') : 'HOME_VISIT');

const selectedDayWindow = computed(() => {
    if (!selectedDate.value) return null;
    const d = new Date(`${selectedDate.value}T12:00:00`);
    const dayOfWeek = d.getDay();
    const blockedDates = props.schedule?.blocked_dates || [];
    if (blockedDates.includes(selectedDate.value)) {
        return { unavailable: true, reason: t('ap_slot_blocked_date') };
    }
    const rule = props.schedule?.weekly?.[dayOfWeek] || props.schedule?.weekly?.[String(dayOfWeek)];
    if (rule && rule.is_blocked) {
        return { unavailable: true, reason: t('ap_slot_day_closed') };
    }
    if (rule) {
        return {
            unavailable: false,
            start_time: rule.start_time || '09:00',
            end_time: rule.end_time || '18:00',
        };
    }
    return { unavailable: false, start_time: null, end_time: null };
});

const toMinutes = (hhmm) => {
    const [h, m] = String(hhmm || '00:00').split(':').map((n) => parseInt(n, 10) || 0);
    return h * 60 + m;
};

const toHHMM = (mins) => {
    const h = String(Math.floor(mins / 60)).padStart(2, '0');
    const m = String(mins % 60).padStart(2, '0');
    return `${h}:${m}`;
};

const quickTimeSlots = computed(() => {
    const win = selectedDayWindow.value;
    if (win?.unavailable) return [];
    if (win?.start_time && win?.end_time) {
        const startM = toMinutes(win.start_time);
        const endM = Math.max(startM + 30, toMinutes(win.end_time) - 30);
        const midM = Math.round((startM + endM) / 2 / 30) * 30;
        const raw = Array.from(new Set([toHHMM(startM), toHHMM(midM), toHHMM(endM)]));
        return raw.map((v) => ({ label: v, value: v }));
    }
    return [
        { label: t('ap_slot_10'), value: '10:00' },
        { label: t('ap_slot_14'), value: '14:00' },
        { label: t('ap_slot_1730'), value: '17:30' },
    ];
});

const isSelectedTimeValid = computed(() => {
    const win = selectedDayWindow.value;
    if (!win || win.unavailable) return false;
    if (!selectedTime.value) return false;
    if (win.start_time && win.end_time) {
        return selectedTime.value >= win.start_time && selectedTime.value < win.end_time;
    }
    return true;
});

watch(selectedDayWindow, (win) => {
    if (win && !win.unavailable && win.start_time && win.end_time) {
        if (selectedTime.value < win.start_time || selectedTime.value >= win.end_time) {
            selectedTime.value = win.start_time;
        }
    }
}, { immediate: true });

const selectTimeSlot = (slotValue) => {
    selectedTime.value = slotValue;
};

const proceedToCheckout = () => {
    if (!selectedService.value) return;

    bookingModalOpen.value = false;

    router.visit(route('bookings.checkout', selectedService.value.id), {
        data: {
            date: selectedDate.value,
            time: selectedTime.value || '10:00',
            address: bookingFulfillment.value === 'PICKUP' ? '' : bookingAddress.value,
            qty: bookingQty.value,
            fulfillment: bookingFulfillment.value,
        },
    });
};

const selectService = (service) => {
    selectedService.value = service;
};

const formatAmount = (val) => {
    const num = Number(val || 0);
    return Number.isInteger(num) ? String(num) : num.toFixed(2);
};

const modalPricing = computed(() => {
    const qty = Math.max(1, Math.min(50, Number(bookingQty.value || 1)));
    const basePrice = Number(selectedService.value?.price || 0) * qty;
    const feePercent = Number(props.clientBookingFeePercent ?? 10);
    const platformFee = Math.round(basePrice * (feePercent / 100) * 100) / 100;
    return {
        subtotal: Math.round(basePrice * 100) / 100,
        feePercent,
        platformFee,
        total: Math.round((basePrice + platformFee) * 100) / 100,
        isWaived: false,
    };
});

const openBooking = (service) => {
    if (isOwnStorefront.value) return;
    selectedService.value = service;
    showStoreCustomTime.value = false;
    bookingModalOpen.value = true;
    bookingStep.value = 1;
};

const contactArtisan = () => {
    const user = page.props.auth?.user;
    if (!user) {
        router.visit(route('login', { redirect: `/artisans/${props.artisan.slug}` }));
        return;
    }

    router.post(route('messages.start'), {
        artisan_profile_id: props.artisan.id,
    });
};
const page = usePage();
const isOwnStorefront = computed(() => Boolean(page.props.auth?.user?.id && page.props.auth.user.id === props.artisan.user_id));
</script>

<template>
    <Head :title="t('ap_head_title', { name: artisan.business_name, category: tCategory(artisan.category_slug || artisan.category_name, artisan.category_name), city: artisan.city })" />

    <PublicLayout>
        <div class="min-h-screen pb-20">
            <!-- Breadcrumb Navigation -->
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 pb-4">
                <Link 
                    :href="route('explore')" 
                    class="inline-flex items-center gap-2 text-xs font-semibold text-slate-400 hover:text-white transition-colors"
                >
                    <ArrowLeft class="w-4 h-4" />
                    <span>{{ t('ap_back_to_explore') }}</span>
                </Link>
            </div>

            <!-- Header Cover Banner -->
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="relative h-64 sm:h-80 lg:h-96 rounded-3xl overflow-hidden glass-panel border border-white/10 shadow-2xl bg-gradient-to-br from-[#0F2430] via-[#0B1520] to-[#1D1422]">
                    <img 
                        v-if="artisan.cover_image"
                        :src="artisan.cover_image" 
                        :alt="artisan.business_name" 
                        class="w-full h-full object-cover"
                    />
                    <div class="absolute inset-0 bg-gradient-to-t from-[#04080C] via-[#04080C]/40 to-transparent"></div>

                    <!-- Category & Status Badge -->
                    <div class="absolute top-6 left-6 flex flex-wrap items-center gap-2">
                        <span class="px-3 py-1.5 rounded-full bg-black/60 backdrop-blur-md border border-white/20 text-xs font-bold text-white">
                            {{ tCategory(artisan.category_slug || artisan.category_name, artisan.category_name) }}
                        </span>
                        <span class="px-3 py-1.5 rounded-full bg-emerald-500/90 text-xs font-bold text-white flex items-center gap-1.5 shadow-lg">
                            <ShieldCheck class="w-4 h-4" />
                            <span>{{ t('ap_kyc_verified') }}</span>
                        </span>
                        <span v-if="artisan.is_pro" class="px-3.5 py-1.5 rounded-full bg-gradient-to-r from-amber-400 via-yellow-300 to-amber-500 text-xs font-black tracking-wide text-slate-950 flex items-center gap-1.5 shadow-lg shadow-amber-500/30 ring-1 ring-amber-200/70">
                            <Crown class="w-3.5 h-3.5 text-slate-950" />
                            <span>{{ t('ap_pro_business') }}</span>
                        </span>
                        <span v-else-if="artisan.is_standard" class="px-3.5 py-1.5 rounded-full bg-gradient-to-r from-blue-500 via-sky-400 to-blue-600 text-xs font-black tracking-wide text-white flex items-center gap-1.5 shadow-lg shadow-blue-500/30 ring-1 ring-blue-200/70">
                            <Store class="w-3.5 h-3.5 text-white" />
                            <span>{{ t('ap_standard_business') }}</span>
                        </span>
                    </div>
                </div>

                <!-- Profile Info Header Bar (Overlapping banner) -->
                <div class="relative -mt-20 sm:-mt-24 px-4 sm:px-8 pb-6">
                    <div :class="['p-6 sm:p-8 rounded-3xl glass-panel shadow-2xl border flex flex-col md:flex-row items-start md:items-center justify-between gap-6', artisan.is_pro ? 'border-amber-400/40' : artisan.is_standard ? 'border-blue-400/40' : 'border-white/10']">
                        <!-- Left: Avatar & Details -->
                        <div class="flex flex-col sm:flex-row items-start sm:items-center gap-5">
                            <div :class="['w-24 h-24 sm:w-28 sm:h-28 rounded-3xl overflow-hidden ring-4 shadow-2xl flex-shrink-0 bg-[#0B1117]', artisan.is_pro ? 'ring-amber-400/80' : artisan.is_standard ? 'ring-blue-400/80' : 'ring-[#0B1117]']">
                                <UserAvatar
                                    :src="artisan.avatar"
                                    :name="artisan.business_name || artisan.owner_name"
                                    :alt="artisan.owner_name"
                                    text-class="text-2xl"
                                />
                            </div>

                            <div>
                                <div class="flex items-center gap-2">
                                    <h1 class="text-2xl sm:text-3xl font-extrabold text-white font-display">
                                        {{ artisan.business_name }}
                                    </h1>
                                </div>
                                <p class="text-sm text-slate-300 font-medium mt-0.5">{{ t('ap_by_owner', { owner: artisan.owner_name }) }}</p>

                                <div class="mt-2 flex flex-wrap items-center gap-4 text-xs text-slate-400">
                                    <div class="flex items-center gap-1.5 text-amber-300 font-bold">
                                        <Star class="w-4 h-4 fill-current" />
                                        <span>{{ artisan.rating }} ({{ t('ap_reviews_count', { count: artisan.total_reviews }) }})</span>
                                    </div>
                                    <div class="flex items-center gap-1">
                                        <MapPin class="w-4 h-4 text-brand-orange-400" />
                                        <span>{{ artisan.address_line ? `${artisan.address_line}, ${artisan.city}, ${artisan.country}` : `${artisan.city}, ${artisan.country}` }}</span>
                                    </div>
                                    <span v-if="artisan.is_physical_store" class="px-2.5 py-0.5 rounded-full bg-brand-teal-500/15 border border-brand-teal-500/30 text-brand-teal-300 font-bold">
                                        {{ t('store_badge_physical') }}
                                    </span>
                                    <div class="flex items-center gap-1 text-brand-teal-300">
                                        <Clock class="w-4 h-4" />
                                        <span>{{ t('ap_responds_time', { time: artisan.response_time }) }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Right: Action Trigger -->
                        <div class="flex items-center gap-3 w-full md:w-auto">
                            <button
                                v-if="!isOwnStorefront"
                                type="button"
                                @click="openBooking(selectedService)"
                                class="flex-1 md:flex-initial px-6 py-3.5 rounded-2xl font-bold text-sm text-white bg-gradient-to-r from-brand-orange-500 via-orange-500 to-amber-500 hover:from-brand-orange-600 hover:to-orange-500 shadow-xl shadow-brand-orange-500/30 transition-all flex items-center justify-center gap-2"
                            >
                                <Calendar class="w-4 h-4" />
                                <span>{{ artisan.is_physical_store ? t('ap_order_now') : t('ap_book_service') }}</span>
                            </button>
                            <Link
                                v-else
                                :href="route('artisan.services')"
                                class="flex-1 md:flex-initial px-6 py-3.5 rounded-2xl font-bold text-sm text-white bg-white/[0.08] hover:bg-white/[0.14] border border-white/15 transition-all flex items-center justify-center gap-2"
                            >
                                <span>{{ t('art_mod_services_title') }}</span>
                                <ArrowRight class="w-4 h-4" />
                            </Link>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main Content Grid -->
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-6">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
                    <!-- Left Column: Tabs & Sections (Col 8) -->
                    <div class="lg:col-span-8 space-y-8">
                        <!-- Navigation Tabs -->
                        <div class="flex items-center gap-2 border-b border-white/[0.08] pb-3 overflow-x-auto no-scrollbar">
                            <button
                                v-for="tab in profileTabs"
                                :key="tab.id"
                                @click="activeTab = tab.id"
                                :class="[
                                    'px-4 py-2 rounded-xl text-sm font-semibold transition-all whitespace-nowrap',
                                    activeTab === tab.id 
                                        ? 'bg-brand-orange-500 text-white shadow-md shadow-brand-orange-500/20' 
                                        : 'text-slate-400 hover:text-white hover:bg-white/[0.05]'
                                ]"
                            >
                                {{ tab.label }}
                            </button>
                        </div>

                        <!-- TAB 1: SERVICES / SHOP MENU & PRICING -->
                        <div v-if="activeTab === 'services'" class="space-y-4">
                            <h2 class="text-xl font-bold text-white font-display mb-4">
                                {{ artisan.is_physical_store ? t('ap_store_menu_heading') : t('ap_services_heading') }}
                            </h2>

                            <div 
                                v-for="service in artisan.services" 
                                :key="service.id"
                                :class="[
                                    'p-6 rounded-3xl glass-panel border transition-all flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 cursor-pointer',
                                    selectedService?.id === service.id 
                                        ? 'border-brand-orange-500 bg-[#16222F]' 
                                        : 'border-white/10 hover:border-white/20'
                                ]"
                                @click="selectService(service)"
                            >
                                <div class="flex-1">
                                    <div class="flex items-center gap-2 mb-1">
                                        <h3 class="text-base font-bold text-white">{{ service.title }}</h3>
                                        <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-white/[0.06] text-slate-300">
                                            {{ service.duration }}
                                        </span>
                                    </div>
                                    <p class="text-xs text-slate-400 leading-relaxed max-w-lg">
                                        {{ t('ap_service_default_desc') }}
                                    </p>
                                </div>

                                <div class="flex sm:flex-col items-center sm:items-end justify-between w-full sm:w-auto gap-4">
                                    <div class="text-left sm:text-right">
                                        <div class="text-xs text-slate-400">{{ artisan.is_physical_store ? t('ap_item_price') : t('ap_total_price') }}</div>
                                        <div class="text-xl font-extrabold text-white">
                                            {{ formatFromEur(service.price) }}
                                        </div>
                                    </div>

                                    <button
                                        v-if="!isOwnStorefront"
                                        type="button"
                                        @click.stop="openBooking(service)"
                                        class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-brand-orange-500 hover:bg-brand-orange-600 transition-colors flex items-center gap-1.5"
                                    >
                                        <span>{{ artisan.is_physical_store ? t('ap_order_item_btn') : t('ap_select_btn') }}</span>
                                        <ArrowRight class="w-3.5 h-3.5" />
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- TAB 2: PORTFOLIO GALLERY -->
                        <div v-if="activeTab === 'portfolio'" class="space-y-4">
                            <h2 class="text-xl font-bold text-white font-display mb-4">{{ t('ap_portfolio_heading') }}</h2>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div 
                                    v-for="(imgUrl, idx) in artisan.portfolio" 
                                    :key="idx"
                                    @click="activeLightbox = imgUrl"
                                    class="relative h-64 rounded-2xl overflow-hidden glass-panel cursor-pointer group border border-white/10"
                                >
                                    <img :src="imgUrl" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" />
                                    <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center">
                                        <span class="px-3 py-1.5 rounded-xl bg-black/70 text-xs font-semibold text-white">{{ t('ap_view_full_photo') }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- TAB 3: ABOUT & STORY -->
                        <div v-if="activeTab === 'about'" class="space-y-6">
                            <div class="p-8 rounded-3xl glass-panel border border-white/10">
                                <h2 class="text-xl font-bold text-white font-display mb-4">{{ t('ap_about_heading', { name: artisan.business_name }) }}</h2>
                                <p class="text-slate-300 text-sm leading-relaxed whitespace-pre-line mb-6">
                                    {{ artisan.bio }}
                                </p>

                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-6 border-t border-white/[0.08]">
                                    <div>
                                        <span class="text-xs text-slate-400 block">{{ t('ap_experience') }}</span>
                                        <span class="text-sm font-bold text-white">{{ t('ap_years_in_trade', { years: artisan.years_active }) }}</span>
                                    </div>
                                    <div>
                                        <span class="text-xs text-slate-400 block">{{ t('ap_languages_spoken') }}</span>
                                        <span class="text-sm font-bold text-white">{{ artisan.languages.join(', ') }}</span>
                                    </div>
                                    <div>
                                        <span class="text-xs text-slate-400 block">{{ t('ap_typical_response_time') }}</span>
                                        <span class="text-sm font-bold text-brand-teal-300">{{ artisan.response_time }}</span>
                                    </div>
                                </div>

                                <div v-if="formattedSocialLinks.length > 0" class="pt-6 mt-6 border-t border-white/[0.08]">
                                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-400 block mb-3">
                                        {{ t('ap_social_links_heading') }}
                                    </span>
                                    <div class="flex flex-wrap gap-2.5">
                                        <a
                                            v-for="item in formattedSocialLinks"
                                            :key="item.url"
                                            :href="item.url"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white/[0.04] hover:bg-white/[0.09] border border-white/10 hover:border-brand-teal-500/40 text-xs transition-all group"
                                        >
                                            <Link2 class="w-3.5 h-3.5 text-brand-teal-400 flex-shrink-0" />
                                            <span class="font-bold text-white group-hover:text-brand-teal-300">{{ item.platform }}</span>
                                            <span class="text-slate-400 truncate max-w-[160px]">{{ item.display }}</span>
                                            <ExternalLink class="w-3 h-3 text-slate-500 group-hover:text-brand-teal-300 flex-shrink-0" />
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- TAB 4: REVIEWS & TESTIMONIALS -->
                        <div v-if="activeTab === 'reviews'" class="space-y-6">
                            <div class="flex items-center justify-between">
                                <h2 class="text-xl font-bold text-white font-display">{{ t('ap_reviews_heading') }}</h2>
                                <div class="flex items-center gap-1.5 text-amber-300 font-extrabold text-lg">
                                    <Star class="w-5 h-5 fill-current" />
                                    <span>{{ artisan.rating }} / 5.0</span>
                                </div>
                            </div>

                            <div class="space-y-4">
                                <div 
                                    v-for="rev in reviews" 
                                    :key="rev.id"
                                    class="p-6 rounded-3xl glass-panel border border-white/10 space-y-3"
                                >
                                    <div class="flex items-center justify-between">
                                        <div>
                                            <h4 class="text-sm font-bold text-white">{{ rev.client_name }}</h4>
                                            <p class="text-xs text-slate-400">{{ rev.client_city }} • {{ rev.date }}</p>
                                        </div>
                                        <div class="flex text-amber-300">
                                            <Star v-for="i in rev.rating" :key="i" class="w-3.5 h-3.5 fill-current" />
                                        </div>
                                    </div>

                                    <div class="text-xs font-semibold text-brand-orange-400">
                                        {{ t('ap_review_service_label', { title: rev.service_title }) }}
                                    </div>

                                    <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
                                        “{{ rev.comment }}”
                                    </p>

                                    <!-- Artisan Reply -->
                                    <div 
                                        v-if="rev.artisan_reply" 
                                        class="p-3.5 rounded-2xl bg-white/[0.03] border border-white/[0.06] text-xs text-slate-300 mt-2"
                                    >
                                        <span class="font-bold text-brand-teal-300 block mb-0.5">{{ t('ap_artisan_reply_label', { owner: artisan.owner_name }) }}</span>
                                        <span>{{ rev.artisan_reply }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column: Sticky Booking Widget (Col 4) -->
                    <div class="lg:col-span-4">
                        <div class="sticky top-28 p-6 sm:p-8 rounded-3xl glass-panel border border-white/10 shadow-2xl space-y-6">
                            <!-- Pricing Summary Header -->
                            <div v-if="artisan.is_physical_store" class="space-y-1.5">
                                <span class="text-xs uppercase tracking-wider text-brand-teal-300 font-semibold block">{{ t('ap_store_fulfillment_label') }}</span>
                                <div class="text-3xl font-extrabold text-white">
                                    {{ Number(artisan.starting_price ?? artisan.hourly_rate ?? 0) > 0 ? t('store_from_price', { price: formatFromEur(artisan.starting_price ?? artisan.hourly_rate) }) : t('store_browse_menu') }}
                                </div>
                                <p class="text-xs text-slate-300">
                                    {{ [artisan.offers_pickup ? t('store_pickup_short') : null, artisan.offers_delivery ? t('store_delivery_short') : null].filter(Boolean).join(' • ') }}
                                    &bull; {{ t('prep_time_mins', { mins: artisan.prep_time_minutes || 30 }) }}
                                </p>
                            </div>
                            <div v-else>
                                <span class="text-xs uppercase tracking-wider text-slate-400 font-semibold block mb-1">{{ t('ap_standard_rate') }}</span>
                                <div class="flex items-baseline gap-2">
                                    <span class="text-3xl font-extrabold text-white">
                                        {{ formatFromEur(artisan.hourly_rate) }}
                                    </span>
                                    <span class="text-sm text-slate-400 font-medium">/{{ t('welcome_per_hr') }}</span>
                                </div>
                            </div>

                            <!-- Selected Service Preview -->
                            <div v-if="selectedService" class="p-4 rounded-2xl bg-[#111A22] border border-white/10">
                                <span class="text-[10px] uppercase font-bold text-slate-400">
                                    {{ artisan.is_physical_store ? t('ap_selected_item') : t('ap_selected_offering') }}
                                </span>
                                <div class="text-sm font-bold text-white mt-0.5 truncate">{{ selectedService.title }}</div>
                                <div class="mt-1 flex items-center justify-between text-xs">
                                    <span class="text-slate-400">{{ selectedService.duration }}</span>
                                    <span class="font-extrabold text-white">{{ formatFromEur(selectedService.price) }}</span>
                                </div>
                            </div>

                            <!-- CTA Buttons -->
                            <div v-if="!isOwnStorefront" class="space-y-3">
                                <button
                                    type="button"
                                    @click="openBooking(selectedService)"
                                    class="w-full py-3.5 rounded-2xl font-bold text-sm text-white bg-gradient-to-r from-brand-orange-500 via-orange-500 to-amber-500 hover:from-brand-orange-600 hover:to-orange-500 shadow-xl shadow-brand-orange-500/30 transition-all flex items-center justify-center gap-2"
                                >
                                    <Calendar class="w-4 h-4" />
                                    <span>{{ artisan.is_physical_store ? t('ap_shop_with_protection') : t('ap_book_with_protection') }}</span>
                                </button>

                                <button
                                    type="button"
                                    @click="contactArtisan"
                                    class="w-full py-3 rounded-2xl font-semibold text-xs text-brand-teal-300 hover:text-white bg-brand-teal-950/40 hover:bg-brand-teal-900/60 border border-brand-teal-700/50 transition-colors flex items-center justify-center gap-2"
                                >
                                    <MessageSquare class="w-4 h-4 text-brand-teal-400" />
                                    <span>{{ t('ap_direct_message', { name: artisan.business_name }) }}</span>
                                </button>

                                <Link
                                    v-if="!$page.props.auth?.user"
                                    :href="route('register', { redirect: `/artisans/${artisan.slug}` })"
                                    class="w-full py-3 rounded-2xl font-semibold text-xs text-slate-300 hover:text-white bg-white/[0.04] hover:bg-white/[0.08] border border-white/10 transition-colors flex items-center justify-center gap-1.5"
                                >
                                    <span>{{ t('ap_sign_up_member') }}</span>
                                </Link>
                            </div>
                            <div v-else class="space-y-3">
                                <Link
                                    :href="route('artisan.services')"
                                    class="w-full py-3.5 rounded-2xl font-bold text-sm text-white bg-white/[0.08] hover:bg-white/[0.14] border border-white/15 transition-colors flex items-center justify-center gap-2"
                                >
                                    <span>{{ t('art_mod_services_title') }}</span>
                                    <ArrowRight class="w-4 h-4" />
                                </Link>
                                <Link
                                    :href="route('artisan.dashboard')"
                                    class="w-full py-3 rounded-2xl font-semibold text-xs text-slate-300 hover:text-white bg-white/[0.04] hover:bg-white/[0.08] border border-white/10 transition-colors flex items-center justify-center gap-1.5"
                                >
                                    <span>{{ t('dashboard') }}</span>
                                </Link>
                            </div>

                            <!-- Website & Social Media Links (Tier-Gated) -->
                            <div v-if="formattedSocialLinks.length > 0" class="pt-4 border-t border-white/[0.08] space-y-2.5">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 block">
                                    {{ t('ap_social_links_heading') }}
                                </span>
                                <div class="flex flex-wrap gap-2">
                                    <a
                                        v-for="item in formattedSocialLinks"
                                        :key="item.url"
                                        :href="item.url"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white/[0.04] hover:bg-white/[0.09] border border-white/10 hover:border-brand-teal-500/40 text-xs font-semibold text-slate-200 hover:text-white transition-all"
                                    >
                                        <Globe class="w-3.5 h-3.5 text-brand-teal-400 flex-shrink-0" />
                                        <span>{{ item.platform }}</span>
                                        <ExternalLink class="w-3 h-3 text-slate-400" />
                                    </a>
                                </div>
                            </div>

                            <!-- Payment Protection Trust Badges -->
                            <div class="pt-4 border-t border-white/[0.08] space-y-2.5 text-xs text-slate-400">
                                <div class="flex items-center gap-2 text-slate-300">
                                    <Lock class="w-4 h-4 text-emerald-400 flex-shrink-0" />
                                    <span>{{ t('ap_trust_escrow') }}</span>
                                </div>
                                <div class="flex items-center gap-2 text-slate-300">
                                    <ShieldCheck class="w-4 h-4 text-brand-teal-400 flex-shrink-0" />
                                    <span>{{ t('ap_trust_kyc') }}</span>
                                </div>
                                <div class="flex items-center gap-2 text-slate-300">
                                    <CheckCircle2 class="w-4 h-4 text-brand-orange-400 flex-shrink-0" />
                                    <span>{{ t('ap_trust_cancel') }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Image Lightbox Modal -->
        <div 
            v-if="activeLightbox" 
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/90 backdrop-blur-xl animate-in fade-in"
            @click="activeLightbox = null"
        >
            <div class="relative max-w-4xl max-h-[85vh] rounded-2xl overflow-hidden">
                <img :src="activeLightbox" class="w-full h-full object-contain" />
            </div>
        </div>

        <!-- Interactive Booking Flow Modal -->
        <div 
            v-if="bookingModalOpen"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6 overflow-y-auto animate-in fade-in"
        >
            <div class="fixed inset-0 bg-black/80 backdrop-blur-md" @click="bookingModalOpen = false"></div>
            <div class="relative w-full max-w-lg rounded-3xl bg-[#0B1117] border border-white/10 shadow-2xl p-6 sm:p-8 z-10">
                <div v-if="bookingStep === 1">
                    <div class="flex items-center justify-between mb-4">
                        <span class="text-xs uppercase font-bold text-brand-orange-400">
                            {{ artisan.is_physical_store ? t('ap_modal_store_eyebrow') : t('ap_modal_eyebrow') }}
                        </span>
                        <button
                            type="button"
                            @click="bookingModalOpen = false"
                            :aria-label="t('ap_modal_close')"
                            class="p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-white/[0.06] transition-colors"
                        >
                            <X class="w-4 h-4" />
                        </button>
                    </div>

                    <h3 class="text-xl font-bold text-white font-display mb-1">
                        {{ artisan.is_physical_store ? t('ap_modal_order_title', { title: selectedService?.title || '' }) : t('ap_modal_book_title', { title: selectedService?.title || '' }) }}
                    </h3>
                    <p class="text-xs text-slate-400 mb-6">{{ t('ap_modal_with_city', { name: artisan.business_name, city: artisan.city }) }}</p>

                    <div class="space-y-4">
                        <!-- Store mode: Fulfillment + Quantity + Location first -->
                        <template v-if="artisan.is_physical_store">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-300 mb-1.5">{{ t('chk_fulfillment_label') }}</label>
                                    <div class="flex gap-2">
                                        <button
                                            v-if="artisan.offers_pickup"
                                            type="button"
                                            @click="bookingFulfillment = 'PICKUP'"
                                            :class="['flex-1 py-2 px-2.5 rounded-xl text-xs font-bold border', bookingFulfillment === 'PICKUP' ? 'bg-brand-orange-500 border-brand-orange-500 text-white' : 'bg-white/[0.04] border-white/10 text-slate-300']"
                                        >
                                            {{ t('chk_fulfillment_pickup') }}
                                        </button>
                                        <button
                                            v-if="artisan.offers_delivery"
                                            type="button"
                                            @click="bookingFulfillment = 'DELIVERY'"
                                            :class="['flex-1 py-2 px-2.5 rounded-xl text-xs font-bold border', bookingFulfillment === 'DELIVERY' ? 'bg-brand-orange-500 border-brand-orange-500 text-white' : 'bg-white/[0.04] border-white/10 text-slate-300']"
                                        >
                                            {{ t('chk_fulfillment_delivery') }}
                                        </button>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-300 mb-1.5">{{ t('chk_quantity_label') }}</label>
                                    <div class="flex items-center justify-between p-1 rounded-xl bg-white/[0.05] border border-white/10">
                                        <button type="button" @click="bookingQty = Math.max(1, bookingQty - 1)" class="w-8 h-7 rounded-lg bg-white/[0.06] text-white font-bold">-</button>
                                        <span class="text-sm font-bold text-white">{{ bookingQty }}</span>
                                        <button type="button" @click="bookingQty = Math.min(50, bookingQty + 1)" class="w-8 h-7 rounded-lg bg-white/[0.06] text-white font-bold">+</button>
                                    </div>
                                </div>
                            </div>

                            <div v-if="bookingFulfillment === 'PICKUP'" class="p-3 rounded-xl bg-brand-teal-900/15 border border-brand-teal-500/30 text-xs text-slate-200">
                                <span class="font-bold text-brand-teal-300 block mb-0.5">{{ t('chk_pickup_location_title') }}</span>
                                <span>{{ [artisan.address_line, artisan.city, artisan.country].filter(Boolean).join(', ') }}</span>
                            </div>

                            <div v-else>
                                <label class="block text-xs font-semibold text-slate-300 mb-1.5">{{ t('chk_delivery_address_label') }}</label>
                                <textarea 
                                    v-model="bookingAddress"
                                    rows="2" 
                                    :placeholder="t('ap_modal_address_placeholder')" 
                                    class="w-full py-2.5 px-3.5 rounded-xl bg-white/[0.05] border border-white/10 text-white text-sm placeholder-slate-400 focus:border-brand-orange-500 focus:ring-1 focus:ring-brand-orange-500"
                                ></textarea>
                            </div>

                            <div class="p-3.5 rounded-2xl bg-white/[0.03] border border-white/10 space-y-3">
                                <div class="flex items-center justify-between gap-2">
                                    <label class="text-xs font-semibold text-slate-300">{{ t('ap_modal_preferred_day') }}</label>
                                    <button
                                        type="button"
                                        @click="showStoreCustomTime = !showStoreCustomTime"
                                        class="text-[11px] font-semibold text-brand-teal-300 hover:text-brand-teal-200"
                                    >
                                        {{ showStoreCustomTime ? t('ap_modal_hide_time') : t('ap_modal_pick_time_optional') }}
                                    </button>
                                </div>
                                <input 
                                    v-model="selectedDate"
                                    type="date" 
                                    :min="minDate"
                                    class="w-full py-2.5 px-4 rounded-xl bg-white/[0.05] border border-white/10 text-white text-sm focus:border-brand-orange-500 focus:ring-1 focus:ring-brand-orange-500 [color-scheme:dark]" 
                                />
                                <div
                                    v-if="selectedDayWindow?.unavailable"
                                    class="p-3 rounded-xl bg-rose-500/15 border border-rose-500/30 text-xs font-semibold text-rose-300"
                                >
                                    {{ selectedDayWindow.reason }}
                                </div>
                                <div v-else-if="showStoreCustomTime" class="space-y-2.5 pt-1">
                                    <input 
                                        v-model="selectedTime"
                                        type="time" 
                                        :min="selectedDayWindow?.start_time || undefined"
                                        :max="selectedDayWindow?.end_time || undefined"
                                        class="w-full py-2.5 px-4 rounded-xl bg-white/[0.05] border border-white/10 text-white text-sm focus:border-brand-orange-500 focus:ring-1 focus:ring-brand-orange-500 [color-scheme:dark]" 
                                    />
                                    <div class="grid grid-cols-3 gap-2">
                                        <button 
                                            v-for="slot in quickTimeSlots"
                                            :key="slot.value"
                                            type="button" 
                                            @click="selectTimeSlot(slot.value)"
                                            :class="[
                                                'py-2 px-2 rounded-xl text-xs font-bold transition-all border',
                                                selectedTime === slot.value
                                                    ? 'bg-brand-orange-500 border-brand-orange-500 text-white shadow-lg shadow-brand-orange-500/30 ring-2 ring-brand-orange-500/30'
                                                    : 'bg-white/[0.05] border-white/5 text-slate-300 hover:text-white hover:bg-white/[0.09]'
                                            ]"
                                        >
                                            {{ slot.label }}
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <!-- Regular Service mode: Date + Time + Location -->
                        <template v-else>
                            <div>
                                <label class="block text-xs font-semibold text-slate-300 mb-1.5">{{ t('ap_modal_select_date') }}</label>
                                <input 
                                    v-model="selectedDate"
                                    type="date" 
                                    :min="minDate"
                                    class="w-full py-2.5 px-4 rounded-xl bg-white/[0.05] border border-white/10 text-white text-sm focus:border-brand-orange-500 focus:ring-1 focus:ring-brand-orange-500 [color-scheme:dark]" 
                                />
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-300 mb-1.5">{{ t('ap_modal_select_time') }}</label>
                                <div
                                    v-if="selectedDayWindow?.unavailable"
                                    class="p-3 rounded-xl bg-rose-500/15 border border-rose-500/30 text-xs font-semibold text-rose-300"
                                >
                                    {{ selectedDayWindow.reason }}
                                </div>
                                <template v-else>
                                    <div class="relative mb-2.5">
                                        <input 
                                            v-model="selectedTime"
                                            type="time" 
                                            :min="selectedDayWindow?.start_time || undefined"
                                            :max="selectedDayWindow?.end_time || undefined"
                                            required
                                            class="w-full py-2.5 px-4 rounded-xl bg-white/[0.05] border border-white/10 text-white text-sm focus:border-brand-orange-500 focus:ring-1 focus:ring-brand-orange-500 [color-scheme:dark]" 
                                        />
                                    </div>
                                    <p v-if="selectedDayWindow?.start_time && selectedDayWindow?.end_time" class="text-[11px] text-slate-400 mb-2">
                                        {{ t('chk_working_hours_hint', { start: selectedDayWindow.start_time, end: selectedDayWindow.end_time }) }}
                                    </p>
                                    <div class="grid grid-cols-3 gap-2">
                                        <button 
                                            v-for="slot in quickTimeSlots"
                                            :key="slot.value"
                                            type="button" 
                                            @click="selectTimeSlot(slot.value)"
                                            :class="[
                                                'py-2 px-2 rounded-xl text-xs font-bold transition-all border',
                                                selectedTime === slot.value
                                                    ? 'bg-brand-orange-500 border-brand-orange-500 text-white shadow-lg shadow-brand-orange-500/30 ring-2 ring-brand-orange-500/30'
                                                    : 'bg-white/[0.05] border-white/5 text-slate-300 hover:text-white hover:bg-white/[0.09]'
                                            ]"
                                        >
                                            {{ slot.label }}
                                        </button>
                                    </div>
                                </template>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-300 mb-1.5">{{ t('ap_modal_address_label') }}</label>
                                <textarea 
                                    v-model="bookingAddress"
                                    rows="2" 
                                    :placeholder="t('ap_modal_address_placeholder')" 
                                    class="w-full py-2.5 px-3.5 rounded-xl bg-white/[0.05] border border-white/10 text-white text-sm placeholder-slate-400 focus:border-brand-orange-500 focus:ring-1 focus:ring-brand-orange-500"
                                ></textarea>
                            </div>
                        </template>

                        <div class="p-4 rounded-2xl bg-[#111A22] border border-white/10 space-y-1.5 text-xs">
                            <div class="flex justify-between text-slate-400">
                                <span>{{ t('ap_modal_subtotal') }}</span>
                                <span class="text-white">{{ formatFromEur(modalPricing.subtotal) }}</span>
                            </div>
                            <div class="flex justify-between text-slate-400">
                                <span>{{ t('chk_protection_fee', { percent: modalPricing.feePercent }) }}</span>
                                <span :class="modalPricing.platformFee === 0 ? 'text-emerald-400 font-bold' : 'text-white font-bold'">
                                    {{ modalPricing.platformFee === 0 ? t('chk_fee_free') : formatFromEur(modalPricing.platformFee) }}
                                </span>
                            </div>
                            <div class="flex justify-between text-sm font-extrabold text-white pt-2 border-t border-white/[0.08]">
                                <span>{{ t('ap_modal_total') }}</span>
                                <span>{{ formatFromEur(modalPricing.total) }}</span>
                            </div>
                        </div>

                        <button
                            type="button"
                            @click="proceedToCheckout"
                            :disabled="!isSelectedTimeValid"
                            class="w-full py-3.5 rounded-xl font-bold text-sm text-white bg-gradient-to-r from-brand-orange-500 to-amber-500 hover:from-brand-orange-600 transition-all flex items-center justify-center gap-2 shadow-lg shadow-brand-orange-500/25 disabled:opacity-40 disabled:cursor-not-allowed"
                        >
                            <span>{{ t('ap_modal_continue') }}</span>
                            <ArrowRight class="w-4 h-4" />
                        </button>
                    </div>
                </div>

                <div v-else class="text-center py-4">
                    <div class="w-14 h-14 mx-auto rounded-2xl bg-emerald-500/20 border border-emerald-500/30 flex items-center justify-center text-emerald-400 mb-4">
                        <Check class="w-7 h-7" />
                    </div>
                    <h3 class="text-xl font-bold text-white font-display">{{ t('ap_modal_reserved_title') }}</h3>
                    <p class="text-xs text-slate-300 mt-2 max-w-sm mx-auto leading-relaxed">
                        {{ t('ap_modal_reserved_desc', { owner: artisan.owner_name }) }}
                    </p>
                    <button
                        type="button"
                        @click="bookingModalOpen = false"
                        class="mt-6 w-full py-2.5 rounded-xl text-sm font-semibold bg-white/[0.08] hover:bg-white/[0.12] text-white transition-colors"
                    >
                        {{ t('ap_modal_close') }}
                    </button>
                </div>
            </div>
        </div>
    </PublicLayout>
</template>
