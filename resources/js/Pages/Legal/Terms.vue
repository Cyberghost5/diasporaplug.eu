<script setup>
import { Head, Link } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { ArrowLeft } from 'lucide-vue-next';
</script>

<template>
    <Head title="Terms of Service | DiasporaPlug EU" />

    <PublicLayout>
        <div class="min-h-screen py-16">
            <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
                <Link :href="route('home')" class="inline-flex items-center gap-2 text-xs font-semibold text-slate-400 hover:text-white mb-6">
                    <ArrowLeft class="w-4 h-4" />
                    <span>Back to Home</span>
                </Link>

                <div class="p-8 sm:p-12 rounded-3xl glass-panel border border-white/10 space-y-6 text-slate-300 text-sm leading-relaxed">
                    <h1 class="text-3xl font-extrabold text-white font-display">Terms of Service</h1>
                    <p class="text-xs text-slate-400">Effective Date: November 2026 • DiasporaPlug EU (diasporaplug.eu)</p>

                    <div class="border-t border-white/[0.08] pt-6 space-y-4">
                        <h2 class="text-lg font-bold text-white">1. Platform Services</h2>
                        <p>
                            DiasporaPlug EU operates a digital marketplace facilitating connections between consumers seeking culturally aligned services and independent vetted service providers across Europe and globally.
                        </p>

                        <h2 class="text-lg font-bold text-white">2. Secure Payment Protection</h2>
                        <p>
                            Client booking payments are processed through our integrated payment providers (including Stripe Connect) with Secure Payment Protection (funds held safely until job completion). Payouts are released to the artisan's connected payout account either upon the client clicking "Confirm Service Completed" or 48 hours after scheduled appointment completion in the absence of an active dispute.
                        </p>

                        <h2 class="text-lg font-bold text-white">3. Subscriptions & Cancellations</h2>
                        <p>
                            Founding Member subscriptions renew automatically either monthly or annually depending on your chosen plan. You may pause your subscription for up to 30 days or cancel anytime through your Stripe Billing Portal. Cancellations retain active membership benefits until the end of the current billing cycle.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </PublicLayout>
</template>
