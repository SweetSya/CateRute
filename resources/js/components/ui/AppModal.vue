<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';

const props = defineProps<{
    open: boolean;
    title: string;
    description?: string;
    contentClass?: string;
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const isDesktop = ref(true);

function updateMedia(): void {
    isDesktop.value = window.matchMedia('(min-width: 768px)').matches;
}

onMounted(() => {
    updateMedia();
    window.addEventListener('resize', updateMedia);
});

onBeforeUnmount(() => {
    window.removeEventListener('resize', updateMedia);
});
</script>

<template>
    <div>
        <Dialog
            v-if="isDesktop"
            :open="props.open"
            @update:open="(val) => emit('update:open', val)"
        >
            <DialogContent :class="props.contentClass">
                <DialogHeader>
                    <DialogTitle>{{ props.title }}</DialogTitle>
                    <DialogDescription v-if="props.description">
                        {{ props.description }}
                    </DialogDescription>
                </DialogHeader>

                <div>
                    <slot />
                </div>

                <DialogFooter v-if="$slots.footer">
                    <slot name="footer" />
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <Sheet
            v-else
            :open="props.open"
            @update:open="(val) => emit('update:open', val)"
        >
            <SheetContent side="bottom" :class="props.contentClass">
                <SheetHeader>
                    <SheetTitle>{{ props.title }}</SheetTitle>
                    <SheetDescription v-if="props.description">
                        {{ props.description }}
                    </SheetDescription>
                </SheetHeader>

                <div>
                    <slot />
                </div>

                <div v-if="$slots.footer" class="flex flex-col gap-2 pt-2">
                    <slot name="footer" />
                </div>
            </SheetContent>
        </Sheet>
    </div>
</template>
