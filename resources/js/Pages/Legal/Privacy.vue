<script setup>
import { Head, Link } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { ShieldCheck, ArrowLeft } from 'lucide-vue-next';
</script>

<template>
    <Head title="GDPR Privacy Policy | DiasporaPlug EU" />

    <PublicLayout>
        <div class="min-h-screen py-16">
            <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
                <Link :href="route('home')" class="inline-flex items-center gap-2 text-xs font-semibold text-slate-400 hover:text-white mb-6">
                    <ArrowLeft class="w-4 h-4" />
                    <span>Back to Home</span>
                </Link>

                <div class="p-8 sm:p-12 rounded-3xl glass-panel border border-white/10 space-y-6 text-slate-300 text-sm leading-relaxed">
                    <div class="flex items-center gap-2 px-3 py-1 rounded-full bg-brand-teal-900/40 text-brand-teal-300 text-xs font-bold w-max">
                        <ShieldCheck class="w-3.5 h-3.5" />
                        <span>GDPR & Data Protection Compliant</span>
                    </div>

                    <h1 class="text-3xl font-extrabold text-white font-display">Privacy Policy</h1>
                    <p class="text-xs text-slate-400">Effective Date: November 2026 • DiasporaPlug EU (diasporaplug.eu)</p>

                    <div class="border-t border-white/[0.08] pt-6 space-y-4">
                        <h2 class="text-lg font-bold text-white">1. Introduction & Overview</h2>
                        <p>
                            DiasporaPlug EU (“we”, “our”, or “us”) operates the website diasporaplug.eu. We are committed to safeguarding the personal data and privacy rights of our users in compliance with the General Data Protection Regulation (EU GDPR) and the UK Data Protection Act 2018.
                        </p>

                        <h2 class="text-lg font-bold text-white">2. Data We Collect</h2>
                        <ul class="list-disc pl-5 space-y-1 text-xs sm:text-sm">
                            <li><strong>Account Data:</strong> Name, email address, password hash, preferred currency, and phone number.</li>
                            <li><strong>KYC Verification Documents (Artisans):</strong> Government-issued identity document and proof of address, stored securely in an encrypted private object store with access restricted strictly to authorized compliance officers.</li>
                            <li><strong>Transaction Data:</strong> Payment tokens, protected booking payment records, and invoice receipts managed securely via Stripe Connect. DiasporaPlug EU never stores full credit card numbers.</li>
                            <li><strong>Geolocation Data:</strong> City, postcode, and approximate coordinates to facilitate radius-based searches for local service providers.</li>
                        </ul>

                        <h2 class="text-lg font-bold text-white">3. Your Rights Under the GDPR</h2>
                        <p>
                            As an EU/UK data subject, you hold rights including: the Right of Access (Article 15), Right to Rectification (Article 16), Right to Erasure / “Right to be Forgotten” (Article 17), Right to Data Portability (Article 20), and the Right to Object (Article 21). You can exercise any of these rights by emailing <a href="mailto:privacy@diasporaplug.eu" class="text-brand-orange-400 underline">privacy@diasporaplug.eu</a>.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </PublicLayout>
</template>
