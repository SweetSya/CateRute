<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowLeft } from 'lucide-vue-next';
import AppPageHeader from '@/components/ui/AppPageHeader.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { useDailyOrdersApi } from '@/Pages/DailyOrders/api';
import DailyOrderForm from '@/Pages/DailyOrders/components/DailyOrderForm.vue';
import { index as dailyOrdersIndex } from '@/routes/daily-orders';

const api = useDailyOrdersApi();

async function handleSubmit(payload: Record<string, unknown>): Promise<void> {
    await api.create(payload);
    router.visit(dailyOrdersIndex.url());
}
</script>

<template>
    <AppLayout>
        <Head title="Tambah Order Harian" />

        <div class="flex flex-col gap-5">
            <AppPageHeader
                title="Tambah Order Harian"
                subtitle="Catat pesanan harian beserta kloter, menu, pantangan, atau alamat sementara."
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

            <DailyOrderForm
                :submitting="api.loading.value"
                :get-error="api.getError"
                @submit="handleSubmit"
            />
        </div>
    </AppLayout>
</template>
