<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowLeft } from 'lucide-vue-next';
import AppPageHeader from '@/components/ui/AppPageHeader.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { useCustomersApi } from '@/Pages/Customers/api';
import CustomerForm from '@/Pages/Customers/components/CustomerForm.vue';
import { index as customersIndex } from '@/routes/customers';

const api = useCustomersApi();

async function handleSubmit(payload: Record<string, unknown>): Promise<void> {
    await api.create(payload);
    router.visit(customersIndex.url());
}
</script>

<template>
    <AppLayout>
        <Head title="Tambah Pelanggan" />

        <div class="flex flex-col gap-5">
            <AppPageHeader
                title="Tambah Pelanggan"
                subtitle="Masukkan profil, koordinat peta, dan pantangan default pelanggan."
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

            <CustomerForm
                :submitting="api.loading.value"
                :get-error="api.getError"
                @submit="handleSubmit"
            />
        </div>
    </AppLayout>
</template>
