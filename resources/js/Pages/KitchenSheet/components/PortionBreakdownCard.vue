<script setup lang="ts">
import { Utensils } from 'lucide-vue-next';
import { Badge } from '@/components/ui/badge';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import type { KitchenSheetMenuBreakdown } from '@/Pages/KitchenSheet/api';

const props = defineProps<{
    menus: KitchenSheetMenuBreakdown[];
    dietarySummary: {
        label: string;
        portions: number;
        customers_count: number;
    }[];
}>();
</script>

<template>
    <Card>
        <CardHeader>
            <CardTitle class="flex items-center gap-2">
                <Utensils class="size-4 text-primary" />
                <span>Rekap Masak per Menu & Pantangan</span>
            </CardTitle>
            <CardDescription>
                Ringkasan jumlah porsi standar vs modifikasi yang harus dimasak
                dapur.
            </CardDescription>
        </CardHeader>

        <CardContent class="flex flex-col gap-4">
            <div
                v-if="props.dietarySummary.length > 0"
                class="flex flex-wrap gap-2"
            >
                <Badge
                    v-for="tag in props.dietarySummary"
                    :key="tag.label"
                    variant="destructive"
                    class="px-3 py-1 text-xs"
                >
                    {{ tag.portions }} porsi · {{ tag.label }}
                </Badge>
            </div>

            <div class="flex flex-col gap-3">
                <div
                    v-for="menu in props.menus"
                    :key="menu.menu_name"
                    class="rounded-xl border border-border bg-secondary/50 p-4"
                >
                    <div
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <h4 class="text-sm font-bold text-foreground">
                            {{ menu.menu_name }}
                        </h4>
                        <Badge variant="brandSoft" class="text-xs">
                            Total {{ menu.total_portions }} porsi
                        </Badge>
                    </div>

                    <div class="mt-3 flex flex-wrap gap-2 text-xs">
                        <span
                            class="rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1 font-semibold text-emerald-700"
                        >
                            {{ menu.standard_portions }} Standar
                        </span>
                        <span
                            v-for="mod in menu.modifications"
                            :key="mod.label"
                            class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1 font-semibold text-red-700"
                        >
                            {{ mod.portions }} {{ mod.label }}
                        </span>
                    </div>
                </div>
            </div>
        </CardContent>
    </Card>
</template>
