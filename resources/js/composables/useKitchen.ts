import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import type {
    AuthKitchen,
    AuthUser,
    KitchenOrderMode,
    UserRole,
} from '@/types';

export function useKitchen() {
    const page = usePage();

    const user = computed<AuthUser | null>(() => page.props.auth?.user ?? null);
    const kitchen = computed<AuthKitchen | null>(
        () => page.props.auth?.kitchen ?? null,
    );

    const role = computed<UserRole | null>(() => user.value?.role ?? null);
    const orderMode = computed<KitchenOrderMode | null>(
        () => kitchen.value?.order_mode ?? null,
    );

    const isOwner = computed(() => role.value === 'owner');
    const isAdmin = computed(() => role.value === 'admin');
    const isManager = computed(
        () => role.value === 'owner' || role.value === 'admin',
    );
    const isKitchenStaff = computed(() => role.value === 'kitchen_staff');
    const isCourier = computed(() => role.value === 'courier');

    const supportsSubscriptions = computed(
        () => kitchen.value?.supports_subscriptions ?? false,
    );
    const supportsDailyOrders = computed(
        () => kitchen.value?.supports_daily_orders ?? false,
    );

    return {
        user,
        kitchen,
        role,
        orderMode,
        isOwner,
        isAdmin,
        isManager,
        isKitchenStaff,
        isCourier,
        supportsSubscriptions,
        supportsDailyOrders,
    };
}
