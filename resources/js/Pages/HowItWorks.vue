<script setup>
import { ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { 
    ShieldCheck, 
    Lock, 
    Sparkles, 
    CheckCircle2, 
    ArrowRight, 
    Users, 
    Briefcase,
    Calendar,
    MessageSquare,
    DollarSign,
    FileCheck
} from 'lucide-vue-next';

const audienceTab = ref('clients'); // 'clients' or 'artisans'
</script>

<template>
    <Head title="How It Works | DiasporaPlug EU" />

    <PublicLayout>
        <div class="min-h-screen py-16">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <!-- Header -->
                <div class="text-center max-w-3xl mx-auto mb-12">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-brand-teal-900/40 border border-brand-teal-700/40 text-xs font-semibold text-brand-teal-300 mb-3">
                        <Sparkles class="w-3.5 h-3.5" />
                        <span>Transparent & Safe</span>
                    </div>
                    <h1 class="text-4xl sm:text-5xl font-extrabold text-white font-display tracking-tight">
                        How DiasporaPlug EU Works
                    </h1>
                    <p class="mt-4 text-slate-300 text-base sm:text-lg">
                        Learn how our Secure Payment Protection platform safeguards clients while empowering diaspora artisans to build sustainable businesses.
                    </p>

                    <!-- Audience Switcher -->
                    <div class="mt-8 inline-flex items-center p-1.5 rounded-2xl bg-white/[0.04] border border-white/10">
                        <button
                            type="button"
                            @click="audienceTab = 'clients'"
                            :class="[
                                'px-6 py-2.5 rounded-xl text-xs sm:text-sm font-semibold transition-all flex items-center gap-2',
                                audienceTab === 'clients' ? 'bg-brand-orange-500 text-white shadow-md' : 'text-slate-400 hover:text-white'
                            ]"
                        >
                            <Users class="w-4 h-4" />
                            <span>For Clients & Households</span>
                        </button>
                        <button
                            type="button"
                            @click="audienceTab = 'artisans'"
                            :class="[
                                'px-6 py-2.5 rounded-xl text-xs sm:text-sm font-semibold transition-all flex items-center gap-2',
                                audienceTab === 'artisans' ? 'bg-brand-teal-600 text-white shadow-md' : 'text-slate-400 hover:text-white'
                            ]"
                        >
                            <Briefcase class="w-4 h-4" />
                            <span>For Artisans & Service Pros</span>
                        </button>
                    </div>
                </div>

                <!-- FOR CLIENTS TAB -->
                <div v-if="audienceTab === 'clients'" class="space-y-12 max-w-4xl mx-auto">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8 items-center">
                        <div class="p-8 rounded-3xl glass-panel border border-white/10 space-y-4">
                            <div class="w-10 h-10 rounded-xl bg-brand-orange-500/20 text-brand-orange-400 flex items-center justify-center font-bold text-lg">1</div>
                            <h3 class="text-xl font-bold text-white font-display">Discover Verified Artisans</h3>
                            <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
                                Filter by your European city, read authentic verified reviews, browse high-resolution portfolio lightboxes, and inspect transparent pricing. Every artisan has completed mandatory KYC government ID and address verification.
                            </p>
                        </div>

                        <div class="p-8 rounded-3xl glass-panel border border-white/10 space-y-4">
                            <div class="w-10 h-10 rounded-xl bg-brand-teal-500/20 text-brand-cyan flex items-center justify-center font-bold text-lg">2</div>
                            <h3 class="text-xl font-bold text-white font-display">Book with Secure Payment Protection</h3>
                            <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
                                Pick a date from the artisan’s live availability calendar. Your payment is processed under Secure Payment Protection (funds held safely until job completion). The artisan only receives payout after the service is delivered and confirmed.
                            </p>
                        </div>

                        <div class="p-8 rounded-3xl glass-panel border border-white/10 space-y-4">
                            <div class="w-10 h-10 rounded-xl bg-purple-500/20 text-purple-400 flex items-center justify-center font-bold text-lg">3</div>
                            <h3 class="text-xl font-bold text-white font-display">Real-Time Chat & Coordination</h3>
                            <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
                                Coordinate in-app with photo attachments (measurements, reference styles, special ingredients). Our automatic reminder system keeps both parties synced before appointment day.
                            </p>
                        </div>

                        <div class="p-8 rounded-3xl glass-panel border border-white/10 space-y-4">
                            <div class="w-10 h-10 rounded-xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center font-bold text-lg">4</div>
                            <h3 class="text-xl font-bold text-white font-display">Confirm & Review</h3>
                            <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
                                Once satisfied, confirm completion with one tap to release payment to the artisan. If an issue arises, open a dispute ticket with evidence and our Admin team investigates immediately.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- FOR ARTISANS TAB -->
                <div v-else class="space-y-12 max-w-4xl mx-auto">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8 items-center">
                        <div class="p-8 rounded-3xl glass-panel border border-white/10 space-y-4">
                            <div class="w-10 h-10 rounded-xl bg-brand-teal-500/20 text-brand-cyan flex items-center justify-center font-bold text-lg">1</div>
                            <h3 class="text-xl font-bold text-white font-display">Apply & Upload KYC</h3>
                            <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
                                Submit your business name, trade category, government ID, and proof of address. Once reviewed and approved by our Admin team, your storefront goes live.
                            </p>
                        </div>

                        <div class="p-8 rounded-3xl glass-panel border border-white/10 space-y-4">
                            <div class="w-10 h-10 rounded-xl bg-brand-orange-500/20 text-brand-orange-400 flex items-center justify-center font-bold text-lg">2</div>
                            <h3 class="text-xl font-bold text-white font-display">Build Your Digital Storefront</h3>
                            <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
                                Upload your portfolio photos, define custom service packages, configure your hourly/fixed rates, and set weekly recurring working hours or blackout dates.
                            </p>
                        </div>

                        <div class="p-8 rounded-3xl glass-panel border border-white/10 space-y-4">
                            <div class="w-10 h-10 rounded-xl bg-purple-500/20 text-purple-400 flex items-center justify-center font-bold text-lg">3</div>
                            <h3 class="text-xl font-bold text-white font-display">Manage In-App Bookings</h3>
                            <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
                                Receive instant notifications when clients book your services. Accept, decline, or propose a reschedule directly from your order management dashboard.
                            </p>
                        </div>

                        <div class="p-8 rounded-3xl glass-panel border border-white/10 space-y-4">
                            <div class="w-10 h-10 rounded-xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center font-bold text-lg">4</div>
                            <h3 class="text-xl font-bold text-white font-display">Guaranteed Stripe Payouts</h3>
                            <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
                                No more chasing clients for payment or dealing with bounced transfers. Payments are protected safely until job completion and transferred directly to your bank account via Stripe Connect Express (SEPA, Faster Payments, or ACH).
                            </p>
                        </div>
                    </div>

                    <div class="p-6 sm:p-8 rounded-3xl glass-panel border border-brand-teal-500/30 bg-brand-teal-900/15 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div>
                            <h4 class="text-base sm:text-lg font-extrabold text-white font-display">Ready to Join as a Verified Artisan?</h4>
                            <p class="text-xs text-slate-300 mt-1">View the full KYC document checklist, encryption standards, and 4-step vetting process.</p>
                        </div>
                        <Link
                            :href="route('artisan.apply')"
                            class="px-5 py-3 rounded-xl text-xs font-bold text-white bg-brand-teal-600 hover:bg-brand-teal-700 transition-colors inline-flex items-center gap-2 whitespace-nowrap self-start sm:self-auto"
                        >
                            <ShieldCheck class="w-4 h-4" />
                            <span>How to Apply &amp; Get KYC-Vetted</span>
                            <ArrowRight class="w-4 h-4" />
                        </Link>
                    </div>
                </div>

                <!-- Call to action -->
                <div class="mt-16 flex flex-wrap items-center justify-center gap-4 text-center">
                    <Link
                        :href="$page.props.auth?.user ? route('explore') : route('register')"
                        class="inline-flex items-center gap-2 px-8 py-4 rounded-2xl font-bold text-sm text-white bg-gradient-to-r from-brand-orange-500 via-orange-500 to-amber-500 hover:from-brand-orange-600 transition-all shadow-xl shadow-brand-orange-500/25"
                    >
                        <span>{{ $page.props.auth?.user ? 'Explore Directory' : 'Create Your Free Account' }}</span>
                        <ArrowRight class="w-4 h-4" />
                    </Link>
                    <Link
                        :href="$page.props.auth?.user?.role === 'ARTISAN' ? route('artisan.dashboard') : route('artisan.apply')"
                        class="inline-flex items-center gap-2 px-7 py-4 rounded-2xl font-bold text-sm text-brand-teal-300 hover:text-white bg-white/[0.05] hover:bg-white/[0.1] border border-brand-teal-500/30 transition-all"
                    >
                        <ShieldCheck class="w-4 h-4" />
                        <span>{{ $page.props.auth?.user?.role === 'ARTISAN' ? 'Open Artisan Studio' : 'Apply as an Artisan (KYC)' }}</span>
                    </Link>
                </div>
            </div>
        </div>
    </PublicLayout>
</template>
