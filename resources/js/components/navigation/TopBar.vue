<script setup lang="ts">
import { Store } from 'lucide-vue-next';
import { Badge } from '@/components/ui/badge';
import { useKitchen } from '@/composables/useKitchen';

const { kitchen, user } = useKitchen();
</script>

<template>
    <header
        class="no-print sticky top-0 z-30 flex h-16 items-center justify-between border-b border-border bg-white/95 px-4 backdrop-blur-md md:px-6"
    >
        <div class="flex min-w-0 items-center gap-2.5">
            <div
                class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-primary to-primary-dark text-white md:hidden"
            >
                <Store class="size-4" />
            </div>
            <div class="flex min-w-0 flex-col">
                <span class="truncate text-sm font-semibold text-foreground">
                    {{ kitchen?.name ?? 'KaterRute' }}
                </span>
                <span
                    class="truncate text-[11px] text-muted-foreground md:hidden"
                >
                    {{ user?.name }} · {{ user?.role_label }}
                </span>
            </div>
        </div>

        <div class="flex shrink-0 items-center gap-2">
            <Badge v-if="kitchen" variant="brandSoft">
                {{ kitchen.order_mode_label }}
            </Badge>
        </div>
    </header>
</template>
