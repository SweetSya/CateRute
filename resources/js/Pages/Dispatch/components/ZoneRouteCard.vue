<script setup lang="ts">
import {
    AlertTriangle,
    ArrowDown,
    ArrowRightLeft,
    ArrowUp,
    ExternalLink,
    GripVertical,
    MapPin,
    Star,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import AppDropdown from '@/components/ui/AppDropdown.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import type { Delivery, DispatchZone, SelectOption, TeamMember } from '@/types';

const props = defineProps<{
    zone: DispatchZone;
    allZones: DispatchZone[];
    couriers: TeamMember[];
    locked: boolean;
    busy?: boolean;
}>();

const emit = defineEmits<{
    assignCourier: [zoneId: number, courierId: number | null];
    reorder: [zoneId: number, deliveryIds: number[]];
    moveDelivery: [deliveryId: number, targetZoneId: number];
}>();

const draggingId = ref<number | null>(null);
const movingDeliveryId = ref<number | null>(null);

const deliveries = computed<Delivery[]>(() => props.zone.deliveries ?? []);

const courierOptions = computed<SelectOption<number>[]>(() =>
    props.couriers.map((member) => ({
        label: member.courier_code
            ? `${member.courier_code} — ${member.name}`
            : member.name,
        value: member.id,
        description: member.role_label,
    })),
);

const otherZoneOptions = computed<SelectOption<number>[]>(() =>
    props.allZones
        .filter((z) => z.id !== props.zone.id)
        .map((z) => ({
            label: `${z.zone_code} (${z.total_stops} titik / ${z.total_boxes} kotak)`,
            value: z.id,
        })),
);

function handleCourierChange(val: number | number[] | null): void {
    const id = typeof val === 'number' ? val : null;
    emit('assignCourier', props.zone.id, id);
}

function moveStep(index: number, delta: number): void {
    if (props.locked || props.busy) {
        return;
    }

    const targetIdx = index + delta;

    if (targetIdx < 0 || targetIdx >= deliveries.value.length) {
        return;
    }

    const ids = deliveries.value.map((d) => d.id);
    const current = ids[index];
    const swap = ids[targetIdx];

    if (current === undefined || swap === undefined) {
        return;
    }

    ids[index] = swap;
    ids[targetIdx] = current;
    emit('reorder', props.zone.id, ids);
}

function handleDragStart(deliveryId: number): void {
    if (props.locked) {
        return;
    }

    draggingId.value = deliveryId;
}

function handleDrop(targetDeliveryId: number): void {
    if (
        props.locked ||
        draggingId.value === null ||
        draggingId.value === targetDeliveryId
    ) {
        draggingId.value = null;

        return;
    }

    const ids = deliveries.value.map((d) => d.id);
    const fromIdx = ids.indexOf(draggingId.value);
    const toIdx = ids.indexOf(targetDeliveryId);

    if (fromIdx !== -1 && toIdx !== -1) {
        const [moved] = ids.splice(fromIdx, 1);

        if (moved !== undefined) {
            ids.splice(toIdx, 0, moved);
            emit('reorder', props.zone.id, ids);
        }
    }

    draggingId.value = null;
}

function formatSeq(seq: number | null, fallbackIndex: number): string {
    return `#${String(seq ?? fallbackIndex + 1).padStart(2, '0')}`;
}
</script>

<template>
    <Card class="flex flex-col overflow-hidden">
        <CardHeader class="gap-3 border-b border-border bg-secondary/40 pb-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span
                        class="flex h-8 min-w-10 items-center justify-center rounded-xl bg-primary px-2.5 text-sm font-bold text-white"
                    >
                        {{ props.zone.zone_code }}
                    </span>
                    <div class="flex flex-col">
                        <span class="text-sm font-semibold text-foreground">
                            {{ props.zone.total_stops }} Titik ·
                            {{ props.zone.total_boxes }} Kotak
                        </span>
                        <span class="text-xs text-muted-foreground">
                            Est. {{ props.zone.estimated_distance_km ?? 0 }} km
                            (Haversine)
                            <span
                                v-if="props.zone.is_manually_adjusted"
                                class="ml-1 font-medium text-amber-700"
                            >
                                · Override Manual
                            </span>
                        </span>
                    </div>
                </div>

                <Badge :variant="props.zone.courier_id ? 'success' : 'warning'">
                    {{
                        props.zone.courier
                            ? props.zone.courier.courier_code ||
                              props.zone.courier.name
                            : 'Belum Ada Kurir'
                    }}
                </Badge>
            </div>

            <div class="flex flex-col gap-2 sm:flex-row sm:items-end">
                <div class="flex-1">
                    <AppDropdown
                        :model-value="props.zone.courier_id"
                        label="Tugaskan Kurir"
                        placeholder="Pilih kurir untuk zona ini..."
                        :options="courierOptions"
                        searchable
                        clearable
                        :disabled="props.busy"
                        @update:model-value="handleCourierChange"
                    />
                </div>
            </div>

            <div
                v-if="props.zone.preview_maps_urls.length > 0"
                class="flex flex-wrap gap-2"
            >
                <a
                    v-for="chunk in props.zone.preview_maps_urls"
                    :key="chunk.label"
                    :href="chunk.url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex h-9 items-center gap-1.5 rounded-xl border border-primary/25 bg-primary-soft px-3 text-xs font-semibold text-primary-dark transition-colors hover:bg-primary hover:text-white"
                >
                    <ExternalLink class="size-3.5" />
                    <span>{{ chunk.label }} (GMaps)</span>
                </a>
            </div>
        </CardHeader>

        <CardContent class="p-3">
            <div
                v-if="deliveries.length === 0"
                class="py-6 text-center text-xs text-muted-foreground"
            >
                Zona ini kosong.
            </div>

            <div v-else class="flex flex-col gap-2">
                <div
                    v-for="(item, index) in deliveries"
                    :key="item.id"
                    :draggable="!props.locked"
                    class="flex flex-col gap-2 rounded-xl border border-border bg-white p-3 transition-colors"
                    :class="
                        draggingId === item.id
                            ? 'border-primary bg-primary-soft/50 opacity-70'
                            : 'hover:border-primary/40'
                    "
                    @dragstart="handleDragStart(item.id)"
                    @dragover.prevent
                    @drop="handleDrop(item.id)"
                    @dragend="draggingId = null"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex min-w-0 items-start gap-2.5">
                            <div
                                class="flex shrink-0 items-center gap-1 pt-0.5"
                            >
                                <GripVertical
                                    v-if="!props.locked"
                                    class="hidden size-4 cursor-grab text-muted-foreground sm:block"
                                />
                                <span
                                    class="inline-flex h-6 min-w-8 items-center justify-center rounded-lg bg-primary-soft px-1.5 font-mono text-xs font-bold text-primary-dark"
                                >
                                    {{ formatSeq(item.sequence_number, index) }}
                                </span>
                            </div>

                            <div class="min-w-0">
                                <div
                                    class="flex flex-wrap items-center gap-1.5"
                                >
                                    <Star
                                        v-if="item.is_vip"
                                        class="size-3.5 shrink-0 fill-amber-400 text-amber-500"
                                    />
                                    <span
                                        class="truncate text-sm font-semibold text-foreground"
                                    >
                                        {{ item.customer_name_snapshot }}
                                    </span>
                                    <Badge
                                        variant="secondary"
                                        class="text-[10px]"
                                    >
                                        {{ item.portions }} kotak
                                    </Badge>
                                    <span
                                        v-if="
                                            item.distance_from_prev_km !== null
                                        "
                                        class="text-[11px] text-muted-foreground"
                                    >
                                        +{{ item.distance_from_prev_km }} km
                                    </span>
                                </div>

                                <p
                                    class="mt-0.5 flex items-center gap-1 truncate text-xs text-muted-foreground"
                                >
                                    <MapPin
                                        class="size-3 shrink-0 text-primary"
                                    />
                                    <span class="truncate">
                                        {{
                                            item.short_address_snapshot ||
                                            item.address_snapshot
                                        }}
                                    </span>
                                </p>

                                <div
                                    v-if="!item.is_standard_menu"
                                    class="mt-1 flex flex-wrap gap-1"
                                >
                                    <Badge
                                        v-for="tag in item.dietary_tags_snapshot"
                                        :key="tag"
                                        variant="destructive"
                                        class="text-[10px]"
                                    >
                                        <AlertTriangle class="size-2.5" />
                                        <span>{{ tag }}</span>
                                    </Badge>
                                    <Badge
                                        v-if="item.dietary_notes_snapshot"
                                        variant="warning"
                                        class="text-[10px]"
                                    >
                                        {{ item.dietary_notes_snapshot }}
                                    </Badge>
                                </div>
                            </div>
                        </div>

                        <div
                            v-if="!props.locked"
                            class="flex shrink-0 items-center gap-1"
                        >
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                class="size-7"
                                :disabled="index === 0 || props.busy"
                                title="Naikkan urutan"
                                @click="moveStep(index, -1)"
                            >
                                <ArrowUp class="size-3.5" />
                            </Button>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                class="size-7"
                                :disabled="
                                    index === deliveries.length - 1 ||
                                    props.busy
                                "
                                title="Turunkan urutan"
                                @click="moveStep(index, 1)"
                            >
                                <ArrowDown class="size-3.5" />
                            </Button>
                            <Button
                                v-if="otherZoneOptions.length > 0"
                                type="button"
                                variant="ghost"
                                size="icon"
                                class="size-7"
                                title="Pindah ke zona lain"
                                @click="
                                    movingDeliveryId =
                                        movingDeliveryId === item.id
                                            ? null
                                            : item.id
                                "
                            >
                                <ArrowRightLeft class="size-3.5 text-primary" />
                            </Button>
                        </div>
                    </div>

                    <div
                        v-if="
                            !props.locked &&
                            movingDeliveryId === item.id &&
                            otherZoneOptions.length > 0
                        "
                        class="flex items-center gap-2 border-t border-border pt-2"
                    >
                        <div class="flex-1">
                            <AppDropdown
                                :model-value="null"
                                placeholder="Pilih zona tujuan..."
                                :options="otherZoneOptions"
                                @update:model-value="
                                    (val) => {
                                        if (typeof val === 'number') {
                                            movingDeliveryId = null;
                                            emit('moveDelivery', item.id, val);
                                        }
                                    }
                                "
                            />
                        </div>
                    </div>
                </div>
            </div>
        </CardContent>
    </Card>
</template>
