<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import { Maximize2 } from 'lucide-vue-next';
import { useLocale } from '@/composables/useLocale';
import { useCurrency } from '@/composables/useCurrency';

const props = defineProps({
    artisans: {
        type: Array,
        default: () => [],
    },
    activeArtisanId: {
        type: [Number, String, null],
        default: null,
    },
});

const emit = defineEmits(['select']);

const { t } = useLocale();
const { formatFromEur } = useCurrency();

const mapContainer = ref(null);
let mapInstance = null;
let markerLayer = null;
const markersById = new Map();

const escapeHtml = (value) =>
    String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');

const validCoordsArtisans = () =>
    (props.artisans || []).filter(
        (a) =>
            a.latitude !== null &&
            a.longitude !== null &&
            !Number.isNaN(Number(a.latitude)) &&
            !Number.isNaN(Number(a.longitude))
    );

const buildPinIcon = (artisan, isSelected) => {
    const bgClass = artisan.is_pro
        ? 'bg-gradient-to-r from-amber-400 to-amber-500 text-slate-950 border-amber-200'
        : artisan.is_standard
            ? 'bg-gradient-to-r from-blue-500 to-sky-500 text-white border-blue-200'
            : 'bg-brand-orange-500 text-white border-white/80';

    const ringClass = isSelected
        ? 'ring-4 ring-white/80 scale-110 shadow-2xl'
        : 'shadow-lg hover:scale-105';

    const displayPrice = artisan.is_physical_store
        ? Number(artisan.starting_price ?? artisan.hourly_rate ?? 0)
        : Number(artisan.hourly_rate ?? 0);

    const rawLabel = artisan.is_physical_store
        ? (displayPrice > 0 ? formatFromEur(displayPrice) : t('store_pin_shop'))
        : formatFromEur(displayPrice);
    const label = escapeHtml(rawLabel);
    const badgeDot = artisan.is_pro ? '★ ' : '';

    return L.divIcon({
        className: 'diaspora-leaflet-pin',
        html: `<div class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full border text-[11px] font-extrabold whitespace-nowrap transition-transform cursor-pointer ${bgClass} ${ringClass}"><span>${badgeDot}${label}</span></div>`,
        iconSize: [72, 28],
        iconAnchor: [36, 14],
    });
};

const fitToArtisans = () => {
    if (!mapInstance) return;
    const list = validCoordsArtisans();
    if (list.length === 0) {
        mapInstance.setView([48.8566, 2.3522], 4);
        return;
    }

    if (list.length === 1) {
        mapInstance.setView([Number(list[0].latitude), Number(list[0].longitude)], 11);
        return;
    }

    const bounds = L.latLngBounds(list.map((a) => [Number(a.latitude), Number(a.longitude)]));
    mapInstance.fitBounds(bounds, { padding: [45, 45], maxZoom: 11 });
};

const syncMarkers = (shouldFit = false) => {
    if (!mapInstance || !markerLayer) return;

    markerLayer.clearLayers();
    markersById.clear();

    const list = validCoordsArtisans();
    for (const artisan of list) {
        const isSelected = props.activeArtisanId !== null && String(props.activeArtisanId) === String(artisan.id);
        const marker = L.marker([Number(artisan.latitude), Number(artisan.longitude)], {
            icon: buildPinIcon(artisan, isSelected),
            zIndexOffset: isSelected ? 1000 : artisan.is_pro ? 500 : artisan.is_standard ? 250 : 0,
        });

        marker.on('click', () => {
            emit('select', artisan);
        });

        marker.bindTooltip(`${escapeHtml(artisan.business_name)} (${escapeHtml(artisan.city)})`, {
            direction: 'top',
            offset: [0, -14],
            className: 'diaspora-map-tooltip',
        });

        marker.addTo(markerLayer);
        markersById.set(String(artisan.id), marker);
    }

    if (shouldFit) {
        fitToArtisans();
    }
};

onMounted(() => {
    if (!mapContainer.value) return;

    mapInstance = L.map(mapContainer.value, {
        center: [48.8566, 2.3522],
        zoom: 4,
        minZoom: 2,
        maxZoom: 17,
        zoomControl: true,
    });

    L.tileLayer('https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png?key=cb1_5tqz_1_b94d9a432e36e56f956ecbb8', {
        attribution: '&copy; OpenStreetMap contributors &copy; CARTO',
        subdomains: 'abcd',
        maxZoom: 19,
    }).addTo(mapInstance);

    markerLayer = L.layerGroup().addTo(mapInstance);
    syncMarkers(true);
});

watch(
    () => props.artisans,
    () => {
        syncMarkers(true);
    },
    { deep: true }
);

watch(
    () => props.activeArtisanId,
    (newId) => {
        syncMarkers(false);
        if (newId !== null && mapInstance) {
            const target = validCoordsArtisans().find((a) => String(a.id) === String(newId));
            if (target) {
                mapInstance.flyTo([Number(target.latitude), Number(target.longitude)], Math.max(mapInstance.getZoom(), 9), {
                    duration: 0.45,
                });
            }
        }
    }
);

onBeforeUnmount(() => {
    if (mapInstance) {
        mapInstance.remove();
        mapInstance = null;
    }
});
</script>

<template>
    <div class="relative w-full h-full bg-[#060B10] overflow-hidden rounded-3xl">
        <div ref="mapContainer" class="w-full h-full z-10"></div>

        <!-- Map Label Overlay -->
        <div class="pointer-events-none absolute top-3.5 left-14 z-[450] inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-[#0B1117]/85 backdrop-blur-md border border-white/10 text-[11px] font-semibold text-slate-200 shadow-lg">
            <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
            <span>{{ t('explore_map_label') }}</span>
        </div>

        <!-- Fit All Button -->
        <button
            type="button"
            @click="fitToArtisans"
            class="absolute top-3.5 right-3.5 z-[450] inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-[#0B1117]/90 hover:bg-[#131D27] border border-white/15 text-[11px] font-bold text-white shadow-lg transition-colors"
            :title="t('explore_map_fit_all')"
        >
            <Maximize2 class="w-3.5 h-3.5 text-brand-orange-400" />
            <span>{{ t('explore_map_fit_all') }}</span>
        </button>

        <!-- Empty Overlay -->
        <div
            v-if="artisans.length === 0"
            class="pointer-events-none absolute inset-0 z-[450] flex items-center justify-center bg-[#060B10]/70 backdrop-blur-xs text-xs text-slate-300 font-medium"
        >
            {{ t('explore_empty_title') }}
        </div>
    </div>
</template>

<style>
.diaspora-leaflet-pin {
    background: transparent;
    border: none;
}

.leaflet-container {
    background: #060B10;
    font-family: inherit;
}

.leaflet-control-attribution {
    background: rgba(11, 17, 23, 0.78) !important;
    color: #94a3b8 !important;
    font-size: 10px !important;
}

.leaflet-control-attribution a {
    color: #cbd5e1 !important;
}

.diaspora-map-tooltip {
    background: #0B1117;
    border: 1px solid rgba(255, 255, 255, 0.15);
    color: #f8fafc;
    font-weight: 600;
    font-size: 11px;
    border-radius: 8px;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.45);
}
</style>
