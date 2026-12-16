<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { Check } from 'lucide-vue-next';
import { CheckboxIndicator, CheckboxRoot } from 'reka-ui';
import { cn } from '@/lib/utils';

const props = defineProps<{
    modelValue?: boolean;
    disabled?: boolean;
    id?: string;
    class?: HTMLAttributes['class'];
}>();

const emit = defineEmits<{
    'update:modelValue': [value: boolean];
}>();
</script>

<template>
    <CheckboxRoot
        :id="props.id"
        :model-value="props.modelValue"
        :disabled="props.disabled"
        :class="
            cn(
                'peer size-5 shrink-0 cursor-pointer rounded-md border border-input bg-white shadow-2xs transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40 disabled:cursor-not-allowed disabled:opacity-50 data-[state=checked]:border-primary data-[state=checked]:bg-primary data-[state=checked]:text-white',
                props.class,
            )
        "
        @update:model-value="(val) => emit('update:modelValue', val === true)"
    >
        <CheckboxIndicator class="flex items-center justify-center text-current">
            <Check class="size-3.5 stroke-[3]" />
        </CheckboxIndicator>
    </CheckboxRoot>
</template>
