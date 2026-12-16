<script setup lang="ts">
import { AlertTriangle, CheckCircle2 } from 'lucide-vue-next';
import { Badge } from '@/components/ui/badge';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import type { KitchenSheetItem } from '@/Pages/KitchenSheet/api';

const props = defineProps<{
    items: KitchenSheetItem[];
}>();
</script>

<template>
    <Card class="border-red-200/80">
        <CardHeader>
            <div class="flex items-center justify-between gap-2">
                <div>
                    <CardTitle
                        class="flex items-center gap-2 text-primary-dark"
                    >
                        <AlertTriangle class="size-4 text-primary" />
                        <span>Daftar Khusus Alergi & Pantangan</span>
                    </CardTitle>
                    <CardDescription>
                        Cek satu per satu sebelum menempel stiker agar tidak
                        salah masak/kirim.
                    </CardDescription>
                </div>
                <Badge v-if="props.items.length > 0" variant="destructive">
                    {{ props.items.length }} Pelanggan
                </Badge>
            </div>
        </CardHeader>

        <CardContent>
            <div
                v-if="props.items.length === 0"
                class="flex flex-col items-center justify-center rounded-xl border border-dashed border-emerald-200 bg-emerald-50/50 py-8 text-center"
            >
                <CheckCircle2 class="mb-2 size-6 text-emerald-600" />
                <p class="text-sm font-semibold text-emerald-800">
                    Semua Pesanan Menu Standar
                </p>
                <p class="mt-0.5 text-xs text-emerald-700/80">
                    Tidak ada pantangan atau modifikasi khusus pada kloter ini.
                </p>
            </div>

            <div v-else class="flex flex-col gap-2.5">
                <div
                    v-for="item in props.items"
                    :key="item.id"
                    class="flex flex-col gap-1.5 rounded-xl border border-red-200 bg-red-50/40 p-3.5"
                >
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-sm font-bold text-foreground">
                            {{ item.customer_name }}
                        </span>
                        <Badge variant="default"
                            >{{ item.portions }} kotak</Badge
                        >
                    </div>

                    <p
                        v-if="item.menu_name"
                        class="text-xs font-medium text-muted-foreground"
                    >
                        Menu: {{ item.menu_name }}
                    </p>

                    <div class="flex flex-wrap items-center gap-1.5">
                        <Badge
                            v-for="tag in item.dietary_tags"
                            :key="tag"
                            variant="destructive"
                            class="text-xs font-bold"
                        >
                            {{ tag }}
                        </Badge>
                        <Badge
                            v-if="item.dietary_notes"
                            variant="warning"
                            class="text-xs font-semibold"
                        >
                            Catatan: {{ item.dietary_notes }}
                        </Badge>
                    </div>
                </div>
            </div>
        </CardContent>
    </Card>
</template>
