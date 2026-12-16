<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { TabsTrigger as RekaTabsTrigger } from 'reka-ui';
import { cn } from '@/lib/utils';

const props = defineProps<{
    value: string;
    class?: HTMLAttributes['class'];
}>();
</script>

<template>
    <RekaTabsTrigger
        :value="props.value"
        :class="
            cn(
                'inline-flex flex-1 items-center justify-center whitespace-nowrap rounded-lg px-3 py-2 text-sm font-medium transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/30 disabled:pointer-events-none disabled:opacity-50 data-[state=active]:bg-white data-[state=active]:text-primary data-[state=active]:shadow-2xs cursor-pointer',
                props.class,
            )
        "
    >
        <slot />
    </RekaTabsTrigger>
</template>
