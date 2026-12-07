<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { Coins, Check, ChevronDown, MapPin } from 'lucide-vue-next';
import { useCurrency } from '@/composables/useCurrency';
import { useLocale } from '@/composables/useLocale';

const { currentCurrency, currencyMeta, activeCurrencyInfo, switchCurrency } = useCurrency();
const { t } = useLocale();
const isOpen = ref(false);
const dropdownRef = ref(null);

const selectCurrency = (code) => {
    isOpen.value = false;
    switchCurrency(code);
};

const handleClickOutside = (event) => {
    if (dropdownRef.value && !dropdownRef.value.contains(event.target)) {
        isOpen.value = false;
    }
};

onMounted(() => {
    document.addEventListener('click', handleClickOutside);
});

onUnmounted(() => {
    document.removeEventListener('click', handleClickOutside);
});
</script>

<template>
    <div ref="dropdownRef" class="relative">
        <button
            type="button"
            @click="isOpen = !isOpen"
            :title="t('currency_label')"
            class="inline-flex items-center gap-1 sm:gap-1.5 px-2 sm:px-2.5 py-1.5 rounded-xl bg-white/[0.04] hover:bg-white/[0.08] border border-white/10 text-[11px] sm:text-xs font-semibold text-slate-200 transition-colors whitespace-nowrap"
        >
            <Coins class="hidden sm:block w-3.5 h-3.5 text-brand-orange-400 shrink-0" />
            <span>{{ activeCurrencyInfo.symbol }} {{ activeCurrencyInfo.code }}</span>
            <ChevronDown class="w-3 h-3 text-slate-400 shrink-0" />
        </button>

        <div
            v-if="isOpen"
            class="absolute right-0 mt-2 w-48 max-w-[calc(100vw-2rem)] rounded-2xl bg-[#0B1117] border border-white/10 shadow-2xl p-2 z-50"
        >
            <div class="px-2.5 py-1.5 mb-1 border-b border-white/[0.08] flex items-center justify-between text-[10px] text-slate-400">
                <span class="uppercase font-bold tracking-wider">{{ t('currency_label') }}</span>
            </div>

            <div class="space-y-0.5">
                <button
                    v-for="item in currencyMeta.supported"
                    :key="item.code"
                    type="button"
                    @click="selectCurrency(item.code)"
                    :class="[
                        'w-full px-2.5 py-2 rounded-xl text-xs flex items-center justify-between transition-colors text-left',
                        currentCurrency === item.code
                            ? 'bg-brand-orange-500/20 text-white font-bold'
                            : 'text-slate-300 hover:bg-white/[0.05] hover:text-white'
                    ]"
                >
                    <span class="flex items-center gap-2">
                        <span>{{ item.flag }}</span>
                        <span>{{ item.code }} ({{ item.symbol }})</span>
                    </span>
                    <Check v-if="currentCurrency === item.code" class="w-3.5 h-3.5 text-brand-orange-400" />
                </button>
            </div>

            <div v-if="!currencyMeta.isAuto" class="mt-1.5 pt-1.5 border-t border-white/[0.08]">
                <button
                    type="button"
                    @click="selectCurrency('auto')"
                    class="w-full px-2.5 py-1.5 rounded-xl text-[11px] font-semibold text-brand-teal-300 hover:bg-white/[0.05] flex items-center gap-1.5 transition-colors"
                >
                    <MapPin class="w-3 h-3" />
                    <span>{{ t('reset_to_location') }}</span>
                </button>
            </div>
        </div>
    </div>
</template>
