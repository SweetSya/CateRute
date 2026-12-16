<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Lock, Printer, Route as RouteIcon } from 'lucide-vue-next';
import { computed, onMounted, ref, watch } from 'vue';
import AppDropdown from '@/components/ui/AppDropdown.vue';
import AppEmptyState from '@/components/ui/AppEmptyState.vue';
import AppInput from '@/components/ui/AppInput.vue';
import AppPageHeader from '@/components/ui/AppPageHeader.vue';
import AppSwitch from '@/components/ui/AppSwitch.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { useLabelsApi } from '@/Pages/Labels/api';
import type { LabelPrintPayload } from '@/Pages/Labels/api';
import StickerLabelItem from '@/Pages/Labels/components/StickerLabelItem.vue';
import LabelsSkeleton from '@/Pages/Labels/skeletons.vue';
import { index as dispatchIndex } from '@/routes/dispatch';
import type { LabelFormat, SelectOption } from '@/types';

const api = useLabelsApi();
const todayIso = new Date().toISOString().slice(0, 10);

const selectedDate = ref(todayIso);
const selectedSlotId = ref<number | undefined>(undefined);
const selectedZoneId = ref<string>('all');
const selectedFormat = ref<LabelFormat>('thermal_58');
const reverseOrder = ref(true);
const expandPerBox = ref(false);

const payload = ref<LabelPrintPayload | null>(null);
const loading = ref(true);

const formatOptions: SelectOption<LabelFormat>[] = [
    { label: 'Thermal 58mm (Roll)', value: 'thermal_58' },
    { label: 'Thermal 80mm (Roll)', value: 'thermal_80' },
    { label: 'Stiker 50×30mm', value: 'sticker_50x30' },
    { label: 'Stiker 70×50mm', value: 'sticker_70x50' },
    { label: 'Grid A4 (3 Kolom HVS / Tom & Jerry)', value: 'a4_grid' },
];

const zoneOptions = computed<SelectOption<string>[]>(() => [
    { label: 'Semua Zona', value: 'all' },
    ...(payload.value?.print_data?.zones ?? []).map((z) => ({
        label: `${z.zone_code} — ${z.courier_name} (${z.total_stops} titik / ${z.total_boxes} kotak)`,
        value: String(z.id),
    })),
]);

const gridClasses = computed(() => {
    if (selectedFormat.value === 'a4_grid') {
        return 'grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 print:grid-cols-3 print:gap-2';
    }

    return 'flex flex-wrap gap-3 print:flex-col print:gap-2';
});

async function load(): Promise<void> {
    loading.value = true;

    try {
        const res = await api.fetchLabels({
            date: selectedDate.value,
            time_slot_id: selectedSlotId.value,
            zone_id: selectedZoneId.value,
            reverse_order: reverseOrder.value,
            expand_per_box: expandPerBox.value,
        });

        payload.value = res.data;

        if (!selectedSlotId.value && res.data.selected_time_slot_id) {
            selectedSlotId.value = res.data.selected_time_slot_id;
        }

        if (res.data.print_data?.default_format) {
            selectedFormat.value = res.data.print_data.default_format;
        }
    } finally {
        loading.value = false;
    }
}

onMounted(load);
watch(
    [selectedDate, selectedZoneId, reverseOrder, expandPerBox],
    () => void load(),
);

function selectSlot(slotId: number): void {
    selectedSlotId.value = slotId;
    selectedZoneId.value = 'all';
    void load();
}

function handlePrint(): void {
    window.print();
}
</script>

<template>
    <AppLayout>
        <Head title="Cetak Stiker Label" />

        <div class="flex flex-col gap-5">
            <AppPageHeader
                title="Cetak Stiker Label Sinkron Rute"
                subtitle="Kode Time Slot, Zona, Kurir & Nomor Urut tercetak otomatis agar susun tas cepat"
                class="no-print"
            >
                <template #actions>
                    <Button
                        v-if="
                            payload?.print_data?.is_printable &&
                            payload.print_data.labels.length > 0
                        "
                        type="button"
                        size="sm"
                        @click="handlePrint"
                    >
                        <Printer class="size-4" />
                        <span
                            >Cetak
                            {{ payload.print_data.labels.length }} Stiker</span
                        >
                    </Button>
                </template>
            </AppPageHeader>

            <div
                class="no-print flex flex-col gap-4 rounded-2xl border border-border bg-white p-4"
            >
                <div
                    class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between"
                >
                    <div class="w-full sm:w-48">
                        <AppInput
                            v-model="selectedDate"
                            type="date"
                            label="Tanggal Kirim"
                        />
                    </div>

                    <div class="flex flex-1 flex-col gap-1.5">
                        <span class="text-xs font-medium text-muted-foreground"
                            >Pilih Kloter</span
                        >
                        <div class="flex flex-wrap gap-2">
                            <button
                                v-for="slot in payload?.available_time_slots ??
                                []"
                                :key="slot.id"
                                type="button"
                                class="cursor-pointer rounded-xl border px-3.5 py-2 text-xs font-semibold transition-all"
                                :class="
                                    selectedSlotId === slot.id
                                        ? 'border-primary bg-primary text-white'
                                        : 'border-border bg-secondary text-foreground hover:bg-primary-soft hover:text-primary-dark'
                                "
                                @click="selectSlot(slot.id)"
                            >
                                {{ slot.code }} ({{ slot.start_time }}–{{
                                    slot.end_time
                                }})
                            </button>
                        </div>
                    </div>
                </div>

                <div class="grid gap-3 sm:grid-cols-2">
                    <AppDropdown
                        v-model="selectedFormat"
                        label="Format Printer / Kertas"
                        :options="formatOptions"
                    />
                    <AppDropdown
                        v-model="selectedZoneId"
                        label="Filter Zona"
                        :options="zoneOptions"
                    />
                </div>

                <div class="grid gap-3 sm:grid-cols-2">
                    <AppSwitch
                        v-model="reverseOrder"
                        label="Urutan Packing Terbalik (#N → #01)"
                        description="Cetak dari rute terjauh dulu agar mudah langsung ditumpuk di dasar tas kurir."
                    />
                    <AppSwitch
                        v-model="expandPerBox"
                        label="Cetak 1 Stiker per Kotak (Kotak 1/2, 2/2)"
                        description="Aktifkan jika pelanggan dengan >1 kotak butuh stiker di tiap kotak."
                    />
                </div>
            </div>

            <LabelsSkeleton v-if="loading" class="no-print" />

            <AppEmptyState
                v-else-if="!payload?.print_data?.is_printable"
                :icon="Lock"
                title="Rute Belum Dikunci"
                description="Stiker label sinkron rute hanya dapat dicetak setelah Admin menjalankan Auto-Zoning dan mengklik Kunci Rute."
                class="no-print"
            >
                <template #action>
                    <Button as-child>
                        <Link :href="dispatchIndex.url()">
                            <RouteIcon class="size-4" />
                            <span>Buka Halaman Auto-Zoning & Rute</span>
                        </Link>
                    </Button>
                </template>
            </AppEmptyState>

            <template v-else>
                <div class="no-print flex flex-wrap items-center gap-2">
                    <Badge variant="success">Rute Terkunci</Badge>
                    <Badge variant="brandSoft">
                        {{ payload.print_data.labels.length }} Stiker Siap Cetak
                    </Badge>
                    <Badge variant="outline">
                        Urutan:
                        {{
                            reverseOrder
                                ? '#N → #01 (Packing Dasar ke Atas)'
                                : '#01 → #N'
                        }}
                    </Badge>
                </div>

                <div :class="gridClasses">
                    <StickerLabelItem
                        v-for="item in payload.print_data.labels"
                        :key="item.key"
                        :label="item"
                        :kitchen-name="payload.print_data.kitchen_name"
                        :format="selectedFormat"
                    />
                </div>
            </template>
        </div>
    </AppLayout>
</template>
