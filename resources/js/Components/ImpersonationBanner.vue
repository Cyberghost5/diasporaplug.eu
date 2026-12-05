<script setup>
import { ref, computed } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { useLocale } from '@/composables/useLocale';
import { ShieldAlert, LogOut } from 'lucide-vue-next';

defineProps({
    floating: {
        type: Boolean,
        default: false,
    },
});

const page = usePage();
const { t } = useLocale();
const stopping = ref(false);

const impersonation = computed(() => page.props.impersonation || null);

const stopImpersonation = () => {
    if (stopping.value) return;
    stopping.value = true;
    router.post(route('impersonation.stop'), {}, {
        onFinish: () => {
            stopping.value = false;
        },
    });
};
</script>

<template>
    <div
        v-if="impersonation?.active"
        :class="floating
            ? 'fixed bottom-4 left-1/2 -translate-x-1/2 z-[60] w-[calc(100%-2rem)] max-w-2xl rounded-2xl border border-amber-400/50 bg-[#1A1205]/95 backdrop-blur-xl shadow-2xl shadow-black/70 px-4 py-3'
            : 'relative z-50 border-b border-amber-500/40 bg-gradient-to-r from-amber-500/20 via-[#1E1406] to-amber-500/20 backdrop-blur-md px-4 sm:px-6 lg:px-8 py-2.5'"
    >
        <div :class="floating ? 'flex flex-wrap items-center justify-between gap-3' : 'max-w-7xl mx-auto flex flex-wrap items-center justify-between gap-3'">
            <div class="flex items-center gap-2.5 min-w-0">
                <span class="w-7 h-7 rounded-lg bg-amber-500/20 border border-amber-400/40 text-amber-300 flex items-center justify-center shrink-0">
                    <ShieldAlert class="w-4 h-4" />
                </span>
                <div class="text-xs text-amber-100 leading-snug min-w-0">
                    <span class="font-bold text-amber-300">{{ t('imp_banner_badge') }}</span>
                    <span class="mx-1.5 text-amber-500/70">&bull;</span>
                    <span>
                        {{ t('imp_banner_viewing_as', { name: impersonation.target_name, role: impersonation.target_role }) }}
                    </span>
                    <span v-if="impersonation.impersonator_name" class="hidden sm:inline text-amber-200/75 ml-1.5">
                        ({{ t('imp_banner_admin_label', { admin: impersonation.impersonator_name }) }})
                    </span>
                </div>
            </div>

            <button
                type="button"
                @click="stopImpersonation"
                :disabled="stopping"
                class="px-3.5 py-1.5 rounded-xl text-xs font-extrabold bg-amber-500 hover:bg-amber-400 text-[#090D12] shadow-lg shadow-amber-900/30 transition-colors inline-flex items-center gap-1.5 whitespace-nowrap shrink-0 disabled:opacity-60"
            >
                <LogOut class="w-3.5 h-3.5 shrink-0" />
                <span>{{ stopping ? t('imp_banner_exiting') : t('imp_banner_exit_btn') }}</span>
            </button>
        </div>
    </div>
</template>
