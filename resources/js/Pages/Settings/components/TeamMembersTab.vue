<script setup lang="ts">
import { Bike, Pencil, Plus, Trash2, Users } from 'lucide-vue-next';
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
import { useKitchen } from '@/composables/useKitchen';
import { useSettingsApi } from '@/Pages/Settings/api';
import SettingsSkeleton from '@/Pages/Settings/skeletons.vue';
import type { SelectOption, TeamMember, UserRole } from '@/types';

const api = useSettingsApi();
const confirmDialog = useConfirm();
const { user: currentUser } = useKitchen();

const loadingList = ref(true);
const items = ref<TeamMember[]>([]);
const modalOpen = ref(false);
const editingId = ref<number | null>(null);

const roleOptions: SelectOption<UserRole>[] = [
    {
        label: 'Pemilik Dapur',
        value: 'owner',
        description: 'Akses penuh seluruh pengaturan & operasional',
    },
    {
        label: 'Admin',
        value: 'admin',
        description: 'Kelola pelanggan, pesanan, dispatch & cetak label',
    },
    {
        label: 'Tim Dapur',
        value: 'kitchen_staff',
        description: 'Akses Kitchen Sheet & cetak stiker label',
    },
    {
        label: 'Kurir',
        value: 'courier',
        description: 'Mode Kurir mobile-first khusus zona tugasnya',
    },
];

const form = ref<{
    name: string;
    email: string;
    phone: string;
    password: string;
    role: UserRole;
    courier_code: string;
    max_boxes_override: number | null;
    max_stops_override: number | null;
    is_active: boolean;
}>({
    name: '',
    email: '',
    phone: '',
    password: '',
    role: 'courier',
    courier_code: '',
    max_boxes_override: null,
    max_stops_override: null,
    is_active: true,
});

async function load(): Promise<void> {
    loadingList.value = true;

    try {
        const res = await api.fetchTeamMembers();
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
        email: '',
        phone: '',
        password: '',
        role: 'courier',
        courier_code: '',
        max_boxes_override: null,
        max_stops_override: null,
        is_active: true,
    };
    modalOpen.value = true;
}

function openEdit(member: TeamMember): void {
    api.clearErrors();
    editingId.value = member.id;
    form.value = {
        name: member.name,
        email: member.email,
        phone: member.phone ?? '',
        password: '',
        role: member.role,
        courier_code: member.courier_code ?? '',
        max_boxes_override: member.max_boxes_override,
        max_stops_override: member.max_stops_override,
        is_active: member.is_active,
    };
    modalOpen.value = true;
}

async function submit(): Promise<void> {
    const payload: Record<string, unknown> = {
        name: form.value.name,
        email: form.value.email,
        phone: form.value.phone || null,
        role: form.value.role,
        is_active: form.value.is_active,
    };

    if (form.value.password !== '') {
        payload.password = form.value.password;
    }

    if (form.value.role === 'courier') {
        payload.courier_code = form.value.courier_code || null;
        payload.max_boxes_override = form.value.max_boxes_override;
        payload.max_stops_override = form.value.max_stops_override;
    }

    if (editingId.value === null) {
        await api.createTeamMember(payload);
    } else {
        await api.editTeamMember(editingId.value, payload);
    }

    modalOpen.value = false;
    await load();
}

function askDelete(member: TeamMember): void {
    confirmDialog.ask(
        {
            title: `Hapus akun ${member.name}?`,
            description:
                'Pengguna ini tidak akan bisa login lagi ke dapur Anda.',
            confirmText: 'Hapus',
            destructive: true,
        },
        async () => {
            await api.removeTeamMember(member.id);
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
                    Tim Dapur & Kurir
                </h2>
                <p class="text-xs text-muted-foreground">
                    Setiap akun yang dibuat otomatis tertempel khusus ke dapur
                    Anda.
                </p>
            </div>
            <Button type="button" size="sm" @click="openCreate">
                <Plus class="size-4" />
                <span>Tambah Anggota</span>
            </Button>
        </div>

        <SettingsSkeleton v-if="loadingList" />

        <AppEmptyState
            v-else-if="items.length === 0"
            :icon="Users"
            title="Belum Ada Anggota Tim"
            description="Tambahkan admin, staf dapur, dan kurir internal Anda."
        />

        <div v-else class="grid gap-3 sm:grid-cols-2">
            <Card v-for="member in items" :key="member.id" class="p-4">
                <div class="flex items-start justify-between gap-2">
                    <div class="flex min-w-0 flex-col gap-1">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <Badge
                                :variant="
                                    member.role === 'courier'
                                        ? 'brandSoft'
                                        : 'secondary'
                                "
                            >
                                <Bike
                                    v-if="member.role === 'courier'"
                                    class="size-3"
                                />
                                <span>{{ member.role_label }}</span>
                            </Badge>
                            <Badge v-if="member.courier_code" variant="outline">
                                {{ member.courier_code }}
                            </Badge>
                            <Badge
                                :variant="
                                    member.is_active ? 'success' : 'destructive'
                                "
                            >
                                {{ member.is_active ? 'Aktif' : 'Nonaktif' }}
                            </Badge>
                        </div>

                        <p
                            class="mt-1 truncate text-sm font-semibold text-foreground"
                        >
                            {{ member.name }}
                            <span
                                v-if="member.id === currentUser?.id"
                                class="text-xs font-normal text-muted-foreground"
                            >
                                (Anda)
                            </span>
                        </p>
                        <p class="truncate text-xs text-muted-foreground">
                            {{ member.email }}
                            <span v-if="member.phone">
                                · {{ member.phone }}</span
                            >
                        </p>
                    </div>

                    <div class="flex shrink-0 items-center gap-1">
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            @click="openEdit(member)"
                        >
                            <Pencil class="size-4" />
                        </Button>
                        <Button
                            v-if="member.id !== currentUser?.id"
                            type="button"
                            variant="ghost"
                            size="icon"
                            class="text-destructive hover:text-destructive"
                            @click="askDelete(member)"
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
                    ? 'Tambah Anggota Tim / Kurir'
                    : 'Edit Anggota Tim / Kurir'
            "
        >
            <form
                id="team-member-form"
                class="flex flex-col gap-3.5"
                @submit.prevent="submit"
            >
                <AppInput
                    v-model="form.name"
                    label="Nama Lengkap"
                    placeholder="Budi Santoso"
                    required
                    :error="api.getError('name')"
                />

                <div class="grid gap-3 sm:grid-cols-2">
                    <AppInput
                        v-model="form.email"
                        type="email"
                        label="Email Login"
                        placeholder="budi@dapursari.test"
                        required
                        :error="api.getError('email')"
                    />
                    <AppInput
                        v-model="form.phone"
                        type="phone"
                        label="No. WhatsApp"
                        placeholder="62812xxxxxxxx"
                        :error="api.getError('phone')"
                    />
                </div>

                <AppDropdown
                    v-model="form.role"
                    label="Peran (Role)"
                    :options="roleOptions"
                    required
                    :error="api.getError('role')"
                />

                <AppInput
                    v-model="form.password"
                    type="password"
                    :label="
                        editingId === null
                            ? 'Password Awal'
                            : 'Password Baru (Opsional)'
                    "
                    :placeholder="
                        editingId === null
                            ? 'Minimal 6 karakter'
                            : 'Kosongkan jika tidak ingin mengubah password'
                    "
                    :required="editingId === null"
                    :error="api.getError('password')"
                />

                <template v-if="form.role === 'courier'">
                    <AppInput
                        v-model="form.courier_code"
                        label="Kode Kurir di Stiker Label"
                        placeholder="K-Budi"
                        hint="Contoh tercetak di stiker: SIANG | Z1 | K-Budi #01"
                        required
                        :error="api.getError('courier_code')"
                    />

                    <div class="grid grid-cols-2 gap-3">
                        <AppInput
                            v-model="form.max_boxes_override"
                            type="number"
                            label="Override Maks. Kotak"
                            placeholder="Default dapur"
                            :error="api.getError('max_boxes_override')"
                        />
                        <AppInput
                            v-model="form.max_stops_override"
                            type="number"
                            label="Override Maks. Titik"
                            placeholder="Default dapur"
                            :error="api.getError('max_stops_override')"
                        />
                    </div>
                </template>

                <AppSwitch
                    v-model="form.is_active"
                    label="Akun Aktif"
                    description="Nonaktifkan jika staf/kurir sedang cuti atau berhenti."
                    :disabled="editingId === currentUser?.id"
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
                    form="team-member-form"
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
