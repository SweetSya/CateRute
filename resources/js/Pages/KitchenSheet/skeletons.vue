<script setup lang="ts">
import { Card } from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';
</script>

<template>
    <div class="flex flex-col gap-4">
        <Skeleton class="h-7 w-44" />
        <Card class="p-5">
            <Skeleton class="h-5 w-36" />
            <Skeleton class="mt-3 h-20 w-full" />
        </Card>
    </div>
</template>
