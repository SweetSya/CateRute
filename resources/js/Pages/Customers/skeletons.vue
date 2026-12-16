<script setup lang="ts">
import { Card } from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';
</script>

<template>
    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        <Card v-for="item in 6" :key="item" class="p-4">
            <div class="flex items-start justify-between gap-2">
                <div class="flex flex-col gap-2">
                    <Skeleton class="h-4 w-36" />
                    <Skeleton class="h-3 w-28" />
                </div>
                <Skeleton class="h-6 w-14 rounded-full" />
            </div>
            <Skeleton class="mt-3 h-10 w-full" />
            <div class="mt-3 flex gap-2">
                <Skeleton class="h-8 flex-1 rounded-lg" />
                <Skeleton class="h-8 flex-1 rounded-lg" />
            </div>
        </Card>
    </div>
</template>
