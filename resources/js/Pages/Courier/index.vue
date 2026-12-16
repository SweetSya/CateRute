<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Bike } from 'lucide-vue-next';
import AppEmptyState from '@/components/ui/AppEmptyState.vue';
import CourierLayout from '@/layouts/CourierLayout.vue';
</script>

<template>
    <CourierLayout>
        <Head title="Tugas Pengantaran" />

        <AppEmptyState
            :icon="Bike"
            title="Status: Standby"
            description="Belum ada penugasan zona aktif hari ini. Daftar titik antar #01 s/d #N akan otomatis tampil setelah Admin mengunci rute."
        />
    </CourierLayout>
</template>
