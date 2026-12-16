<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Minus, Plus, Save } from 'lucide-vue-next';
import { computed, onMounted, ref, watch } from 'vue';
import AppCheckboxGroup from '@/components/ui/AppCheckboxGroup.vue';
import AppDropdown from '@/components/ui/AppDropdown.vue';
import AppInput from '@/components/ui/AppInput.vue';
import AppTextarea from '@/components/ui/AppTextarea.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { useSubscriptionsApi } from '@/Pages/Subscriptions/api';
import { index as subscriptionsIndex } from '@/routes/subscriptions';
import type {
    Customer,
    SelectOption,
    Subscription,
    SubscriptionPlan,
    SubscriptionStatus,
    TimeSlot,
} from '@/types';

const props = defineProps<{
    subscription?: Subscription | null;
    submitting?: boolean;
    getError: (field: string) => string | null;
}>();

const emit = defineEmits<{
    submit: [payload: Record<string, unknown>];
}>();

const lookupApi = useSubscriptionsApi();
const customers = ref<Customer[]>([]);
const plans = ref<SubscriptionPlan[]>([]);
const timeSlots = ref<TimeSlot[]>([]);

const dayOptions: SelectOption<number>[] = [
    { label: 'Sen', value: 1 },
    { label: 'Sel', value: 2 },
    { label: 'Rab', value: 3 },
    { label: 'Kam', value: 4 },
    { label: 'Jum', value: 5 },
    { label: 'Sab', value: 6 },
    { label: 'Min', value: 7 },
];

const statusOptions: SelectOption<SubscriptionStatus>[] = [
    { label: 'Aktif', value: 'active' },
    { label: 'Dijeda (Paused)', value: 'paused' },
    { label: 'Selesai', value: 'completed' },
    { label: 'Dibatalkan', value: 'cancelled' },
];

const todayIso = new Date().toISOString().slice(0, 10);

const form = ref<{
    customer_id: number | null;
    subscription_plan_id: number | null;
    total_days: number;
    operating_days: number[];
    start_date: string;
    status: SubscriptionStatus;
    notes: string;
}>({
    customer_id: null,
    subscription_plan_id: null,
    total_days: 10,
    operating_days: [1, 2, 3, 4, 5],
    start_date: todayIso,
    status: 'active',
    notes: '',
});

const selectedSlots = ref<
    Record<number, { enabled: boolean; portions: number }>
>({});

function ensureSlotEntries(): void {
    for (const slot of timeSlots.value) {
        if (!selectedSlots.value[slot.id]) {
            selectedSlots.value[slot.id] = { enabled: false, portions: 1 };
        }
    }
}

function hydrate(sub: Subscription): void {
    form.value = {
        customer_id: sub.customer_id,
        subscription_plan_id: sub.subscription_plan_id,
        total_days: sub.total_days,
        operating_days: [...sub.operating_days],
        start_date: sub.start_date,
        status: sub.status,
        notes: sub.notes ?? '',
    };

    const mapped: Record<number, { enabled: boolean; portions: number }> = {};

    for (const slot of timeSlots.value) {
        mapped[slot.id] = { enabled: false, portions: 1 };
    }

    for (const item of sub.time_slots ?? []) {
        mapped[item.time_slot_id] = { enabled: true, portions: item.portions };
    }

    selectedSlots.value = mapped;
}

watch(
    () => props.subscription,
    (value) => {
        if (value) {
            hydrate(value);
        }
    },
    { immediate: true },
);

onMounted(async () => {
    const [customersRes, plansRes, slotsRes] = await Promise.all([
        lookupApi.fetchCustomers(),
        lookupApi.fetchPlans(),
        lookupApi.fetchTimeSlots(),
    ]);

    customers.value = customersRes.data;
    plans.value = plansRes.data.filter((p) => p.is_active);
    timeSlots.value = slotsRes.data.filter((s) => s.is_active);
    ensureSlotEntries();

    if (props.subscription) {
        hydrate(props.subscription);
    } else if (timeSlots.value[0]) {
        selectedSlots.value[timeSlots.value[0].id] = {
            enabled: true,
            portions: 1,
        };
    }
});

const customerOptions = computed<SelectOption<number>[]>(() =>
    customers.value.map((c) => ({
        label: c.name,
        value: c.id,
        description: `${c.phone} · ${c.short_address || c.address}`,
    })),
);

const planOptions = computed<SelectOption<number>[]>(() =>
    plans.value.map((p) => ({
        label: p.name,
        value: p.id,
        description: `${p.total_days} hari · ${p.default_portions} porsi/slot`,
    })),
);

function handlePlanChange(planId: number | number[] | null): void {
    const id = typeof planId === 'number' ? planId : null;
    form.value.subscription_plan_id = id;

    if (!id) {
        return;
    }

    const plan = plans.value.find((p) => p.id === id);

    if (!plan) {
        return;
    }

    form.value.total_days = plan.total_days;
    form.value.operating_days = [...plan.default_operating_days];

    for (const slotId of Object.keys(selectedSlots.value)) {
        const entry = selectedSlots.value[Number(slotId)];

        if (entry) {
            entry.portions = plan.default_portions;
        }
    }
}

function toggleSlot(slotId: number, checked: boolean): void {
    const existing = selectedSlots.value[slotId] ?? {
        enabled: false,
        portions: 1,
    };
    selectedSlots.value[slotId] = { ...existing, enabled: checked };
}

function adjustPortions(slotId: number, delta: number): void {
    const existing = selectedSlots.value[slotId] ?? {
        enabled: true,
        portions: 1,
    };
    selectedSlots.value[slotId] = {
        ...existing,
        enabled: true,
        portions: Math.max(1, existing.portions + delta),
    };
}

function handleSubmit(): void {
    const chosenSlots = Object.entries(selectedSlots.value)
        .filter(([, cfg]) => cfg.enabled)
        .map(([slotId, cfg]) => ({
            time_slot_id: Number(slotId),
            portions: cfg.portions,
        }));

    emit('submit', {
        customer_id: form.value.customer_id,
        subscription_plan_id: form.value.subscription_plan_id,
        total_days: form.value.total_days,
        operating_days: form.value.operating_days,
        start_date: form.value.start_date,
        status: form.value.status,
        notes: form.value.notes || null,
        time_slots: chosenSlots,
    });
}
</script>

<template>
    <form class="flex flex-col gap-5" @submit.prevent="handleSubmit">
        <Card>
            <CardHeader>
                <CardTitle>Detail Paket Langganan</CardTitle>
                <CardDescription>
                    Tanggal selesai dihitung otomatis sesuai total hari & hari
                    operasional yang dipilih.
                </CardDescription>
            </CardHeader>

            <CardContent class="flex flex-col gap-4">
                <div class="grid gap-4 sm:grid-cols-2">
                    <AppDropdown
                        v-model="form.customer_id"
                        label="Pelanggan"
                        placeholder="Cari & pilih pelanggan..."
                        :options="customerOptions"
                        searchable
                        required
                        :error="props.getError('customer_id')"
                    />

                    <AppDropdown
                        :model-value="form.subscription_plan_id"
                        label="Template Paket (Opsional)"
                        placeholder="Isi otomatis dari template..."
                        :options="planOptions"
                        clearable
                        :error="props.getError('subscription_plan_id')"
                        @update:model-value="handlePlanChange"
                    />
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <AppInput
                        v-model="form.total_days"
                        type="number"
                        label="Kuota Hari Kirim"
                        suffix="hari"
                        :min="1"
                        required
                        :error="props.getError('total_days')"
                    />
                    <AppInput
                        v-model="form.start_date"
                        type="date"
                        label="Tanggal Mulai"
                        required
                        :error="props.getError('start_date')"
                    />
                    <AppDropdown
                        v-model="form.status"
                        label="Status Langganan"
                        :options="statusOptions"
                        required
                        :error="props.getError('status')"
                    />
                </div>

                <AppCheckboxGroup
                    v-model="form.operating_days"
                    label="Hari Operasional Pengiriman"
                    :options="dayOptions"
                    required
                    :error="props.getError('operating_days')"
                />

                <div class="flex flex-col gap-2">
                    <span class="text-sm font-medium text-foreground">
                        Pilih Time Slot & Jumlah Porsi per Slot
                        <span class="text-primary">*</span>
                    </span>
                    <p
                        v-if="props.getError('time_slots')"
                        class="text-xs font-medium text-destructive"
                    >
                        {{ props.getError('time_slots') }}
                    </p>

                    <div class="grid gap-2.5 sm:grid-cols-2">
                        <div
                            v-for="slot in timeSlots"
                            :key="slot.id"
                            class="flex items-center justify-between gap-3 rounded-xl border p-3.5 transition-colors"
                            :class="
                                selectedSlots[slot.id]?.enabled
                                    ? 'border-primary bg-primary-soft/60'
                                    : 'border-border bg-white'
                            "
                        >
                            <label
                                class="flex flex-1 cursor-pointer items-center gap-2.5"
                            >
                                <Checkbox
                                    :model-value="
                                        selectedSlots[slot.id]?.enabled ?? false
                                    "
                                    @update:model-value="
                                        (val) => toggleSlot(slot.id, val)
                                    "
                                />
                                <div class="flex flex-col">
                                    <span
                                        class="text-sm font-semibold text-foreground"
                                    >
                                        {{ slot.code }} · {{ slot.name }}
                                    </span>
                                    <span class="text-xs text-muted-foreground">
                                        {{ slot.start_time }} –
                                        {{ slot.end_time }}
                                    </span>
                                </div>
                            </label>

                            <div class="flex items-center gap-1.5">
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="icon"
                                    class="size-8"
                                    :disabled="!selectedSlots[slot.id]?.enabled"
                                    @click="adjustPortions(slot.id, -1)"
                                >
                                    <Minus class="size-3.5" />
                                </Button>
                                <span
                                    class="w-8 text-center text-sm font-bold text-foreground"
                                >
                                    {{ selectedSlots[slot.id]?.portions ?? 1 }}
                                </span>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="icon"
                                    class="size-8"
                                    @click="adjustPortions(slot.id, 1)"
                                >
                                    <Plus class="size-3.5" />
                                </Button>
                            </div>
                        </div>
                    </div>
                </div>

                <AppTextarea
                    v-model="form.notes"
                    label="Catatan Langganan"
                    placeholder="Catatan internal admin (opsional)"
                    :error="props.getError('notes')"
                />
            </CardContent>
        </Card>

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <Button as-child variant="outline">
                <Link :href="subscriptionsIndex.url()">Batal</Link>
            </Button>
            <Button type="submit" :disabled="props.submitting">
                <Save class="size-4" />
                <span>{{
                    props.submitting ? 'Menyimpan...' : 'Simpan Langganan'
                }}</span>
            </Button>
        </div>
    </form>
</template>
