<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { X } from 'lucide-vue-next';
import {
    DialogClose,
    DialogContent,
    DialogOverlay,
    DialogPortal,
} from 'reka-ui';
import { cn } from '@/lib/utils';

const props = withDefaults(
    defineProps<{
        side?: 'bottom' | 'right' | 'left';
        class?: HTMLAttributes['class'];
    }>(),
    {
        side: 'bottom',
    },
);

const sideClasses: Record<'bottom' | 'right' | 'left', string> = {
    bottom: 'inset-x-0 bottom-0 max-h-[88vh] rounded-t-3xl border-t safe-area-bottom data-[state=closed]:slide-out-to-bottom data-[state=open]:slide-in-from-bottom',
    right: 'inset-y-0 right-0 h-full w-full max-w-sm border-l data-[state=closed]:slide-out-to-right data-[state=open]:slide-in-from-right',
    left: 'inset-y-0 left-0 h-full w-full max-w-xs border-r data-[state=closed]:slide-out-to-left data-[state=open]:slide-in-from-left',
};
</script>

<template>
    <DialogPortal>
        <DialogOverlay
            class="fixed inset-0 z-50 bg-black/45 backdrop-blur-[1px] data-[state=open]:animate-in data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:fade-in-0"
        />
        <DialogContent
            :class="
                cn(
                    'fixed z-50 flex flex-col gap-4 overflow-y-auto border-border bg-white p-5 shadow-xl duration-200 data-[state=open]:animate-in data-[state=closed]:animate-out',
                    sideClasses[props.side],
                    props.class,
                )
            "
        >
            <div
                v-if="props.side === 'bottom'"
                class="mx-auto h-1.5 w-12 shrink-0 rounded-full bg-border"
            />
            <slot />
            <DialogClose
                class="absolute right-4 top-4 rounded-lg p-1.5 text-muted-foreground transition-colors hover:bg-muted hover:text-foreground focus:outline-none focus:ring-2 focus:ring-primary/30 cursor-pointer"
                aria-label="Tutup"
            >
                <X class="size-4" />
            </DialogClose>
        </DialogContent>
    </DialogPortal>
</template>
