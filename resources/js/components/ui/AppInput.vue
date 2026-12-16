<script setup lang="ts">
import { Eye, EyeOff, Search, X } from 'lucide-vue-next';
import { computed, ref, useId } from 'vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';

export type AppInputType =
    | 'text'
    | 'number'
    | 'nominal'
    | 'phone'
    | 'email'
    | 'password'
    | 'search'
    | 'date'
    | 'time';

const props = withDefaults(
    defineProps<{
        modelValue?: string | number | null;
        type?: AppInputType;
        label?: string;
        placeholder?: string;
        error?: string | null;
        hint?: string;
        prefix?: string;
        suffix?: string;
        required?: boolean;
        disabled?: boolean;
        readonly?: boolean;
        min?: number | string;
        max?: number | string;
        step?: number | string;
        autocomplete?: string;
        id?: string;
        inputClass?: string;
    }>(),
    {
        type: 'text',
        required: false,
        disabled: false,
        readonly: false,
    },
);

const emit = defineEmits<{
    'update:modelValue': [value: string | number | null];
}>();

const generatedId = useId();
const inputId = computed(() => props.id ?? `app-input-${generatedId}`);
const showPassword = ref(false);

const nativeType = computed<string>(() => {
    if (props.type === 'password') {
        return showPassword.value ? 'text' : 'password';
    }

    if (props.type === 'nominal' || props.type === 'phone') {
        return 'text';
    }

    if (props.type === 'search') {
        return 'text';
    }

    return props.type;
});

const inputMode = computed<'text' | 'numeric' | 'decimal' | 'tel' | 'email' | 'search'>(() => {
    switch (props.type) {
        case 'nominal':
            return 'numeric';
        case 'number':
            return 'decimal';
        case 'phone':
            return 'tel';
        case 'email':
            return 'email';
        case 'search':
            return 'search';
        default:
            return 'text';
    }
});

const effectivePrefix = computed<string | undefined>(() => {
    if (props.prefix !== undefined) {
        return props.prefix;
    }

    if (props.type === 'nominal') {
        return 'Rp';
    }

    return undefined;
});

const displayValue = computed<string>(() => {
    if (props.modelValue === null || props.modelValue === undefined || props.modelValue === '') {
        return '';
    }

    if (props.type === 'nominal') {
        const numeric = Number(String(props.modelValue).replace(/[^\d]/g, ''));

        if (Number.isNaN(numeric)) {
            return '';
        }

        return new Intl.NumberFormat('id-ID').format(numeric);
    }

    return String(props.modelValue);
});

function handleUpdate(raw: string): void {
    if (props.type === 'nominal') {
        const digits = raw.replace(/[^\d]/g, '');
        emit('update:modelValue', digits === '' ? null : Number(digits));

        return;
    }

    if (props.type === 'number') {
        if (raw === '') {
            emit('update:modelValue', null);

            return;
        }

        const parsed = Number(raw);
        emit('update:modelValue', Number.isNaN(parsed) ? raw : parsed);

        return;
    }

    if (props.type === 'phone') {
        const cleaned = raw.replace(/[^\d+]/g, '');
        emit('update:modelValue', cleaned);

        return;
    }

    emit('update:modelValue', raw);
}

function clearSearch(): void {
    emit('update:modelValue', '');
}
</script>

<template>
    <div class="flex flex-col gap-1.5">
        <Label v-if="props.label" :for="inputId" class="flex items-center gap-1">
            <span>{{ props.label }}</span>
            <span v-if="props.required" class="text-primary">*</span>
        </Label>

        <div class="relative flex items-center">
            <span
                v-if="props.type === 'search'"
                class="pointer-events-none absolute left-3.5 text-muted-foreground"
            >
                <Search class="size-4" />
            </span>

            <span
                v-else-if="effectivePrefix"
                class="pointer-events-none absolute left-3.5 text-sm font-medium text-muted-foreground"
            >
                {{ effectivePrefix }}
            </span>

            <Input
                :id="inputId"
                :type="nativeType"
                :inputmode="inputMode"
                :model-value="displayValue"
                :placeholder="props.placeholder"
                :required="props.required"
                :disabled="props.disabled"
                :readonly="props.readonly"
                :min="props.min"
                :max="props.max"
                :step="props.step"
                :autocomplete="props.autocomplete"
                :class="
                    cn(
                        props.type === 'search' ? 'pl-10 pr-9' : '',
                        effectivePrefix ? 'pl-11' : '',
                        props.suffix ? 'pr-12' : '',
                        props.type === 'password' ? 'pr-11' : '',
                        props.error
                            ? 'border-destructive focus-visible:border-destructive focus-visible:ring-destructive/20'
                            : '',
                        props.inputClass,
                    )
                "
                @update:model-value="handleUpdate"
            />

            <button
                v-if="props.type === 'password'"
                type="button"
                class="absolute right-3 rounded-lg p-1 text-muted-foreground transition-colors hover:text-foreground cursor-pointer"
                :aria-label="showPassword ? 'Sembunyikan password' : 'Lihat password'"
                @click="showPassword = !showPassword"
            >
                <EyeOff v-if="showPassword" class="size-4" />
                <Eye v-else class="size-4" />
            </button>

            <button
                v-else-if="props.type === 'search' && displayValue !== ''"
                type="button"
                class="absolute right-3 rounded-lg p-1 text-muted-foreground transition-colors hover:text-foreground cursor-pointer"
                aria-label="Bersihkan pencarian"
                @click="clearSearch"
            >
                <X class="size-4" />
            </button>

            <span
                v-else-if="props.suffix"
                class="pointer-events-none absolute right-3.5 text-sm font-medium text-muted-foreground"
            >
                {{ props.suffix }}
            </span>
        </div>

        <p v-if="props.error" class="text-xs font-medium text-destructive">
            {{ props.error }}
        </p>
        <p v-else-if="props.hint" class="text-xs text-muted-foreground">
            {{ props.hint }}
        </p>
    </div>
</template>
