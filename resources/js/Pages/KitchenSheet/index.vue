<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { ChefHat } from 'lucide-vue-next';
import AppEmptyState from '@/components/ui/AppEmptyState.vue';
import AppPageHeader from '@/components/ui/AppPageHeader.vue';
import { useKitchen } from '@/composables/useKitchen';
import AppLayout from '@/layouts/AppLayout.vue';

const { kitchen } = useKitchen();
</script>

<template>
    <AppLayout>
        <Head title="Kitchen Sheet" />

        <div class="flex flex-col gap-5">
            <AppPageHeader
                title="Kitchen Sheet"
                :subtitle="`Rekap produksi harian per Time Slot — ${kitchen?.name ?? ''}`"
            />

            <AppEmptyState
                :icon="ChefHat"
                title="Rekap Dapur Siap di Fase 5"
                description="Setelah master Time Slot, Pelanggan, dan Pesanan aktif, total porsi standar dan rincian pantangan per kloter akan muncul otomatis di sini."
            />
        </div>
    </AppLayout>
</template>
