<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowLeft } from 'lucide-vue-next';
import { onMounted, ref } from 'vue';
import AppPageHeader from '@/components/ui/AppPageHeader.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { useDailyOrdersApi } from '@/Pages/DailyOrders/api';
import DailyOrderForm from '@/Pages/DailyOrders/components/DailyOrderForm.vue';
import DailyOrdersSkeleton from '@/Pages/DailyOrders/skeletons.vue';
import { index as dailyOrdersIndex } from '@/routes/daily-orders';
import type { DailyOrder } from '@/types';

const props = defineProps<{
    dailyOrderId: number;
}>();

const api = useDailyOrdersApi();
const loading = ref(true);
const order = ref<DailyOrder | null>(null);

onMounted(async () => {
    try {
        const res = await api.fetchDetail(props.dailyOrderId);
        order.value = res.data;
    } finally {
        loading.value = false;
    }
});

async function handleSubmit(payload: Record<string, unknown>): Promise<void> {
    await api.update(props.dailyOrderId, payload);
    router.visit(dailyOrdersIndex.url());
}
</script>

<template>
    <AppLayout>
        <Head title="Edit Order Harian" />

        <div class="flex flex-col gap-5">
            <AppPageHeader
                :title="
                    order
                        ? `Edit ${order.order_number ?? 'Order'}`
                        : 'Edit Order Harian'
                "
                :subtitle="order?.customer?.name ?? ''"
            >
                <template #actions>
                    <Button as-child variant="outline" size="sm">
                        <Link :href="dailyOrdersIndex.url()">
                            <ArrowLeft class="size-4" />
                            <span>Kembali</span>
                        </Link>
                    </Button>
                </template>
            </AppPageHeader>

            <DailyOrdersSkeleton v-if="loading" />

            <DailyOrderForm
                v-else
                :order="order"
                :submitting="api.loading.value"
                :get-error="api.getError"
                @submit="handleSubmit"
            />
        </div>
    </AppLayout>
</template>
