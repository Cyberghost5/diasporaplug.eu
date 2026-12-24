<script setup>
import { ref, computed } from 'vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { useLocale } from '@/composables/useLocale';
import { Calendar, Clock, Ban, ArrowLeft, Plus, Trash2, CheckCircle2, Sparkles } from 'lucide-vue-next';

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

// Monday -> Sunday display order for intuitive weekly planning
const orderedDayIndices = [1, 2, 3, 4, 5, 6, 0];

const buildInitialWeek = () => {
    const existingByDay = new Map();
    for (const s of props.schedules) {
        if (s.day_of_week !== null && !s.specific_date) {
            existingByDay.set(Number(s.day_of_week), s);
        }
    }

    return orderedDayIndices.map((dayIdx) => {
        const existing = existingByDay.get(dayIdx);
        return {
            day_of_week: dayIdx,
            is_open: existing ? !Boolean(existing.is_blocked) : dayIdx >= 1 && dayIdx <= 6,
            start_time: existing?.start_time || '09:00',
            end_time: existing?.end_time || '18:00',
        };
    });
};

const blockedDates = computed(() =>
    props.schedules.filter((s) => Boolean(s.specific_date))
);

const batchWeekForm = useForm({
    mode: 'weekly_batch',
    days: buildInitialWeek(),
});

const savedFlash = ref(false);

const applyPreset = (type) => {
    batchWeekForm.days = batchWeekForm.days.map((day) => {
        if (type === 'weekdays') {
            return {
                ...day,
                is_open: day.day_of_week >= 1 && day.day_of_week <= 5,
                start_time: '09:00',
                end_time: '18:00',
            };
        }
        return {
            ...day,
            is_open: true,
            start_time: '09:00',
            end_time: '20:00',
        };
    });
};

const saveAllWeekly = () => {
    savedFlash.value = false;
    batchWeekForm.post(route('artisan.schedule.save'), {
        preserveScroll: true,
        onSuccess: () => {
            savedFlash.value = true;
        },
    });
};

const blockDateForm = useForm({
    mode: 'block_date',
    specific_date: '',
});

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

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-extrabold text-white font-display">{{ t('sch_title') }}</h1>
                    <p class="text-xs text-slate-400 mt-0.5">{{ t('sch_subtitle', { business: profile.business_name }) }}</p>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <Link :href="route('artisan.dashboard')" class="text-xs font-semibold text-slate-400 hover:text-white inline-flex items-center gap-1.5">
                        <ArrowLeft class="w-3.5 h-3.5" />
                        <span>{{ t('sch_back_dashboard') }}</span>
                    </Link>
                    <Link :href="route('artisan.orders')" class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-white/[0.06] hover:bg-white/[0.1] border border-white/10">
                        {{ t('sch_view_orders') }}
                    </Link>
                </div>
            </div>
        </template>

        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 pb-20 space-y-8">

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <!-- Weekly Opening Hours Grid (Mon-Sun) -->
                <div class="lg:col-span-7 p-6 sm:p-8 rounded-3xl glass-panel border border-white/10 space-y-5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <div class="flex items-center gap-2 text-brand-teal-300 font-bold text-sm">
                                <Clock class="w-4 h-4" />
                                <span>{{ t('sch_weekly_title') }}</span>
                            </div>
                            <p class="text-[11px] text-slate-400 mt-0.5">{{ t('sch_weekly_subtitle') }}</p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <button
                                type="button"
                                @click="applyPreset('weekdays')"
                                class="px-2.5 py-1.5 rounded-lg bg-white/[0.05] hover:bg-white/[0.1] border border-white/10 text-[11px] font-semibold text-slate-200 inline-flex items-center gap-1 transition-colors"
                            >
                                <Sparkles class="w-3 h-3 text-brand-teal-300" />
                                <span>{{ t('sch_preset_weekdays') }}</span>
                            </button>
                            <button
                                type="button"
                                @click="applyPreset('all')"
                                class="px-2.5 py-1.5 rounded-lg bg-white/[0.05] hover:bg-white/[0.1] border border-white/10 text-[11px] font-semibold text-slate-200 inline-flex items-center gap-1 transition-colors"
                            >
                                <span>{{ t('sch_preset_all_days') }}</span>
                            </button>
                        </div>
                    </div>

                    <div
                        v-if="savedFlash || $page.props.flash?.status"
                        class="p-3 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-xs font-semibold text-emerald-300 flex items-center gap-2"
                    >
                        <CheckCircle2 class="w-4 h-4 text-emerald-400 shrink-0" />
                        <span>{{ $page.props.flash?.status || t('saved_dot') }}</span>
                    </div>

                    <p v-if="batchWeekForm.errors.days" class="text-xs font-semibold text-rose-400">
                        {{ batchWeekForm.errors.days }}
                    </p>

                    <form @submit.prevent="saveAllWeekly" class="space-y-2.5">
                        <div
                            v-for="day in batchWeekForm.days"
                            :key="day.day_of_week"
                            :class="[
                                'p-3 sm:px-4 rounded-2xl border transition-all flex flex-col sm:flex-row sm:items-center justify-between gap-3',
                                day.is_open
                                    ? 'bg-white/[0.04] border-white/10'
                                    : 'bg-white/[0.015] border-white/[0.06] opacity-75'
                            ]"
                        >
                            <div class="flex items-center justify-between sm:justify-start gap-3 min-w-[165px]">
                                <span class="text-xs font-bold text-white w-24">{{ dayLabels[day.day_of_week] }}</span>
                                <button
                                    type="button"
                                    @click="day.is_open = !day.is_open"
                                    :class="[
                                        'px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase tracking-wider border transition-colors',
                                        day.is_open
                                            ? 'bg-emerald-500/15 border-emerald-500/40 text-emerald-300'
                                            : 'bg-slate-700/40 border-white/10 text-slate-400'
                                    ]"
                                >
                                    {{ day.is_open ? t('sch_open_badge') : t('sch_closed_badge') }}
                                </button>
                            </div>

                            <div v-if="day.is_open" class="flex items-center gap-2 sm:ml-auto">
                                <input
                                    v-model="day.start_time"
                                    type="time"
                                    required
                                    class="px-3 py-1.5 rounded-xl bg-[#0B1117] border border-white/15 text-white text-xs [color-scheme:dark]"
                                />
                                <span class="text-xs text-slate-500">&ndash;</span>
                                <input
                                    v-model="day.end_time"
                                    type="time"
                                    required
                                    class="px-3 py-1.5 rounded-xl bg-[#0B1117] border border-white/15 text-white text-xs [color-scheme:dark]"
                                />
                            </div>
                            <span v-else class="text-xs text-slate-500 italic sm:ml-auto">
                                {{ t('sch_closed_badge') }}
                            </span>
                        </div>

                        <button
                            type="submit"
                            :disabled="batchWeekForm.processing"
                            class="w-full mt-4 py-3 rounded-xl text-xs font-extrabold text-white bg-gradient-to-r from-brand-teal-600 to-emerald-600 hover:from-brand-teal-500 hover:to-emerald-500 shadow-lg shadow-brand-teal-600/20 transition-all inline-flex items-center justify-center gap-1.5 disabled:opacity-50"
                        >
                            <CheckCircle2 class="w-4 h-4" />
                            <span>{{ t('sch_btn_save_hours') }}</span>
                        </button>
                    </form>
                </div>

                <!-- Blocked Blackout Dates -->
                <div class="lg:col-span-5 p-6 sm:p-8 rounded-3xl glass-panel border border-white/10 space-y-5 h-fit">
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
    </AuthenticatedLayout>
</template>
