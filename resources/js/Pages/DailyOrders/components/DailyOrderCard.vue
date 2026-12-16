<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { AlertTriangle, MapPin, Pencil, Trash2 } from 'lucide-vue-next';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { useFormatter } from '@/composables/useFormatter';
import { edit as editDailyOrderPage } from '@/routes/daily-orders';
import type { DailyOrder } from '@/types';

const props = defineProps<{
    order: DailyOrder;
}>();

const emit = defineEmits<{
    delete: [order: DailyOrder];
}>();

const { formatCurrency, formatDate } = useFormatter();

const statusBadgeVariant = {
    confirmed: 'success',
    pending: 'warning',
    cancelled: 'destructive',
} as const;
</script>

<template>
    <Card class="flex flex-col justify-between gap-3 p-4">
        <div class="flex flex-col gap-2">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold text-foreground">
                        {{
                            props.order.customer?.name ??
                            `Pelanggan #${props.order.customer_id}`
                        }}
                    </p>
                    <p class="text-xs text-muted-foreground">
                        {{ props.order.order_number || '-' }} ·
                        {{ formatDate(props.order.order_date) }}
                    </p>
                </div>

                <Badge :variant="statusBadgeVariant[props.order.status]">
                    {{ props.order.status }}
                </Badge>
            </div>

            <div class="flex flex-wrap items-center gap-1.5">
                <Badge variant="brandSoft" class="text-[11px]">
                    {{
                        props.order.time_slot?.code ??
                        `#${props.order.time_slot_id}`
                    }}
                </Badge>
                <Badge variant="secondary" class="text-[11px]">
                    {{ props.order.portions }} kotak
                </Badge>
                <Badge
                    v-if="props.order.menu_name"
                    variant="outline"
                    class="text-[11px]"
                >
                    {{ props.order.menu_name }}
                </Badge>
                <Badge
                    v-if="props.order.has_address_override"
                    variant="warning"
                    class="text-[11px]"
                >
                    <MapPin class="size-2.5" />
                    <span>Alamat Override</span>
                </Badge>
            </div>

            <div
                v-if="
                    (props.order.dietary_tags &&
                        props.order.dietary_tags.length > 0) ||
                    props.order.dietary_notes
                "
                class="flex flex-wrap gap-1.5"
            >
                <Badge
                    v-for="tag in props.order.dietary_tags"
                    :key="tag.id"
                    variant="destructive"
                    class="text-[10px]"
                >
                    <AlertTriangle class="size-2.5" />
                    <span>{{ tag.name }}</span>
                </Badge>
                <Badge
                    v-if="props.order.dietary_notes"
                    variant="warning"
                    class="text-[10px]"
                >
                    {{ props.order.dietary_notes }}
                </Badge>
            </div>
        </div>

        <div
            class="flex items-center justify-between border-t border-border pt-3"
        >
            <span class="text-sm font-bold text-primary">
                {{ formatCurrency(props.order.total_price) }}
            </span>

            <div class="flex items-center gap-1">
                <Button as-child variant="ghost" size="icon" class="size-8">
                    <Link :href="editDailyOrderPage.url(props.order.id)">
                        <Pencil class="size-3.5" />
                    </Link>
                </Button>
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    class="size-8 text-destructive hover:text-destructive"
                    @click="emit('delete', props.order)"
                >
                    <Trash2 class="size-3.5" />
                </Button>
            </div>
        </div>
    </Card>
</template>
