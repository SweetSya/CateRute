<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowLeft } from 'lucide-vue-next';
import { onMounted, ref } from 'vue';
import AppPageHeader from '@/components/ui/AppPageHeader.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { useCustomersApi } from '@/Pages/Customers/api';
import CustomerForm from '@/Pages/Customers/components/CustomerForm.vue';
import CustomersSkeleton from '@/Pages/Customers/skeletons.vue';
import { index as customersIndex } from '@/routes/customers';
import type { Customer } from '@/types';

const props = defineProps<{
    customerId: number;
}>();

const api = useCustomersApi();
const initializing = ref(true);
const customer = ref<Customer | null>(null);

onMounted(async () => {
    try {
        const res = await api.fetchDetail(props.customerId);
        customer.value = res.data;
    } finally {
        initializing.value = false;
    }
});

async function handleSubmit(payload: Record<string, unknown>): Promise<void> {
    await api.update(props.customerId, payload);
    router.visit(customersIndex.url());
}
</script>

<template>
    <AppLayout>
        <Head title="Edit Pelanggan" />

        <div class="flex flex-col gap-5">
            <AppPageHeader
                :title="customer ? `Edit: ${customer.name}` : 'Edit Pelanggan'"
                subtitle="Perbarui alamat, titik koordinat, atau catatan pantangan pelanggan."
            >
                <template #actions>
                    <Button as-child variant="outline" size="sm">
                        <Link :href="customersIndex.url()">
                            <ArrowLeft class="size-4" />
                            <span>Kembali</span>
                        </Link>
                    </Button>
                </template>
            </AppPageHeader>

            <CustomersSkeleton v-if="initializing" />

            <CustomerForm
                v-else
                :customer="customer"
                :submitting="api.loading.value"
                :get-error="api.getError"
                @submit="handleSubmit"
            />
        </div>
    </AppLayout>
</template>
