<script setup lang="ts">
import { computed } from 'vue';
import type { PrintableLabel } from '@/Pages/Labels/api';
import type { LabelFormat } from '@/types';

const props = defineProps<{
    label: PrintableLabel;
    kitchenName: string;
    format: LabelFormat;
}>();

const containerClasses = computed(() => {
    switch (props.format) {
        case 'thermal_58':
            return 'w-[58mm] min-h-[36mm] p-2 text-[10px]';
        case 'thermal_80':
            return 'w-[76mm] min-h-[42mm] p-2.5 text-[11px]';
        case 'sticker_50x30':
            return 'w-[50mm] min-h-[30mm] p-1.5 text-[9px]';
        case 'sticker_70x50':
            return 'w-[70mm] min-h-[50mm] p-2.5 text-[11px]';
        case 'a4_grid':
        default:
            return 'w-full min-h-[42mm] p-3 text-xs';
    }
});
</script>

<template>
    <article
        class="flex break-inside-avoid flex-col justify-between rounded-lg border-2 border-zinc-900 bg-white text-zinc-950 print:rounded-none print:border print:border-black"
        :class="containerClasses"
    >
        <div class="flex flex-col gap-1">
            <div
                class="flex items-center justify-between gap-1 border-b border-zinc-900 pb-1"
            >
                <span class="font-mono font-black tracking-tight uppercase">
                    {{ props.label.header_code }}
                </span>
                <span
                    class="shrink-0 rounded bg-zinc-900 px-1.5 py-0.5 text-[9px] font-bold text-white print:border print:border-black print:bg-black"
                >
                    {{ props.label.box_label }}
                </span>
            </div>

            <p class="text-[1.15em] leading-tight font-extrabold">
                {{ props.label.customer_name }}
            </p>

            <p class="leading-snug text-zinc-800">
                {{ props.label.short_address }}
            </p>

            <p
                v-if="props.label.landmark"
                class="font-medium text-zinc-700 italic"
            >
                Patokan: {{ props.label.landmark }}
            </p>

            <p v-if="props.label.menu_name" class="font-semibold text-zinc-900">
                Menu: {{ props.label.menu_name }}
            </p>
        </div>

        <div class="mt-1.5 flex flex-col gap-1">
            <div
                v-if="!props.label.is_standard_menu"
                class="rounded border-2 border-zinc-950 bg-red-50 px-1.5 py-1 font-extrabold tracking-tight text-red-950 uppercase print:bg-white print:text-black"
            >
                ⚠ PANTANGAN:
                {{
                    [
                        ...props.label.dietary_tags,
                        ...(props.label.dietary_notes
                            ? [props.label.dietary_notes]
                            : []),
                    ].join(' · ')
                }}
            </div>

            <div
                class="flex items-center justify-between border-t border-dashed border-zinc-400 pt-1 text-[0.85em] text-zinc-600"
            >
                <span class="truncate">{{ props.kitchenName }}</span>
                <span class="font-mono">{{ props.label.customer_phone }}</span>
            </div>
        </div>
    </article>
</template>
