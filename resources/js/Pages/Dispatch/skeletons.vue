<script setup lang="ts">
import { Card } from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';
</script>

<template>
    <div class="grid gap-4 lg:grid-cols-2">
        <Card v-for="item in 2" :key="item" class="p-5">
            <div class="flex items-center justify-between">
                <Skeleton class="h-6 w-24" />
                <Skeleton class="h-9 w-40 rounded-xl" />
            </div>
            <Skeleton class="mt-4 h-12 w-full" />
            <Skeleton class="mt-2 h-12 w-full" />
            <Skeleton class="mt-2 h-12 w-full" />
        </Card>
    </div>
</template>
