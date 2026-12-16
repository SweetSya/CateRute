<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import {
    CalendarDays,
    ClipboardList,
    LogOut,
    Printer,
    Settings,
    Store,
    Users,
} from 'lucide-vue-next';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { useKitchen } from '@/composables/useKitchen';
import { logout } from '@/routes';
import { index as customersIndex } from '@/routes/customers';
import { index as dailyOrdersIndex } from '@/routes/daily-orders';
import { index as labelsIndex } from '@/routes/labels';
import { index as settingsIndex } from '@/routes/settings';
import { index as subscriptionsIndex } from '@/routes/subscriptions';

const props = defineProps<{
    open: boolean;
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const { user, kitchen, isManager, supportsSubscriptions, supportsDailyOrders } =
    useKitchen();

function handleLogout(): void {
    emit('update:open', false);
    router.post(logout.url());
}
</script>

<template>
    <Sheet :open="props.open" @update:open="(val) => emit('update:open', val)">
        <SheetContent side="bottom">
            <SheetHeader>
                <div class="flex items-center gap-3">
                    <div
                        class="flex size-10 items-center justify-center rounded-xl bg-primary text-white"
                    >
                        <Store class="size-5" />
                    </div>
                    <div class="flex flex-col">
                        <SheetTitle>{{
                            kitchen?.name ?? 'Dapur Aktif'
                        }}</SheetTitle>
                        <SheetDescription>
                            {{ user?.name }} · {{ user?.role_label }}
                        </SheetDescription>
                    </div>
                </div>
            </SheetHeader>

            <div class="flex flex-wrap items-center gap-2">
                <Badge v-if="kitchen" variant="brandSoft">
                    Mode: {{ kitchen.order_mode_label }}
                </Badge>
                <Badge v-if="user" variant="secondary">
                    {{ user.email }}
                </Badge>
            </div>

            <Separator />

            <div class="flex flex-col gap-1.5">
                <Link
                    v-if="isManager"
                    :href="customersIndex.url()"
                    class="flex items-center justify-between rounded-xl border border-border bg-white px-3.5 py-3 text-sm font-medium text-foreground transition-colors hover:bg-primary-soft hover:text-primary-dark"
                    @click="emit('update:open', false)"
                >
                    <span class="flex items-center gap-2.5">
                        <Users class="size-4 text-primary" />
                        <span>Pelanggan</span>
                    </span>
                </Link>

                <Link
                    v-if="isManager && supportsSubscriptions"
                    :href="subscriptionsIndex.url()"
                    class="flex items-center justify-between rounded-xl border border-border bg-white px-3.5 py-3 text-sm font-medium text-foreground transition-colors hover:bg-primary-soft hover:text-primary-dark"
                    @click="emit('update:open', false)"
                >
                    <span class="flex items-center gap-2.5">
                        <CalendarDays class="size-4 text-primary" />
                        <span>Langganan Tetap</span>
                    </span>
                </Link>

                <Link
                    v-if="isManager && supportsDailyOrders"
                    :href="dailyOrdersIndex.url()"
                    class="flex items-center justify-between rounded-xl border border-border bg-white px-3.5 py-3 text-sm font-medium text-foreground transition-colors hover:bg-primary-soft hover:text-primary-dark"
                    @click="emit('update:open', false)"
                >
                    <span class="flex items-center gap-2.5">
                        <ClipboardList class="size-4 text-primary" />
                        <span>Order Harian (PO)</span>
                    </span>
                </Link>

                <Link
                    :href="labelsIndex.url()"
                    class="flex items-center justify-between rounded-xl border border-border bg-white px-3.5 py-3 text-sm font-medium text-foreground transition-colors hover:bg-primary-soft hover:text-primary-dark"
                    @click="emit('update:open', false)"
                >
                    <span class="flex items-center gap-2.5">
                        <Printer class="size-4 text-primary" />
                        <span>Cetak Label</span>
                    </span>
                </Link>

                <Link
                    v-if="isManager"
                    :href="settingsIndex.url()"
                    class="flex items-center justify-between rounded-xl border border-border bg-white px-3.5 py-3 text-sm font-medium text-foreground transition-colors hover:bg-primary-soft hover:text-primary-dark"
                    @click="emit('update:open', false)"
                >
                    <span class="flex items-center gap-2.5">
                        <Settings class="size-4 text-primary" />
                        <span>Pengaturan Dapur</span>
                    </span>
                </Link>
            </div>

            <Button
                type="button"
                variant="outline"
                class="mt-1 w-full border-primary/25 text-primary hover:bg-primary-soft hover:text-primary-dark"
                @click="handleLogout"
            >
                <LogOut class="size-4" />
                <span>Keluar Akun</span>
            </Button>
        </SheetContent>
    </Sheet>
</template>
