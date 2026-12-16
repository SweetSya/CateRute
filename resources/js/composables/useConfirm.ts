import { ref } from 'vue';

export type ConfirmOptions = {
    title: string;
    description?: string;
    confirmText?: string;
    cancelText?: string;
    destructive?: boolean;
};

export function useConfirm() {
    const isOpen = ref(false);
    const loading = ref(false);
    const options = ref<ConfirmOptions>({
        title: 'Konfirmasi',
    });

    let onConfirmCallback: (() => Promise<void> | void) | null = null;

    function ask(
        config: ConfirmOptions,
        onConfirm: () => Promise<void> | void,
    ): void {
        options.value = config;
        onConfirmCallback = onConfirm;
        isOpen.value = true;
    }

    async function confirm(): Promise<void> {
        if (!onConfirmCallback) {
            isOpen.value = false;

            return;
        }

        loading.value = true;

        try {
            await onConfirmCallback();
            isOpen.value = false;
        } finally {
            loading.value = false;
        }
    }

    function cancel(): void {
        isOpen.value = false;
        onConfirmCallback = null;
    }

    return {
        isOpen,
        loading,
        options,
        ask,
        confirm,
        cancel,
    };
}
