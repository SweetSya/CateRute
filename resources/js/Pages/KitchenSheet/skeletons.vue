<script setup lang="ts">
import { Card } from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';
</script>

<template>
    <div class="flex flex-col gap-4">
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            <Card v-for="item in 4" :key="item" class="p-4">
                <Skeleton class="h-3 w-20" />
                <Skeleton class="mt-3 h-7 w-14" />
            </Card>
        </div>

        <div class="grid gap-4 lg:grid-cols-2">
            <Card class="p-5">
                <Skeleton class="h-5 w-44" />
                <Skeleton class="mt-4 h-28 w-full" />
            </Card>
            <Card class="p-5">
                <Skeleton class="h-5 w-44" />
                <Skeleton class="mt-4 h-28 w-full" />
            </Card>
        </div>
    </div>
</template>
