<script setup>
import { computed } from 'vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import { useLocale } from '@/composables/useLocale';
import { Calendar, Clock, Ban, ArrowLeft, Plus, Trash2, CheckCircle2 } from 'lucide-vue-next';

const { t } = useLocale();

const props = defineProps({
    schedules: {
        type: Array,
        default: () => [],
    },
    profile: {
        type: Object,
        required: true,
    },
});

const dayLabels = computed(() => [
    t('sch_day_0'),
    t('sch_day_1'),
    t('sch_day_2'),
    t('sch_day_3'),
    t('sch_day_4'),
    t('sch_day_5'),
    t('sch_day_6'),
]);

const weeklySchedules = computed(() =>
    props.schedules.filter((s) => s.day_of_week !== null && !s.specific_date)
);

const blockedDates = computed(() =>
    props.schedules.filter((s) => Boolean(s.specific_date))
);

const weeklyForm = useForm({
    mode: 'weekly',
    day_of_week: 1,
    start_time: '09:00',
    end_time: '18:00',
    is_blocked: false,
});

const blockDateForm = useForm({
    mode: 'block_date',
    specific_date: '',
});

const saveWeekly = () => {
    weeklyForm.post(route('artisan.schedule.save'));
};

const addBlockedDate = () => {
    blockDateForm.post(route('artisan.schedule.save'), {
        onSuccess: () => {
            blockDateForm.reset('specific_date');
        },
    });
};

const removeEntry = (id) => {
    router.delete(route('artisan.schedule.delete', id));
};
</script>

<template>
    <Head :title="t('sch_head_title')" />

    <div class="min-h-screen bg-[#04080C] text-slate-100 pb-20">
        <header class="border-b border-white/[0.08] bg-[#070D12]/80 backdrop-blur-xl px-4 sm:px-6 lg:px-8 py-4">
            <div class="max-w-7xl mx-auto flex items-center justify-between">
                <Link :href="route('artisan.dashboard')">
                    <ApplicationLogo size="sm" />
                </Link>
                <Link :href="route('artisan.dashboard')" class="text-xs font-semibold text-slate-400 hover:text-white inline-flex items-center gap-1.5">
                    <ArrowLeft class="w-3.5 h-3.5" />
                    <span>{{ t('sch_back_dashboard') }}</span>
                </Link>
            </div>
        </header>

        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 space-y-8">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-extrabold text-white font-display">{{ t('sch_title') }}</h1>
                    <p class="text-xs text-slate-400 mt-0.5">{{ t('sch_subtitle', { business: profile.business_name }) }}</p>
                </div>
                <Link :href="route('artisan.orders')" class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-white/[0.06] hover:bg-white/[0.1] border border-white/10 self-start sm:self-auto">
                    {{ t('sch_view_orders') }}
                </Link>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Weekly Working Hours -->
                <div class="p-6 sm:p-8 rounded-3xl glass-panel border border-white/10 space-y-5">
                    <div class="flex items-center gap-2 text-brand-teal-300 font-bold text-sm">
                        <Clock class="w-4 h-4" />
                        <span>{{ t('sch_weekly_title') }}</span>
                    </div>

                    <form @submit.prevent="saveWeekly" class="space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-300 mb-1">{{ t('sch_field_day') }}</label>
                            <select v-model.number="weeklyForm.day_of_week" class="w-full px-3 py-2.5 rounded-xl bg-[#111A22] border border-white/10 text-white text-xs">
                                <option v-for="(label, idx) in dayLabels" :key="idx" :value="idx">{{ label }}</option>
                            </select>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-300 mb-1">{{ t('sch_field_start') }}</label>
                                <input v-model="weeklyForm.start_time" type="time" required class="w-full px-3 py-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white text-xs [color-scheme:dark]" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-300 mb-1">{{ t('sch_field_end') }}</label>
                                <input v-model="weeklyForm.end_time" type="time" required class="w-full px-3 py-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white text-xs [color-scheme:dark]" />
                            </div>
                        </div>

                        <button type="submit" :disabled="weeklyForm.processing" class="w-full py-2.5 rounded-xl text-xs font-bold text-white bg-brand-teal-600 hover:bg-brand-teal-700 transition-colors inline-flex items-center justify-center gap-1.5">
                            <CheckCircle2 class="w-4 h-4" />
                            <span>{{ t('sch_btn_save_hours') }}</span>
                        </button>
                    </form>

                    <div v-if="weeklySchedules.length > 0" class="pt-4 border-t border-white/[0.08] space-y-2">
                        <div v-for="item in weeklySchedules" :key="item.id" class="p-3 rounded-xl bg-white/[0.03] border border-white/5 flex items-center justify-between text-xs">
                            <div>
                                <span class="font-bold text-white">{{ dayLabels[item.day_of_week] }}</span>
                                <span class="text-slate-400 ml-2">{{ item.start_time }} &ndash; {{ item.end_time }}</span>
                            </div>
                            <button type="button" @click="removeEntry(item.id)" class="text-rose-400 hover:text-rose-300 p-1">
                                <Trash2 class="w-3.5 h-3.5" />
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Blocked Blackout Dates -->
                <div class="p-6 sm:p-8 rounded-3xl glass-panel border border-white/10 space-y-5">
                    <div class="flex items-center gap-2 text-brand-orange-400 font-bold text-sm">
                        <Ban class="w-4 h-4" />
                        <span>{{ t('sch_blocked_title') }}</span>
                    </div>

                    <form @submit.prevent="addBlockedDate" class="flex gap-2">
                        <input
                            v-model="blockDateForm.specific_date"
                            type="date"
                            required
                            class="flex-1 px-3 py-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white text-xs [color-scheme:dark]"
                        />
                        <button type="submit" :disabled="blockDateForm.processing" class="px-4 py-2.5 rounded-xl text-xs font-bold text-white bg-brand-orange-500 hover:bg-brand-orange-600 inline-flex items-center gap-1.5">
                            <Plus class="w-3.5 h-3.5" />
                            <span>{{ t('sch_btn_block_date') }}</span>
                        </button>
                    </form>
                    <p v-if="blockDateForm.errors.specific_date" class="text-[11px] text-rose-400">{{ blockDateForm.errors.specific_date }}</p>

                    <div v-if="blockedDates.length > 0" class="pt-4 border-t border-white/[0.08] space-y-2">
                        <div v-for="item in blockedDates" :key="item.id" class="p-3 rounded-xl bg-rose-500/10 border border-rose-500/25 flex items-center justify-between text-xs">
                            <div class="flex items-center gap-2 text-rose-200 font-semibold">
                                <Calendar class="w-3.5 h-3.5 text-rose-400" />
                                <span>{{ item.specific_date }}</span>
                            </div>
                            <button type="button" @click="removeEntry(item.id)" class="text-rose-300 hover:text-white p-1">
                                <Trash2 class="w-3.5 h-3.5" />
                            </button>
                        </div>
                    </div>
                    <p v-else class="text-xs text-slate-500 pt-2">{{ t('sch_no_blocked') }}</p>
                </div>
            </div>
        </div>
    </div>
</template>
