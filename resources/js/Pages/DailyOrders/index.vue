<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ClipboardList, Plus } from 'lucide-vue-next';
import { computed, onMounted, ref, watch } from 'vue';
import AppConfirmDialog from '@/components/ui/AppConfirmDialog.vue';
import AppDropdown from '@/components/ui/AppDropdown.vue';
import AppEmptyState from '@/components/ui/AppEmptyState.vue';
import AppInput from '@/components/ui/AppInput.vue';
import AppPageHeader from '@/components/ui/AppPageHeader.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useConfirm } from '@/composables/useConfirm';
import { useKitchen } from '@/composables/useKitchen';
import AppLayout from '@/layouts/AppLayout.vue';
import { useDailyOrdersApi } from '@/Pages/DailyOrders/api';
import DailyOrderCard from '@/Pages/DailyOrders/components/DailyOrderCard.vue';
import DailyOrdersSkeleton from '@/Pages/DailyOrders/skeletons.vue';
import { create as createDailyOrderPage } from '@/routes/daily-orders';
import { index as subscriptionsIndex } from '@/routes/subscriptions';
import type { DailyOrder, SelectOption, TimeSlot } from '@/types';

const api = useDailyOrdersApi();
const confirmDialog = useConfirm();
const { supportsSubscriptions } = useKitchen();

const todayIso = new Date().toISOString().slice(0, 10);

const loadingList = ref(true);
const orders = ref<DailyOrder[]>([]);
const timeSlots = ref<TimeSlot[]>([]);

const orderDate = ref(todayIso);
const selectedSlotId = ref<string>('all');
const statusFilter = ref<string>('all');
const search = ref('');

const slotOptions = computed<SelectOption<string>[]>(() => [
    { label: 'Semua Kloter', value: 'all' },
    ...timeSlots.value.map((s) => ({
        label: `${s.code} (${s.start_time}–${s.end_time})`,
        value: String(s.id),
    })),
]);

const statusOptions: SelectOption<string>[] = [
    { label: 'Semua Status', value: 'all' },
    { label: 'Confirmed', value: 'confirmed' },
    { label: 'Pending', value: 'pending' },
    { label: 'Cancelled', value: 'cancelled' },
];

const confirmedBoxes = computed(() =>
    orders.value
        .filter((o) => o.status === 'confirmed')
        .reduce((sum, o) => sum + o.portions, 0),
);

let timer: ReturnType<typeof setTimeout> | null = null;

async function load(): Promise<void> {
    loadingList.value = true;

    try {
        const res = await api.fetchList({
            order_date: orderDate.value || undefined,
            time_slot_id:
                selectedSlotId.value === 'all'
                    ? undefined
                    : selectedSlotId.value,
            status:
                statusFilter.value === 'all' ? undefined : statusFilter.value,
            search: search.value.trim() || undefined,
            per_page: 50,
        });
        orders.value = res.data;
    } finally {
        loadingList.value = false;
    }
}

onMounted(async () => {
    const slotsRes = await api.fetchTimeSlots();
    timeSlots.value = slotsRes.data;
    await load();
});

watch([orderDate, selectedSlotId, statusFilter], () => void load());
watch(search, () => {
    if (timer) {
        clearTimeout(timer);
    }
    timer = setTimeout(() => void load(), 300);
});

function askDelete(order: DailyOrder): void {
    confirmDialog.ask(
        {
            title: `Hapus order ${order.order_number || ''}?`,
            description:
                'Order ini akan dihapus dari daftar pengiriman tanggal tersebut.',
            confirmText: 'Hapus',
            destructive: true,
        },
        async () => {
            await api.remove(order.id);
            await load();
        },
    );
}
</script>

<template>
    <AppLayout>
        <Head title="Order Harian" />

        <div class="flex flex-col gap-5">
            <AppPageHeader
                title="Order Harian (PO)"
                subtitle="Kelola pesanan harian / on-demand per tanggal & kloter antar"
            >
                <template #actions>
                    <Button
                        v-if="supportsSubscriptions"
                        as-child
                        variant="outline"
                        size="sm"
                    >
                        <Link :href="subscriptionsIndex.url()"
                            >Langganan Tetap</Link
                        >
                    </Button>
                    <Button as-child size="sm">
                        <Link :href="createDailyOrderPage.url()">
                            <Plus class="size-4" />
                            <span>Tambah Order</span>
                        </Link>
                    </Button>
                </template>
            </AppPageHeader>

            <div class="grid gap-3 sm:grid-cols-4">
                <AppInput v-model="orderDate" type="date" label="Tanggal" />
                <AppDropdown
                    v-model="selectedSlotId"
                    label="Kloter"
                    :options="slotOptions"
                />
                <AppDropdown
                    v-model="statusFilter"
                    label="Status"
                    :options="statusOptions"
                />
                <AppInput
                    v-model="search"
                    type="search"
                    label="Cari"
                    placeholder="Nama / menu / no. order"
                />
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <Badge variant="brandSoft">{{ orders.length }} Order</Badge>
                <Badge variant="success"
                    >{{ confirmedBoxes }} Kotak Confirmed</Badge
                >
            </div>

            <DailyOrdersSkeleton v-if="loadingList" />

            <AppEmptyState
                v-else-if="orders.length === 0"
                :icon="ClipboardList"
                title="Belum Ada Order untuk Tanggal Ini"
                description="Tambahkan order harian / PO agar langsung masuk ke Kitchen Sheet dan Auto-Zoning."
            >
                <template #action>
                    <Button as-child>
                        <Link :href="createDailyOrderPage.url()">
                            <Plus class="size-4" />
                            <span>Tambah Order Harian</span>
                        </Link>
                    </Button>
                </template>
            </AppEmptyState>

            <div v-else class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <DailyOrderCard
                    v-for="order in orders"
                    :key="order.id"
                    :order="order"
                    @delete="askDelete"
                />
            </div>
        </div>

        <AppConfirmDialog
            v-model:open="confirmDialog.isOpen.value"
            :title="confirmDialog.options.value.title"
            :description="confirmDialog.options.value.description"
            :confirm-text="confirmDialog.options.value.confirmText"
            :destructive="confirmDialog.options.value.destructive"
            :loading="confirmDialog.loading.value"
            @confirm="confirmDialog.confirm"
            @cancel="confirmDialog.cancel"
        />
    </AppLayout>
</template>
