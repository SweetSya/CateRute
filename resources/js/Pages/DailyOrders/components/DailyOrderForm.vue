<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Save } from 'lucide-vue-next';
import { computed, onMounted, ref, watch } from 'vue';
import AppDropdown from '@/components/ui/AppDropdown.vue';
import AppInput from '@/components/ui/AppInput.vue';
import AppSwitch from '@/components/ui/AppSwitch.vue';
import AppTextarea from '@/components/ui/AppTextarea.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import LocationPickerField from '@/Pages/Customers/components/LocationPickerField.vue';
import { useDailyOrdersApi } from '@/Pages/DailyOrders/api';
import { index as dailyOrdersIndex } from '@/routes/daily-orders';
import type {
    Customer,
    DailyOrder,
    DailyOrderStatus,
    DietaryTag,
    SelectOption,
    TimeSlot,
} from '@/types';

const props = defineProps<{
    order?: DailyOrder | null;
    submitting?: boolean;
    getError: (field: string) => string | null;
}>();

const emit = defineEmits<{
    submit: [payload: Record<string, unknown>];
}>();

const lookupApi = useDailyOrdersApi();
const customers = ref<Customer[]>([]);
const timeSlots = ref<TimeSlot[]>([]);
const dietaryTags = ref<DietaryTag[]>([]);

const todayIso = new Date().toISOString().slice(0, 10);

const statusOptions: SelectOption<DailyOrderStatus>[] = [
    { label: 'Confirmed (Masuk Kitchen Sheet)', value: 'confirmed' },
    { label: 'Pending (Menunggu Konfirmasi)', value: 'pending' },
    { label: 'Cancelled (Dibatalkan)', value: 'cancelled' },
];

const useAddressOverride = ref(false);

const form = ref<{
    customer_id: number | null;
    time_slot_id: number | null;
    order_date: string;
    menu_name: string;
    portions: number;
    dietary_tag_ids: number[];
    dietary_notes: string;
    total_price: number | null;
    status: DailyOrderStatus;
    notes: string;
    address_override: string;
    short_address_override: string;
    landmark_override: string;
    latitude_override: number | null;
    longitude_override: number | null;
    raw_maps_url: string;
}>({
    customer_id: null,
    time_slot_id: null,
    order_date: todayIso,
    menu_name: '',
    portions: 1,
    dietary_tag_ids: [],
    dietary_notes: '',
    total_price: 0,
    status: 'confirmed',
    notes: '',
    address_override: '',
    short_address_override: '',
    landmark_override: '',
    latitude_override: null,
    longitude_override: null,
    raw_maps_url: '',
});

function hydrate(order: DailyOrder): void {
    useAddressOverride.value = order.has_address_override;
    form.value = {
        customer_id: order.customer_id,
        time_slot_id: order.time_slot_id,
        order_date: order.order_date,
        menu_name: order.menu_name ?? '',
        portions: order.portions,
        dietary_tag_ids:
            order.dietary_tag_ids ?? order.dietary_tags?.map((t) => t.id) ?? [],
        dietary_notes: order.dietary_notes ?? '',
        total_price: order.total_price,
        status: order.status,
        notes: order.notes ?? '',
        address_override: order.address_override ?? '',
        short_address_override: order.short_address_override ?? '',
        landmark_override: order.landmark_override ?? '',
        latitude_override: order.latitude_override,
        longitude_override: order.longitude_override,
        raw_maps_url: '',
    };
}

watch(
    () => props.order,
    (value) => {
        if (value) {
            hydrate(value);
        }
    },
    { immediate: true },
);

onMounted(async () => {
    const [customersRes, slotsRes, tagsRes] = await Promise.all([
        lookupApi.fetchCustomers(),
        lookupApi.fetchTimeSlots(),
        lookupApi.fetchDietaryTags(),
    ]);

    customers.value = customersRes.data;
    timeSlots.value = slotsRes.data.filter((s) => s.is_active);
    dietaryTags.value = tagsRes.data.filter((t) => t.is_active);

    if (!props.order && timeSlots.value[0]) {
        form.value.time_slot_id = timeSlots.value[0].id;
    }
});

const customerOptions = computed<SelectOption<number>[]>(() =>
    customers.value.map((c) => ({
        label: c.name,
        value: c.id,
        description: `${c.phone} · ${c.short_address || c.address}`,
    })),
);

const timeSlotOptions = computed<SelectOption<number>[]>(() =>
    timeSlots.value.map((s) => ({
        label: `${s.code} — ${s.name}`,
        value: s.id,
        description: `${s.start_time} – ${s.end_time}`,
    })),
);

const dietaryTagOptions = computed<SelectOption<number>[]>(() =>
    dietaryTags.value.map((t) => ({
        label: t.name,
        value: t.id,
    })),
);

function handleCustomerChange(val: number | number[] | null): void {
    const id = typeof val === 'number' ? val : null;
    form.value.customer_id = id;

    if (props.order || !id) {
        return;
    }

    const selected = customers.value.find((c) => c.id === id);

    if (!selected) {
        return;
    }

    // Auto-prefill customer's default dietary tags & notes for convenience, editable per order
    form.value.dietary_tag_ids =
        selected.dietary_tag_ids ??
        selected.dietary_tags?.map((t) => t.id) ??
        [];
    form.value.dietary_notes = selected.dietary_notes ?? '';
}

function handleSubmit(): void {
    const payload: Record<string, unknown> = {
        customer_id: form.value.customer_id,
        time_slot_id: form.value.time_slot_id,
        order_date: form.value.order_date,
        menu_name: form.value.menu_name || null,
        portions: form.value.portions,
        dietary_tag_ids: form.value.dietary_tag_ids,
        dietary_notes: form.value.dietary_notes || null,
        total_price: form.value.total_price ?? 0,
        status: form.value.status,
        notes: form.value.notes || null,
        address_override: useAddressOverride.value
            ? form.value.address_override || null
            : null,
        short_address_override: useAddressOverride.value
            ? form.value.short_address_override || null
            : null,
        landmark_override: useAddressOverride.value
            ? form.value.landmark_override || null
            : null,
        latitude_override: useAddressOverride.value
            ? form.value.latitude_override
            : null,
        longitude_override: useAddressOverride.value
            ? form.value.longitude_override
            : null,
    };

    emit('submit', payload);
}
</script>

<template>
    <form class="flex flex-col gap-5" @submit.prevent="handleSubmit">
        <Card>
            <CardHeader>
                <CardTitle>Detail Order Harian (PO / On-Demand)</CardTitle>
                <CardDescription>
                    Order berstatus Confirmed otomatis masuk ke Kitchen Sheet &
                    Auto-Zoning pada tanggal dan kloter terpilih.
                </CardDescription>
            </CardHeader>

            <CardContent class="flex flex-col gap-4">
                <div class="grid gap-4 sm:grid-cols-2">
                    <AppDropdown
                        :model-value="form.customer_id"
                        label="Pelanggan"
                        placeholder="Cari & pilih pelanggan..."
                        :options="customerOptions"
                        searchable
                        required
                        :error="props.getError('customer_id')"
                        @update:model-value="handleCustomerChange"
                    />

                    <AppDropdown
                        v-model="form.time_slot_id"
                        label="Time Slot (Kloter Antar)"
                        placeholder="Pilih kloter..."
                        :options="timeSlotOptions"
                        required
                        :error="props.getError('time_slot_id')"
                    />
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <AppInput
                        v-model="form.order_date"
                        type="date"
                        label="Tanggal Pengiriman"
                        required
                        :error="props.getError('order_date')"
                    />
                    <AppInput
                        v-model="form.portions"
                        type="number"
                        label="Jumlah Kotak"
                        suffix="kotak"
                        :min="1"
                        required
                        :error="props.getError('portions')"
                    />
                    <AppInput
                        v-model="form.total_price"
                        type="nominal"
                        label="Total Harga"
                        placeholder="35.000"
                        :error="props.getError('total_price')"
                    />
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <AppInput
                        v-model="form.menu_name"
                        label="Nama Menu Hari Ini (Opsional)"
                        placeholder="Misal: Paket Ayam Bakar / Bento Diet"
                        :error="props.getError('menu_name')"
                    />
                    <AppDropdown
                        v-model="form.status"
                        label="Status Order"
                        :options="statusOptions"
                        required
                        :error="props.getError('status')"
                    />
                </div>

                <AppDropdown
                    v-model="form.dietary_tag_ids"
                    label="Tag Pantangan Khusus Order Ini"
                    placeholder="Otomatis terisi dari profil pelanggan, bebas diubah per order..."
                    :options="dietaryTagOptions"
                    multiple
                    searchable
                    clearable
                    :error="props.getError('dietary_tag_ids')"
                />

                <AppInput
                    v-model="form.dietary_notes"
                    label="Catatan Pantangan / Modifikasi"
                    placeholder="Misal: Sambal dipisah, tanpa acar"
                    :error="props.getError('dietary_notes')"
                />

                <AppSwitch
                    v-model="useAddressOverride"
                    label="Kirim ke Alamat Berbeda Hari Ini (Override)"
                    description="Aktifkan jika hari ini pelanggan minta dikirim ke lokasi lain tanpa mengubah profil utama."
                />

                <div
                    v-if="useAddressOverride"
                    class="flex flex-col gap-4 rounded-2xl border border-primary/20 bg-primary-soft/30 p-4"
                >
                    <AppTextarea
                        v-model="form.address_override"
                        label="Alamat Pengiriman Sementara"
                        placeholder="Masukkan alamat tujuan khusus order ini"
                        :error="props.getError('address_override')"
                    />
                    <div class="grid gap-3 sm:grid-cols-2">
                        <AppInput
                            v-model="form.short_address_override"
                            label="Alamat Singkat (Label)"
                            :error="props.getError('short_address_override')"
                        />
                        <AppInput
                            v-model="form.landmark_override"
                            label="Patokan Sementara"
                            :error="props.getError('landmark_override')"
                        />
                    </div>
                    <LocationPickerField
                        v-model:latitude="form.latitude_override"
                        v-model:longitude="form.longitude_override"
                        v-model:raw-maps-url="form.raw_maps_url"
                        :lat-error="props.getError('latitude_override')"
                        :lng-error="props.getError('longitude_override')"
                    />
                </div>

                <AppTextarea
                    v-model="form.notes"
                    label="Catatan Internal Admin"
                    placeholder="Opsional"
                    :error="props.getError('notes')"
                />
            </CardContent>
        </Card>

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <Button as-child variant="outline">
                <Link :href="dailyOrdersIndex.url()">Batal</Link>
            </Button>
            <Button type="submit" :disabled="props.submitting">
                <Save class="size-4" />
                <span>{{
                    props.submitting ? 'Menyimpan...' : 'Simpan Order Harian'
                }}</span>
            </Button>
        </div>
    </form>
</template>
