<script setup>
import { ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import { 
    ShieldCheck, 
    Lock, 
    Sparkles, 
    Heart, 
    ArrowRight, 
    Globe, 
    CheckCircle2,
    Mail
} from 'lucide-vue-next';

const quickEmail = ref('');

const handleQuickJoin = () => {
    if (quickEmail.value) {
        router.visit(route('register', { email: quickEmail.value }));
    } else {
        router.visit(route('register'));
    }
};
</script>

<template>
    <footer class="relative bg-[#020508] border-t border-white/[0.08] text-slate-400 overflow-hidden pt-16 pb-12">
        <!-- Ambient background glow -->
        <div class="absolute -top-40 left-1/2 -translate-x-1/2 w-[600px] h-[300px] bg-brand-teal-700/15 rounded-full blur-[120px] pointer-events-none"></div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
            <!-- Top Banner / Guest Sign-Up CTA -->
            <div
                v-if="!$page.props.auth?.user"
                class="glass-panel p-8 md:p-10 rounded-3xl border border-white/10 mb-16 relative overflow-hidden"
            >
                <div class="absolute top-0 right-0 w-80 h-80 bg-brand-orange-500/10 rounded-full blur-3xl pointer-events-none"></div>
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                    <div class="lg:col-span-7">
                        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-brand-orange-500/15 border border-brand-orange-500/30 text-xs font-semibold text-brand-orange-400 mb-3">
                            <Sparkles class="w-3.5 h-3.5" />
                            <span>Vetted & Insured</span>
                        </div>
                        <h3 class="text-2xl md:text-3xl font-extrabold text-white font-display tracking-tight">
                            Connect with verified artisans + <span class="gradient-text-orange">zero platform booking fees</span>
                        </h3>
                        <p class="mt-2 text-slate-300 text-sm md:text-base max-w-xl">
                            Join over 3,400+ African and Caribbean diaspora members already connecting with trusted native cooks, master barbers, bespoke tailors, and logistics specialists.
                        </p>
                    </div>

                    <div class="lg:col-span-5">
                        <form @submit.prevent="handleQuickJoin" class="flex flex-col sm:flex-row gap-3">
                            <div class="relative flex-1">
                                <Mail class="w-5 h-5 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                                <input
                                    v-model="quickEmail"
                                    type="email"
                                    placeholder="Enter your email address"
                                    required
                                    class="w-full pl-11 pr-4 py-3 rounded-xl bg-white/[0.05] border border-white/10 focus:border-brand-orange-500 focus:ring-1 focus:ring-brand-orange-500 text-white placeholder-slate-400 text-sm"
                                />
                            </div>
                            <button
                                type="submit"
                                class="px-6 py-3 rounded-xl font-bold text-sm text-white bg-gradient-to-r from-brand-orange-500 to-amber-500 hover:from-brand-orange-600 hover:to-orange-500 shadow-lg shadow-brand-orange-500/25 transition-all flex items-center justify-center gap-2 whitespace-nowrap"
                            >
                                <span>Get Started</span>
                                <ArrowRight class="w-4 h-4" />
                            </button>
                        </form>
                        <p class="text-[11px] text-slate-400 mt-2 flex items-center gap-1.5">
                            <Lock class="w-3 h-3 text-brand-teal-400" />
                            <span>Zero spam. Unsubscribe at any time. Instant coupon reservation.</span>
                        </p>
                    </div>
                </div>
            </div>

            <!-- Footer Columns -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-10 pb-12 border-b border-white/[0.08]">
                <!-- Brand Bio -->
                <div class="lg:col-span-2">
                    <ApplicationLogo size="lg" />
                    <p class="mt-4 text-sm text-slate-400 leading-relaxed max-w-sm">
                        DiasporaPlug EU is the premier curated marketplace connecting the African, Caribbean, and global diaspora with vetted, culturally grounded artisans—from native cooks and barbers to bespoke tailors, logistics, and master craftsmen.
                    </p>

                    <!-- Trust Pillars -->
                    <div class="mt-6 flex flex-wrap gap-4 text-xs text-slate-300">
                        <div class="flex items-center gap-1.5">
                            <ShieldCheck class="w-4 h-4 text-brand-teal-400" />
                            <span>100% KYC Vetted</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <Lock class="w-4 h-4 text-brand-orange-400" />
                            <span>Secure Payment Protection</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <Globe class="w-4 h-4 text-brand-cyan" />
                            <span>Single Currency: EUR (€)</span>
                        </div>
                    </div>
                </div>

                <!-- Column 1: Explore -->
                <div>
                    <h4 class="text-white font-semibold text-sm tracking-wider uppercase mb-4 font-display">Explore Directory</h4>
                    <ul class="space-y-2.5 text-sm">
                        <li><Link :href="route('explore', { category: 'cooks' })" class="hover:text-white transition-colors">African Cooks & Catering</Link></li>
                        <li><Link :href="route('explore', { category: 'barbers' })" class="hover:text-white transition-colors">Master Afro Barbers</Link></li>
                        <li><Link :href="route('explore', { category: 'braiders' })" class="hover:text-white transition-colors">Hair Braiders & Locticians</Link></li>
                        <li><Link :href="route('explore', { category: 'tailors' })" class="hover:text-white transition-colors">Bespoke African Tailors</Link></li>
                        <li><Link :href="route('explore', { category: 'logistics' })" class="hover:text-white transition-colors">Relocation & Cargo Movers</Link></li>
                        <li><Link :href="route('explore', { category: 'carpenters' })" class="hover:text-white transition-colors">Handymen & Carpenters</Link></li>
                    </ul>
                </div>

                <!-- Column 2: Platform -->
                <div>
                    <h4 class="text-white font-semibold text-sm tracking-wider uppercase mb-4 font-display">Platform</h4>
                    <ul class="space-y-2.5 text-sm">
                        <li><Link :href="route('pricing')" class="hover:text-white transition-colors">Membership & Pricing</Link></li>
                        <li><Link :href="route('how-it-works')" class="hover:text-white transition-colors">How Payment Protection Works</Link></li>
                        <li><Link :href="route('artisan.apply')" class="hover:text-brand-teal-300 transition-colors">How to Apply / Get KYC-Vetted</Link></li>
                        <li v-if="!$page.props.auth?.user"><Link :href="route('register')" class="hover:text-brand-orange-400 transition-colors text-left">Create Free Account</Link></li>
                        <li v-else><Link :href="route('dashboard')" class="hover:text-brand-orange-400 transition-colors text-left">My Dashboard</Link></li>
                        <li><a href="#faq" class="hover:text-white transition-colors">Frequently Asked Questions</a></li>
                        <li><a href="mailto:support@diasporaplug.eu" class="hover:text-white transition-colors">Support & Inquiries</a></li>
                    </ul>
                </div>

                <!-- Column 3: Legal & Compliance -->
                <div>
                    <h4 class="text-white font-semibold text-sm tracking-wider uppercase mb-4 font-display">Trust & Legal</h4>
                    <ul class="space-y-2.5 text-sm">
                        <li><Link :href="route('privacy')" class="hover:text-white transition-colors">GDPR Privacy Policy</Link></li>
                        <li><Link :href="route('terms')" class="hover:text-white transition-colors">Terms of Service</Link></li>
                        <li><Link :href="route('cookies')" class="hover:text-white transition-colors">Cookie Policy</Link></li>
                        <li>
                            <button
                                type="button"
                                onclick="window.dispatchEvent(new CustomEvent('open-cookie-preferences'))"
                                class="hover:text-white transition-colors text-left"
                            >
                                Cookie Preferences
                            </button>
                        </li>
                        <li>
                            <a href="mailto:support@diasporaplug.eu" class="text-brand-teal-300 hover:text-white transition-colors font-medium">
                                support@diasporaplug.eu
                            </a>
                        </li>
                        <li><span class="inline-block px-2 py-0.5 rounded text-[11px] bg-brand-teal-900/50 text-brand-teal-300 border border-brand-teal-700/40 mt-1">EU/UK/Global Coverage</span></li>
                    </ul>
                </div>
            </div>

            <!-- Bottom Copyright & Currency Notice -->
            <div class="pt-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-slate-400">
                <div class="flex items-center gap-2">
                    <span>© 2026 DiasporaPlug EU (`diasporaplug.eu`). All rights reserved.</span>
                </div>
                <div class="flex items-center gap-4">
                    <span class="flex items-center gap-1.5 text-slate-400">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                        <span>Stripe Connect Payment Protection Active</span>
                    </span>
                    <span>Currency: EUR (€)</span>
                </div>
            </div>
        </div>
    </footer>
</template>
