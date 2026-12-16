<script setup lang="ts">
import { computed, useId } from 'vue';
import { Label } from '@/components/ui/label';
import { Switch } from '@/components/ui/switch';

const props = withDefaults(
    defineProps<{
        modelValue?: boolean;
        label?: string;
        description?: string;
        disabled?: boolean;
        id?: string;
    }>(),
    {
        modelValue: false,
        disabled: false,
    },
);

const emit = defineEmits<{
    'update:modelValue': [value: boolean];
}>();

const generatedId = useId();
const switchId = computed(() => props.id ?? `app-switch-${generatedId}`);
</script>

<template>
    <div class="flex items-center justify-between gap-4 rounded-xl border border-border bg-white p-3.5">
        <div class="flex flex-col gap-0.5">
            <Label v-if="props.label" :for="switchId" class="cursor-pointer">
                {{ props.label }}
            </Label>
            <p v-if="props.description" class="text-xs text-muted-foreground">
                {{ props.description }}
            </p>
        </div>

        <Switch
            :id="switchId"
            :model-value="props.modelValue"
            :disabled="props.disabled"
            @update:model-value="(val) => emit('update:modelValue', val)"
        />
    </div>
</template>
