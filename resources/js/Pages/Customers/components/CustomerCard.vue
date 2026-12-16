<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ExternalLink,
    MapPin,
    MessageCircle,
    Pencil,
    Star,
    Trash2,
} from 'lucide-vue-next';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import {
    edit as editCustomerPage,
    show as showCustomerPage,
} from '@/routes/customers';
import type { Customer } from '@/types';

const props = defineProps<{
    customer: Customer;
}>();

const emit = defineEmits<{
    delete: [customer: Customer];
}>();
</script>

<template>
    <Card class="flex flex-col justify-between gap-3 p-4">
        <div class="flex flex-col gap-2">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <Link
                        :href="showCustomerPage.url(props.customer.id)"
                        class="flex items-center gap-1.5 text-sm font-semibold text-foreground hover:text-primary"
                    >
                        <Star
                            v-if="props.customer.is_vip"
                            class="size-3.5 shrink-0 fill-amber-400 text-amber-500"
                        />
                        <span class="truncate">{{ props.customer.name }}</span>
                    </Link>
                    <p class="mt-0.5 text-xs text-muted-foreground">
                        {{ props.customer.phone }}
                    </p>
                </div>

                <Badge
                    :variant="
                        props.customer.is_active ? 'success' : 'secondary'
                    "
                >
                    {{ props.customer.is_active ? 'Aktif' : 'Nonaktif' }}
                </Badge>
            </div>

            <div class="flex items-start gap-1.5 text-xs text-muted-foreground">
                <MapPin class="mt-0.5 size-3.5 shrink-0 text-primary" />
                <div class="min-w-0">
                    <p class="line-clamp-2 text-foreground/90">
                        {{
                            props.customer.short_address ||
                            props.customer.address
                        }}
                    </p>
                    <p
                        v-if="props.customer.landmark"
                        class="mt-0.5 truncate text-[11px]"
                    >
                        Patokan: {{ props.customer.landmark }}
                    </p>
                </div>
            </div>

            <div
                v-if="
                    (props.customer.dietary_tags &&
                        props.customer.dietary_tags.length > 0) ||
                    props.customer.dietary_notes
                "
                class="flex flex-wrap items-center gap-1.5 pt-0.5"
            >
                <Badge
                    v-for="tag in props.customer.dietary_tags"
                    :key="tag.id"
                    variant="destructive"
                    class="text-[10px]"
                >
                    <AlertTriangle class="size-2.5" />
                    <span>{{ tag.name }}</span>
                </Badge>
                <Badge
                    v-if="props.customer.dietary_notes"
                    variant="warning"
                    class="text-[10px]"
                >
                    {{ props.customer.dietary_notes }}
                </Badge>
            </div>
        </div>

        <div
            class="flex items-center justify-between gap-2 border-t border-border pt-3"
        >
            <div class="flex items-center gap-1.5">
                <a
                    :href="props.customer.whatsapp_url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex h-8 items-center gap-1 rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 text-xs font-medium text-emerald-700 hover:bg-emerald-100"
                >
                    <MessageCircle class="size-3.5" />
                    <span>WA</span>
                </a>
                <a
                    :href="props.customer.maps_url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex h-8 items-center gap-1 rounded-lg border border-border bg-white px-2.5 text-xs font-medium text-foreground hover:bg-secondary"
                >
                    <ExternalLink class="size-3.5" />
                    <span>Maps</span>
                </a>
            </div>

            <div class="flex items-center gap-1">
                <Button as-child variant="ghost" size="icon" class="size-8">
                    <Link :href="editCustomerPage.url(props.customer.id)">
                        <Pencil class="size-3.5" />
                    </Link>
                </Button>
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    class="size-8 text-destructive hover:text-destructive"
                    @click="emit('delete', props.customer)"
                >
                    <Trash2 class="size-3.5" />
                </Button>
            </div>
        </div>
    </Card>
</template>
