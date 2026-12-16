<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { PopoverContent as RekaPopoverContent, PopoverPortal } from 'reka-ui';
import { cn } from '@/lib/utils';

const props = withDefaults(
    defineProps<{
        align?: 'start' | 'center' | 'end';
        sideOffset?: number;
        class?: HTMLAttributes['class'];
    }>(),
    {
        align: 'start',
        sideOffset: 6,
    },
);
</script>

<template>
    <PopoverPortal>
        <RekaPopoverContent
            :align="props.align"
            :side-offset="props.sideOffset"
            :class="
                cn(
                    'z-50 w-[var(--reka-popover-trigger-width)] min-w-56 rounded-xl border border-border bg-white p-1.5 text-popover-foreground shadow-lg outline-none data-[state=open]:animate-in data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:fade-in-0',
                    props.class,
                )
            "
        >
            <slot />
        </RekaPopoverContent>
    </PopoverPortal>
</template>
