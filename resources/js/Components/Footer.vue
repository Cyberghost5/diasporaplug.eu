<script setup>
import { computed, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import { useLocale } from '@/composables/useLocale';
import { 
    ShieldCheck, 
    Lock, 
    Sparkles, 
    Heart, 
    ArrowRight, 
    Globe, 
    CheckCircle2,
    Mail,
    MessageCircle
} from 'lucide-vue-next';

const { t } = useLocale();
const page = usePage();
const quickEmail = ref('');
const siteContact = computed(() => page.props.siteContact || {});
const footerSocials = computed(() => [
    { label: 'Instagram', url: siteContact.value.social_instagram },
    { label: 'Facebook', url: siteContact.value.social_facebook },
    { label: 'X', url: siteContact.value.social_x },
    { label: 'TikTok', url: siteContact.value.social_tiktok },
    { label: 'YouTube', url: siteContact.value.social_youtube },
    { label: 'LinkedIn', url: siteContact.value.social_linkedin },
].filter((s) => Boolean(s.url)));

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
                            <span>{{ t('footer_vetted_insured') }}</span>
                        </div>
                        <h3 class="text-2xl md:text-3xl font-extrabold text-white font-display tracking-tight">
                            {{ t('footer_cta_title_prefix') }} <span class="gradient-text-orange">{{ t('footer_cta_title_highlight') }}</span>
                        </h3>
                        <p class="mt-2 text-slate-300 text-sm md:text-base max-w-xl">
                            {{ t('footer_cta_desc') }}
                        </p>
                    </div>

                    <div class="lg:col-span-5">
                        <form @submit.prevent="handleQuickJoin" class="flex flex-col sm:flex-row gap-3">
                            <div class="relative flex-1">
                                <Mail class="w-5 h-5 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                                <input
                                    v-model="quickEmail"
                                    type="email"
                                    :placeholder="t('enter_email_placeholder')"
                                    required
                                    class="w-full pl-11 pr-4 py-3 rounded-xl bg-white/[0.05] border border-white/10 focus:border-brand-orange-500 focus:ring-1 focus:ring-brand-orange-500 text-white placeholder-slate-400 text-sm"
                                />
                            </div>
                            <button
                                type="submit"
                                class="px-6 py-3 rounded-xl font-bold text-sm text-white bg-gradient-to-r from-brand-orange-500 to-amber-500 hover:from-brand-orange-600 hover:to-orange-500 shadow-lg shadow-brand-orange-500/25 transition-all flex items-center justify-center gap-2 whitespace-nowrap"
                            >
                                <span>{{ t('footer_join_free') }}</span>
                                <ArrowRight class="w-4 h-4" />
                            </button>
                        </form>
                        <p class="text-[11px] text-slate-400 mt-2 flex items-center gap-1.5">
                            <Lock class="w-3 h-3 text-brand-teal-400" />
                            <span>{{ t('footer_no_spam') }}</span>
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
                        {{ t('footer_brand_bio') }}
                    </p>

                    <!-- Trust Pillars -->
                    <div class="mt-6 flex flex-wrap gap-4 text-xs text-slate-300">
                        <div class="flex items-center gap-1.5">
                            <ShieldCheck class="w-4 h-4 text-brand-teal-400" />
                            <span>{{ t('footer_trust_kyc') }}</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <Lock class="w-4 h-4 text-brand-orange-400" />
                            <span>{{ t('guest_secure_payment') }}</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <Globe class="w-4 h-4 text-brand-cyan" />
                            <span>{{ t('footer_single_currency') }}</span>
                        </div>
                    </div>
                </div>

                <!-- Column 1: Explore -->
                <div>
                    <h4 class="text-white font-semibold text-sm tracking-wider uppercase mb-4 font-display">{{ t('explore_directory') }}</h4>
                    <ul class="space-y-2.5 text-sm">
                        <li><Link :href="route('explore', { category: 'cooks' })" class="hover:text-white transition-colors">{{ t('footer_cat_cooks') }}</Link></li>
                        <li><Link :href="route('explore', { category: 'barbers' })" class="hover:text-white transition-colors">{{ t('footer_cat_barbers') }}</Link></li>
                        <li><Link :href="route('explore', { category: 'braiders' })" class="hover:text-white transition-colors">{{ t('footer_cat_braiders') }}</Link></li>
                        <li><Link :href="route('explore', { category: 'tailors' })" class="hover:text-white transition-colors">{{ t('footer_cat_tailors') }}</Link></li>
                        <li><Link :href="route('explore', { category: 'logistics' })" class="hover:text-white transition-colors">{{ t('footer_cat_logistics') }}</Link></li>
                        <li><Link :href="route('explore', { category: 'carpenters' })" class="hover:text-white transition-colors">{{ t('footer_cat_carpenters') }}</Link></li>
                    </ul>
                </div>

                <!-- Column 2: Platform -->
                <div>
                    <h4 class="text-white font-semibold text-sm tracking-wider uppercase mb-4 font-display">{{ t('footer_platform') }}</h4>
                    <ul class="space-y-2.5 text-sm">
                        <li><Link :href="route('pricing')" class="hover:text-white transition-colors">{{ t('membership_pricing') }}</Link></li>
                        <li><Link :href="route('how-it-works')" class="hover:text-white transition-colors">{{ t('footer_how_payment_protection') }}</Link></li>
                        <li><Link :href="route('artisan.apply')" class="hover:text-brand-teal-300 transition-colors">{{ t('footer_how_to_apply') }}</Link></li>
                        <li v-if="!$page.props.auth?.user"><Link :href="route('register')" class="hover:text-brand-orange-400 transition-colors text-left">{{ t('create_free_account') }}</Link></li>
                        <li v-else><Link :href="route('dashboard')" class="hover:text-brand-orange-400 transition-colors text-left">{{ t('footer_my_dashboard') }}</Link></li>
                        <li><a href="#faq" class="hover:text-white transition-colors">{{ t('footer_faq') }}</a></li>
                        <li><Link :href="route('contact')" class="hover:text-white transition-colors">{{ t('footer_support_inquiries') }}</Link></li>
                    </ul>
                </div>

                <!-- Column 3: Legal & Compliance -->
                <div>
                    <h4 class="text-white font-semibold text-sm tracking-wider uppercase mb-4 font-display">{{ t('footer_trust_legal') }}</h4>
                    <ul class="space-y-2.5 text-sm">
                        <li><Link :href="route('privacy')" class="hover:text-white transition-colors">{{ t('footer_privacy_policy') }}</Link></li>
                        <li><Link :href="route('terms')" class="hover:text-white transition-colors">{{ t('footer_terms') }}</Link></li>
                        <li><Link :href="route('cookies')" class="hover:text-white transition-colors">{{ t('cookie_policy') }}</Link></li>
                        <li>
                            <button
                                type="button"
                                onclick="window.dispatchEvent(new CustomEvent('open-cookie-preferences'))"
                                class="hover:text-white transition-colors text-left"
                            >
                                {{ t('footer_cookie_preferences') }}
                            </button>
                        </li>
                        <li>
                            <a :href="`mailto:${siteContact.support_email || 'support@diasporaplug.eu'}`" class="text-brand-teal-300 hover:text-white transition-colors font-medium">
                                {{ siteContact.support_email || 'support@diasporaplug.eu' }}
                            </a>
                        </li>
                        <li v-if="siteContact.whatsapp_direct_url">
                            <a :href="siteContact.whatsapp_direct_url" target="_blank" rel="noopener noreferrer" class="text-emerald-400 hover:text-emerald-300 transition-colors font-medium inline-flex items-center gap-1.5">
                                <MessageCircle class="w-3.5 h-3.5" />
                                <span>WhatsApp</span>
                            </a>
                        </li>
                        <li v-if="footerSocials.length > 0" class="flex flex-wrap gap-1.5 pt-1">
                            <a
                                v-for="item in footerSocials"
                                :key="item.label"
                                :href="item.url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="px-2 py-0.5 rounded-md bg-white/[0.05] hover:bg-white/[0.12] border border-white/10 text-[10px] font-semibold text-slate-300 hover:text-white transition-colors"
                            >
                                {{ item.label }}
                            </a>
                        </li>
                        <li><span class="inline-block px-2 py-0.5 rounded text-[11px] bg-brand-teal-900/50 text-brand-teal-300 border border-brand-teal-700/40 mt-1">{{ t('footer_coverage') }}</span></li>
                    </ul>
                </div>
            </div>

            <!-- Bottom Copyright & Currency Notice -->
            <div class="pt-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-slate-400">
                <div class="flex items-center gap-2">
                    <span>{{ t('footer_copyright') }}</span>
                </div>
                <div class="flex items-center gap-4">
                    <span class="flex items-center gap-1.5 text-slate-400">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                        <span>{{ t('footer_stripe_active') }}</span>
                    </span>
                    <span>{{ t('footer_currency_eur') }}</span>
                </div>
            </div>
        </div>
    </footer>
</template>
