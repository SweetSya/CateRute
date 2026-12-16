<script setup lang="ts">
import { computed, useId } from 'vue';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { cn } from '@/lib/utils';

const props = withDefaults(
    defineProps<{
        modelValue?: string | null;
        label?: string;
        placeholder?: string;
        error?: string | null;
        hint?: string;
        rows?: number;
        required?: boolean;
        disabled?: boolean;
        id?: string;
    }>(),
    {
        rows: 3,
        required: false,
        disabled: false,
    },
);

const emit = defineEmits<{
    'update:modelValue': [value: string];
}>();

const generatedId = useId();
const textareaId = computed(() => props.id ?? `app-textarea-${generatedId}`);
</script>

<template>
    <div class="flex flex-col gap-1.5">
        <Label v-if="props.label" :for="textareaId" class="flex items-center gap-1">
            <span>{{ props.label }}</span>
            <span v-if="props.required" class="text-primary">*</span>
        </Label>

        <Textarea
            :id="textareaId"
            :model-value="props.modelValue"
            :placeholder="props.placeholder"
            :rows="props.rows"
            :required="props.required"
            :disabled="props.disabled"
            :class="cn(props.error ? 'border-destructive' : '')"
            @update:model-value="(val) => emit('update:modelValue', val)"
        />

        <p v-if="props.error" class="text-xs font-medium text-destructive">
            {{ props.error }}
        </p>
        <p v-else-if="props.hint" class="text-xs text-muted-foreground">
            {{ props.hint }}
        </p>
    </div>
</template>
