<script setup lang="ts">
import { Card } from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';
</script>

<template>
    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        <Card v-for="item in 6" :key="item" class="p-4">
            <Skeleton class="h-4 w-36" />
            <Skeleton class="mt-2 h-3 w-24" />
            <Skeleton class="mt-3 h-10 w-full" />
        </Card>
    </div>
</template>
