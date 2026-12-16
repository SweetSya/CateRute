<script setup lang="ts">
import type { Component } from 'vue';
import { Card } from '@/components/ui/card';
import { cn } from '@/lib/utils';

const props = withDefaults(
    defineProps<{
        label: string;
        value: string | number;
        hint?: string;
        icon?: Component;
        accent?: 'brand' | 'neutral' | 'success' | 'warning';
    }>(),
    {
        accent: 'brand',
    },
);

const iconClasses: Record<'brand' | 'neutral' | 'success' | 'warning', string> = {
    brand: 'bg-primary-soft text-primary',
    neutral: 'bg-muted text-foreground',
    success: 'bg-emerald-50 text-emerald-700',
    warning: 'bg-amber-50 text-amber-700',
};
</script>

<template>
    <Card class="p-4">
        <div class="flex items-start justify-between gap-3">
            <div class="flex flex-col gap-1">
                <span class="text-xs font-medium text-muted-foreground">
                    {{ props.label }}
                </span>
                <span class="text-2xl font-bold tracking-tight text-foreground">
                    {{ props.value }}
                </span>
                <span v-if="props.hint" class="text-xs text-muted-foreground">
                    {{ props.hint }}
                </span>
            </div>

            <div
                v-if="props.icon"
                :class="
                    cn(
                        'flex size-10 shrink-0 items-center justify-center rounded-xl',
                        iconClasses[props.accent],
                    )
                "
            >
                <component :is="props.icon" class="size-5" />
            </div>
        </div>
    </Card>
</template>
