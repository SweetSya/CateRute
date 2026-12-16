<script setup lang="ts">
const props = defineProps<{
    title: string;
    subtitle?: string;
}>();
</script>

<template>
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex flex-col gap-0.5">
            <h1 class="text-xl font-bold tracking-tight text-foreground sm:text-2xl">
                {{ props.title }}
            </h1>
            <p v-if="props.subtitle" class="text-sm text-muted-foreground">
                {{ props.subtitle }}
            </p>
        </div>

        <div v-if="$slots.actions" class="flex flex-wrap items-center gap-2">
            <slot name="actions" />
        </div>
    </div>
</template>
