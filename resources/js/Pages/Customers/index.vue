<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight, Plus, Users } from 'lucide-vue-next';
import { onMounted, ref, watch } from 'vue';
import AppConfirmDialog from '@/components/ui/AppConfirmDialog.vue';
import AppDropdown from '@/components/ui/AppDropdown.vue';
import AppEmptyState from '@/components/ui/AppEmptyState.vue';
import AppInput from '@/components/ui/AppInput.vue';
import AppPageHeader from '@/components/ui/AppPageHeader.vue';
import { Button } from '@/components/ui/button';
import { useConfirm } from '@/composables/useConfirm';
import AppLayout from '@/layouts/AppLayout.vue';
import { useCustomersApi } from '@/Pages/Customers/api';
import CustomerCard from '@/Pages/Customers/components/CustomerCard.vue';
import CustomersSkeleton from '@/Pages/Customers/skeletons.vue';
import { create as createCustomerPage } from '@/routes/customers';
import type { ApiMeta, Customer, SelectOption } from '@/types';

const api = useCustomersApi();
const confirmDialog = useConfirm();

const loadingList = ref(true);
const customers = ref<Customer[]>([]);
const meta = ref<ApiMeta>({ current_page: 1, last_page: 1, total: 0 });

const search = ref('');
const statusFilter = ref<string>('all');
const currentPage = ref(1);

const statusOptions: SelectOption<string>[] = [
    { label: 'Semua Status', value: 'all' },
    { label: 'Aktif Saja', value: 'active' },
    { label: 'Nonaktif', value: 'inactive' },
    { label: 'VIP Saja', value: 'vip' },
];

let searchTimeout: ReturnType<typeof setTimeout> | null = null;

async function load(page = 1): Promise<void> {
    loadingList.value = true;
    currentPage.value = page;

    try {
        const res = await api.fetchList({
            search: search.value.trim() || undefined,
            is_active:
                statusFilter.value === 'active'
                    ? '1'
                    : statusFilter.value === 'inactive'
                      ? '0'
                      : undefined,
            is_vip: statusFilter.value === 'vip' ? '1' : undefined,
            page,
            per_page: 12,
        });

        customers.value = res.data;
        meta.value = res.meta ?? {
            current_page: 1,
            last_page: 1,
            total: res.data.length,
        };
    } finally {
        loadingList.value = false;
    }
}

onMounted(() => load(1));

watch(search, () => {
    if (searchTimeout) {
        clearTimeout(searchTimeout);
    }

    searchTimeout = setTimeout(() => {
        void load(1);
    }, 300);
});

watch(statusFilter, () => {
    void load(1);
});

function askDelete(customer: Customer): void {
    confirmDialog.ask(
        {
            title: `Hapus pelanggan ${customer.name}?`,
            description:
                'Data pelanggan akan diarsipkan (soft delete) agar histori pengiriman tetap aman.',
            confirmText: 'Hapus',
            destructive: true,
        },
        async () => {
            await api.remove(customer.id);
            await load(currentPage.value);
        },
    );
}
</script>

<template>
    <AppLayout>
        <Head title="Pelanggan" />

        <div class="flex flex-col gap-5">
            <AppPageHeader
                title="Pelanggan"
                :subtitle="`Total ${meta.total ?? 0} pelanggan tersimpan beserta titik koordinat pengantaran`"
            >
                <template #actions>
                    <Button as-child size="sm">
                        <Link :href="createCustomerPage.url()">
                            <Plus class="size-4" />
                            <span>Tambah Pelanggan</span>
                        </Link>
                    </Button>
                </template>
            </AppPageHeader>

            <div class="grid gap-3 sm:grid-cols-3">
                <div class="sm:col-span-2">
                    <AppInput
                        v-model="search"
                        type="search"
                        placeholder="Cari nama, nomor WA, alamat, atau patokan..."
                    />
                </div>
                <AppDropdown
                    v-model="statusFilter"
                    :options="statusOptions"
                    placeholder="Filter status"
                />
            </div>

            <CustomersSkeleton v-if="loadingList" />

            <AppEmptyState
                v-else-if="customers.length === 0"
                :icon="Users"
                title="Belum Ada Pelanggan"
                description="Tambahkan pelanggan beserta titik koordinat lokasi agar siap masuk Auto-Zoning & optimasi rute."
            >
                <template #action>
                    <Button as-child>
                        <Link :href="createCustomerPage.url()">
                            <Plus class="size-4" />
                            <span>Tambah Pelanggan Pertama</span>
                        </Link>
                    </Button>
                </template>
            </AppEmptyState>

            <template v-else>
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    <CustomerCard
                        v-for="customer in customers"
                        :key="customer.id"
                        :customer="customer"
                        @delete="askDelete"
                    />
                </div>

                <div
                    v-if="(meta.last_page ?? 1) > 1"
                    class="flex items-center justify-between gap-2 pt-2"
                >
                    <span class="text-xs text-muted-foreground">
                        Halaman {{ meta.current_page }} dari
                        {{ meta.last_page }}
                    </span>
                    <div class="flex items-center gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            :disabled="(meta.current_page ?? 1) <= 1"
                            @click="load((meta.current_page ?? 1) - 1)"
                        >
                            <ChevronLeft class="size-4" />
                            <span>Sebelumnya</span>
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            :disabled="
                                (meta.current_page ?? 1) >=
                                (meta.last_page ?? 1)
                            "
                            @click="load((meta.current_page ?? 1) + 1)"
                        >
                            <span>Berikutnya</span>
                            <ChevronRight class="size-4" />
                        </Button>
                    </div>
                </div>
            </template>
        </div>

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
    </AppLayout>
</template>
