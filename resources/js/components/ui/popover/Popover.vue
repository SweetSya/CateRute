<script setup lang="ts">
import { PopoverRoot } from 'reka-ui';

const props = defineProps<{
    open?: boolean;
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();
</script>

<template>
    <PopoverRoot
        :open="props.open"
        @update:open="(val) => emit('update:open', val)"
    >
        <slot />
    </PopoverRoot>
</template>
