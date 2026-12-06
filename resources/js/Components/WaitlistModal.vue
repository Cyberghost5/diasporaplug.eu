<script setup>
import { ref, watch } from 'vue';
import confetti from 'canvas-confetti';
import { useLocale } from '@/composables/useLocale';
import { 
    X, 
    Sparkles, 
    Check, 
    Copy, 
    Share2, 
    Lock, 
    Ticket, 
    ArrowRight,
    MapPin,
    Mail,
    UserCheck,
    CheckCircle2
} from 'lucide-vue-next';

const { t } = useLocale();

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    initialEmail: {
        type: String,
        default: '',
    },
});

const emit = defineEmits(['close']);

const email = ref(props.initialEmail);
const city = ref('Paris, France');
const interest = ref('CLIENT'); // CLIENT or ARTISAN
const isSubmitted = ref(false);
const isLoading = ref(false);
const copied = ref(false);
const queuePosition = ref(418);
const referralCode = ref('DP-VIP729');

watch(() => props.initialEmail, (val) => {
    if (val) email.value = val;
});

const playHarmonicChime = () => {
    try {
        const AudioCtx = window.AudioContext || window.webkitAudioContext;
        if (!AudioCtx) return;
        const ctx = new AudioCtx();
        const notes = [523.25, 659.25, 783.99, 1046.50]; // C5, E5, G5, C6
        notes.forEach((freq, idx) => {
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(freq, ctx.currentTime + idx * 0.08);
            gain.gain.setValueAtTime(0.001, ctx.currentTime + idx * 0.08);
            gain.gain.exponentialRampToValueAtTime(0.2, ctx.currentTime + idx * 0.08 + 0.04);
            gain.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + idx * 0.08 + 0.8);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start(ctx.currentTime + idx * 0.08);
            osc.stop(ctx.currentTime + idx * 0.08 + 0.85);
        });
    } catch (e) {
        // audio context failed or autoplay blocked
    }
};

const triggerConfetti = () => {
    confetti({
        particleCount: 80,
        spread: 70,
        origin: { y: 0.6 },
        colors: ['#0E6E85', '#F15A24', '#22D3EE', '#F59E0B'],
    });
};

const handleSubmit = () => {
    if (!email.value) return;
    isLoading.value = true;

    // Simulate instant waitlist reservation
    setTimeout(() => {
        isLoading.value = false;
        isSubmitted.value = true;
        queuePosition.value = Math.floor(Math.random() * 200) + 380;
        playHarmonicChime();
        triggerConfetti();
    }, 450);
};

const copyReferral = () => {
    const text = t('waitlist_share_text', { code: referralCode.value });
    navigator.clipboard.writeText(text);
    copied.value = true;
    setTimeout(() => { copied.value = false; }, 2500);
};

const closeModal = () => {
    emit('close');
    setTimeout(() => {
        isSubmitted.value = false;
    }, 300);
};
</script>

<template>
    <div 
        v-if="show" 
        class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6 overflow-y-auto animate-in fade-in duration-200"
    >
        <!-- Backdrop -->
        <div 
            @click="closeModal" 
            class="fixed inset-0 bg-black/80 backdrop-blur-md transition-opacity"
        ></div>

        <!-- Modal Box -->
        <div class="relative w-full max-w-lg rounded-3xl bg-[#0B1117] border border-white/10 shadow-2xl p-6 sm:p-8 z-10 overflow-hidden">
            <!-- Ambient Glow -->
            <div class="absolute -top-24 -right-24 w-60 h-60 bg-brand-orange-500/20 rounded-full blur-3xl pointer-events-none"></div>
            <div class="absolute -bottom-24 -left-24 w-60 h-60 bg-brand-teal-600/20 rounded-full blur-3xl pointer-events-none"></div>

            <!-- Close button -->
            <button 
                @click="closeModal" 
                class="absolute top-5 right-5 p-2 rounded-full bg-white/[0.05] hover:bg-white/[0.1] text-slate-400 hover:text-white transition-colors"
            >
                <X class="w-5 h-5" />
            </button>

            <!-- State 1: Form -->
            <div v-if="!isSubmitted">
                <div class="flex items-center gap-2 px-3 py-1 rounded-full bg-brand-orange-500/15 border border-brand-orange-500/30 text-xs font-semibold text-brand-orange-400 w-max mb-4">
                    <Sparkles class="w-3.5 h-3.5" />
                    <span>{{ t('waitlist_badge') }}</span>
                </div>

                <h3 class="text-2xl sm:text-3xl font-extrabold text-white font-display tracking-tight">
                    {{ t('waitlist_title') }}
                </h3>
                <p class="mt-2 text-slate-300 text-sm">
                    {{ t('waitlist_desc_before') }} <strong class="text-brand-orange-400">{{ t('waitlist_desc_highlight') }}</strong> {{ t('waitlist_desc_after') }}
                </p>

                <form @submit.prevent="handleSubmit" class="mt-6 space-y-4">
                    <!-- Email input -->
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">{{ t('email_address') }}</label>
                        <div class="relative">
                            <Mail class="w-5 h-5 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                            <input
                                v-model="email"
                                type="email"
                                required
                                :placeholder="t('email_placeholder_example')"
                                class="w-full pl-11 pr-4 py-3 rounded-xl bg-white/[0.05] border border-white/10 focus:border-brand-orange-500 focus:ring-1 focus:ring-brand-orange-500 text-white placeholder-slate-400 text-sm"
                            />
                        </div>
                    </div>

                    <!-- City Selector -->
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">{{ t('waitlist_primary_location') }}</label>
                        <div class="relative">
                            <MapPin class="w-5 h-5 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                            <select
                                v-model="city"
                                class="w-full pl-11 pr-4 py-3 rounded-xl bg-[#111A22] border border-white/10 focus:border-brand-orange-500 focus:ring-1 focus:ring-brand-orange-500 text-white text-sm"
                            >
                                <option value="Paris, France">{{ t('city_paris_france') }}</option>
                                <option value="London, United Kingdom">{{ t('city_london_uk') }}</option>
                                <option value="Berlin, Germany">{{ t('city_berlin_germany') }}</option>
                                <option value="Amsterdam, Netherlands">{{ t('city_amsterdam_netherlands') }}</option>
                                <option value="Brussels, Belgium">{{ t('city_brussels_belgium') }}</option>
                                <option value="Frankfurt, Germany">{{ t('city_frankfurt_germany') }}</option>
                                <option value="Dublin, Ireland">{{ t('city_dublin_ireland') }}</option>
                                <option value="Lagos, Nigeria">{{ t('city_lagos_nigeria') }}</option>
                                <option value="Accra, Ghana">{{ t('city_accra_ghana') }}</option>
                                <option value="Nairobi, Kenya">{{ t('city_nairobi_kenya') }}</option>
                                <option value="Other / Worldwide">{{ t('city_other_global') }}</option>
                            </select>
                        </div>
                    </div>

                    <!-- Interest Type -->
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">{{ t('waitlist_joining_as') }}</label>
                        <div class="grid grid-cols-2 gap-3">
                            <button
                                type="button"
                                @click="interest = 'CLIENT'"
                                :class="[
                                    'py-2.5 px-3 rounded-xl text-xs font-semibold border transition-all text-center',
                                    interest === 'CLIENT' 
                                        ? 'bg-brand-orange-500/20 border-brand-orange-500 text-brand-orange-300' 
                                        : 'bg-white/[0.03] border-white/10 text-slate-400 hover:text-white'
                                ]"
                            >
                                {{ t('waitlist_role_client') }}
                            </button>
                            <button
                                type="button"
                                @click="interest = 'ARTISAN'"
                                :class="[
                                    'py-2.5 px-3 rounded-xl text-xs font-semibold border transition-all text-center',
                                    interest === 'ARTISAN' 
                                        ? 'bg-brand-teal-600/30 border-brand-teal-500 text-brand-teal-200' 
                                        : 'bg-white/[0.03] border-white/10 text-slate-400 hover:text-white'
                                ]"
                            >
                                {{ t('waitlist_role_artisan') }}
                            </button>
                        </div>
                    </div>

                    <!-- Submit button -->
                    <button
                        type="submit"
                        :disabled="isLoading"
                        class="w-full mt-2 py-3.5 rounded-xl font-bold text-sm text-white bg-gradient-to-r from-brand-orange-500 via-orange-500 to-amber-500 hover:from-brand-orange-600 hover:to-orange-500 shadow-xl shadow-brand-orange-500/30 transition-all flex items-center justify-center gap-2 disabled:opacity-50"
                    >
                        <span v-if="!isLoading">{{ t('waitlist_reserve_btn') }}</span>
                        <span v-else>{{ t('waitlist_reserving') }}</span>
                        <ArrowRight v-if="!isLoading" class="w-4 h-4" />
                    </button>
                </form>

                <p class="text-[11px] text-slate-400 mt-4 text-center flex items-center justify-center gap-1.5">
                    <Lock class="w-3.5 h-3.5 text-brand-teal-400" />
                    <span>{{ t('waitlist_no_card') }}</span>
                </p>
            </div>

            <!-- State 2: VIP Pass Ticket -->
            <div v-else class="text-center py-2 animate-in zoom-in-95 duration-300">
                <div class="w-16 h-16 mx-auto rounded-2xl bg-gradient-to-tr from-brand-orange-500 to-amber-400 p-0.5 shadow-xl shadow-brand-orange-500/30 flex items-center justify-center mb-4">
                    <div class="w-full h-full bg-[#0B1117] rounded-[14px] flex items-center justify-center">
                        <CheckCircle2 class="w-8 h-8 text-brand-orange-400" />
                    </div>
                </div>

                <h3 class="text-2xl font-extrabold text-white font-display">
                    {{ t('waitlist_success_title') }}
                </h3>
                <p class="text-sm text-slate-300 mt-1">
                    {{ t('waitlist_success_before') }} <span class="text-brand-orange-400 font-bold">{{ t('waitlist_success_highlight') }}</span> {{ t('waitlist_success_after') }}
                </p>

                <!-- Digital Ticket Card -->
                <div class="mt-6 p-5 rounded-2xl bg-gradient-to-b from-[#111A22] to-[#0A0F14] border border-white/10 text-left relative overflow-hidden shadow-2xl">
                    <div class="flex items-center justify-between pb-3 border-b border-white/[0.08]">
                        <span class="text-xs uppercase tracking-wider text-slate-400 font-bold">{{ t('waitlist_founding_pass') }}</span>
                        <span class="text-xs font-bold text-brand-orange-400 px-2 py-0.5 rounded bg-brand-orange-500/10 border border-brand-orange-500/20">EARLY ACCESS</span>
                    </div>

                    <div class="py-4 flex items-center justify-between">
                        <div>
                            <div class="text-xs text-slate-400">{{ t('waitlist_queue_position') }}</div>
                            <div class="text-3xl font-extrabold text-white font-display">#{{ queuePosition }}</div>
                        </div>
                        <div class="text-right">
                            <div class="text-xs text-slate-400">{{ t('waitlist_registered_email') }}</div>
                            <div class="text-sm font-semibold text-slate-200 truncate max-w-[180px]">{{ email }}</div>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-dashed border-white/10 flex items-center justify-between text-xs text-slate-400">
                        <span>{{ t('waitlist_benefit') }}</span>
                        <span class="text-brand-teal-300">{{ t('waitlist_valid_at_launch') }}</span>
                    </div>
                </div>

                <!-- Fast Track Referral Share -->
                <div class="mt-6 p-4 rounded-xl bg-white/[0.03] border border-white/10">
                    <div class="text-xs font-semibold text-slate-300 mb-2">{{ t('waitlist_share_prompt') }}</div>
                    <div class="flex items-center gap-2">
                        <input
                            readonly
                            :value="`https://diasporaplug.eu/?ref=${referralCode}`"
                            class="flex-1 px-3 py-2 text-xs rounded-lg bg-black/40 border border-white/10 text-slate-300"
                        />
                        <button
                            type="button"
                            @click="copyReferral"
                            class="px-3 py-2 text-xs font-bold rounded-lg bg-white/10 hover:bg-white/20 text-white transition-colors flex items-center gap-1.5"
                        >
                            <Check v-if="copied" class="w-3.5 h-3.5 text-emerald-400" />
                            <Copy v-else class="w-3.5 h-3.5" />
                            <span>{{ copied ? t('copied') : t('copy') }}</span>
                        </button>
                    </div>
                </div>

                <button
                    type="button"
                    @click="closeModal"
                    class="mt-6 w-full py-2.5 rounded-xl text-sm font-semibold text-slate-300 hover:text-white bg-white/[0.05] hover:bg-white/[0.1] transition-colors"
                >
                    {{ t('done') }}
                </button>
            </div>
        </div>
    </div>
</template>
