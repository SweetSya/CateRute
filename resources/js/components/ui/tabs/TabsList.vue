<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { TabsList as RekaTabsList } from 'reka-ui';
import { cn } from '@/lib/utils';

const props = defineProps<{
    class?: HTMLAttributes['class'];
}>();
</script>

<template>
    <RekaTabsList
        :class="
            cn(
                'inline-flex w-full items-center gap-1 overflow-x-auto rounded-xl bg-muted p-1 text-muted-foreground',
                props.class,
            )
        "
    >
        <slot />
    </RekaTabsList>
</template>
