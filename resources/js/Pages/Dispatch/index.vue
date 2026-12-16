<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Route as RouteIcon, Sparkles } from 'lucide-vue-next';
import { computed, onMounted, ref, watch } from 'vue';
import AppConfirmDialog from '@/components/ui/AppConfirmDialog.vue';
import AppEmptyState from '@/components/ui/AppEmptyState.vue';
import AppPageHeader from '@/components/ui/AppPageHeader.vue';
import { Button } from '@/components/ui/button';
import { useConfirm } from '@/composables/useConfirm';
import AppLayout from '@/layouts/AppLayout.vue';
import { useDispatchApi } from '@/Pages/Dispatch/api';
import ZoneRouteCard from '@/Pages/Dispatch/components/ZoneRouteCard.vue';
import ZoneSummaryHeader from '@/Pages/Dispatch/components/ZoneSummaryHeader.vue';
import DispatchSkeleton from '@/Pages/Dispatch/skeletons.vue';
import type { DispatchBatch, TeamMember, TimeSlot } from '@/types';

const api = useDispatchApi();
const confirmDialog = useConfirm();

const todayIso = new Date().toISOString().slice(0, 10);

const selectedDate = ref(todayIso);
const selectedSlotId = ref<number | undefined>(undefined);
const availableSlots = ref<TimeSlot[]>([]);
const availableCouriers = ref<TeamMember[]>([]);
const batch = ref<DispatchBatch | null>(null);
const loading = ref(true);

const isLocked = computed(
    () =>
        batch.value?.status === 'locked' ||
        batch.value?.status === 'in_progress' ||
        batch.value?.status === 'completed',
);

async function load(): Promise<void> {
    loading.value = true;

    try {
        const res = await api.fetchDispatch({
            date: selectedDate.value,
            time_slot_id: selectedSlotId.value,
        });
        availableSlots.value = res.data.available_time_slots;
        availableCouriers.value = res.data.available_couriers;
        batch.value = res.data.batch;

        if (!selectedSlotId.value && res.data.batch) {
            selectedSlotId.value = res.data.batch.time_slot_id;
        }
    } finally {
        loading.value = false;
    }
}

onMounted(load);
watch(selectedDate, () => void load());

function selectSlot(slotId: number): void {
    selectedSlotId.value = slotId;
    void load();
}

async function handleGenerate(): Promise<void> {
    if (!selectedSlotId.value) {
        return;
    }

    const res = await api.generate({
        date: selectedDate.value,
        time_slot_id: selectedSlotId.value,
    });
    batch.value = res.data;
}

async function handleAssignCourier(
    zoneId: number,
    courierId: number | null,
): Promise<void> {
    const res = await api.assignCourier(zoneId, courierId);
    batch.value = res.data;
}

async function handleReorder(
    zoneId: number,
    deliveryIds: number[],
): Promise<void> {
    const res = await api.reorderZone(zoneId, deliveryIds);
    batch.value = res.data;
}

async function handleMoveDelivery(
    deliveryId: number,
    targetZoneId: number,
): Promise<void> {
    const res = await api.moveDelivery(deliveryId, targetZoneId);
    batch.value = res.data;
}

function askLock(): void {
    if (!batch.value) {
        return;
    }

    const batchId = batch.value.id;

    confirmDialog.ask(
        {
            title: 'Kunci Rute Kloter Ini?',
            description:
                'Setelah dikunci, nomor urut final (#01..#N) siap dicetak pada stiker label dan langsung muncul di HP kurir yang ditugaskan.',
            confirmText: 'Kunci Rute Sekarang',
        },
        async () => {
            const res = await api.lockBatch(batchId);
            batch.value = res.data;
        },
    );
}

async function handleUnlock(): Promise<void> {
    if (!batch.value) {
        return;
    }

    const res = await api.unlockBatch(batch.value.id);
    batch.value = res.data;
}
</script>

<template>
    <AppLayout>
        <Head title="Auto-Zoning & Optimasi Rute" />

        <div class="flex flex-col gap-5">
            <AppPageHeader
                title="Auto-Zoning & Optimasi Rute"
                subtitle="Klasterisasi Haversine otomatis, penugasan kurir, drag-and-drop override, preview Google Maps, dan kunci rute"
            />

            <ZoneSummaryHeader
                v-model:date="selectedDate"
                :selected-slot-id="selectedSlotId"
                :available-slots="availableSlots"
                :batch="batch"
                :busy="api.loading.value"
                @select-slot="selectSlot"
                @generate="handleGenerate"
                @lock="askLock"
                @unlock="handleUnlock"
            />

            <DispatchSkeleton v-if="loading" />

            <AppEmptyState
                v-else-if="!batch || batch.total_stops === 0"
                :icon="RouteIcon"
                title="Belum Ada Titik Pengiriman"
                description="Tidak ada langganan aktif atau order harian Confirmed pada tanggal & kloter ini."
            />

            <AppEmptyState
                v-else-if="(batch.zones?.length ?? 0) === 0"
                :icon="Sparkles"
                :title="`${batch.total_stops} Pesanan (${batch.total_boxes} Kotak) Siap Di-Zoning`"
                description="Klik tombol Generate Zona & Rute agar sistem otomatis mengelompokkan alamat menggunakan Haversine dan menentukan jumlah kurir optimal."
            >
                <template #action>
                    <Button
                        type="button"
                        :disabled="api.loading.value"
                        @click="handleGenerate"
                    >
                        <Sparkles class="size-4" />
                        <span>Generate Zona & Rute</span>
                    </Button>
                </template>
            </AppEmptyState>

            <div v-else class="grid gap-4 lg:grid-cols-2">
                <ZoneRouteCard
                    v-for="zone in batch.zones"
                    :key="zone.id"
                    :zone="zone"
                    :all-zones="batch.zones ?? []"
                    :couriers="availableCouriers"
                    :locked="isLocked"
                    :busy="api.loading.value"
                    @assign-courier="handleAssignCourier"
                    @reorder="handleReorder"
                    @move-delivery="handleMoveDelivery"
                />
            </div>
        </div>

        <AppConfirmDialog
            v-model:open="confirmDialog.isOpen.value"
            :title="confirmDialog.options.value.title"
            :description="confirmDialog.options.value.description"
            :confirm-text="confirmDialog.options.value.confirmText"
            :loading="confirmDialog.loading.value"
            @confirm="confirmDialog.confirm"
            @cancel="confirmDialog.cancel"
        />
    </AppLayout>
</template>
