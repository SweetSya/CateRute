<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { MapPin, Save, Upload } from 'lucide-vue-next';
import { onMounted, ref } from 'vue';
import AppDropdown from '@/components/ui/AppDropdown.vue';
import AppInput from '@/components/ui/AppInput.vue';
import AppTextarea from '@/components/ui/AppTextarea.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { useSettingsApi } from '@/Pages/Settings/api';
import SettingsSkeleton from '@/Pages/Settings/skeletons.vue';
import type {
    KitchenOrderMode,
    KitchenSettings,
    LabelFormat,
    SelectOption,
} from '@/types';

const api = useSettingsApi();
const initializing = ref(true);

const form = ref<{
    name: string;
    order_mode: KitchenOrderMode;
    phone: string;
    address: string;
    maps_url: string;
    latitude: number | string | null;
    longitude: number | string | null;
    timezone: 'Asia/Jakarta' | 'Asia/Makassar' | 'Asia/Jayapura';
    cutoff_time: string;
    default_max_boxes_per_zone: number;
    default_max_stops_per_zone: number;
    default_max_cluster_radius_km: number;
    default_label_format: LabelFormat;
}>({
    name: '',
    order_mode: 'hybrid',
    phone: '',
    address: '',
    maps_url: '',
    latitude: null,
    longitude: null,
    timezone: 'Asia/Jakarta',
    cutoff_time: '20:00',
    default_max_boxes_per_zone: 20,
    default_max_stops_per_zone: 15,
    default_max_cluster_radius_km: 5,
    default_label_format: 'thermal_58',
});

const logoFile = ref<File | null>(null);
const logoPreviewUrl = ref<string | null>(null);

const orderModeCards: {
    value: KitchenOrderMode;
    title: string;
    desc: string;
}[] = [
    {
        value: 'subscription',
        title: 'Langganan Tetap',
        desc: 'Pelanggan rutin harian sama sesuai paket & jadwal skip.',
    },
    {
        value: 'daily_order',
        title: 'Order Harian (PO)',
        desc: 'Daftar kirim berubah tiap hari sesuai order/PO yang masuk.',
    },
    {
        value: 'hybrid',
        title: 'Hybrid (Keduanya)',
        desc: 'Gabungkan pelanggan langganan tetap + order harian/ekstra.',
    },
];

const timezoneOptions: SelectOption<
    'Asia/Jakarta' | 'Asia/Makassar' | 'Asia/Jayapura'
>[] = [
    { label: 'WIB (Asia/Jakarta)', value: 'Asia/Jakarta' },
    { label: 'WITA (Asia/Makassar)', value: 'Asia/Makassar' },
    { label: 'WIT (Asia/Jayapura)', value: 'Asia/Jayapura' },
];

const labelFormatOptions: SelectOption<LabelFormat>[] = [
    { label: 'Thermal 58mm', value: 'thermal_58' },
    { label: 'Thermal 80mm', value: 'thermal_80' },
    { label: 'Stiker 50×30mm', value: 'sticker_50x30' },
    { label: 'Stiker 70×50mm', value: 'sticker_70x50' },
    { label: 'Grid A4 (HVS / Tom & Jerry)', value: 'a4_grid' },
];

function hydrate(data: KitchenSettings): void {
    form.value = {
        name: data.name,
        order_mode: data.order_mode,
        phone: data.phone ?? '',
        address: data.address ?? '',
        maps_url: '',
        latitude: data.latitude,
        longitude: data.longitude,
        timezone: data.timezone,
        cutoff_time: data.cutoff_time,
        default_max_boxes_per_zone: data.default_max_boxes_per_zone,
        default_max_stops_per_zone: data.default_max_stops_per_zone,
        default_max_cluster_radius_km: data.default_max_cluster_radius_km,
        default_label_format: data.default_label_format,
    };
    logoPreviewUrl.value = data.logo_url;
    logoFile.value = null;
}

onMounted(async () => {
    try {
        const res = await api.fetchKitchen();
        hydrate(res.data);
    } finally {
        initializing.value = false;
    }
});

function handleLogoChange(event: Event): void {
    const input = event.target as HTMLInputElement;
    const selected = input.files?.[0] ?? null;
    logoFile.value = selected;

    if (selected) {
        logoPreviewUrl.value = URL.createObjectURL(selected);
    }
}

async function submit(): Promise<void> {
    const payload = new FormData();
    payload.append('name', form.value.name);
    payload.append('order_mode', form.value.order_mode);
    payload.append('phone', form.value.phone);
    payload.append('address', form.value.address);
    payload.append('timezone', form.value.timezone);
    payload.append('cutoff_time', form.value.cutoff_time);
    payload.append(
        'default_max_boxes_per_zone',
        String(form.value.default_max_boxes_per_zone),
    );
    payload.append(
        'default_max_stops_per_zone',
        String(form.value.default_max_stops_per_zone),
    );
    payload.append(
        'default_max_cluster_radius_km',
        String(form.value.default_max_cluster_radius_km),
    );
    payload.append('default_label_format', form.value.default_label_format);

    if (form.value.maps_url.trim() !== '') {
        payload.append('maps_url', form.value.maps_url.trim());
    }

    if (form.value.latitude !== null && form.value.latitude !== '') {
        payload.append('latitude', String(form.value.latitude));
    }

    if (form.value.longitude !== null && form.value.longitude !== '') {
        payload.append('longitude', String(form.value.longitude));
    }

    if (logoFile.value) {
        payload.append('logo', logoFile.value);
    }

    const res = await api.saveKitchen(payload);
    hydrate(res.data);
    router.reload({ only: ['auth'] });
}
</script>

<template>
    <div>
        <SettingsSkeleton v-if="initializing" />

        <form v-else class="flex flex-col gap-5" @submit.prevent="submit">
            <Card>
                <CardHeader>
                    <CardTitle>Identitas & Model Operasional Dapur</CardTitle>
                    <CardDescription>
                        Atur profil dapur dan pilih pola pesanan harian Anda.
                    </CardDescription>
                </CardHeader>

                <CardContent class="flex flex-col gap-5">
                    <div class="flex flex-wrap items-center gap-4">
                        <div
                            class="flex size-16 items-center justify-center overflow-hidden rounded-2xl border border-border bg-secondary"
                        >
                            <img
                                v-if="logoPreviewUrl"
                                :src="logoPreviewUrl"
                                alt="Logo Dapur"
                                class="size-full object-cover"
                            />
                            <span v-else class="text-lg font-bold text-primary"
                                >KR</span
                            >
                        </div>

                        <div class="flex flex-col gap-1">
                            <label
                                class="inline-flex cursor-pointer items-center gap-2 rounded-xl border border-border bg-white px-3.5 py-2 text-xs font-medium text-foreground shadow-2xs transition-colors hover:bg-secondary"
                            >
                                <Upload class="size-3.5 text-primary" />
                                <span>Unggah Logo Dapur</span>
                                <input
                                    type="file"
                                    accept="image/png,image/jpeg,image/webp"
                                    class="hidden"
                                    @change="handleLogoChange"
                                />
                            </label>
                            <span class="text-[11px] text-muted-foreground">
                                PNG, JPG, WEBP maks. 2MB (disimpan terisolasi
                                khusus dapur Anda).
                            </span>
                            <span
                                v-if="api.getError('logo')"
                                class="text-xs font-medium text-destructive"
                            >
                                {{ api.getError('logo') }}
                            </span>
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <AppInput
                            v-model="form.name"
                            label="Nama Usaha / Dapur"
                            required
                            :error="api.getError('name')"
                        />

                        <AppInput
                            v-model="form.phone"
                            type="phone"
                            label="No. WhatsApp Dapur"
                            placeholder="62812xxxxxxxx"
                            :error="api.getError('phone')"
                        />
                    </div>

                    <div class="flex flex-col gap-2">
                        <span class="text-sm font-medium text-foreground">
                            Model Operasional Dapur
                            <span class="text-primary">*</span>
                        </span>
                        <div class="grid gap-2.5 sm:grid-cols-3">
                            <button
                                v-for="card in orderModeCards"
                                :key="card.value"
                                type="button"
                                class="flex cursor-pointer flex-col gap-1 rounded-xl border p-3.5 text-left transition-all"
                                :class="
                                    form.order_mode === card.value
                                        ? 'border-primary bg-primary-soft ring-1 ring-primary'
                                        : 'border-border bg-white hover:bg-secondary'
                                "
                                @click="form.order_mode = card.value"
                            >
                                <span
                                    class="text-sm font-semibold"
                                    :class="
                                        form.order_mode === card.value
                                            ? 'text-primary-dark'
                                            : 'text-foreground'
                                    "
                                >
                                    {{ card.title }}
                                </span>
                                <span class="text-xs text-muted-foreground">
                                    {{ card.desc }}
                                </span>
                            </button>
                        </div>
                    </div>

                    <AppTextarea
                        v-model="form.address"
                        label="Alamat Dapur (Titik 0 / Hub)"
                        placeholder="Alamat lengkap dapur tempat keberangkatan kurir"
                        :error="api.getError('address')"
                    />
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center gap-2">
                        <MapPin class="size-4 text-primary" />
                        <span
                            >Koordinat Hub (Titik 0) & Parameter
                            Auto-Zoning</span
                        >
                    </CardTitle>
                    <CardDescription>
                        Dipakai sebagai titik awal kalkulasi jarak Haversine,
                        klasterisasi zona, dan kapasitas kurir.
                    </CardDescription>
                </CardHeader>

                <CardContent class="flex flex-col gap-4">
                    <AppInput
                        v-model="form.maps_url"
                        label="Paste Link Share Location WA / Google Maps (Opsional)"
                        placeholder="https://maps.google.com/?q=-6.2087634,106.8455990"
                        hint="Jika diisi, koordinat lat/lng di bawah akan terisi otomatis saat disimpan."
                        :error="api.getError('maps_url')"
                    />

                    <div class="grid gap-4 sm:grid-cols-2">
                        <AppInput
                            v-model="form.latitude"
                            type="number"
                            step="any"
                            label="Latitude Dapur"
                            placeholder="-6.2087634"
                            :error="api.getError('latitude')"
                        />
                        <AppInput
                            v-model="form.longitude"
                            type="number"
                            step="any"
                            label="Longitude Dapur"
                            placeholder="106.8455990"
                            :error="api.getError('longitude')"
                        />
                    </div>

                    <div class="grid gap-4 sm:grid-cols-3">
                        <AppInput
                            v-model="form.default_max_boxes_per_zone"
                            type="number"
                            label="Maks. Kotak / Zona"
                            suffix="kotak"
                            required
                            :error="api.getError('default_max_boxes_per_zone')"
                        />
                        <AppInput
                            v-model="form.default_max_stops_per_zone"
                            type="number"
                            label="Maks. Titik / Zona"
                            suffix="titik"
                            required
                            :error="api.getError('default_max_stops_per_zone')"
                        />
                        <AppInput
                            v-model="form.default_max_cluster_radius_km"
                            type="number"
                            step="0.5"
                            label="Maks. Radius Klaster"
                            suffix="km"
                            required
                            :error="
                                api.getError('default_max_cluster_radius_km')
                            "
                        />
                    </div>

                    <div class="grid gap-4 sm:grid-cols-3">
                        <AppDropdown
                            v-model="form.timezone"
                            label="Zona Waktu"
                            :options="timezoneOptions"
                            required
                            :error="api.getError('timezone')"
                        />
                        <AppInput
                            v-model="form.cutoff_time"
                            type="time"
                            label="Jam Cutoff H-1"
                            required
                            :error="api.getError('cutoff_time')"
                        />
                        <AppDropdown
                            v-model="form.default_label_format"
                            label="Format Stiker Label"
                            :options="labelFormatOptions"
                            required
                            :error="api.getError('default_label_format')"
                        />
                    </div>
                </CardContent>
            </Card>

            <div class="flex justify-end">
                <Button
                    type="submit"
                    :disabled="api.loading.value"
                    class="w-full sm:w-auto"
                >
                    <Save class="size-4" />
                    <span>{{
                        api.loading.value
                            ? 'Menyimpan...'
                            : 'Simpan Pengaturan Dapur'
                    }}</span>
                </Button>
            </div>
        </form>
    </div>
</template>
