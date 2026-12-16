<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import {
    AlertTriangle,
    CheckCircle2,
    ChefHat,
    Package,
    Printer,
    RefreshCw,
    Users,
} from 'lucide-vue-next';
import { onMounted, ref, watch } from 'vue';
import AppEmptyState from '@/components/ui/AppEmptyState.vue';
import AppInput from '@/components/ui/AppInput.vue';
import AppPageHeader from '@/components/ui/AppPageHeader.vue';
import AppStatCard from '@/components/ui/AppStatCard.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/AppLayout.vue';
import { useKitchenSheetApi } from '@/Pages/KitchenSheet/api';
import type { KitchenSheetData } from '@/Pages/KitchenSheet/api';
import DietaryAlertList from '@/Pages/KitchenSheet/components/DietaryAlertList.vue';
import PortionBreakdownCard from '@/Pages/KitchenSheet/components/PortionBreakdownCard.vue';
import KitchenSheetSkeleton from '@/Pages/KitchenSheet/skeletons.vue';
import type { TimeSlot } from '@/types';

const api = useKitchenSheetApi();
const todayIso = new Date().toISOString().slice(0, 10);

const selectedDate = ref(todayIso);
const selectedSlotId = ref<number | undefined>(undefined);
const availableSlots = ref<TimeSlot[]>([]);
const sheet = ref<KitchenSheetData | null>(null);
const loading = ref(true);

async function load(): Promise<void> {
    loading.value = true;

    try {
        const res = await api.fetchSheet({
            date: selectedDate.value,
            time_slot_id: selectedSlotId.value,
        });

        availableSlots.value = res.data.available_time_slots;
        sheet.value = res.data.sheet;

        if (!selectedSlotId.value && res.data.sheet) {
            selectedSlotId.value = res.data.sheet.batch.time_slot_id;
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

function handlePrint(): void {
    window.print();
}
</script>

<template>
    <AppLayout>
        <Head title="Kitchen Sheet" />

        <div class="flex flex-col gap-5">
            <AppPageHeader
                title="Kitchen Sheet"
                subtitle="Rekap produksi dapur harian otomatis per Time Slot (gabungan Langganan & Order Harian)"
            >
                <template #actions>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        class="no-print"
                        :disabled="loading"
                        @click="load"
                    >
                        <RefreshCw
                            class="size-4"
                            :class="loading ? 'animate-spin' : ''"
                        />
                        <span>Sync Pesanan</span>
                    </Button>
                    <Button
                        v-if="sheet && sheet.summary.total_portions > 0"
                        type="button"
                        size="sm"
                        class="no-print"
                        @click="handlePrint"
                    >
                        <Printer class="size-4" />
                        <span>Cetak Rekap</span>
                    </Button>
                </template>
            </AppPageHeader>

            <div
                class="no-print flex flex-col gap-3 rounded-2xl border border-border bg-white p-4 sm:flex-row sm:items-end sm:justify-between"
            >
                <div class="w-full sm:w-52">
                    <AppInput
                        v-model="selectedDate"
                        type="date"
                        label="Tanggal Produksi"
                    />
                </div>

                <div class="flex flex-1 flex-col gap-1.5">
                    <span class="text-xs font-medium text-muted-foreground"
                        >Pilih Kloter (Time Slot)</span
                    >
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="slot in availableSlots"
                            :key="slot.id"
                            type="button"
                            class="cursor-pointer rounded-xl border px-3.5 py-2 text-xs font-semibold transition-all"
                            :class="
                                selectedSlotId === slot.id
                                    ? 'border-primary bg-primary text-white shadow-xs'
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

            <KitchenSheetSkeleton v-if="loading" />

            <AppEmptyState
                v-else-if="availableSlots.length === 0"
                :icon="ChefHat"
                title="Belum Ada Time Slot Aktif"
                description="Tambahkan minimal 1 Time Slot di menu Pengaturan Dapur terlebih dahulu."
            />

            <AppEmptyState
                v-else-if="!sheet || sheet.summary.total_portions === 0"
                :icon="ChefHat"
                title="Belum Ada Pesanan pada Kloter Ini"
                description="Tidak ada langganan aktif atau order harian berstatus Confirmed untuk tanggal dan kloter yang dipilih."
            />

            <template v-else>
                <div class="flex flex-wrap items-center gap-2">
                    <Badge variant="brandSoft" class="text-xs">
                        {{ sheet.batch.time_slot_code }} ·
                        {{ sheet.batch.time_range }}
                    </Badge>
                    <Badge variant="outline" class="text-xs">
                        Batch Status: {{ sheet.batch.status }}
                    </Badge>
                    <Badge variant="secondary" class="text-xs">
                        Langganan:
                        {{ sheet.summary.subscription_portions }} kotak · Order
                        Harian: {{ sheet.summary.daily_order_portions }} kotak
                    </Badge>
                </div>

                <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                    <AppStatCard
                        label="Total Masak"
                        :value="`${sheet.summary.total_portions} kotak`"
                        :icon="Package"
                        accent="brand"
                    />
                    <AppStatCard
                        label="Menu Standar"
                        :value="`${sheet.summary.standard_portions} kotak`"
                        :icon="CheckCircle2"
                        accent="success"
                    />
                    <AppStatCard
                        label="Modifikasi / Alergi"
                        :value="`${sheet.summary.modified_portions} kotak`"
                        :icon="AlertTriangle"
                        accent="warning"
                    />
                    <AppStatCard
                        label="Total Titik Antar"
                        :value="sheet.summary.total_stops"
                        :icon="Users"
                        accent="neutral"
                    />
                </div>

                <div class="grid gap-4 lg:grid-cols-2">
                    <PortionBreakdownCard
                        :menus="sheet.by_menu"
                        :dietary-summary="sheet.by_dietary_tag"
                    />
                    <DietaryAlertList :items="sheet.special_items" />
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle
                            >Daftar Lengkap Pesanan Kloter ({{
                                sheet.all_items.length
                            }}
                            titik)</CardTitle
                        >
                    </CardHeader>
                    <CardContent>
                        <div class="divide-y divide-border">
                            <div
                                v-for="item in sheet.all_items"
                                :key="item.id"
                                class="flex flex-wrap items-center justify-between gap-2 py-3 text-sm"
                            >
                                <div class="flex flex-col gap-0.5">
                                    <div class="flex items-center gap-2">
                                        <span
                                            class="font-semibold text-foreground"
                                            >{{ item.customer_name }}</span
                                        >
                                        <Badge
                                            variant="outline"
                                            class="text-[10px]"
                                        >
                                            {{
                                                item.source_type ===
                                                'subscription'
                                                    ? 'Langganan'
                                                    : 'Order Harian'
                                            }}
                                        </Badge>
                                    </div>
                                    <div
                                        class="flex flex-wrap items-center gap-1.5 text-xs text-muted-foreground"
                                    >
                                        <span v-if="item.menu_name">{{
                                            item.menu_name
                                        }}</span>
                                        <span
                                            v-if="item.is_standard_menu"
                                            class="font-medium text-emerald-700"
                                        >
                                            Standar
                                        </span>
                                        <template v-else>
                                            <Badge
                                                v-for="tag in item.dietary_tags"
                                                :key="tag"
                                                variant="destructive"
                                                class="text-[10px]"
                                            >
                                                {{ tag }}
                                            </Badge>
                                            <span
                                                v-if="item.dietary_notes"
                                                class="font-medium text-amber-700"
                                            >
                                                ({{ item.dietary_notes }})
                                            </span>
                                        </template>
                                    </div>
                                </div>

                                <Badge variant="brandSoft"
                                    >{{ item.portions }} kotak</Badge
                                >
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </template>
        </div>
    </AppLayout>
</template>
