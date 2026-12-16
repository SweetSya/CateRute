<script setup lang="ts">
import { PackageCheck, Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { onMounted, ref } from 'vue';
import AppCheckboxGroup from '@/components/ui/AppCheckboxGroup.vue';
import AppConfirmDialog from '@/components/ui/AppConfirmDialog.vue';
import AppEmptyState from '@/components/ui/AppEmptyState.vue';
import AppInput from '@/components/ui/AppInput.vue';
import AppModal from '@/components/ui/AppModal.vue';
import AppSwitch from '@/components/ui/AppSwitch.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { useConfirm } from '@/composables/useConfirm';
import { useFormatter } from '@/composables/useFormatter';
import { useSettingsApi } from '@/Pages/Settings/api';
import SettingsSkeleton from '@/Pages/Settings/skeletons.vue';
import type { SelectOption, SubscriptionPlan } from '@/types';

const api = useSettingsApi();
const confirmDialog = useConfirm();
const { formatCurrency } = useFormatter();

const loadingList = ref(true);
const items = ref<SubscriptionPlan[]>([]);
const modalOpen = ref(false);
const editingId = ref<number | null>(null);

const dayOptions: SelectOption<number>[] = [
    { label: 'Sen', value: 1 },
    { label: 'Sel', value: 2 },
    { label: 'Rab', value: 3 },
    { label: 'Kam', value: 4 },
    { label: 'Jum', value: 5 },
    { label: 'Sab', value: 6 },
    { label: 'Min', value: 7 },
];

const form = ref<{
    name: string;
    total_days: number;
    default_operating_days: number[];
    default_portions: number;
    price: number | null;
    is_active: boolean;
}>({
    name: '',
    total_days: 10,
    default_operating_days: [1, 2, 3, 4, 5],
    default_portions: 1,
    price: 350000,
    is_active: true,
});

function formatDays(days: number[]): string {
    const map: Record<number, string> = {
        1: 'Sen',
        2: 'Sel',
        3: 'Rab',
        4: 'Kam',
        5: 'Jum',
        6: 'Sab',
        7: 'Min',
    };

    return days.map((d) => map[d] ?? String(d)).join(', ');
}

async function load(): Promise<void> {
    loadingList.value = true;

    try {
        const res = await api.fetchPlans();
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
        name: '',
        total_days: 10,
        default_operating_days: [1, 2, 3, 4, 5],
        default_portions: 1,
        price: 0,
        is_active: true,
    };
    modalOpen.value = true;
}

function openEdit(plan: SubscriptionPlan): void {
    api.clearErrors();
    editingId.value = plan.id;
    form.value = {
        name: plan.name,
        total_days: plan.total_days,
        default_operating_days: [...plan.default_operating_days],
        default_portions: plan.default_portions,
        price: plan.price,
        is_active: plan.is_active,
    };
    modalOpen.value = true;
}

async function submit(): Promise<void> {
    const payload = {
        ...form.value,
        price: form.value.price ?? 0,
    };

    if (editingId.value === null) {
        await api.createPlan(payload);
    } else {
        await api.editPlan(editingId.value, payload);
    }

    modalOpen.value = false;
    await load();
}

function askDelete(plan: SubscriptionPlan): void {
    confirmDialog.ask(
        {
            title: `Hapus paket "${plan.name}"?`,
            description:
                'Langganan aktif yang sudah memakai paket ini tidak akan terhapus.',
            confirmText: 'Hapus',
            destructive: true,
        },
        async () => {
            await api.removePlan(plan.id);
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
                    Template Paket Langganan
                </h2>
                <p class="text-xs text-muted-foreground">
                    Mempercepat input langganan tetap (5, 10, 20 hari) beserta
                    hari operasionalnya.
                </p>
            </div>
            <Button type="button" size="sm" @click="openCreate">
                <Plus class="size-4" />
                <span>Tambah Paket</span>
            </Button>
        </div>

        <SettingsSkeleton v-if="loadingList" />

        <AppEmptyState
            v-else-if="items.length === 0"
            :icon="PackageCheck"
            title="Belum Ada Template Paket"
            description="Buat template seperti Paket 5 Hari, 10 Hari, atau 20 Hari."
        >
            <template #action>
                <Button type="button" @click="openCreate">
                    <Plus class="size-4" />
                    <span>Tambah Paket Pertama</span>
                </Button>
            </template>
        </AppEmptyState>

        <div v-else class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <Card v-for="plan in items" :key="plan.id" class="p-4">
                <div class="flex items-start justify-between gap-2">
                    <div class="flex flex-col gap-1">
                        <div class="flex items-center gap-2">
                            <Badge variant="brandSoft"
                                >{{ plan.total_days }} Hari</Badge
                            >
                            <Badge
                                :variant="
                                    plan.is_active ? 'success' : 'secondary'
                                "
                            >
                                {{ plan.is_active ? 'Aktif' : 'Nonaktif' }}
                            </Badge>
                        </div>
                        <p class="mt-1 text-sm font-semibold text-foreground">
                            {{ plan.name }}
                        </p>
                        <p class="text-sm font-bold text-primary">
                            {{ formatCurrency(plan.price) }}
                        </p>
                        <p class="text-xs text-muted-foreground">
                            {{ plan.default_portions }} porsi/slot ·
                            {{ formatDays(plan.default_operating_days) }}
                        </p>
                    </div>

                    <div class="flex items-center gap-1">
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            @click="openEdit(plan)"
                        >
                            <Pencil class="size-4" />
                        </Button>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            class="text-destructive hover:text-destructive"
                            @click="askDelete(plan)"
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
                    ? 'Tambah Paket Langganan'
                    : 'Edit Paket Langganan'
            "
        >
            <form
                id="plan-form"
                class="flex flex-col gap-3.5"
                @submit.prevent="submit"
            >
                <AppInput
                    v-model="form.name"
                    label="Nama Paket"
                    placeholder="Paket Karyawan 10 Hari"
                    required
                    :error="api.getError('name')"
                />

                <div class="grid grid-cols-2 gap-3">
                    <AppInput
                        v-model="form.total_days"
                        type="number"
                        label="Total Hari"
                        suffix="hari"
                        :min="1"
                        required
                        :error="api.getError('total_days')"
                    />
                    <AppInput
                        v-model="form.default_portions"
                        type="number"
                        label="Porsi Default"
                        suffix="porsi"
                        :min="1"
                        required
                        :error="api.getError('default_portions')"
                    />
                </div>

                <AppInput
                    v-model="form.price"
                    type="nominal"
                    label="Harga Paket"
                    placeholder="350.000"
                    required
                    :error="api.getError('price')"
                />

                <AppCheckboxGroup
                    v-model="form.default_operating_days"
                    label="Hari Operasional Default"
                    :options="dayOptions"
                    required
                    :error="api.getError('default_operating_days')"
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
                    form="plan-form"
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
