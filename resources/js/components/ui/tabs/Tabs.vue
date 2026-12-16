<script setup lang="ts">
import { TabsRoot } from 'reka-ui';

const props = defineProps<{
    modelValue?: string;
    defaultValue?: string;
}>();

const emit = defineEmits<{
    'update:modelValue': [value: string];
}>();
</script>

<template>
    <TabsRoot
        :model-value="props.modelValue"
        :default-value="props.defaultValue"
        @update:model-value="(val) => emit('update:modelValue', String(val))"
    >
        <slot />
    </TabsRoot>
</template>
