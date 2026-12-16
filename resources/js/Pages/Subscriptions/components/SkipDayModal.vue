<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import AppDropdown from '@/components/ui/AppDropdown.vue';
import AppInput from '@/components/ui/AppInput.vue';
import AppModal from '@/components/ui/AppModal.vue';
import { Button } from '@/components/ui/button';
import type { SelectOption, Subscription } from '@/types';

const props = defineProps<{
    open: boolean;
    subscription: Subscription;
    loading?: boolean;
    getError: (field: string) => string | null;
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
    submit: [
        payload: {
            skip_date: string;
            subscription_time_slot_id: number | null;
            reason: string | null;
        },
    ];
}>();

const tomorrowIso = new Date(Date.now() + 86400000).toISOString().slice(0, 10);

const skipDate = ref(tomorrowIso);
const selectedSlotId = ref<string>('all');
const reason = ref('');

watch(
    () => props.open,
    (isOpen) => {
        if (isOpen) {
            skipDate.value = tomorrowIso;
            selectedSlotId.value = 'all';
            reason.value = '';
        }
    },
);

const slotOptions = computed<SelectOption<string>[]>(() => [
    {
        label: 'Semua Slot (Skip 1 Hari Penuh)',
        value: 'all',
        description:
            'Seluruh kloter pada tanggal tersebut diliburkan & diperpanjang +1 hari.',
    },
    ...(props.subscription.time_slots ?? []).map((item) => ({
        label: `Khusus ${item.time_slot?.code ?? `Slot #${item.time_slot_id}`} (${item.portions} porsi)`,
        value: String(item.id),
        description: `Hanya memperpanjang tanggal selesai slot ini.`,
    })),
]);

function handleSubmit(): void {
    emit('submit', {
        skip_date: skipDate.value,
        subscription_time_slot_id:
            selectedSlotId.value === 'all'
                ? null
                : Number(selectedSlotId.value),
        reason: reason.value.trim() || null,
    });
}
</script>

<template>
    <AppModal
        :open="props.open"
        title="Catat Jadwal Skip / Libur"
        description="Masa berakhir paket akan otomatis diperpanjang sesuai hari/slot yang di-skip."
        @update:open="(val) => emit('update:open', val)"
    >
        <form
            id="skip-day-form"
            class="flex flex-col gap-3.5"
            @submit.prevent="handleSubmit"
        >
            <AppInput
                v-model="skipDate"
                type="date"
                label="Tanggal Libur (Skip)"
                required
                :error="props.getError('skip_date')"
            />

            <AppDropdown
                v-model="selectedSlotId"
                label="Kloter yang Di-Skip"
                :options="slotOptions"
                required
                :error="props.getError('subscription_time_slot_id')"
            />

            <AppInput
                v-model="reason"
                label="Alasan (Opsional)"
                placeholder="Misal: Ke luar kota, puasa, cuti"
                :error="props.getError('reason')"
            />
        </form>

        <template #footer>
            <Button
                type="button"
                variant="outline"
                @click="emit('update:open', false)"
            >
                Batal
            </Button>
            <Button
                type="submit"
                form="skip-day-form"
                :disabled="props.loading"
            >
                {{
                    props.loading ? 'Menyimpan...' : 'Simpan Skip & Perpanjang'
                }}
            </Button>
        </template>
    </AppModal>
</template>
