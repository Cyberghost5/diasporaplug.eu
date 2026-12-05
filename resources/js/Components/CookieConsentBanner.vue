<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { Link } from '@inertiajs/vue3';
import { Cookie, ShieldCheck, SlidersHorizontal, Check, X } from 'lucide-vue-next';

const STORAGE_KEY = 'diasporaplug_cookie_consent_v1';
const COOKIE_NAME = 'dp_cookie_consent';

const showBanner = ref(false);
const preferencesOpen = ref(false);

const consent = ref({
    necessary: true,
    preferences: true,
    analytics: false,
});

const readStoredConsent = () => {
    if (typeof window === 'undefined') return null;

    try {
        const raw = window.localStorage.getItem(STORAGE_KEY);
        if (raw) {
            const parsed = JSON.parse(raw);
            if (parsed && typeof parsed === 'object') {
                return parsed;
            }
        }
    } catch {
        // Ignore storage read errors in restricted contexts.
    }

    return null;
};

const saveConsent = (nextConsent) => {
    const payload = {
        version: 1,
        necessary: true,
        preferences: Boolean(nextConsent.preferences),
        analytics: Boolean(nextConsent.analytics),
        updated_at: new Date().toISOString(),
    };

    consent.value = {
        necessary: true,
        preferences: payload.preferences,
        analytics: payload.analytics,
    };

    if (typeof window !== 'undefined') {
        try {
            window.localStorage.setItem(STORAGE_KEY, JSON.stringify(payload));
        } catch {
            // Ignore quota errors.
        }

        const encoded = encodeURIComponent(
            JSON.stringify({
                n: 1,
                p: payload.preferences ? 1 : 0,
                a: payload.analytics ? 1 : 0,
            })
        );
        document.cookie = `${COOKIE_NAME}=${encoded}; path=/; max-age=15552000; SameSite=Lax`;
        window.dispatchEvent(new CustomEvent('cookie-consent-updated', { detail: payload }));
    }

    showBanner.value = false;
    preferencesOpen.value = false;
};

const acceptAll = () => {
    saveConsent({
        necessary: true,
        preferences: true,
        analytics: true,
    });
};

const essentialOnly = () => {
    saveConsent({
        necessary: true,
        preferences: false,
        analytics: false,
    });
};

const saveCustomPreferences = () => {
    saveConsent(consent.value);
};

const handleOpenPreferences = () => {
    const stored = readStoredConsent();
    if (stored) {
        consent.value = {
            necessary: true,
            preferences: Boolean(stored.preferences),
            analytics: Boolean(stored.analytics),
        };
    }
    preferencesOpen.value = true;
};

onMounted(() => {
    const stored = readStoredConsent();
    if (stored) {
        consent.value = {
            necessary: true,
            preferences: Boolean(stored.preferences),
            analytics: Boolean(stored.analytics),
        };
        showBanner.value = false;
    } else {
        showBanner.value = true;
    }

    window.addEventListener('open-cookie-preferences', handleOpenPreferences);
});

onUnmounted(() => {
    if (typeof window !== 'undefined') {
        window.removeEventListener('open-cookie-preferences', handleOpenPreferences);
    }
});
</script>

<template>
    <!-- EU GDPR Cookie Consent Banner -->
    <Transition
        enter-active-class="transition duration-300 ease-out"
        enter-from-class="translate-y-6 opacity-0"
        enter-to-class="translate-y-0 opacity-100"
        leave-active-class="transition duration-200 ease-in"
        leave-from-class="translate-y-0 opacity-100"
        leave-to-class="translate-y-6 opacity-0"
    >
        <div
            v-if="showBanner && !preferencesOpen"
            role="region"
            aria-label="Cookie consent"
            class="fixed bottom-4 left-4 right-4 z-[70] max-w-5xl mx-auto rounded-3xl bg-[#091118]/95 backdrop-blur-2xl border border-white/15 shadow-2xl shadow-black/80 p-5 sm:p-6"
        >
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-5">
                <div class="flex items-start gap-3.5">
                    <div class="w-10 h-10 rounded-2xl bg-brand-teal-500/15 border border-brand-teal-500/30 flex items-center justify-center text-brand-teal-400 flex-shrink-0 mt-0.5">
                        <Cookie class="w-5 h-5" />
                    </div>
                    <div class="space-y-1">
                        <div class="flex items-center gap-2 flex-wrap">
                            <h3 class="text-sm font-extrabold text-white font-display">Your Privacy & Cookie Choices (EU GDPR)</h3>
                            <span class="px-2 py-0.5 rounded-full bg-emerald-500/15 border border-emerald-500/30 text-[10px] font-bold text-emerald-300">
                                GDPR Compliant
                            </span>
                        </div>
                        <p class="text-xs text-slate-300 leading-relaxed max-w-2xl">
                            We use strictly necessary cookies to keep your sessions, bookings, and Stripe Connect payments secure. Optional preference and analytics cookies help remember your language and improve platform reliability. Read our
                            <Link :href="route('cookies')" class="text-brand-teal-300 hover:text-white underline font-semibold">Cookie Policy</Link>
                            and
                            <Link :href="route('privacy')" class="text-brand-teal-300 hover:text-white underline font-semibold">Privacy Policy</Link>.
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap sm:flex-nowrap items-center gap-2.5 flex-shrink-0">
                    <button
                        type="button"
                        @click="essentialOnly"
                        class="px-4 py-2.5 rounded-xl text-xs font-semibold text-slate-300 hover:text-white bg-white/[0.04] hover:bg-white/[0.08] border border-white/10 transition-colors whitespace-nowrap"
                    >
                        Essential Only
                    </button>
                    <button
                        type="button"
                        @click="preferencesOpen = true"
                        class="px-4 py-2.5 rounded-xl text-xs font-bold text-slate-200 hover:text-white bg-white/[0.08] hover:bg-white/[0.14] border border-white/15 transition-colors inline-flex items-center gap-1.5 whitespace-nowrap"
                    >
                        <SlidersHorizontal class="w-3.5 h-3.5 text-brand-cyan-400" />
                        <span>Manage Preferences</span>
                    </button>
                    <button
                        type="button"
                        @click="acceptAll"
                        class="px-5 py-2.5 rounded-xl text-xs font-black text-white bg-gradient-to-r from-brand-orange-500 via-orange-500 to-amber-500 hover:from-brand-orange-600 shadow-lg shadow-brand-orange-500/25 transition-all inline-flex items-center gap-1.5 whitespace-nowrap"
                    >
                        <Check class="w-3.5 h-3.5" />
                        <span>Accept All</span>
                    </button>
                </div>
            </div>
        </div>
    </Transition>

    <!-- Manage Cookie Preferences Modal -->
    <div
        v-if="preferencesOpen"
        role="dialog"
        aria-modal="true"
        aria-label="Manage Cookie Preferences"
        class="fixed inset-0 z-[80] flex items-center justify-center p-4 bg-black/80 backdrop-blur-md"
    >
        <div class="w-full max-w-xl rounded-3xl bg-[#0B1117] border border-white/15 shadow-2xl p-6 sm:p-8 space-y-6">
            <div class="flex items-start justify-between gap-4 border-b border-white/[0.08] pb-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-brand-teal-500/15 border border-brand-teal-500/30 flex items-center justify-center text-brand-teal-400">
                        <ShieldCheck class="w-5 h-5" />
                    </div>
                    <div>
                        <h3 class="text-lg font-extrabold text-white font-display">Manage Cookie Preferences</h3>
                        <p class="text-xs text-slate-400 mt-0.5">Choose which optional cookie categories you consent to under EU GDPR.</p>
                    </div>
                </div>
                <button
                    type="button"
                    @click="preferencesOpen = false"
                    class="p-1.5 rounded-xl text-slate-400 hover:text-white hover:bg-white/[0.05] transition-colors"
                    aria-label="Close cookie preferences"
                >
                    <X class="w-5 h-5" />
                </button>
            </div>

            <div class="space-y-3">
                <!-- Category 1: Strictly Necessary -->
                <div class="p-4 rounded-2xl bg-white/[0.03] border border-white/10 flex items-start justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-sm font-bold text-white">Strictly Necessary Cookies</span>
                            <span class="px-2 py-0.5 rounded-full bg-emerald-500/15 border border-emerald-500/30 text-[10px] font-bold text-emerald-300">
                                Always Active
                            </span>
                        </div>
                        <p class="text-xs text-slate-400 mt-1 leading-relaxed">
                            Required for login sessions, CSRF security tokens, affiliate invite attribution, and Stripe Connect checkout protection. Cannot be disabled.
                        </p>
                    </div>
                    <input
                        type="checkbox"
                        checked
                        disabled
                        class="mt-1 rounded border-white/20 bg-emerald-500/30 text-emerald-400 opacity-75 cursor-not-allowed"
                    />
                </div>

                <!-- Category 2: Functional Preferences -->
                <label class="p-4 rounded-2xl bg-white/[0.03] border border-white/10 hover:border-white/20 transition-colors flex items-start justify-between gap-4 cursor-pointer">
                    <div>
                        <span class="text-sm font-bold text-white block">Preferences & Localization</span>
                        <p class="text-xs text-slate-400 mt-1 leading-relaxed">
                            Remembers your selected interface language, European currency formatting, and directory search filters.
                        </p>
                    </div>
                    <input
                        v-model="consent.preferences"
                        type="checkbox"
                        class="mt-1 rounded border-white/20 bg-white/10 text-brand-teal-500 focus:ring-brand-teal-500"
                    />
                </label>

                <!-- Category 3: Analytics -->
                <label class="p-4 rounded-2xl bg-white/[0.03] border border-white/10 hover:border-white/20 transition-colors flex items-start justify-between gap-4 cursor-pointer">
                    <div>
                        <span class="text-sm font-bold text-white block">Analytics & Performance Diagnostics</span>
                        <p class="text-xs text-slate-400 mt-1 leading-relaxed">
                            Helps us measure page load performance and detect errors anonymously. Never used for cross-site ad tracking.
                        </p>
                    </div>
                    <input
                        v-model="consent.analytics"
                        type="checkbox"
                        class="mt-1 rounded border-white/20 bg-white/10 text-brand-orange-500 focus:ring-brand-orange-500"
                    />
                </label>
            </div>

            <div class="pt-4 border-t border-white/[0.08] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <Link :href="route('cookies')" @click="preferencesOpen = false" class="text-xs text-brand-teal-300 hover:text-white underline font-semibold">
                    Read Full Cookie Policy
                </Link>
                <div class="flex flex-wrap items-center gap-2 justify-end">
                    <button
                        type="button"
                        @click="essentialOnly"
                        class="px-4 py-2.5 rounded-xl text-xs font-semibold text-slate-300 hover:text-white bg-white/[0.04] hover:bg-white/[0.08] border border-white/10 transition-colors"
                    >
                        Essential Only
                    </button>
                    <button
                        type="button"
                        @click="saveCustomPreferences"
                        class="px-4 py-2.5 rounded-xl text-xs font-bold text-white bg-brand-teal-600 hover:bg-brand-teal-700 transition-colors"
                    >
                        Save Preferences
                    </button>
                    <button
                        type="button"
                        @click="acceptAll"
                        class="px-5 py-2.5 rounded-xl text-xs font-black text-white bg-gradient-to-r from-brand-orange-500 to-amber-500 hover:from-brand-orange-600 shadow-lg transition-all"
                    >
                        Accept All
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
