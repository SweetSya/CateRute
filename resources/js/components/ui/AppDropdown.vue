<script setup lang="ts" generic="TValue extends string | number">
import { Check, ChevronDown, Search, X } from 'lucide-vue-next';
import { computed, ref, useId } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Label } from '@/components/ui/label';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { cn } from '@/lib/utils';
import type { SelectOption } from '@/types';

const props = withDefaults(
    defineProps<{
        modelValue?: TValue | TValue[] | null;
        options: SelectOption<TValue>[];
        label?: string;
        placeholder?: string;
        searchPlaceholder?: string;
        emptyText?: string;
        error?: string | null;
        hint?: string;
        required?: boolean;
        disabled?: boolean;
        searchable?: boolean;
        multiple?: boolean;
        clearable?: boolean;
        id?: string;
    }>(),
    {
        placeholder: 'Pilih opsi...',
        searchPlaceholder: 'Cari...',
        emptyText: 'Tidak ada data ditemukan.',
        required: false,
        disabled: false,
        searchable: false,
        multiple: false,
        clearable: false,
    },
);

const emit = defineEmits<{
    'update:modelValue': [value: TValue | TValue[] | null];
}>();

const generatedId = useId();
const triggerId = computed(() => props.id ?? `app-dropdown-${generatedId}`);
const open = ref(false);
const query = ref('');

const selectedArray = computed<TValue[]>(() => {
    if (Array.isArray(props.modelValue)) {
        return props.modelValue;
    }

    if (props.modelValue !== null && props.modelValue !== undefined) {
        return [props.modelValue];
    }

    return [];
});

const selectedOptions = computed(() =>
    props.options.filter((option) => selectedArray.value.includes(option.value)),
);

const filteredOptions = computed(() => {
    const q = query.value.trim().toLowerCase();

    if (q === '') {
        return props.options;
    }

    return props.options.filter(
        (option) =>
            option.label.toLowerCase().includes(q) ||
            (option.description?.toLowerCase().includes(q) ?? false),
    );
});

function isSelected(value: TValue): boolean {
    return selectedArray.value.includes(value);
}

function toggleOption(option: SelectOption<TValue>): void {
    if (option.disabled) {
        return;
    }

    if (props.multiple) {
        const exists = selectedArray.value.includes(option.value);
        const next = exists
            ? selectedArray.value.filter((item) => item !== option.value)
            : [...selectedArray.value, option.value];
        emit('update:modelValue', next);

        return;
    }

    emit('update:modelValue', option.value);
    open.value = false;
    query.value = '';
}

function clearSelection(): void {
    emit('update:modelValue', props.multiple ? [] : null);
}

function removeChip(value: TValue): void {
    if (!props.multiple) {
        emit('update:modelValue', null);

        return;
    }

    emit(
        'update:modelValue',
        selectedArray.value.filter((item) => item !== value),
    );
}
</script>

<template>
    <div class="flex flex-col gap-1.5">
        <Label v-if="props.label" :for="triggerId" class="flex items-center gap-1">
            <span>{{ props.label }}</span>
            <span v-if="props.required" class="text-primary">*</span>
        </Label>

        <Popover v-model:open="open">
            <PopoverTrigger as-child>
                <button
                    :id="triggerId"
                    type="button"
                    :disabled="props.disabled"
                    :class="
                        cn(
                            'flex min-h-11 w-full items-center justify-between gap-2 rounded-xl border border-input bg-white px-3.5 py-2 text-left text-sm shadow-2xs transition-colors focus-visible:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/20 disabled:cursor-not-allowed disabled:bg-muted disabled:opacity-60 cursor-pointer',
                            props.error ? 'border-destructive' : '',
                        )
                    "
                >
                    <div class="flex flex-1 flex-wrap items-center gap-1.5">
                        <template v-if="props.multiple && selectedOptions.length > 0">
                            <Badge
                                v-for="option in selectedOptions"
                                :key="String(option.value)"
                                variant="brandSoft"
                                class="pr-1"
                            >
                                <span>{{ option.label }}</span>
                                <span
                                    role="button"
                                    class="ml-0.5 rounded-full p-0.5 hover:bg-primary/15"
                                    @click.stop="removeChip(option.value)"
                                >
                                    <X class="size-3" />
                                </span>
                            </Badge>
                        </template>

                        <span
                            v-else-if="!props.multiple && selectedOptions[0]"
                            class="truncate text-foreground"
                        >
                            {{ selectedOptions[0].label }}
                        </span>

                        <span v-else class="text-muted-foreground">
                            {{ props.placeholder }}
                        </span>
                    </div>

                    <div class="flex shrink-0 items-center gap-1 text-muted-foreground">
                        <span
                            v-if="props.clearable && selectedOptions.length > 0"
                            role="button"
                            class="rounded-md p-0.5 hover:bg-muted hover:text-foreground"
                            @click.stop="clearSelection"
                        >
                            <X class="size-3.5" />
                        </span>
                        <ChevronDown class="size-4 transition-transform" :class="open ? 'rotate-180' : ''" />
                    </div>
                </button>
            </PopoverTrigger>

            <PopoverContent class="p-1.5">
                <div v-if="props.searchable" class="relative mb-1.5">
                    <Search class="pointer-events-none absolute left-2.5 top-2.5 size-4 text-muted-foreground" />
                    <input
                        v-model="query"
                        type="text"
                        :placeholder="props.searchPlaceholder"
                        class="h-9 w-full rounded-lg border border-input bg-secondary pl-8 pr-3 text-sm outline-none focus:border-primary focus:bg-white"
                    />
                </div>

                <div class="max-h-60 overflow-y-auto">
                    <button
                        v-for="option in filteredOptions"
                        :key="String(option.value)"
                        type="button"
                        :disabled="option.disabled"
                        :class="
                            cn(
                                'flex w-full items-center justify-between gap-2 rounded-lg px-3 py-2 text-left text-sm transition-colors cursor-pointer',
                                isSelected(option.value)
                                    ? 'bg-primary-soft font-medium text-primary-dark'
                                    : 'text-foreground hover:bg-secondary',
                                option.disabled ? 'cursor-not-allowed opacity-50' : '',
                            )
                        "
                        @click="toggleOption(option)"
                    >
                        <div class="flex flex-col">
                            <span>{{ option.label }}</span>
                            <span
                                v-if="option.description"
                                class="text-xs text-muted-foreground"
                            >
                                {{ option.description }}
                            </span>
                        </div>
                        <Check
                            v-if="isSelected(option.value)"
                            class="size-4 shrink-0 text-primary"
                        />
                    </button>

                    <p
                        v-if="filteredOptions.length === 0"
                        class="px-3 py-4 text-center text-xs text-muted-foreground"
                    >
                        {{ props.emptyText }}
                    </p>
                </div>
            </PopoverContent>
        </Popover>

        <p v-if="props.error" class="text-xs font-medium text-destructive">
            {{ props.error }}
        </p>
        <p v-else-if="props.hint" class="text-xs text-muted-foreground">
            {{ props.hint }}
        </p>
    </div>
</template>
