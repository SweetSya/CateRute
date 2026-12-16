<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    CalendarDays,
    ChefHat,
    ClipboardList,
    LayoutDashboard,
    LogOut,
    Printer,
    Route as RouteIcon,
    Settings,
    Users,
} from 'lucide-vue-next';
import { computed } from 'vue';
import type { Component } from 'vue';
import { Badge } from '@/components/ui/badge';
import { useKitchen } from '@/composables/useKitchen';
import { dashboard, logout } from '@/routes';
import { index as customersIndex } from '@/routes/customers';
import { index as dailyOrdersIndex } from '@/routes/daily-orders';
import { index as dispatchIndex } from '@/routes/dispatch';
import { index as kitchenSheetIndex } from '@/routes/kitchen-sheet';
import { index as labelsIndex } from '@/routes/labels';
import { index as settingsIndex } from '@/routes/settings';
import { index as subscriptionsIndex } from '@/routes/subscriptions';

const page = usePage();
const { user, kitchen, isManager, supportsSubscriptions, supportsDailyOrders } =
    useKitchen();

type SidebarItem = {
    key: string;
    label: string;
    href: string | null;
    icon: Component;
    badge?: string;
};

const navItems = computed<SidebarItem[]>(() => {
    if (!isManager.value) {
        return [
            {
                key: 'kitchen-sheet',
                label: 'Kitchen Sheet',
                href: kitchenSheetIndex.url(),
                icon: ChefHat,
            },
            {
                key: 'labels',
                label: 'Cetak Label',
                href: labelsIndex.url(),
                icon: Printer,
            },
        ];
    }

    const items: SidebarItem[] = [
        {
            key: 'dashboard',
            label: 'Beranda',
            href: dashboard.url(),
            icon: LayoutDashboard,
        },
        {
            key: 'customers',
            label: 'Pelanggan',
            href: customersIndex.url(),
            icon: Users,
        },
    ];

    if (supportsSubscriptions.value) {
        items.push({
            key: 'subscriptions',
            label: 'Langganan Tetap',
            href: subscriptionsIndex.url(),
            icon: CalendarDays,
        });
    }

    if (supportsDailyOrders.value) {
        items.push({
            key: 'daily-orders',
            label: 'Order Harian (PO)',
            href: dailyOrdersIndex.url(),
            icon: ClipboardList,
        });
    }

    items.push(
        {
            key: 'kitchen-sheet',
            label: 'Kitchen Sheet',
            href: kitchenSheetIndex.url(),
            icon: ChefHat,
        },
        {
            key: 'dispatch',
            label: 'Auto-Zoning & Rute',
            href: dispatchIndex.url(),
            icon: RouteIcon,
        },
        {
            key: 'labels',
            label: 'Cetak Label',
            href: labelsIndex.url(),
            icon: Printer,
        },
        {
            key: 'settings',
            label: 'Pengaturan Dapur',
            href: settingsIndex.url(),
            icon: Settings,
        },
    );

    return items;
});

function isActive(href: string | null): boolean {
    if (!href) {
        return false;
    }

    return page.url === href || page.url.startsWith(`${href}/`);
}

function handleLogout(): void {
    router.post(logout.url());
}
</script>

<template>
    <aside
        class="no-print hidden w-64 shrink-0 flex-col border-r border-border bg-white md:flex"
    >
        <div class="flex h-16 items-center gap-3 border-b border-border px-5">
            <div
                class="flex size-9 items-center justify-center rounded-xl bg-gradient-to-br from-primary to-primary-dark font-bold text-white shadow-xs"
            >
                KR
            </div>
            <div class="flex min-w-0 flex-col">
                <span
                    class="truncate text-sm font-bold tracking-tight text-foreground"
                >
                    KaterRute
                </span>
                <span class="truncate text-[11px] text-muted-foreground">
                    {{ kitchen?.name ?? 'Multi-Tenant Kitchen' }}
                </span>
            </div>
        </div>

        <div class="flex flex-1 flex-col gap-1 overflow-y-auto p-3">
            <template v-for="item in navItems" :key="item.key">
                <Link
                    v-if="item.href"
                    :href="item.href"
                    class="flex items-center justify-between rounded-xl px-3 py-2.5 text-sm font-medium transition-colors"
                    :class="
                        isActive(item.href)
                            ? 'bg-primary-soft text-primary-dark'
                            : 'text-muted-foreground hover:bg-secondary hover:text-foreground'
                    "
                >
                    <span class="flex items-center gap-3">
                        <component
                            :is="item.icon"
                            class="size-4"
                            :class="isActive(item.href) ? 'text-primary' : ''"
                        />
                        <span>{{ item.label }}</span>
                    </span>
                </Link>

                <div
                    v-else
                    class="flex items-center justify-between rounded-xl px-3 py-2.5 text-sm font-medium text-muted-foreground/60"
                >
                    <span class="flex items-center gap-3">
                        <component :is="item.icon" class="size-4" />
                        <span>{{ item.label }}</span>
                    </span>
                    <Badge
                        v-if="item.badge"
                        variant="outline"
                        class="text-[10px]"
                    >
                        {{ item.badge }}
                    </Badge>
                </div>
            </template>
        </div>

        <div class="border-t border-border p-3">
            <div class="mb-2 rounded-xl bg-secondary px-3 py-2.5">
                <p class="truncate text-xs font-semibold text-foreground">
                    {{ user?.name }}
                </p>
                <p class="truncate text-[11px] text-muted-foreground">
                    {{ user?.role_label }}
                </p>
            </div>

            <button
                type="button"
                class="flex w-full cursor-pointer items-center gap-2.5 rounded-xl px-3 py-2 text-sm font-medium text-primary transition-colors hover:bg-primary-soft hover:text-primary-dark"
                @click="handleLogout"
            >
                <LogOut class="size-4" />
                <span>Keluar</span>
            </button>
        </div>
    </aside>
</template>
