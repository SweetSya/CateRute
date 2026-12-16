<script setup lang="ts">
import {
    AlertTriangle,
    CheckCircle2,
    MapPin,
    MessageCircle,
    Navigation,
    Package,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import AppInput from '@/components/ui/AppInput.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { useFormatter } from '@/composables/useFormatter';
import { useKitchen } from '@/composables/useKitchen';
import type { Delivery } from '@/types';

const props = defineProps<{
    delivery: Delivery;
    isNextFocus?: boolean;
    busy?: boolean;
}>();

const emit = defineEmits<{
    deliver: [deliveryId: number, notes: string];
}>();

const { kitchen } = useKitchen();
const { buildWhatsAppUrl } = useFormatter();

const notes = ref('');

const seqBadge = computed(
    () => `#${String(props.delivery.sequence_number ?? 0).padStart(2, '0')}`,
);

const isDelivered = computed(() => props.delivery.status === 'delivered');

const waChatUrl = computed(() => {
    const kitchenName = kitchen.value?.name ?? 'Katering';
    const message = `Halo Kak ${props.delivery.customer_name_snapshot}, saya kurir dari ${kitchenName}. Pesanan katering (${props.delivery.portions} kotak) sedang menuju alamat Kakak ya. Terima kasih!`;

    return buildWhatsAppUrl(props.delivery.customer_phone_snapshot, message);
});

function submitDelivered(): void {
    emit('deliver', props.delivery.id, notes.value.trim());
    notes.value = '';
}
</script>

<template>
    <Card
        class="flex flex-col gap-3 p-4 transition-all"
        :class="
            props.isNextFocus && !isDelivered
                ? 'border-2 border-primary bg-white shadow-md ring-2 ring-primary/15'
                : isDelivered
                  ? 'border-emerald-200 bg-emerald-50/40 opacity-85'
                  : 'border-border bg-white'
        "
    >
        <div class="flex items-start justify-between gap-2">
            <div class="flex items-center gap-2">
                <span
                    class="inline-flex h-8 min-w-10 items-center justify-center rounded-xl px-2 font-mono text-sm font-black"
                    :class="
                        isDelivered
                            ? 'bg-emerald-600 text-white'
                            : props.isNextFocus
                              ? 'bg-primary text-white'
                              : 'bg-primary-soft text-primary-dark'
                    "
                >
                    {{ seqBadge }}
                </span>
                <div>
                    <p
                        class="text-base leading-tight font-bold text-foreground"
                    >
                        {{ props.delivery.customer_name_snapshot }}
                    </p>
                    <p
                        class="mt-0.5 flex items-center gap-1 text-xs font-medium text-muted-foreground"
                    >
                        <Package class="size-3.5 text-primary" />
                        <span>{{ props.delivery.portions }} kotak</span>
                        <span v-if="props.delivery.menu_name_snapshot">
                            · {{ props.delivery.menu_name_snapshot }}
                        </span>
                    </p>
                </div>
            </div>

            <Badge v-if="isDelivered" variant="success">Terkirim</Badge>
            <Badge v-else-if="props.isNextFocus" variant="default"
                >Tujuan Berikutnya</Badge
            >
        </div>

        <div
            class="flex flex-col gap-1.5 rounded-xl bg-secondary/70 p-3 text-xs"
        >
            <div class="flex items-start gap-1.5">
                <MapPin class="mt-0.5 size-4 shrink-0 text-primary" />
                <p class="leading-snug font-medium text-foreground">
                    {{ props.delivery.address_snapshot }}
                </p>
            </div>
            <p
                v-if="props.delivery.landmark_snapshot"
                class="pl-5 font-semibold text-primary-dark"
            >
                Patokan: {{ props.delivery.landmark_snapshot }}
            </p>
        </div>

        <div
            v-if="!props.delivery.is_standard_menu"
            class="flex flex-wrap items-center gap-1.5 rounded-xl border border-red-200 bg-red-50 px-3 py-2 text-xs font-bold text-red-800"
        >
            <AlertTriangle class="size-4 shrink-0 text-red-600" />
            <span>
                PANTANGAN:
                {{
                    [
                        ...props.delivery.dietary_tags_snapshot,
                        ...(props.delivery.dietary_notes_snapshot
                            ? [props.delivery.dietary_notes_snapshot]
                            : []),
                    ].join(' · ')
                }}
            </span>
        </div>

        <template v-if="!isDelivered">
            <div class="grid grid-cols-2 gap-2">
                <a
                    :href="props.delivery.navigation_url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex h-12 items-center justify-center gap-2 rounded-xl bg-primary-dark px-3 text-sm font-semibold text-white shadow-xs transition-colors hover:bg-primary"
                >
                    <Navigation class="size-4" />
                    <span>Navigasi</span>
                </a>

                <a
                    :href="waChatUrl"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex h-12 items-center justify-center gap-2 rounded-xl border border-emerald-300 bg-emerald-50 px-3 text-sm font-semibold text-emerald-800 transition-colors hover:bg-emerald-100"
                >
                    <MessageCircle class="size-4" />
                    <span>Chat WA</span>
                </a>
            </div>

            <div v-if="props.isNextFocus" class="flex flex-col gap-2 pt-1">
                <AppInput
                    v-model="notes"
                    placeholder="Catatan serah terima (opsional, misal: Titip satpam)"
                />
                <Button
                    type="button"
                    size="lg"
                    class="w-full"
                    :disabled="props.busy"
                    @click="submitDelivered"
                >
                    <CheckCircle2 class="size-5" />
                    <span>{{
                        props.busy ? 'Menyimpan...' : 'Selesai Antar'
                    }}</span>
                </Button>
            </div>

            <Button
                v-else
                type="button"
                variant="outline"
                class="w-full"
                :disabled="props.busy"
                @click="submitDelivered"
            >
                <CheckCircle2 class="size-4 text-primary" />
                <span>Tandai Terkirim</span>
            </Button>
        </template>

        <p
            v-else-if="props.delivery.delivery_notes"
            class="text-xs text-emerald-800 italic"
        >
            Catatan: {{ props.delivery.delivery_notes }}
        </p>
    </Card>
</template>
