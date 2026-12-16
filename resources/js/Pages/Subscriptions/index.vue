<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    CalendarDays,
    CalendarOff,
    Pencil,
    Plus,
    Trash2,
} from 'lucide-vue-next';
import { onMounted, ref, watch } from 'vue';
import AppConfirmDialog from '@/components/ui/AppConfirmDialog.vue';
import AppDropdown from '@/components/ui/AppDropdown.vue';
import AppEmptyState from '@/components/ui/AppEmptyState.vue';
import AppInput from '@/components/ui/AppInput.vue';
import AppPageHeader from '@/components/ui/AppPageHeader.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { useConfirm } from '@/composables/useConfirm';
import { useFormatter } from '@/composables/useFormatter';
import { useKitchen } from '@/composables/useKitchen';
import AppLayout from '@/layouts/AppLayout.vue';
import { useSubscriptionsApi } from '@/Pages/Subscriptions/api';
import SubscriptionsSkeleton from '@/Pages/Subscriptions/skeletons.vue';
import { index as dailyOrdersIndex } from '@/routes/daily-orders';
import {
    create as createSubscriptionPage,
    edit as editSubscriptionPage,
    show as showSubscriptionPage,
} from '@/routes/subscriptions';
import type { ApiMeta, SelectOption, Subscription } from '@/types';

const api = useSubscriptionsApi();
const confirmDialog = useConfirm();
const { formatDate } = useFormatter();
const { supportsDailyOrders } = useKitchen();

const loadingList = ref(true);
const items = ref<Subscription[]>([]);
const meta = ref<ApiMeta>({ current_page: 1, last_page: 1, total: 0 });
const search = ref('');
const statusFilter = ref('all');

const statusOptions: SelectOption<string>[] = [
    { label: 'Semua Status', value: 'all' },
    { label: 'Aktif', value: 'active' },
    { label: 'Dijeda', value: 'paused' },
    { label: 'Selesai', value: 'completed' },
    { label: 'Dibatalkan', value: 'cancelled' },
];

let timer: ReturnType<typeof setTimeout> | null = null;

async function load(page = 1): Promise<void> {
    loadingList.value = true;

    try {
        const res = await api.fetchList({
            search: search.value.trim() || undefined,
            status:
                statusFilter.value === 'all' ? undefined : statusFilter.value,
            page,
            per_page: 15,
        });
        items.value = res.data;
        meta.value = res.meta ?? {
            current_page: 1,
            last_page: 1,
            total: res.data.length,
        };
    } finally {
        loadingList.value = false;
    }
}

onMounted(() => load(1));

watch(search, () => {
    if (timer) {
        clearTimeout(timer);
    }
    timer = setTimeout(() => void load(1), 300);
});

watch(statusFilter, () => void load(1));

function askDelete(sub: Subscription): void {
    confirmDialog.ask(
        {
            title: `Hapus langganan ${sub.customer?.name ?? ''}?`,
            description: 'Jadwal langganan & catatan skip-nya akan dihapus.',
            confirmText: 'Hapus',
            destructive: true,
        },
        async () => {
            await api.remove(sub.id);
            await load(1);
        },
    );
}
</script>

<template>
    <AppLayout>
        <Head title="Langganan Tetap" />

        <div class="flex flex-col gap-5">
            <AppPageHeader
                title="Langganan Tetap"
                :subtitle="`Total ${meta.total ?? 0} langganan pelanggan aktif & riwayat`"
            >
                <template #actions>
                    <Button
                        v-if="supportsDailyOrders"
                        as-child
                        variant="outline"
                        size="sm"
                    >
                        <Link :href="dailyOrdersIndex.url()">Order Harian</Link>
                    </Button>
                    <Button as-child size="sm">
                        <Link :href="createSubscriptionPage.url()">
                            <Plus class="size-4" />
                            <span>Tambah Langganan</span>
                        </Link>
                    </Button>
                </template>
            </AppPageHeader>

            <div class="grid gap-3 sm:grid-cols-3">
                <div class="sm:col-span-2">
                    <AppInput
                        v-model="search"
                        type="search"
                        placeholder="Cari nama atau nomor WA pelanggan..."
                    />
                </div>
                <AppDropdown v-model="statusFilter" :options="statusOptions" />
            </div>

            <SubscriptionsSkeleton v-if="loadingList" />

            <AppEmptyState
                v-else-if="items.length === 0"
                :icon="CalendarDays"
                title="Belum Ada Langganan"
                description="Buat paket langganan pelanggan lengkap dengan pilihan kloter waktu dan hari operasional."
            >
                <template #action>
                    <Button as-child>
                        <Link :href="createSubscriptionPage.url()">
                            <Plus class="size-4" />
                            <span>Buat Langganan Pertama</span>
                        </Link>
                    </Button>
                </template>
            </AppEmptyState>

            <div v-else class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <Card
                    v-for="sub in items"
                    :key="sub.id"
                    class="flex flex-col justify-between gap-3 p-4"
                >
                    <div class="flex flex-col gap-2">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <Link
                                    :href="showSubscriptionPage.url(sub.id)"
                                    class="truncate text-sm font-semibold text-foreground hover:text-primary"
                                >
                                    {{
                                        sub.customer?.name ??
                                        `Pelanggan #${sub.customer_id}`
                                    }}
                                </Link>
                                <p class="text-xs text-muted-foreground">
                                    {{ formatDate(sub.start_date) }} →
                                    {{ formatDate(sub.end_date) }} ·
                                    {{ sub.total_days }} hari
                                </p>
                            </div>
                            <Badge
                                :variant="
                                    sub.status === 'active'
                                        ? 'success'
                                        : 'secondary'
                                "
                            >
                                {{ sub.status }}
                            </Badge>
                        </div>

                        <div class="flex flex-wrap gap-1.5">
                            <Badge
                                v-for="slot in sub.time_slots ?? []"
                                :key="slot.id"
                                variant="brandSoft"
                                class="text-[11px]"
                            >
                                {{
                                    slot.time_slot?.code ??
                                    `#${slot.time_slot_id}`
                                }}
                                · {{ slot.portions }} porsi
                            </Badge>
                            <Badge
                                v-if="(sub.skips?.length ?? 0) > 0"
                                variant="warning"
                                class="text-[11px]"
                            >
                                <CalendarOff class="size-3" />
                                <span>{{ sub.skips?.length }} Skip</span>
                            </Badge>
                        </div>
                    </div>

                    <div
                        class="flex items-center justify-between gap-2 border-t border-border pt-3"
                    >
                        <Button as-child variant="outline" size="sm">
                            <Link :href="showSubscriptionPage.url(sub.id)">
                                <CalendarOff class="size-3.5 text-primary" />
                                <span>Detail & Skip</span>
                            </Link>
                        </Button>

                        <div class="flex items-center gap-1">
                            <Button
                                as-child
                                variant="ghost"
                                size="icon"
                                class="size-8"
                            >
                                <Link :href="editSubscriptionPage.url(sub.id)">
                                    <Pencil class="size-3.5" />
                                </Link>
                            </Button>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                class="size-8 text-destructive hover:text-destructive"
                                @click="askDelete(sub)"
                            >
                                <Trash2 class="size-3.5" />
                            </Button>
                        </div>
                    </div>
                </Card>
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
