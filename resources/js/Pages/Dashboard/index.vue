<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Bike, ChefHat, Package, Route as RouteIcon } from 'lucide-vue-next';
import AppPageHeader from '@/components/ui/AppPageHeader.vue';
import AppStatCard from '@/components/ui/AppStatCard.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { useKitchen } from '@/composables/useKitchen';
import AppLayout from '@/layouts/AppLayout.vue';
import { index as kitchenSheetIndex } from '@/routes/kitchen-sheet';

const { kitchen, user } = useKitchen();
</script>

<template>
    <AppLayout>
        <Head title="Beranda" />

        <div class="flex flex-col gap-5">
            <AppPageHeader
                :title="`Halo, ${user?.name ?? 'Admin'}`"
                :subtitle="`Ringkasan operasional harian ${kitchen?.name ?? 'dapur Anda'}`"
            >
                <template #actions>
                    <Button as-child size="sm">
                        <Link :href="kitchenSheetIndex.url()">
                            <ChefHat class="size-4" />
                            <span>Buka Kitchen Sheet</span>
                        </Link>
                    </Button>
                </template>
            </AppPageHeader>

            <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                <AppStatCard
                    label="Total Porsi Hari Ini"
                    :value="0"
                    hint="Sinkronisasi aktif di Fase 5"
                    :icon="Package"
                    accent="brand"
                />
                <AppStatCard
                    label="Zona Terbentuk"
                    :value="0"
                    hint="Auto-Zoning di Fase 6"
                    :icon="RouteIcon"
                    accent="neutral"
                />
                <AppStatCard
                    label="Kurir Bertugas"
                    :value="0"
                    hint="Smart Dispatch"
                    :icon="Bike"
                    accent="warning"
                />
                <AppStatCard
                    label="Terkirim"
                    :value="'0 / 0'"
                    hint="Progres real-time"
                    :icon="ChefHat"
                    accent="success"
                />
            </div>

            <Card>
                <CardHeader>
                    <div
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <div>
                            <CardTitle>Status Dapur Aktif</CardTitle>
                            <CardDescription>
                                Seluruh data pada akun ini terisolasi khusus
                                untuk dapur Anda.
                            </CardDescription>
                        </div>
                        <Badge v-if="kitchen" variant="brandSoft">
                            Mode: {{ kitchen.order_mode_label }}
                        </Badge>
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="grid gap-3 text-sm sm:grid-cols-3">
                        <div
                            class="rounded-xl border border-border bg-secondary/60 p-3.5"
                        >
                            <p class="text-xs text-muted-foreground">
                                Nama Dapur
                            </p>
                            <p class="mt-1 font-semibold text-foreground">
                                {{ kitchen?.name }}
                            </p>
                        </div>
                        <div
                            class="rounded-xl border border-border bg-secondary/60 p-3.5"
                        >
                            <p class="text-xs text-muted-foreground">
                                Zona Waktu
                            </p>
                            <p class="mt-1 font-semibold text-foreground">
                                {{ kitchen?.timezone }}
                            </p>
                        </div>
                        <div
                            class="rounded-xl border border-border bg-secondary/60 p-3.5"
                        >
                            <p class="text-xs text-muted-foreground">
                                Format Label Default
                            </p>
                            <p class="mt-1 font-semibold text-foreground">
                                {{ kitchen?.default_label_format }}
                            </p>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>
