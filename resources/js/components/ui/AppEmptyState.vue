<script setup lang="ts">
import type { Component } from 'vue';

const props = defineProps<{
    title: string;
    description?: string;
    icon?: Component;
}>();
</script>

<template>
    <div
        class="flex flex-col items-center justify-center rounded-2xl border border-dashed border-border bg-white px-6 py-12 text-center"
    >
        <div
            v-if="props.icon"
            class="mb-3 flex size-12 items-center justify-center rounded-2xl bg-primary-soft text-primary"
        >
            <component :is="props.icon" class="size-6" />
        </div>

        <h3 class="text-base font-semibold text-foreground">
            {{ props.title }}
        </h3>

        <p
            v-if="props.description"
            class="mt-1 max-w-sm text-sm text-muted-foreground"
        >
            {{ props.description }}
        </p>

        <div v-if="$slots.action" class="mt-5">
            <slot name="action" />
        </div>
    </div>
</template>
