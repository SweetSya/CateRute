<script setup lang="ts">
import { Card } from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';
</script>

<template>
    <div class="flex flex-col gap-3">
        <Card v-for="item in 3" :key="item" class="p-4">
            <Skeleton class="h-4 w-32" />
            <Skeleton class="mt-2 h-3 w-full" />
            <Skeleton class="mt-4 h-11 w-full" />
        </Card>
    </div>
</template>
