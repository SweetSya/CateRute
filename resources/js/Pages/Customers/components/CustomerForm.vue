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
import { useCustomersApi } from '@/Pages/Customers/api';
import LocationPickerField from '@/Pages/Customers/components/LocationPickerField.vue';
import { index as customersIndex } from '@/routes/customers';
import type { Customer, DietaryTag, SelectOption } from '@/types';

const props = defineProps<{
    customer?: Customer | null;
    submitting?: boolean;
    getError: (field: string) => string | null;
}>();

const emit = defineEmits<{
    submit: [payload: Record<string, unknown>];
}>();

const tagsApi = useCustomersApi();
const dietaryTags = ref<DietaryTag[]>([]);

const form = ref<{
    name: string;
    phone: string;
    address: string;
    short_address: string;
    landmark: string;
    latitude: number | null;
    longitude: number | null;
    raw_maps_url: string;
    dietary_tag_ids: number[];
    dietary_notes: string;
    is_vip: boolean;
    is_active: boolean;
}>({
    name: '',
    phone: '',
    address: '',
    short_address: '',
    landmark: '',
    latitude: null,
    longitude: null,
    raw_maps_url: '',
    dietary_tag_ids: [],
    dietary_notes: '',
    is_vip: false,
    is_active: true,
});

function hydrate(customer: Customer): void {
    form.value = {
        name: customer.name,
        phone: customer.phone,
        address: customer.address,
        short_address: customer.short_address ?? '',
        landmark: customer.landmark ?? '',
        latitude: customer.latitude,
        longitude: customer.longitude,
        raw_maps_url: customer.raw_maps_url ?? '',
        dietary_tag_ids:
            customer.dietary_tag_ids ??
            customer.dietary_tags?.map((t) => t.id) ??
            [],
        dietary_notes: customer.dietary_notes ?? '',
        is_vip: customer.is_vip,
        is_active: customer.is_active,
    };
}

watch(
    () => props.customer,
    (value) => {
        if (value) {
            hydrate(value);
        }
    },
    { immediate: true },
);

onMounted(async () => {
    const res = await tagsApi.fetchDietaryTags();
    dietaryTags.value = res.data.filter((tag) => tag.is_active);
});

const dietaryTagOptions = computed<SelectOption<number>[]>(() =>
    dietaryTags.value.map((tag) => ({
        label: tag.name,
        value: tag.id,
    })),
);

function handleSubmit(): void {
    emit('submit', {
        name: form.value.name,
        phone: form.value.phone,
        address: form.value.address,
        short_address: form.value.short_address || null,
        landmark: form.value.landmark || null,
        latitude: form.value.latitude,
        longitude: form.value.longitude,
        raw_maps_url: form.value.raw_maps_url || null,
        dietary_tag_ids: form.value.dietary_tag_ids,
        dietary_notes: form.value.dietary_notes || null,
        is_vip: form.value.is_vip,
        is_active: form.value.is_active,
    });
}
</script>

<template>
    <form class="flex flex-col gap-5" @submit.prevent="handleSubmit">
        <Card>
            <CardHeader>
                <CardTitle>Profil & Alamat Pelanggan</CardTitle>
                <CardDescription>
                    Zona pengantaran tidak perlu diinput manual — sistem akan
                    mengelompokkannya otomatis via Haversine.
                </CardDescription>
            </CardHeader>

            <CardContent class="flex flex-col gap-4">
                <div class="grid gap-4 sm:grid-cols-2">
                    <AppInput
                        v-model="form.name"
                        label="Nama Pelanggan"
                        placeholder="Andi Pratama"
                        required
                        :error="props.getError('name')"
                    />
                    <AppInput
                        v-model="form.phone"
                        type="phone"
                        label="No. WhatsApp"
                        placeholder="0812xxxxxxxx / 62812xxxxxxxx"
                        hint="Otomatis dinormalisasi untuk tombol Chat WA kurir."
                        required
                        :error="props.getError('phone')"
                    />
                </div>

                <AppTextarea
                    v-model="form.address"
                    label="Alamat Lengkap"
                    placeholder="Jl. Sudirman No. 10, RT 02/04, Karet Semanggi"
                    required
                    :error="props.getError('address')"
                />

                <div class="grid gap-4 sm:grid-cols-2">
                    <AppInput
                        v-model="form.short_address"
                        label="Alamat Singkat (Untuk Stiker Label)"
                        placeholder="Jl. Sudirman No. 10"
                        hint="Opsional, otomatis dipotong dari alamat lengkap jika dikosongkan."
                        :error="props.getError('short_address')"
                    />
                    <AppInput
                        v-model="form.landmark"
                        label="Patokan Rumah / Kantor"
                        placeholder="Pagar hitam sebelah apotek, titip satpam"
                        :error="props.getError('landmark')"
                    />
                </div>

                <LocationPickerField
                    v-model:latitude="form.latitude"
                    v-model:longitude="form.longitude"
                    v-model:raw-maps-url="form.raw_maps_url"
                    :lat-error="props.getError('latitude')"
                    :lng-error="props.getError('longitude')"
                />
            </CardContent>
        </Card>

        <Card>
            <CardHeader>
                <CardTitle>Pantangan / Alergi Default & Prioritas</CardTitle>
                <CardDescription>
                    Akan otomatis muncul di Kitchen Sheet & tercetak tebal pada
                    stiker kotak makan.
                </CardDescription>
            </CardHeader>

            <CardContent class="flex flex-col gap-4">
                <AppDropdown
                    v-model="form.dietary_tag_ids"
                    label="Tag Alergi / Pantangan Permanen"
                    placeholder="Pilih tag pantangan (opsional)..."
                    :options="dietaryTagOptions"
                    multiple
                    searchable
                    clearable
                    :error="props.getError('dietary_tag_ids')"
                />

                <AppInput
                    v-model="form.dietary_notes"
                    label="Catatan Pantangan Tambahan"
                    placeholder="Misal: Nasi setengah, sambal dipisah"
                    :error="props.getError('dietary_notes')"
                />

                <div class="grid gap-3 sm:grid-cols-2">
                    <AppSwitch
                        v-model="form.is_vip"
                        label="Tandai Pelanggan VIP"
                        description="Memudahkan identifikasi saat override urutan rute prioritas."
                    />
                    <AppSwitch
                        v-model="form.is_active"
                        label="Pelanggan Aktif"
                        description="Nonaktifkan jika pelanggan sudah tidak berlangganan/memesan."
                    />
                </div>
            </CardContent>
        </Card>

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <Button as-child variant="outline">
                <Link :href="customersIndex.url()">Batal</Link>
            </Button>
            <Button type="submit" :disabled="props.submitting">
                <Save class="size-4" />
                <span>{{
                    props.submitting ? 'Menyimpan...' : 'Simpan Pelanggan'
                }}</span>
            </Button>
        </div>
    </form>
</template>
