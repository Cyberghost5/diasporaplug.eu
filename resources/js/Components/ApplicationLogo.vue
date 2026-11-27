<script setup>
defineProps({
    iconOnly: {
        type: Boolean,
        default: false,
    },
    size: {
        type: String,
        default: 'md', // sm, md, lg
    },
});
</script>

<template>
    <div class="inline-flex items-center gap-2.5 select-none group">
        <!-- SVG Emblem -->
        <div 
            :class="[
                size === 'sm' ? 'w-8 h-8' : size === 'lg' ? 'w-12 h-12' : 'w-10 h-10',
                'relative flex-shrink-0 transition-transform duration-300 group-hover:scale-105'
            ]"
        >
            <img src="/assets/logo.svg" alt="DiasporaPlug EU Logo" class="w-full h-full object-contain drop-shadow-[0_2px_12px_rgba(241,90,36,0.25)]" />
        </div>

        <!-- Brand Wordmark -->
        <div v-if="!iconOnly" class="flex items-center tracking-tight font-extrabold text-white">
            <span :class="size === 'sm' ? 'text-lg' : size === 'lg' ? 'text-2xl' : 'text-xl'" class="font-display">DIASPORA</span>
            <span :class="size === 'sm' ? 'text-lg' : size === 'lg' ? 'text-2xl' : 'text-xl'" class="font-display text-[#F15A24]">PLUG</span>
            <span 
                :class="size === 'sm' ? 'text-[10px] px-1.5 py-0.5 ml-1.5' : 'text-xs px-2 py-0.5 ml-1.5'"
                class="font-bold uppercase tracking-wider rounded-md bg-[#0E6E85]/30 text-[#22D3EE] border border-[#0E6E85]/50 shadow-[0_0_10px_rgba(14,110,133,0.3)]"
            >
                EU
            </span>
        </div>
    </div>
</template>
