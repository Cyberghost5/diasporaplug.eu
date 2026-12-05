<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { 
    Sparkles, 
    Calendar, 
    Compass, 
    ShieldCheck, 
    ArrowRight, 
    CreditCard,
    Lock
} from 'lucide-vue-next';
</script>

<template>
    <Head title="Client Dashboard | DiasporaPlug EU" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h2 class="text-2xl font-extrabold text-white font-display">
                        Client Dashboard
                    </h2>
                    <p class="text-xs text-slate-400 mt-0.5">
                        Manage your active bookings, payment protection status, and membership perks.
                    </p>
                </div>

                <div class="flex items-center gap-3">
                    <Link
                        :href="route('explore')"
                        class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-gradient-to-r from-brand-orange-500 to-amber-500 hover:from-brand-orange-600 transition-all shadow-md shadow-brand-orange-500/20 flex items-center gap-1.5"
                    >
                        <Compass class="w-4 h-4" />
                        <span>Book an Artisan</span>
                    </Link>
                </div>
            </div>
        </template>

        <div class="py-8">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
                <!-- Membership Perk Card -->
                <div class="p-6 sm:p-8 rounded-3xl glass-panel border border-brand-teal-500/40 relative overflow-hidden shadow-2xl">
                    <div class="absolute top-0 right-0 w-80 h-80 bg-brand-teal-500/10 rounded-full blur-3xl pointer-events-none"></div>

                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 relative z-10">
                        <div>
                            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-brand-teal-500/15 border border-brand-teal-500/30 text-xs font-bold text-brand-teal-300 mb-2">
                                <Sparkles class="w-3.5 h-3.5" />
                                <span>Free Access Plan Active • Free Forever</span>
                            </div>
                            <h3 class="text-xl font-bold text-white font-display">
                                Browse All 30 Specialist Categories & Connect Directly
                            </h3>
                            <p class="text-xs text-slate-300 mt-1 max-w-xl">
                                Your client account includes completely free access to view verified vendor profiles, read reviews, and send booking inquiries with Secure Payment Protection (funds held safely until job completion).
                            </p>
                        </div>

                        <Link
                            :href="route('subscription.show')"
                            class="px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-white/10 hover:bg-white/20 border border-white/10 transition-colors whitespace-nowrap text-center"
                        >
                            View Plans
                        </Link>
                    </div>
                </div>

                <!-- Bookings & Activity Grid -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
                    <!-- Left: Upcoming Bookings (Col 8) -->
                    <div class="lg:col-span-8 space-y-4">
                        <div class="flex items-center justify-between">
                            <h3 class="text-lg font-bold text-white font-display">Your Recent Bookings</h3>
                            <span class="text-xs text-slate-400">Protected until job completion</span>
                        </div>

                        <!-- Empty state / Demo state -->
                        <div class="p-8 rounded-3xl glass-panel border border-white/10 text-center">
                            <div class="w-12 h-12 mx-auto rounded-2xl bg-white/[0.04] border border-white/10 flex items-center justify-center text-slate-400 mb-3">
                                <Calendar class="w-6 h-6" />
                            </div>
                            <h4 class="text-base font-bold text-white">No active bookings right now</h4>
                            <p class="text-xs text-slate-400 mt-1 max-w-md mx-auto">
                                Explore our directory of vetted cooks, master barbers, tailors, and movers in your city.
                            </p>
                            <Link
                                :href="route('explore')"
                                class="inline-flex items-center gap-2 mt-4 px-5 py-2 rounded-xl text-xs font-bold text-white bg-brand-orange-500 hover:bg-brand-orange-600 transition-colors"
                            >
                                <span>Explore Directory</span>
                                <ArrowRight class="w-3.5 h-3.5" />
                            </Link>
                        </div>

                        <div
                            v-if="$page.props.auth?.user?.role === 'CLIENT'"
                            class="p-6 rounded-3xl glass-panel border border-brand-teal-500/30 bg-brand-teal-900/10 flex flex-col sm:flex-row sm:items-center justify-between gap-4"
                        >
                            <div class="space-y-1">
                                <div class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-brand-teal-300">
                                    <ShieldCheck class="w-3.5 h-3.5" />
                                    <span>Offer Your Craft on DiasporaPlug EU</span>
                                </div>
                                <h4 class="text-sm font-bold text-white">Apply to Become a KYC-Vetted Artisan</h4>
                                <p class="text-xs text-slate-400">Complete ID verification, list your services, and receive protected Stripe Connect payouts.</p>
                            </div>
                            <Link
                                :href="route('artisan.apply')"
                                class="px-4 py-2.5 rounded-xl text-xs font-bold text-white bg-brand-teal-600 hover:bg-brand-teal-700 transition-colors inline-flex items-center gap-1.5 whitespace-nowrap self-start sm:self-auto"
                            >
                                <span>How to Apply (KYC)</span>
                                <ArrowRight class="w-3.5 h-3.5" />
                            </Link>
                        </div>
                    </div>

                    <!-- Right: Quick Category Shortcuts (Col 4) -->
                    <div class="lg:col-span-4 space-y-4">
                        <h3 class="text-lg font-bold text-white font-display">Quick Categories</h3>

                        <div class="p-6 rounded-3xl glass-panel border border-white/10 space-y-3">
                            <Link 
                                :href="route('explore', { category: 'cooks' })"
                                class="p-3 rounded-2xl bg-white/[0.03] hover:bg-white/[0.08] transition-colors flex items-center justify-between text-xs font-semibold text-white"
                            >
                                <span>🍳 African Cooks & Catering</span>
                                <ArrowRight class="w-4 h-4 text-slate-400" />
                            </Link>

                            <Link 
                                :href="route('explore', { category: 'barbers' })"
                                class="p-3 rounded-2xl bg-white/[0.03] hover:bg-white/[0.08] transition-colors flex items-center justify-between text-xs font-semibold text-white"
                            >
                                <span>💈 Master Afro Barbers</span>
                                <ArrowRight class="w-4 h-4 text-slate-400" />
                            </Link>

                            <Link 
                                :href="route('explore', { category: 'braiders' })"
                                class="p-3 rounded-2xl bg-white/[0.03] hover:bg-white/[0.08] transition-colors flex items-center justify-between text-xs font-semibold text-white"
                            >
                                <span>✨ Knotless Braids & Locs</span>
                                <ArrowRight class="w-4 h-4 text-slate-400" />
                            </Link>

                            <Link 
                                :href="route('explore', { category: 'tailors' })"
                                class="p-3 rounded-2xl bg-white/[0.03] hover:bg-white/[0.08] transition-colors flex items-center justify-between text-xs font-semibold text-white"
                            >
                                <span>🪡 Bespoke African Tailors</span>
                                <ArrowRight class="w-4 h-4 text-slate-400" />
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
