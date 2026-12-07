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
    <div class="inline-flex items-center gap-2 sm:gap-3 select-none group cursor-pointer shrink-0">
        <!-- SVG Emblem (Direct Inline Vector - Zero Network Requests, 100% Reliable Everywhere) -->
        <div 
            :class="[
                size === 'sm' ? 'w-7 h-7 sm:w-8 sm:h-8' : size === 'lg' ? 'w-11 h-11 sm:w-12 sm:h-12' : 'w-8 h-8 sm:w-10 sm:h-10',
                'relative flex-shrink-0 transition-transform duration-300 group-hover:scale-105'
            ]"
        >
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 400" class="w-full h-full drop-shadow-[0_2px_12px_rgba(241,90,36,0.3)]">
                <defs>
                    <linearGradient id="dpTealGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                        <stop offset="0%" stop-color="#127c94" />
                        <stop offset="100%" stop-color="#095466" />
                    </linearGradient>
                    <linearGradient id="dpOrangeGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                        <stop offset="0%" stop-color="#ff6a33" />
                        <stop offset="100%" stop-color="#ea580c" />
                    </linearGradient>
                    <filter id="dpShadow" x="-10%" y="-10%" width="120%" height="120%">
                        <feDropShadow dx="0" dy="4" stdDeviation="6" flood-color="#000000" flood-opacity="0.35" />
                    </filter>
                </defs>

                <!-- Deep Teal Background Circle -->
                <circle cx="200" cy="200" r="160" fill="url(#dpTealGrad)" />

                <!-- Inner Sea Globe Circle -->
                <circle cx="200" cy="200" r="124" fill="#0E6E85" />
                
                <!-- Europe Continent (White) -->
                <path d="M 185 110 C 195 105, 215 108, 230 115 C 245 122, 260 135, 252 145 C 245 152, 235 148, 225 155 C 215 160, 205 168, 195 165 C 185 162, 180 152, 172 148 C 165 142, 168 130, 175 122 C 178 118, 180 112, 185 110 Z" fill="#FFFFFF" />
                <path d="M 235 125 C 242 120, 255 128, 248 135 C 242 140, 230 132, 235 125 Z" fill="#FFFFFF" opacity="0.95" />
                <path d="M 190 125 C 196 122, 202 128, 198 132 C 192 135, 188 130, 190 125 Z" fill="#FFFFFF" />

                <!-- Africa Continent (Terracotta Orange) -->
                <path d="M 160 158 C 175 155, 205 162, 218 172 C 225 180, 230 195, 228 208 C 225 225, 212 245, 202 258 C 195 268, 188 280, 182 285 C 178 280, 172 260, 170 248 C 165 235, 152 225, 148 210 C 142 192, 145 180, 152 170 C 155 165, 158 160, 160 158 Z" fill="#F15A24" />
                
                <!-- Madagascar Island (Terracotta Orange) -->
                <path d="M 235 245 C 238 242, 242 248, 240 258 C 238 265, 232 262, 235 245 Z" fill="#F15A24" />

                <!-- Orange Outer Ring -->
                <circle cx="200" cy="200" r="132" fill="none" stroke="#F15A24" stroke-width="18" stroke-linecap="round" />

                <!-- Upward Diaspora Connecting Arrow -->
                <g filter="url(#dpShadow)">
                    <path d="M 135 272 L 190 200 L 218 226 L 282 132" fill="none" stroke="#F15A24" stroke-width="22" stroke-linecap="round" stroke-linejoin="round" />
                    <path d="M 252 115 L 305 102 L 292 155 L 278 138 Z" fill="#F15A24" />
                </g>
            </svg>
        </div>

        <!-- Brand Wordmark -->
        <div v-if="!iconOnly" class="flex items-center tracking-tight font-black text-white">
            <span :class="size === 'sm' ? 'text-[14px] sm:text-lg' : size === 'lg' ? 'text-xl sm:text-3xl' : 'text-[15px] sm:text-xl'" class="font-display">DIASPORA</span>
            <span :class="size === 'sm' ? 'text-[14px] sm:text-lg' : size === 'lg' ? 'text-xl sm:text-3xl' : 'text-[15px] sm:text-xl'" class="font-display text-[#F15A24]">PLUG</span>
            <span 
                :class="size === 'sm' ? 'text-[8px] sm:text-[9px] px-1 sm:px-1.5 py-0.5 ml-1 sm:ml-1.5' : 'text-[8px] sm:text-[10px] px-1.5 sm:px-2 py-0.5 ml-1 sm:ml-1.5'"
                class="font-black uppercase tracking-widest rounded-md bg-[#0E6E85]/25 text-[#22D3EE] border border-[#0E6E85]/50 shadow-[0_0_12px_rgba(14,110,133,0.35)]"
            >
                EU
            </span>
        </div>
    </div>
</template>
