<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    ChefHat,
    ClipboardList,
    LayoutDashboard,
    Menu,
    Route as RouteIcon,
} from 'lucide-vue-next';
import { computed } from 'vue';
import type { Component } from 'vue';
import { useKitchen } from '@/composables/useKitchen';
import { dashboard } from '@/routes';
import { index as dailyOrdersIndex } from '@/routes/daily-orders';
import { index as dispatchIndex } from '@/routes/dispatch';
import { index as kitchenSheetIndex } from '@/routes/kitchen-sheet';
import { index as subscriptionsIndex } from '@/routes/subscriptions';

const emit = defineEmits<{
    openMore: [];
}>();

const page = usePage();
const { isManager, supportsSubscriptions, supportsDailyOrders } = useKitchen();

type NavItem = {
    key: string;
    label: string;
    href: string | null;
    icon: Component;
    action?: 'more';
    comingSoon?: boolean;
};

const items = computed<NavItem[]>(() => {
    if (!isManager.value) {
        return [
            {
                key: 'kitchen-sheet',
                label: 'Dapur',
                href: kitchenSheetIndex.url(),
                icon: ChefHat,
            },
            {
                key: 'more',
                label: 'Menu',
                href: null,
                icon: Menu,
                action: 'more',
            },
        ];
    }

    const primaryOrderHref = supportsDailyOrders.value
        ? dailyOrdersIndex.url()
        : subscriptionsIndex.url();
    const primaryOrderLabel =
        supportsSubscriptions.value && !supportsDailyOrders.value
            ? 'Langganan'
            : 'Pesanan';

    return [
        {
            key: 'dashboard',
            label: 'Beranda',
            href: dashboard.url(),
            icon: LayoutDashboard,
        },
        {
            key: 'orders',
            label: primaryOrderLabel,
            href: primaryOrderHref,
            icon: ClipboardList,
        },
        {
            key: 'kitchen-sheet',
            label: 'Dapur',
            href: kitchenSheetIndex.url(),
            icon: ChefHat,
        },
        {
            key: 'dispatch',
            label: 'Rute',
            href: dispatchIndex.url(),
            icon: RouteIcon,
        },
        {
            key: 'more',
            label: 'Lainnya',
            href: null,
            icon: Menu,
            action: 'more',
        },
    ];
});

function isActive(href: string | null): boolean {
    if (!href) {
        return false;
    }

    return page.url === href || page.url.startsWith(`${href}/`);
}
</script>

<template>
    <nav
        aria-label="Navigasi Utama Mobile"
        class="no-print safe-area-bottom fixed inset-x-0 bottom-0 z-40 border-t border-border bg-white/95 backdrop-blur-md md:hidden"
    >
        <div
            class="mx-auto flex h-16 max-w-lg items-stretch justify-around px-1"
        >
            <template v-for="item in items" :key="item.key">
                <Link
                    v-if="item.href"
                    :href="item.href"
                    class="relative flex flex-1 flex-col items-center justify-center gap-1 text-[11px] font-medium transition-colors"
                    :class="
                        isActive(item.href)
                            ? 'text-primary'
                            : 'text-muted-foreground hover:text-foreground'
                    "
                >
                    <span
                        v-if="isActive(item.href)"
                        class="absolute top-0 h-0.5 w-8 rounded-full bg-primary"
                    />
                    <component :is="item.icon" class="size-5" />
                    <span>{{ item.label }}</span>
                </Link>

                <button
                    v-else-if="item.action === 'more'"
                    type="button"
                    class="flex flex-1 cursor-pointer flex-col items-center justify-center gap-1 text-[11px] font-medium text-muted-foreground transition-colors hover:text-foreground"
                    @click="emit('openMore')"
                >
                    <component :is="item.icon" class="size-5" />
                    <span>{{ item.label }}</span>
                </button>

                <button
                    v-else
                    type="button"
                    disabled
                    class="flex flex-1 flex-col items-center justify-center gap-1 text-[11px] font-medium text-muted-foreground/45"
                    title="Segera hadir di fase berikutnya"
                >
                    <component :is="item.icon" class="size-5" />
                    <span>{{ item.label }}</span>
                </button>
            </template>
        </div>
    </nav>
</template>
