<script setup lang="ts" generic="TValue extends string | number">
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';
import type { SelectOption } from '@/types';

const props = withDefaults(
    defineProps<{
        modelValue: TValue[];
        options: SelectOption<TValue>[];
        label?: string;
        error?: string | null;
        required?: boolean;
        inline?: boolean;
    }>(),
    {
        required: false,
        inline: true,
    },
);

const emit = defineEmits<{
    'update:modelValue': [value: TValue[]];
}>();

function toggle(value: TValue, checked: boolean): void {
    const next = checked
        ? Array.from(new Set([...props.modelValue, value]))
        : props.modelValue.filter((item) => item !== value);
    emit('update:modelValue', next);
}
</script>

<template>
    <div class="flex flex-col gap-2">
        <Label v-if="props.label" class="flex items-center gap-1">
            <span>{{ props.label }}</span>
            <span v-if="props.required" class="text-primary">*</span>
        </Label>

        <div :class="cn('flex gap-2', props.inline ? 'flex-wrap' : 'flex-col')">
            <label
                v-for="option in props.options"
                :key="String(option.value)"
                :class="
                    cn(
                        'flex cursor-pointer items-center gap-2 rounded-xl border px-3 py-2 text-sm transition-colors',
                        props.modelValue.includes(option.value)
                            ? 'border-primary bg-primary-soft text-primary-dark font-medium'
                            : 'border-border bg-white text-foreground hover:bg-secondary',
                        option.disabled ? 'cursor-not-allowed opacity-50' : '',
                    )
                "
            >
                <Checkbox
                    :model-value="props.modelValue.includes(option.value)"
                    :disabled="option.disabled"
                    @update:model-value="(val) => toggle(option.value, val)"
                />
                <span>{{ option.label }}</span>
            </label>
        </div>

        <p v-if="props.error" class="text-xs font-medium text-destructive">
            {{ props.error }}
        </p>
    </div>
</template>
