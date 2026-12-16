<script setup lang="ts">
import { Clock, Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { onMounted, ref } from 'vue';
import AppConfirmDialog from '@/components/ui/AppConfirmDialog.vue';
import AppEmptyState from '@/components/ui/AppEmptyState.vue';
import AppInput from '@/components/ui/AppInput.vue';
import AppModal from '@/components/ui/AppModal.vue';
import AppSwitch from '@/components/ui/AppSwitch.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { useConfirm } from '@/composables/useConfirm';
import { useSettingsApi } from '@/Pages/Settings/api';
import SettingsSkeleton from '@/Pages/Settings/skeletons.vue';
import type { TimeSlot } from '@/types';

const api = useSettingsApi();
const confirmDialog = useConfirm();

const loadingList = ref(true);
const items = ref<TimeSlot[]>([]);
const modalOpen = ref(false);
const editingId = ref<number | null>(null);

const form = ref({
    code: '',
    name: '',
    start_time: '10:30',
    end_time: '12:30',
    sort_order: 1,
    is_active: true,
});

async function load(): Promise<void> {
    loadingList.value = true;

    try {
        const res = await api.fetchTimeSlots();
        items.value = res.data;
    } finally {
        loadingList.value = false;
    }
}

onMounted(load);

function openCreate(): void {
    api.clearErrors();
    editingId.value = null;
    form.value = {
        code: '',
        name: '',
        start_time: '10:30',
        end_time: '12:30',
        sort_order: items.value.length + 1,
        is_active: true,
    };
    modalOpen.value = true;
}

function openEdit(slot: TimeSlot): void {
    api.clearErrors();
    editingId.value = slot.id;
    form.value = {
        code: slot.code,
        name: slot.name,
        start_time: slot.start_time,
        end_time: slot.end_time,
        sort_order: slot.sort_order,
        is_active: slot.is_active,
    };
    modalOpen.value = true;
}

async function submit(): Promise<void> {
    if (editingId.value === null) {
        await api.createTimeSlot(form.value);
    } else {
        await api.editTimeSlot(editingId.value, form.value);
    }

    modalOpen.value = false;
    await load();
}

function askDelete(slot: TimeSlot): void {
    confirmDialog.ask(
        {
            title: `Hapus Time Slot ${slot.code}?`,
            description:
                'Jika sudah terpakai pada langganan/order, sebaiknya nonaktifkan saja.',
            confirmText: 'Hapus',
            destructive: true,
        },
        async () => {
            await api.removeTimeSlot(slot.id);
            await load();
        },
    );
}
</script>

<template>
    <div class="flex flex-col gap-4">
        <div class="flex items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-semibold text-foreground">
                    Daftar Time Slot (Kloter Antar)
                </h2>
                <p class="text-xs text-muted-foreground">
                    Contoh: PAGI (06:30–08:30), SIANG (10:30–12:30), SORE
                    (16:00–18:00).
                </p>
            </div>
            <Button type="button" size="sm" @click="openCreate">
                <Plus class="size-4" />
                <span>Tambah Slot</span>
            </Button>
        </div>

        <SettingsSkeleton v-if="loadingList" />

        <AppEmptyState
            v-else-if="items.length === 0"
            :icon="Clock"
            title="Belum Ada Time Slot"
            description="Tambahkan minimal 1 rentang waktu antar untuk dapur Anda."
        >
            <template #action>
                <Button type="button" @click="openCreate">
                    <Plus class="size-4" />
                    <span>Tambah Time Slot Pertama</span>
                </Button>
            </template>
        </AppEmptyState>

        <div v-else class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <Card v-for="slot in items" :key="slot.id" class="p-4">
                <div class="flex items-start justify-between gap-2">
                    <div class="flex flex-col gap-1">
                        <div class="flex items-center gap-2">
                            <Badge variant="brandSoft">{{ slot.code }}</Badge>
                            <Badge
                                :variant="
                                    slot.is_active ? 'success' : 'secondary'
                                "
                            >
                                {{ slot.is_active ? 'Aktif' : 'Nonaktif' }}
                            </Badge>
                        </div>
                        <p class="mt-1 text-sm font-semibold text-foreground">
                            {{ slot.name }}
                        </p>
                        <p class="text-xs text-muted-foreground">
                            {{ slot.start_time }} – {{ slot.end_time }} · Urutan
                            #{{ slot.sort_order }}
                        </p>
                    </div>

                    <div class="flex items-center gap-1">
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            @click="openEdit(slot)"
                        >
                            <Pencil class="size-4" />
                        </Button>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            class="text-destructive hover:text-destructive"
                            @click="askDelete(slot)"
                        >
                            <Trash2 class="size-4" />
                        </Button>
                    </div>
                </div>
            </Card>
        </div>

        <AppModal
            v-model:open="modalOpen"
            :title="editingId === null ? 'Tambah Time Slot' : 'Edit Time Slot'"
            description="Kode kloter akan tercetak langsung di stiker label kotak makan."
        >
            <form
                id="time-slot-form"
                class="flex flex-col gap-3.5"
                @submit.prevent="submit"
            >
                <div class="grid gap-3 sm:grid-cols-2">
                    <AppInput
                        v-model="form.code"
                        label="Kode Singkat"
                        placeholder="SIANG"
                        required
                        :error="api.getError('code')"
                    />
                    <AppInput
                        v-model="form.name"
                        label="Nama Kloter"
                        placeholder="Kloter Siang"
                        required
                        :error="api.getError('name')"
                    />
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <AppInput
                        v-model="form.start_time"
                        type="time"
                        label="Jam Mulai"
                        required
                        :error="api.getError('start_time')"
                    />
                    <AppInput
                        v-model="form.end_time"
                        type="time"
                        label="Jam Selesai"
                        required
                        :error="api.getError('end_time')"
                    />
                </div>

                <AppInput
                    v-model="form.sort_order"
                    type="number"
                    label="Urutan Tampil"
                    :min="0"
                    :error="api.getError('sort_order')"
                />

                <AppSwitch
                    v-model="form.is_active"
                    label="Status Aktif"
                    description="Tampilkan kloter ini pada form pesanan dan dispatch."
                />
            </form>

            <template #footer>
                <Button
                    type="button"
                    variant="outline"
                    @click="modalOpen = false"
                    >Batal</Button
                >
                <Button
                    type="submit"
                    form="time-slot-form"
                    :disabled="api.loading.value"
                >
                    {{ api.loading.value ? 'Menyimpan...' : 'Simpan' }}
                </Button>
            </template>
        </AppModal>

        <AppConfirmDialog
            v-model:open="confirmDialog.isOpen.value"
            :title="confirmDialog.options.value.title"
            :description="confirmDialog.options.value.description"
            :confirm-text="confirmDialog.options.value.confirmText"
            :destructive="confirmDialog.options.value.destructive"
            :loading="confirmDialog.loading.value"
            @confirm="confirmDialog.confirm"
            @cancel="confirmDialog.cancel"
        />
    </div>
</template>
