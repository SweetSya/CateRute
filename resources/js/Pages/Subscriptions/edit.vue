<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowLeft } from 'lucide-vue-next';
import { onMounted, ref } from 'vue';
import AppPageHeader from '@/components/ui/AppPageHeader.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { useSubscriptionsApi } from '@/Pages/Subscriptions/api';
import SubscriptionForm from '@/Pages/Subscriptions/components/SubscriptionForm.vue';
import SubscriptionsSkeleton from '@/Pages/Subscriptions/skeletons.vue';
import {
    index as subscriptionsIndex,
    show as showSubscriptionPage,
} from '@/routes/subscriptions';
import type { Subscription } from '@/types';

const props = defineProps<{
    subscriptionId: number;
}>();

const api = useSubscriptionsApi();
const loading = ref(true);
const subscription = ref<Subscription | null>(null);

onMounted(async () => {
    try {
        const res = await api.fetchDetail(props.subscriptionId);
        subscription.value = res.data;
    } finally {
        loading.value = false;
    }
});

async function handleSubmit(payload: Record<string, unknown>): Promise<void> {
    await api.update(props.subscriptionId, payload);
    router.visit(showSubscriptionPage.url(props.subscriptionId));
}
</script>

<template>
    <AppLayout>
        <Head title="Edit Langganan" />

        <div class="flex flex-col gap-5">
            <AppPageHeader
                title="Edit Langganan"
                :subtitle="subscription?.customer?.name ?? ''"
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

            <SubscriptionsSkeleton v-if="loading" />

            <SubscriptionForm
                v-else
                :subscription="subscription"
                :submitting="api.loading.value"
                :get-error="api.getError"
                @submit="handleSubmit"
            />
        </div>
    </AppLayout>
</template>
