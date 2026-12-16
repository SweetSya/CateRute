<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { Label as RekaLabel } from 'reka-ui';
import type { LabelProps } from 'reka-ui';
import { cn } from '@/lib/utils';

const props = defineProps<LabelProps & { class?: HTMLAttributes['class'] }>();
</script>

<template>
    <RekaLabel
        :for="props.for"
        :class="
            cn(
                'text-sm font-medium leading-none text-foreground peer-disabled:cursor-not-allowed peer-disabled:opacity-70',
                props.class,
            )
        "
    >
        <slot />
    </RekaLabel>
</template>
