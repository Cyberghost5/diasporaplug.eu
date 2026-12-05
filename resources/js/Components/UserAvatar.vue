<script setup>
import { computed, ref, watch } from 'vue';

const props = defineProps({
    src: {
        type: String,
        default: null,
    },
    name: {
        type: String,
        default: '',
    },
    alt: {
        type: String,
        default: '',
    },
    textClass: {
        type: String,
        default: 'text-sm',
    },
});

const imageFailed = ref(false);

watch(
    () => props.src,
    () => {
        imageFailed.value = false;
    }
);

const initials = computed(() => {
    const cleaned = String(props.name || '').trim();
    if (!cleaned) return 'DP';
    const parts = cleaned.split(/\s+/).filter(Boolean);
    if (parts.length >= 2) {
        return (parts[0][0] + parts[1][0]).toUpperCase();
    }
    return cleaned.slice(0, 2).toUpperCase();
});
</script>

<template>
    <img
        v-if="src && !imageFailed"
        :src="src"
        :alt="alt || name || 'Avatar'"
        @error="imageFailed = true"
        class="w-full h-full object-cover"
    />
    <div
        v-else
        :class="[
            'w-full h-full flex items-center justify-center font-black uppercase tracking-tight text-white bg-gradient-to-br from-brand-teal-600/80 via-[#0F1E29] to-brand-orange-500/80 select-none',
            textClass,
        ]"
    >
        {{ initials }}
    </div>
</template>
