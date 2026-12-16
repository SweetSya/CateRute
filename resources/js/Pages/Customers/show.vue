<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowLeft,
    ExternalLink,
    MapPin,
    MessageCircle,
    Pencil,
    Star,
} from 'lucide-vue-next';
import { onMounted, ref } from 'vue';
import AppPageHeader from '@/components/ui/AppPageHeader.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/AppLayout.vue';
import { useCustomersApi } from '@/Pages/Customers/api';
import CustomersSkeleton from '@/Pages/Customers/skeletons.vue';
import {
    edit as editCustomerPage,
    index as customersIndex,
} from '@/routes/customers';
import type { Customer } from '@/types';

const props = defineProps<{
    customerId: number;
}>();

const api = useCustomersApi();
const loading = ref(true);
const customer = ref<Customer | null>(null);

onMounted(async () => {
    try {
        const res = await api.fetchDetail(props.customerId);
        customer.value = res.data;
    } finally {
        loading.value = false;
    }
});
</script>

<template>
    <AppLayout>
        <Head :title="customer?.name ?? 'Detail Pelanggan'" />

        <div class="flex flex-col gap-5">
            <AppPageHeader
                :title="customer?.name ?? 'Detail Pelanggan'"
                :subtitle="customer?.phone ?? ''"
            >
                <template #actions>
                    <Button as-child variant="outline" size="sm">
                        <Link :href="customersIndex.url()">
                            <ArrowLeft class="size-4" />
                            <span>Kembali</span>
                        </Link>
                    </Button>
                    <Button v-if="customer" as-child size="sm">
                        <Link :href="editCustomerPage.url(customer.id)">
                            <Pencil class="size-4" />
                            <span>Edit</span>
                        </Link>
                    </Button>
                </template>
            </AppPageHeader>

            <CustomersSkeleton v-if="loading" />

            <div v-else-if="customer" class="grid gap-4 lg:grid-cols-3">
                <Card class="lg:col-span-2">
                    <CardHeader>
                        <div
                            class="flex flex-wrap items-center justify-between gap-2"
                        >
                            <CardTitle class="flex items-center gap-2">
                                <Star
                                    v-if="customer.is_vip"
                                    class="size-4 fill-amber-400 text-amber-500"
                                />
                                <span>Informasi Lokasi & Pengantaran</span>
                            </CardTitle>
                            <Badge
                                :variant="
                                    customer.is_active ? 'success' : 'secondary'
                                "
                            >
                                {{ customer.is_active ? 'Aktif' : 'Nonaktif' }}
                            </Badge>
                        </div>
                    </CardHeader>

                    <CardContent class="flex flex-col gap-4 text-sm">
                        <div>
                            <p class="text-xs text-muted-foreground">
                                Alamat Lengkap
                            </p>
                            <p class="mt-1 font-medium text-foreground">
                                {{ customer.address }}
                            </p>
                        </div>

                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <p class="text-xs text-muted-foreground">
                                    Alamat Singkat (Label)
                                </p>
                                <p class="mt-1 font-medium text-foreground">
                                    {{ customer.short_address || '-' }}
                                </p>
                            </div>
                            <div>
                                <p class="text-xs text-muted-foreground">
                                    Patokan Rumah
                                </p>
                                <p class="mt-1 font-medium text-foreground">
                                    {{ customer.landmark || '-' }}
                                </p>
                            </div>
                        </div>

                        <div
                            class="flex flex-wrap items-center gap-2 rounded-xl border border-border bg-secondary/60 p-3"
                        >
                            <MapPin class="size-4 text-primary" />
                            <span class="font-mono text-xs text-foreground">
                                {{ customer.latitude }},
                                {{ customer.longitude }}
                            </span>
                            <div class="ml-auto flex items-center gap-2">
                                <a
                                    :href="customer.whatsapp_url"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex h-8 items-center gap-1 rounded-lg border border-emerald-200 bg-emerald-50 px-3 text-xs font-medium text-emerald-700 hover:bg-emerald-100"
                                >
                                    <MessageCircle class="size-3.5" />
                                    <span>Chat WA</span>
                                </a>
                                <a
                                    :href="customer.maps_url"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex h-8 items-center gap-1 rounded-lg border border-border bg-white px-3 text-xs font-medium text-foreground hover:bg-secondary"
                                >
                                    <ExternalLink class="size-3.5" />
                                    <span>Buka Google Maps</span>
                                </a>
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Pantangan & Ringkasan</CardTitle>
                    </CardHeader>
                    <CardContent class="flex flex-col gap-4 text-sm">
                        <div>
                            <p class="text-xs text-muted-foreground">
                                Tag Pantangan Permanen
                            </p>
                            <div
                                v-if="
                                    customer.dietary_tags &&
                                    customer.dietary_tags.length > 0
                                "
                                class="mt-2 flex flex-wrap gap-1.5"
                            >
                                <Badge
                                    v-for="tag in customer.dietary_tags"
                                    :key="tag.id"
                                    variant="destructive"
                                >
                                    <AlertTriangle class="size-3" />
                                    <span>{{ tag.name }}</span>
                                </Badge>
                            </div>
                            <p
                                v-else
                                class="mt-1 text-xs text-muted-foreground"
                            >
                                Menu standar (tidak ada pantangan).
                            </p>
                        </div>

                        <div>
                            <p class="text-xs text-muted-foreground">
                                Catatan Tambahan
                            </p>
                            <p class="mt-1 text-foreground">
                                {{ customer.dietary_notes || '-' }}
                            </p>
                        </div>

                        <div
                            class="grid grid-cols-2 gap-2 border-t border-border pt-3"
                        >
                            <div class="rounded-xl bg-secondary p-3">
                                <p class="text-[11px] text-muted-foreground">
                                    Langganan
                                </p>
                                <p
                                    class="mt-0.5 text-lg font-bold text-foreground"
                                >
                                    {{ customer.subscriptions_count ?? 0 }}
                                </p>
                            </div>
                            <div class="rounded-xl bg-secondary p-3">
                                <p class="text-[11px] text-muted-foreground">
                                    Order Harian
                                </p>
                                <p
                                    class="mt-0.5 text-lg font-bold text-foreground"
                                >
                                    {{ customer.daily_orders_count ?? 0 }}
                                </p>
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </div>
    </AppLayout>
</template>
