<script setup lang="ts">
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import { ExternalLink, LocateFixed, MapPin, Sparkles } from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import AppInput from '@/components/ui/AppInput.vue';
import { Button } from '@/components/ui/button';
import { useCoordinateParser } from '@/composables/useCoordinateParser';
import { useKitchen } from '@/composables/useKitchen';
import { useToast } from '@/composables/useToast';
import { useCustomersApi } from '@/Pages/Customers/api';

const props = defineProps<{
    latitude: number | string | null;
    longitude: number | string | null;
    rawMapsUrl?: string | null;
    latError?: string | null;
    lngError?: string | null;
}>();

const emit = defineEmits<{
    'update:latitude': [value: number | null];
    'update:longitude': [value: number | null];
    'update:rawMapsUrl': [value: string];
}>();

const { kitchen } = useKitchen();
const { parseLocally } = useCoordinateParser();
const customersApi = useCustomersApi();
const toast = useToast();

const mapContainer = ref<HTMLElement | null>(null);
const shareUrlInput = ref(props.rawMapsUrl ?? '');
const extracting = ref(false);

let mapInstance: L.Map | null = null;
let markerInstance: L.Marker | null = null;

const defaultLat = computed(() =>
    kitchen.value?.latitude ? Number(kitchen.value.latitude) : -6.2087634,
);
const defaultLng = computed(() =>
    kitchen.value?.longitude ? Number(kitchen.value.longitude) : 106.845599,
);

const hasValidCoords = computed(() => {
    const lat = Number(props.latitude);
    const lng = Number(props.longitude);

    return (
        props.latitude !== null &&
        props.latitude !== '' &&
        props.longitude !== null &&
        props.longitude !== '' &&
        !Number.isNaN(lat) &&
        !Number.isNaN(lng)
    );
});

const previewGoogleMapsUrl = computed(() => {
    if (!hasValidCoords.value) {
        return null;
    }

    return `https://www.google.com/maps/dir/?api=1&destination=${Number(props.latitude).toFixed(7)},${Number(props.longitude).toFixed(7)}`;
});

function createPinIcon(): L.DivIcon {
    return L.divIcon({
        className: 'katerrute-map-pin',
        html: `<div style="width:28px;height:28px;border-radius:9999px 9999px 9999px 0;background:#C41A25;border:3px solid #FFFFFF;box-shadow:0 4px 10px rgba(0,0,0,0.3);transform:rotate(-45deg);display:flex;align-items:center;justify-content:center;"><div style="width:8px;height:8px;border-radius:9999px;background:#FFFFFF;"></div></div>`,
        iconSize: [28, 28],
        iconAnchor: [14, 28],
    });
}

function setPinPosition(lat: number, lng: number, pan = true): void {
    const roundedLat = Number(lat.toFixed(7));
    const roundedLng = Number(lng.toFixed(7));

    emit('update:latitude', roundedLat);
    emit('update:longitude', roundedLng);

    if (!mapInstance) {
        return;
    }

    if (!markerInstance) {
        markerInstance = L.marker([roundedLat, roundedLng], {
            draggable: true,
            icon: createPinIcon(),
        }).addTo(mapInstance);

        markerInstance.on('dragend', () => {
            const pos = markerInstance?.getLatLng();

            if (pos) {
                emit('update:latitude', Number(pos.lat.toFixed(7)));
                emit('update:longitude', Number(pos.lng.toFixed(7)));
            }
        });
    } else {
        markerInstance.setLatLng([roundedLat, roundedLng]);
    }

    if (pan) {
        mapInstance.setView(
            [roundedLat, roundedLng],
            Math.max(mapInstance.getZoom(), 15),
            {
                animate: true,
            },
        );
    }
}

onMounted(() => {
    if (!mapContainer.value) {
        return;
    }

    const startLat = hasValidCoords.value
        ? Number(props.latitude)
        : defaultLat.value;
    const startLng = hasValidCoords.value
        ? Number(props.longitude)
        : defaultLng.value;

    mapInstance = L.map(mapContainer.value, {
        center: [startLat, startLng],
        zoom: hasValidCoords.value ? 15 : 13,
    });

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors',
        maxZoom: 19,
    }).addTo(mapInstance);

    if (hasValidCoords.value) {
        setPinPosition(startLat, startLng, false);
    }

    mapInstance.on('click', (event: L.LeafletMouseEvent) => {
        setPinPosition(event.latlng.lat, event.latlng.lng, false);
    });
});

onBeforeUnmount(() => {
    mapInstance?.remove();
    mapInstance = null;
    markerInstance = null;
});

watch(
    () => [props.latitude, props.longitude] as const,
    ([lat, lng]) => {
        if (lat === null || lat === '' || lng === null || lng === '') {
            return;
        }

        const numLat = Number(lat);
        const numLng = Number(lng);

        if (Number.isNaN(numLat) || Number.isNaN(numLng)) {
            return;
        }

        if (markerInstance) {
            const current = markerInstance.getLatLng();

            if (
                Math.abs(current.lat - numLat) > 0.000001 ||
                Math.abs(current.lng - numLng) > 0.000001
            ) {
                markerInstance.setLatLng([numLat, numLng]);
                mapInstance?.panTo([numLat, numLng]);
            }
        } else if (mapInstance) {
            setPinPosition(numLat, numLng, true);
        }
    },
);

async function extractFromShareLink(): Promise<void> {
    const raw = shareUrlInput.value.trim();

    if (raw === '') {
        toast.warning(
            'Tempelkan tautan Share Location WA atau koordinat terlebih dahulu.',
        );

        return;
    }

    emit('update:rawMapsUrl', raw);

    const local = parseLocally(raw);

    if (local) {
        setPinPosition(local.latitude, local.longitude, true);
        toast.success('Koordinat berhasil diekstrak.');

        return;
    }

    extracting.value = true;

    try {
        const res = await customersApi.parseCoordinateUrl(raw);
        setPinPosition(res.data.latitude, res.data.longitude, true);
        toast.success('Koordinat berhasil diekstrak dari tautan.');
    } catch {
        toast.error(
            'Format tautan belum dikenali. Klik langsung di peta atau masukkan koordinat lat,lng.',
        );
    } finally {
        extracting.value = false;
    }
}

function centerToKitchenHub(): void {
    setPinPosition(defaultLat.value, defaultLng.value, true);
}
</script>

<template>
    <div
        class="flex flex-col gap-3 rounded-2xl border border-border bg-secondary/40 p-4"
    >
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <MapPin class="size-4 text-primary" />
                <span class="text-sm font-semibold text-foreground">
                    Titik Koordinat Pengantaran (OpenStreetMap)
                </span>
            </div>

            <div class="flex items-center gap-2">
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    @click="centerToKitchenHub"
                >
                    <LocateFixed class="size-3.5" />
                    <span>Pin ke Titik Dapur</span>
                </Button>

                <a
                    v-if="previewGoogleMapsUrl"
                    :href="previewGoogleMapsUrl"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-border bg-white px-3 text-xs font-medium text-foreground transition-colors hover:bg-accent hover:text-primary-dark"
                >
                    <ExternalLink class="size-3.5" />
                    <span>Cek di GMaps</span>
                </a>
            </div>
        </div>

        <div class="flex flex-col gap-2 sm:flex-row sm:items-end">
            <div class="flex-1">
                <AppInput
                    v-model="shareUrlInput"
                    label="Paste Link Share Location WhatsApp / Google Maps"
                    placeholder="https://maps.google.com/?q=-6.2087634,106.8455990 atau -6.2087, 106.8455"
                    @update:model-value="
                        (val: string | number | null) =>
                            emit('update:rawMapsUrl', String(val ?? ''))
                    "
                />
            </div>

            <Button
                type="button"
                variant="secondary"
                class="shrink-0"
                :disabled="extracting"
                @click="extractFromShareLink"
            >
                <Sparkles class="size-4 text-primary" />
                <span>{{
                    extracting ? 'Mengekstrak...' : 'Ekstrak Koordinat'
                }}</span>
            </Button>
        </div>

        <div
            ref="mapContainer"
            class="z-0 h-64 w-full overflow-hidden rounded-xl border border-border bg-white sm:h-72"
        />

        <p class="text-xs text-muted-foreground">
            Tip: Klik langsung pada peta atau seret pin merah untuk menyesuaikan
            titik gerbang rumah pelanggan secara akurat.
        </p>

        <div class="grid grid-cols-2 gap-3">
            <AppInput
                :model-value="props.latitude"
                type="number"
                step="any"
                label="Latitude"
                placeholder="-6.2087634"
                required
                :error="props.latError"
                @update:model-value="
                    (val) =>
                        emit(
                            'update:latitude',
                            val === null || val === '' ? null : Number(val),
                        )
                "
            />
            <AppInput
                :model-value="props.longitude"
                type="number"
                step="any"
                label="Longitude"
                placeholder="106.8455990"
                required
                :error="props.lngError"
                @update:model-value="
                    (val) =>
                        emit(
                            'update:longitude',
                            val === null || val === '' ? null : Number(val),
                        )
                "
            />
        </div>
    </div>
</template>
