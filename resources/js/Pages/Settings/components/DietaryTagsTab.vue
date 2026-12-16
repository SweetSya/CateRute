<script setup lang="ts">
import { AlertTriangle, Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { onMounted, ref } from 'vue';
import AppConfirmDialog from '@/components/ui/AppConfirmDialog.vue';
import AppDropdown from '@/components/ui/AppDropdown.vue';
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
import type { DietaryTag, SelectOption } from '@/types';

const api = useSettingsApi();
const confirmDialog = useConfirm();

const loadingList = ref(true);
const items = ref<DietaryTag[]>([]);
const modalOpen = ref(false);
const editingId = ref<number | null>(null);

const form = ref<{
    name: string;
    color: DietaryTag['color'];
    is_active: boolean;
}>({
    name: '',
    color: 'red',
    is_active: true,
});

const colorOptions: SelectOption<DietaryTag['color']>[] = [
    { label: 'Merah (Alergi Kritis)', value: 'red' },
    { label: 'Kuning / Amber (Pantangan)', value: 'amber' },
    { label: 'Hijau (Preferensi Diet)', value: 'emerald' },
    { label: 'Biru (Catatan Khusus)', value: 'blue' },
    { label: 'Ungu', value: 'purple' },
    { label: 'Abu Netral', value: 'zinc' },
];

const colorDotClasses: Record<DietaryTag['color'], string> = {
    red: 'bg-red-500',
    amber: 'bg-amber-500',
    emerald: 'bg-emerald-500',
    blue: 'bg-blue-500',
    purple: 'bg-purple-500',
    zinc: 'bg-zinc-500',
};

async function load(): Promise<void> {
    loadingList.value = true;

    try {
        const res = await api.fetchDietaryTags();
        items.value = res.data;
    } finally {
        loadingList.value = false;
    }
}

onMounted(load);

function openCreate(): void {
    api.clearErrors();
    editingId.value = null;
    form.value = { name: '', color: 'red', is_active: true };
    modalOpen.value = true;
}

function openEdit(tag: DietaryTag): void {
    api.clearErrors();
    editingId.value = tag.id;
    form.value = {
        name: tag.name,
        color: tag.color,
        is_active: tag.is_active,
    };
    modalOpen.value = true;
}

async function submit(): Promise<void> {
    if (editingId.value === null) {
        await api.createDietaryTag(form.value);
    } else {
        await api.editDietaryTag(editingId.value, form.value);
    }

    modalOpen.value = false;
    await load();
}

function askDelete(tag: DietaryTag): void {
    confirmDialog.ask(
        {
            title: `Hapus tag "${tag.name}"?`,
            description:
                'Tag akan dilepas dari daftar pantangan aktif pelanggan.',
            confirmText: 'Hapus',
            destructive: true,
        },
        async () => {
            await api.removeDietaryTag(tag.id);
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
                    Master Tag Alergi & Pantangan
                </h2>
                <p class="text-xs text-muted-foreground">
                    Standarisasi pantangan agar rekap Kitchen Sheet dan stiker
                    label akurat 100%.
                </p>
            </div>
            <Button type="button" size="sm" @click="openCreate">
                <Plus class="size-4" />
                <span>Tambah Tag</span>
            </Button>
        </div>

        <SettingsSkeleton v-if="loadingList" />

        <AppEmptyState
            v-else-if="items.length === 0"
            :icon="AlertTriangle"
            title="Belum Ada Tag Pantangan"
            description="Contoh: Tanpa Pedas, No Seafood, Tanpa Udang, No MSG."
        >
            <template #action>
                <Button type="button" @click="openCreate">
                    <Plus class="size-4" />
                    <span>Tambah Tag Pantangan</span>
                </Button>
            </template>
        </AppEmptyState>

        <div v-else class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <Card v-for="tag in items" :key="tag.id" class="p-4">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <span
                            class="size-3 rounded-full"
                            :class="colorDotClasses[tag.color]"
                        />
                        <div class="flex flex-col">
                            <span
                                class="text-sm font-semibold text-foreground"
                                >{{ tag.name }}</span
                            >
                            <Badge
                                :variant="
                                    tag.is_active ? 'success' : 'secondary'
                                "
                                class="mt-1 text-[10px]"
                            >
                                {{ tag.is_active ? 'Aktif' : 'Nonaktif' }}
                            </Badge>
                        </div>
                    </div>

                    <div class="flex items-center gap-1">
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            @click="openEdit(tag)"
                        >
                            <Pencil class="size-4" />
                        </Button>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            class="text-destructive hover:text-destructive"
                            @click="askDelete(tag)"
                        >
                            <Trash2 class="size-4" />
                        </Button>
                    </div>
                </div>
            </Card>
        </div>

        <AppModal
            v-model:open="modalOpen"
            :title="
                editingId === null
                    ? 'Tambah Tag Pantangan'
                    : 'Edit Tag Pantangan'
            "
        >
            <form
                id="dietary-tag-form"
                class="flex flex-col gap-3.5"
                @submit.prevent="submit"
            >
                <AppInput
                    v-model="form.name"
                    label="Nama Pantangan / Alergi"
                    placeholder="Tanpa Pedas"
                    required
                    :error="api.getError('name')"
                />

                <AppDropdown
                    v-model="form.color"
                    label="Warna Penanda"
                    :options="colorOptions"
                    required
                    :error="api.getError('color')"
                />

                <AppSwitch v-model="form.is_active" label="Status Aktif" />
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
                    form="dietary-tag-form"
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
