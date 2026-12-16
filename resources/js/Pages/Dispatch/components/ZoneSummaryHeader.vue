<script setup lang="ts">
import { Lock, LockOpen, Sparkles } from 'lucide-vue-next';
import { computed } from 'vue';
import AppInput from '@/components/ui/AppInput.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import type { DispatchBatch, TimeSlot } from '@/types';

const props = defineProps<{
    date: string;
    selectedSlotId?: number;
    availableSlots: TimeSlot[];
    batch: DispatchBatch | null;
    busy?: boolean;
}>();

const emit = defineEmits<{
    'update:date': [value: string];
    selectSlot: [slotId: number];
    generate: [];
    lock: [];
    unlock: [];
}>();

const isLocked = computed(
    () =>
        props.batch?.status === 'locked' ||
        props.batch?.status === 'in_progress' ||
        props.batch?.status === 'completed',
);

const canGenerate = computed(
    () =>
        Boolean(props.selectedSlotId) &&
        !isLocked.value &&
        (props.batch?.total_stops ?? 0) > 0,
);

const canLock = computed(
    () =>
        props.batch?.status === 'zoned' && (props.batch?.total_zones ?? 0) > 0,
);

const canUnlock = computed(() => props.batch?.status === 'locked');
</script>

<template>
    <div
        class="flex flex-col gap-4 rounded-2xl border border-border bg-white p-4"
    >
        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between"
        >
            <div class="w-full sm:w-48">
                <AppInput
                    :model-value="props.date"
                    type="date"
                    label="Tanggal Kirim"
                    @update:model-value="
                        (val) => emit('update:date', String(val ?? ''))
                    "
                />
            </div>

            <div class="flex flex-1 flex-col gap-1.5">
                <span class="text-xs font-medium text-muted-foreground"
                    >Pilih Kloter (Time Slot)</span
                >
                <div class="flex flex-wrap gap-2">
                    <button
                        v-for="slot in props.availableSlots"
                        :key="slot.id"
                        type="button"
                        class="cursor-pointer rounded-xl border px-3.5 py-2 text-xs font-semibold transition-all"
                        :class="
                            props.selectedSlotId === slot.id
                                ? 'border-primary bg-primary text-white shadow-xs'
                                : 'border-border bg-secondary text-foreground hover:bg-primary-soft hover:text-primary-dark'
                        "
                        @click="emit('selectSlot', slot.id)"
                    >
                        {{ slot.code }} ({{ slot.start_time }}–{{
                            slot.end_time
                        }})
                    </button>
                </div>
            </div>
        </div>

        <div
            v-if="props.batch"
            class="flex flex-col gap-3 rounded-xl border border-border bg-secondary/60 p-3.5 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="flex flex-col gap-1">
                <div class="flex flex-wrap items-center gap-2">
                    <Badge
                        :variant="
                            isLocked
                                ? 'success'
                                : props.batch.status === 'zoned'
                                  ? 'warning'
                                  : 'secondary'
                        "
                    >
                        Status: {{ props.batch.status }}
                    </Badge>
                    <Badge variant="brandSoft">
                        {{ props.batch.total_stops }} titik ·
                        {{ props.batch.total_boxes }} kotak
                    </Badge>
                    <Badge v-if="props.batch.total_zones > 0" variant="outline">
                        {{ props.batch.total_zones }} Zona → Butuh
                        {{ props.batch.total_zones }} Kurir
                    </Badge>
                </div>
                <p class="text-xs text-muted-foreground">
                    Kapasitas klaster: maks.
                    {{ props.batch.max_boxes_per_zone }} kotak /
                    {{ props.batch.max_stops_per_zone }} titik / radius
                    {{ props.batch.max_cluster_radius_km }} km.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <Button
                    v-if="canGenerate"
                    type="button"
                    size="sm"
                    :variant="
                        props.batch.status === 'zoned' ? 'outline' : 'default'
                    "
                    :disabled="props.busy"
                    @click="emit('generate')"
                >
                    <Sparkles class="size-4" />
                    <span>
                        {{
                            props.batch.status === 'zoned'
                                ? 'Generate Ulang Zona'
                                : 'Generate Zona & Rute'
                        }}
                    </span>
                </Button>

                <Button
                    v-if="canLock"
                    type="button"
                    size="sm"
                    :disabled="props.busy"
                    @click="emit('lock')"
                >
                    <Lock class="size-4" />
                    <span>Kunci Rute</span>
                </Button>

                <Button
                    v-if="canUnlock"
                    type="button"
                    size="sm"
                    variant="outline"
                    :disabled="props.busy"
                    @click="emit('unlock')"
                >
                    <LockOpen class="size-4" />
                    <span>Buka Kunci</span>
                </Button>
            </div>
        </div>
    </div>
</template>
