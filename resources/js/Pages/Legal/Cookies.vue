<script setup>
import { Head, Link } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { ArrowLeft, SlidersHorizontal } from 'lucide-vue-next';

const openCookiePreferences = () => {
    if (typeof window !== 'undefined') {
        window.dispatchEvent(new CustomEvent('open-cookie-preferences'));
    }
};
</script>

<template>
    <Head title="Cookie Policy | DiasporaPlug EU" />

    <PublicLayout>
        <div class="min-h-screen py-16">
            <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
                <Link :href="route('home')" class="inline-flex items-center gap-2 text-xs font-semibold text-slate-400 hover:text-white mb-6">
                    <ArrowLeft class="w-4 h-4" />
                    <span>Back to Home</span>
                </Link>

                <div class="p-8 sm:p-12 rounded-3xl glass-panel border border-white/10 space-y-6 text-slate-300 text-sm leading-relaxed">
                    <h1 class="text-3xl font-extrabold text-white font-display">Cookie Policy</h1>
                    <p class="text-xs text-slate-400">Effective Date: November 2026 • DiasporaPlug EU (diasporaplug.eu)</p>

                    <div class="border-t border-white/[0.08] pt-6 space-y-4">
                        <h2 class="text-lg font-bold text-white">1. How We Use Cookies</h2>
                        <p>
                            We use cookies and similar browser storage technologies to maintain secure user sessions, remember your preferences, and monitor platform performance.
                        </p>

                        <h2 class="text-lg font-bold text-white">2. Cookie Categories</h2>
                        <ul class="list-disc pl-5 space-y-2 text-xs sm:text-sm">
                            <li><strong>Strictly Necessary:</strong> Essential for Laravel Sanctum authentication tokens, CSRF protection, and Stripe checkout sessions.</li>
                            <li><strong>Preferences:</strong> Stores your currency choice and recently searched European cities.</li>
                            <li><strong>Analytics:</strong> Anonymous aggregate traffic telemetry to ensure system stability.</li>
                        </ul>

                        <div class="pt-4 border-t border-white/[0.08] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <p class="text-xs text-slate-400">
                                You can update or withdraw consent for optional cookies at any time under EU GDPR.
                            </p>
                            <button
                                type="button"
                                @click="openCookiePreferences"
                                class="px-4 py-2.5 rounded-xl text-xs font-bold text-white bg-brand-teal-600 hover:bg-brand-teal-700 transition-colors inline-flex items-center gap-2 self-start sm:self-auto"
                            >
                                <SlidersHorizontal class="w-3.5 h-3.5" />
                                <span>Manage Cookie Preferences</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </PublicLayout>
</template>
