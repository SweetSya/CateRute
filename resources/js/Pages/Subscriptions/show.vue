<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, CalendarOff, Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { onMounted, ref } from 'vue';
import AppConfirmDialog from '@/components/ui/AppConfirmDialog.vue';
import AppPageHeader from '@/components/ui/AppPageHeader.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { useConfirm } from '@/composables/useConfirm';
import { useFormatter } from '@/composables/useFormatter';
import AppLayout from '@/layouts/AppLayout.vue';
import { useSubscriptionsApi } from '@/Pages/Subscriptions/api';
import SkipDayModal from '@/Pages/Subscriptions/components/SkipDayModal.vue';
import SubscriptionsSkeleton from '@/Pages/Subscriptions/skeletons.vue';
import {
    edit as editSubscriptionPage,
    index as subscriptionsIndex,
} from '@/routes/subscriptions';
import type { Subscription, SubscriptionSkip } from '@/types';

const props = defineProps<{
    subscriptionId: number;
}>();

const api = useSubscriptionsApi();
const confirmDialog = useConfirm();
const { formatDate } = useFormatter();

const loading = ref(true);
const subscription = ref<Subscription | null>(null);
const skipModalOpen = ref(false);

async function load(): Promise<void> {
    loading.value = true;

    try {
        const res = await api.fetchDetail(props.subscriptionId);
        subscription.value = res.data;
    } finally {
        loading.value = false;
    }
}

onMounted(load);

async function handleAddSkip(payload: {
    skip_date: string;
    subscription_time_slot_id: number | null;
    reason: string | null;
}): Promise<void> {
    if (!subscription.value) {
        return;
    }

    const res = await api.addSkip(subscription.value.id, payload);
    subscription.value = res.data;
    skipModalOpen.value = false;
}

function askRemoveSkip(skip: SubscriptionSkip): void {
    confirmDialog.ask(
        {
            title: `Batalkan skip tanggal ${formatDate(skip.skip_date)}?`,
            description: 'Tanggal berakhir paket akan disesuaikan kembali.',
            confirmText: 'Batalkan Skip',
            destructive: true,
        },
        async () => {
            const res = await api.removeSkip(skip.id);
            subscription.value = res.data;
        },
    );
}
</script>

<template>
    <AppLayout>
        <Head :title="subscription?.customer?.name ?? 'Detail Langganan'" />

        <div class="flex flex-col gap-5">
            <AppPageHeader
                :title="subscription?.customer?.name ?? 'Detail Langganan'"
                :subtitle="
                    subscription
                        ? `Periode ${formatDate(subscription.start_date)} – ${formatDate(subscription.end_date)} (${subscription.total_days} hari)`
                        : ''
                "
            >
                <template #actions>
                    <Button as-child variant="outline" size="sm">
                        <Link :href="subscriptionsIndex.url()">
                            <ArrowLeft class="size-4" />
                            <span>Kembali</span>
                        </Link>
                    </Button>
                    <Button
                        v-if="subscription"
                        as-child
                        variant="outline"
                        size="sm"
                    >
                        <Link :href="editSubscriptionPage.url(subscription.id)">
                            <Pencil class="size-4" />
                            <span>Edit</span>
                        </Link>
                    </Button>
                    <Button
                        v-if="subscription"
                        type="button"
                        size="sm"
                        @click="
                            api.clearErrors();
                            skipModalOpen = true;
                        "
                    >
                        <Plus class="size-4" />
                        <span>Catat Skip</span>
                    </Button>
                </template>
            </AppPageHeader>

            <SubscriptionsSkeleton v-if="loading" />

            <div v-else-if="subscription" class="grid gap-4 lg:grid-cols-2">
                <Card>
                    <CardHeader>
                        <CardTitle>Slot Pengiriman Aktif</CardTitle>
                        <CardDescription>
                            Tanggal berakhir masing-masing kloter diperpanjang
                            otomatis saat ada skip.
                        </CardDescription>
                    </CardHeader>
                    <CardContent class="flex flex-col gap-3">
                        <div
                            v-for="slot in subscription.time_slots ?? []"
                            :key="slot.id"
                            class="flex items-center justify-between rounded-xl border border-border bg-secondary/50 p-3.5"
                        >
                            <div>
                                <div class="flex items-center gap-2">
                                    <Badge variant="brandSoft">{{
                                        slot.time_slot?.code
                                    }}</Badge>
                                    <span
                                        class="text-sm font-semibold text-foreground"
                                    >
                                        {{ slot.portions }} porsi/hari
                                    </span>
                                </div>
                                <p class="mt-1 text-xs text-muted-foreground">
                                    {{ formatDate(slot.start_date) }} →
                                    {{ formatDate(slot.end_date) }}
                                </p>
                            </div>
                            <Badge variant="outline"
                                >{{ slot.total_days }} hari</Badge
                            >
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <CardTitle>Daftar Hari Libur (Skip)</CardTitle>
                                <CardDescription>
                                    Pelanggan tidak akan dimasak & dikirim pada
                                    tanggal di bawah.
                                </CardDescription>
                            </div>
                            <Badge variant="warning">
                                {{ subscription.skips?.length ?? 0 }} Skip
                            </Badge>
                        </div>
                    </CardHeader>
                    <CardContent>
                        <div
                            v-if="(subscription.skips?.length ?? 0) === 0"
                            class="flex flex-col items-center justify-center rounded-xl border border-dashed border-border py-8 text-center"
                        >
                            <CalendarOff
                                class="mb-2 size-6 text-muted-foreground"
                            />
                            <p class="text-sm font-medium text-foreground">
                                Belum ada jadwal skip
                            </p>
                            <p class="mt-0.5 text-xs text-muted-foreground">
                                Klik "Catat Skip" jika pelanggan meliburkan
                                hari/kloter tertentu.
                            </p>
                        </div>

                        <div v-else class="flex flex-col gap-2">
                            <div
                                v-for="skip in subscription.skips"
                                :key="skip.id"
                                class="flex items-center justify-between gap-2 rounded-xl border border-border bg-white p-3"
                            >
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span
                                            class="text-sm font-semibold text-foreground"
                                        >
                                            {{ formatDate(skip.skip_date) }}
                                        </span>
                                        <Badge
                                            variant="brandSoft"
                                            class="text-[10px]"
                                        >
                                            {{
                                                skip.subscription_time_slot
                                                    ?.time_slot?.code ?? 'Slot'
                                            }}
                                        </Badge>
                                    </div>
                                    <p
                                        v-if="skip.reason"
                                        class="mt-0.5 text-xs text-muted-foreground"
                                    >
                                        {{ skip.reason }}
                                    </p>
                                </div>

                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon"
                                    class="size-8 text-destructive hover:text-destructive"
                                    @click="askRemoveSkip(skip)"
                                >
                                    <Trash2 class="size-3.5" />
                                </Button>
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </div>

        <SkipDayModal
            v-if="subscription"
            v-model:open="skipModalOpen"
            :subscription="subscription"
            :loading="api.loading.value"
            :get-error="api.getError"
            @submit="handleAddSkip"
        />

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
