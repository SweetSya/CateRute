<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Bike, CheckCircle2, RefreshCw, WifiOff } from 'lucide-vue-next';
import { computed, onMounted, ref } from 'vue';
import AppEmptyState from '@/components/ui/AppEmptyState.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useKitchen } from '@/composables/useKitchen';
import { useOfflineRouteCache } from '@/composables/useOfflineRouteCache';
import CourierLayout from '@/layouts/CourierLayout.vue';
import { useCourierApi } from '@/Pages/Courier/api';
import type {
    CourierAssignmentsPayload,
    CourierZoneAssignment,
} from '@/Pages/Courier/api';
import ActiveDeliveryCard from '@/Pages/Courier/components/ActiveDeliveryCard.vue';
import CourierSkeleton from '@/Pages/Courier/skeletons.vue';

const api = useCourierApi();
const { user, kitchen } = useKitchen();
const cache = useOfflineRouteCache<CourierAssignmentsPayload>();

const todayIso = new Date().toISOString().slice(0, 10);
const loading = ref(true);
const usingOfflineCache = ref(false);
const activeFilter = ref<'remaining' | 'delivered'>('remaining');
const data = ref<CourierAssignmentsPayload | null>(null);

async function load(): Promise<void> {
    loading.value = true;
    usingOfflineCache.value = false;

    try {
        const res = await api.fetchAssignments(todayIso);
        data.value = res.data;

        if (kitchen.value && user.value) {
            cache.save(kitchen.value.id, user.value.id, todayIso, res.data);
        }
    } catch {
        if (kitchen.value && user.value) {
            const cached = cache.load(
                kitchen.value.id,
                user.value.id,
                todayIso,
            );

            if (cached) {
                data.value = cached.data;
                usingOfflineCache.value = true;
            }
        }
    } finally {
        loading.value = false;
    }
}

onMounted(load);

const zones = computed<CourierZoneAssignment[]>(() => data.value?.zones ?? []);

function remainingDeliveries(zone: CourierZoneAssignment) {
    return (zone.deliveries ?? []).filter((d) => d.status !== 'delivered');
}

function completedDeliveries(zone: CourierZoneAssignment) {
    return (zone.deliveries ?? []).filter((d) => d.status === 'delivered');
}

async function handleMarkDelivered(
    deliveryId: number,
    notes: string,
): Promise<void> {
    await api.markDelivered(deliveryId, notes);
    await load();
}
</script>

<template>
    <CourierLayout>
        <Head title="Tugas Pengantaran" />

        <div class="flex flex-col gap-4">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h1 class="text-lg font-bold text-foreground">
                        Pengantaran Hari Ini
                    </h1>
                    <p class="text-xs text-muted-foreground">{{ todayIso }}</p>
                </div>

                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    :disabled="loading"
                    @click="load"
                >
                    <RefreshCw
                        class="size-3.5"
                        :class="loading ? 'animate-spin' : ''"
                    />
                    <span>Muat Ulang</span>
                </Button>
            </div>

            <div
                v-if="usingOfflineCache"
                class="flex items-center gap-2 rounded-xl border border-amber-300 bg-amber-50 px-3 py-2.5 text-xs font-medium text-amber-800"
            >
                <WifiOff class="size-4 shrink-0" />
                <span
                    >Sinyal lemah — menampilkan salinan rute tersimpan di
                    perangkat.</span
                >
            </div>

            <CourierSkeleton v-if="loading" />

            <AppEmptyState
                v-else-if="!data || data.is_standby || zones.length === 0"
                :icon="Bike"
                title="Status: Standby"
                description="Anda belum mendapat penugasan zona untuk hari ini. Daftar titik antar #01 s/d #N akan otomatis tampil setelah Admin mengunci rute."
            />

            <template v-else>
                <div class="grid grid-cols-2 gap-1.5 rounded-xl bg-muted p-1">
                    <button
                        type="button"
                        class="cursor-pointer rounded-lg py-2 text-xs font-semibold transition-all"
                        :class="
                            activeFilter === 'remaining'
                                ? 'bg-white text-primary shadow-2xs'
                                : 'text-muted-foreground'
                        "
                        @click="activeFilter = 'remaining'"
                    >
                        Belum Diantar
                    </button>
                    <button
                        type="button"
                        class="cursor-pointer rounded-lg py-2 text-xs font-semibold transition-all"
                        :class="
                            activeFilter === 'delivered'
                                ? 'bg-white text-emerald-700 shadow-2xs'
                                : 'text-muted-foreground'
                        "
                        @click="activeFilter = 'delivered'"
                    >
                        Sudah Terkirim
                    </button>
                </div>

                <div
                    v-for="zone in zones"
                    :key="zone.id"
                    class="flex flex-col gap-3"
                >
                    <div
                        class="rounded-2xl border border-border bg-white p-3.5 shadow-2xs"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <Badge variant="default">{{
                                    zone.time_slot_code
                                }}</Badge>
                                <Badge variant="brandSoft">{{
                                    zone.zone_code
                                }}</Badge>
                                <span class="text-xs text-muted-foreground">
                                    {{ zone.time_range }}
                                </span>
                            </div>
                            <span class="text-xs font-bold text-foreground">
                                {{ zone.delivered_stops }}/{{
                                    zone.total_stops
                                }}
                                selesai
                            </span>
                        </div>

                        <div
                            class="mt-2.5 h-2 w-full overflow-hidden rounded-full bg-muted"
                        >
                            <div
                                class="h-full rounded-full bg-primary transition-all duration-300"
                                :style="{
                                    width: `${zone.total_stops > 0 ? Math.round((zone.delivered_stops / zone.total_stops) * 100) : 0}%`,
                                }"
                            />
                        </div>
                    </div>

                    <template v-if="activeFilter === 'remaining'">
                        <div
                            v-if="remainingDeliveries(zone).length === 0"
                            class="flex flex-col items-center justify-center rounded-2xl border border-emerald-200 bg-emerald-50/70 p-6 text-center"
                        >
                            <CheckCircle2
                                class="mb-2 size-8 text-emerald-600"
                            />
                            <p class="text-sm font-bold text-emerald-800">
                                Semua Pesanan {{ zone.zone_code }} Terkirim!
                            </p>
                            <p class="mt-0.5 text-xs text-emerald-700">
                                Kerja bagus! Seluruh titik pada kloter ini sudah
                                diselesaikan.
                            </p>
                        </div>

                        <ActiveDeliveryCard
                            v-for="(delivery, idx) in remainingDeliveries(zone)"
                            :key="delivery.id"
                            :delivery="delivery"
                            :is-next-focus="idx === 0"
                            :busy="api.loading.value"
                            @deliver="handleMarkDelivered"
                        />
                    </template>

                    <template v-else>
                        <div
                            v-if="completedDeliveries(zone).length === 0"
                            class="rounded-2xl border border-dashed border-border bg-white p-6 text-center text-xs text-muted-foreground"
                        >
                            Belum ada titik yang selesai diantar.
                        </div>

                        <ActiveDeliveryCard
                            v-for="delivery in completedDeliveries(zone)"
                            :key="delivery.id"
                            :delivery="delivery"
                            :busy="api.loading.value"
                            @deliver="handleMarkDelivered"
                        />
                    </template>
                </div>
            </template>
        </div>
    </CourierLayout>
</template>
