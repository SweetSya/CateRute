<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowLeft } from 'lucide-vue-next';
import AppPageHeader from '@/components/ui/AppPageHeader.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { useSubscriptionsApi } from '@/Pages/Subscriptions/api';
import SubscriptionForm from '@/Pages/Subscriptions/components/SubscriptionForm.vue';
import {
    index as subscriptionsIndex,
    show as showSubscriptionPage,
} from '@/routes/subscriptions';

const api = useSubscriptionsApi();

async function handleSubmit(payload: Record<string, unknown>): Promise<void> {
    const res = await api.create(payload);
    router.visit(showSubscriptionPage.url(res.data.id));
}
</script>

<template>
    <AppLayout>
        <Head title="Tambah Langganan" />

        <div class="flex flex-col gap-5">
            <AppPageHeader
                title="Tambah Langganan"
                subtitle="Atur paket hari kirim, kloter waktu, jumlah porsi, dan hari operasional."
            >
                <template #actions>
                    <Button as-child variant="outline" size="sm">
                        <Link :href="subscriptionsIndex.url()">
                            <ArrowLeft class="size-4" />
                            <span>Kembali</span>
                        </Link>
                    </Button>
                </template>
            </AppPageHeader>

            <SubscriptionForm
                :submitting="api.loading.value"
                :get-error="api.getError"
                @submit="handleSubmit"
            />
        </div>
    </AppLayout>
</template>
