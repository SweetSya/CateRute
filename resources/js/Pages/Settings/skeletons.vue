<script setup lang="ts">
import { Card } from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';
</script>

<template>
    <div class="flex flex-col gap-4">
        <Card class="p-5">
            <Skeleton class="h-5 w-44" />
            <Skeleton class="mt-2 h-3.5 w-64" />
            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <Skeleton class="h-11 w-full" />
                <Skeleton class="h-11 w-full" />
                <Skeleton class="h-11 w-full" />
                <Skeleton class="h-11 w-full" />
            </div>
        </Card>
    </div>
</template>
