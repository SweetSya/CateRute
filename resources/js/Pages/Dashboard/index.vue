<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    Bike,
    CheckCircle2,
    ChefHat,
    Package,
    Printer,
    RefreshCw,
    Route as RouteIcon,
} from 'lucide-vue-next';
import { onMounted, ref, watch } from 'vue';
import AppEmptyState from '@/components/ui/AppEmptyState.vue';
import AppInput from '@/components/ui/AppInput.vue';
import AppPageHeader from '@/components/ui/AppPageHeader.vue';
import AppStatCard from '@/components/ui/AppStatCard.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { useKitchen } from '@/composables/useKitchen';
import AppLayout from '@/layouts/AppLayout.vue';
import { useDashboardApi } from '@/Pages/Dashboard/api';
import type { DashboardOverview } from '@/Pages/Dashboard/api';
import DashboardSkeleton from '@/Pages/Dashboard/skeletons.vue';
import { index as dispatchIndex } from '@/routes/dispatch';
import { index as kitchenSheetIndex } from '@/routes/kitchen-sheet';
import { index as labelsIndex } from '@/routes/labels';

const api = useDashboardApi();
const { kitchen, user } = useKitchen();

const todayIso = new Date().toISOString().slice(0, 10);
const selectedDate = ref(todayIso);
const loading = ref(true);
const overview = ref<DashboardOverview | null>(null);

async function load(): Promise<void> {
    loading.value = true;

    try {
        const res = await api.fetchOverview(selectedDate.value);
        overview.value = res.data;
    } finally {
        loading.value = false;
    }
}

onMounted(load);
watch(selectedDate, () => void load());
</script>

<template>
    <AppLayout>
        <Head title="Beranda" />

        <div class="flex flex-col gap-5">
            <AppPageHeader
                :title="`Halo, ${user?.name ?? 'Admin'}`"
                :subtitle="`Monitoring operasional harian ${kitchen?.name ?? 'dapur Anda'}`"
            >
                <template #actions>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        :disabled="loading"
                        @click="load"
                    >
                        <RefreshCw
                            class="size-4"
                            :class="loading ? 'animate-spin' : ''"
                        />
                        <span>Refresh</span>
                    </Button>
                    <Button as-child variant="outline" size="sm">
                        <Link :href="kitchenSheetIndex.url()">
                            <ChefHat class="size-4" />
                            <span>Kitchen Sheet</span>
                        </Link>
                    </Button>
                    <Button as-child size="sm">
                        <Link :href="dispatchIndex.url()">
                            <RouteIcon class="size-4" />
                            <span>Auto-Zoning</span>
                        </Link>
                    </Button>
                </template>
            </AppPageHeader>

            <div
                class="flex flex-wrap items-end justify-between gap-3 rounded-2xl border border-border bg-white p-4"
            >
                <div class="w-full sm:w-48">
                    <AppInput
                        v-model="selectedDate"
                        type="date"
                        label="Tanggal Monitoring"
                    />
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <Badge v-if="kitchen" variant="brandSoft">
                        Mode: {{ kitchen.order_mode_label }}
                    </Badge>
                    <Button as-child variant="outline" size="sm">
                        <Link :href="labelsIndex.url()">
                            <Printer class="size-3.5" />
                            <span>Cetak Label</span>
                        </Link>
                    </Button>
                </div>
            </div>

            <DashboardSkeleton v-if="loading" />

            <template v-else-if="overview">
                <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                    <AppStatCard
                        label="Total Kotak Hari Ini"
                        :value="overview.metrics.total_boxes"
                        :hint="`${overview.metrics.total_stops} titik antar`"
                        :icon="Package"
                        accent="brand"
                    />
                    <AppStatCard
                        label="Terkirim"
                        :value="`${overview.metrics.delivered_stops} / ${overview.metrics.total_stops}`"
                        :hint="
                            overview.metrics.total_stops > 0
                                ? `${Math.round((overview.metrics.delivered_stops / overview.metrics.total_stops) * 100)}% selesai`
                                : 'Belum ada pengiriman'
                        "
                        :icon="CheckCircle2"
                        accent="success"
                    />
                    <AppStatCard
                        label="Zona & Kurir Aktif"
                        :value="`${overview.metrics.total_zones} Zona`"
                        :hint="`${overview.metrics.active_couriers} kurir ditugaskan`"
                        :icon="Bike"
                        accent="warning"
                    />
                    <AppStatCard
                        label="Pelanggan Aktif"
                        :value="overview.metrics.active_customers"
                        :hint="`${overview.metrics.active_subscriptions} langganan · ${overview.metrics.confirmed_daily_orders} PO hari ini`"
                        :icon="ChefHat"
                        accent="neutral"
                    />
                </div>

                <AppEmptyState
                    v-if="overview.batches.length === 0"
                    :icon="RouteIcon"
                    title="Belum Ada Kloter Berjalan Hari Ini"
                    description="Buka Kitchen Sheet atau Auto-Zoning & Rute untuk menyinkronkan pesanan hari ini."
                >
                    <template #action>
                        <Button as-child>
                            <Link :href="dispatchIndex.url()">
                                <RouteIcon class="size-4" />
                                <span>Mulai Dispatch Hari Ini</span>
                            </Link>
                        </Button>
                    </template>
                </AppEmptyState>

                <div v-else class="grid gap-4 lg:grid-cols-2">
                    <Card v-for="batch in overview.batches" :key="batch.id">
                        <CardHeader class="pb-3">
                            <div
                                class="flex items-center justify-between gap-2"
                            >
                                <div>
                                    <CardTitle class="flex items-center gap-2">
                                        <Badge variant="default">{{
                                            batch.time_slot_code
                                        }}</Badge>
                                        <span>{{ batch.time_slot_name }}</span>
                                    </CardTitle>
                                    <CardDescription class="mt-1">
                                        {{ batch.time_range }} ·
                                        {{ batch.total_boxes }} kotak ·
                                        {{ batch.delivered_stops }}/{{
                                            batch.total_stops
                                        }}
                                        terkirim
                                    </CardDescription>
                                </div>
                                <Badge
                                    :variant="
                                        batch.status === 'completed'
                                            ? 'success'
                                            : batch.status === 'locked' ||
                                                batch.status === 'in_progress'
                                              ? 'brandSoft'
                                              : 'secondary'
                                    "
                                >
                                    {{ batch.status }}
                                </Badge>
                            </div>
                        </CardHeader>

                        <CardContent class="flex flex-col gap-3">
                            <div
                                class="h-2 w-full overflow-hidden rounded-full bg-muted"
                            >
                                <div
                                    class="h-full rounded-full bg-primary transition-all"
                                    :style="{
                                        width: `${batch.progress_percent}%`,
                                    }"
                                />
                            </div>

                            <div
                                v-if="batch.zones.length === 0"
                                class="rounded-xl border border-dashed border-border p-3 text-center text-xs text-muted-foreground"
                            >
                                Belum di-zoning. Buka menu Auto-Zoning untuk
                                membentuk zona.
                            </div>

                            <div v-else class="flex flex-col gap-2">
                                <div
                                    v-for="zone in batch.zones"
                                    :key="zone.id"
                                    class="flex flex-col gap-1.5 rounded-xl border border-border bg-secondary/50 p-3"
                                >
                                    <div
                                        class="flex items-center justify-between gap-2 text-xs"
                                    >
                                        <span
                                            class="font-semibold text-foreground"
                                        >
                                            {{ zone.zone_code }} —
                                            {{
                                                zone.courier_code ||
                                                zone.courier_name
                                            }}
                                        </span>
                                        <span
                                            class="font-bold text-primary-dark"
                                        >
                                            {{ zone.delivered_stops }}/{{
                                                zone.total_stops
                                            }}
                                            terkirim
                                        </span>
                                    </div>
                                    <div
                                        class="h-1.5 w-full overflow-hidden rounded-full bg-white"
                                    >
                                        <div
                                            class="h-full rounded-full transition-all"
                                            :class="
                                                zone.status === 'completed'
                                                    ? 'bg-emerald-600'
                                                    : 'bg-primary'
                                            "
                                            :style="{
                                                width: `${zone.progress_percent}%`,
                                            }"
                                        />
                                    </div>
                                </div>
                            </div>
                        </CardContent>
                    </Card>
                </div>
            </template>
        </div>
    </AppLayout>
</template>
