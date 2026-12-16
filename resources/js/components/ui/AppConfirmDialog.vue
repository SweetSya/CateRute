<script setup lang="ts">
import AppModal from '@/components/ui/AppModal.vue';
import { Button } from '@/components/ui/button';

const props = withDefaults(
    defineProps<{
        open: boolean;
        title: string;
        description?: string;
        confirmText?: string;
        cancelText?: string;
        destructive?: boolean;
        loading?: boolean;
    }>(),
    {
        confirmText: 'Lanjutkan',
        cancelText: 'Batal',
        destructive: false,
        loading: false,
    },
);

const emit = defineEmits<{
    'update:open': [value: boolean];
    confirm: [];
    cancel: [];
}>();

function handleCancel(): void {
    emit('cancel');
    emit('update:open', false);
}
</script>

<template>
    <AppModal
        :open="props.open"
        :title="props.title"
        :description="props.description"
        @update:open="(val) => emit('update:open', val)"
    >
        <slot />

        <template #footer>
            <Button
                type="button"
                variant="outline"
                :disabled="props.loading"
                @click="handleCancel"
            >
                {{ props.cancelText }}
            </Button>
            <Button
                type="button"
                :variant="props.destructive ? 'destructive' : 'default'"
                :disabled="props.loading"
                @click="emit('confirm')"
            >
                {{ props.loading ? 'Memproses...' : props.confirmText }}
            </Button>
        </template>
    </AppModal>
</template>
