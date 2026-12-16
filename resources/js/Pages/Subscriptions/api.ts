import { useApi } from '@/composables/useApi';
import { index as listCustomers } from '@/routes/api/customers';
import { index as listPlans } from '@/routes/api/settings/subscription-plans';
import { index as listTimeSlots } from '@/routes/api/settings/time-slots';
import { destroy as destroySkip } from '@/routes/api/subscription-skips';
import {
    destroy as destroySubscription,
    index as listSubscriptions,
    show as showSubscription,
    store as storeSubscription,
    update as updateSubscription,
} from '@/routes/api/subscriptions';
import { store as storeSkip } from '@/routes/api/subscriptions/skips';
import type {
    Customer,
    Subscription,
    SubscriptionPlan,
    TimeSlot,
} from '@/types';

export type SubscriptionFilters = {
    search?: string;
    status?: string;
    page?: number;
    per_page?: number;
};

export function useSubscriptionsApi() {
    const api = useApi();

    return {
        ...api,

        fetchList: (filters: SubscriptionFilters = {}) =>
            api.request<Subscription[]>(listSubscriptions.url(), {
                query: filters,
            }),

        fetchDetail: (id: number) =>
            api.request<Subscription>(showSubscription.url(id)),

        create: (payload: Record<string, unknown>) =>
            api.request<Subscription>(storeSubscription.url(), {
                method: 'POST',
                body: payload,
                successToast: 'Langganan berhasil dibuat.',
            }),

        update: (id: number, payload: Record<string, unknown>) =>
            api.request<Subscription>(updateSubscription.url(id), {
                method: 'PUT',
                body: payload,
                successToast: 'Langganan berhasil diperbarui.',
            }),

        remove: (id: number) =>
            api.request<null>(destroySubscription.url(id), {
                method: 'DELETE',
                successToast: 'Langganan berhasil dihapus.',
            }),

        addSkip: (subscriptionId: number, payload: Record<string, unknown>) =>
            api.request<Subscription>(storeSkip.url(subscriptionId), {
                method: 'POST',
                body: payload,
                successToast:
                    'Jadwal skip dicatat & masa aktif paket otomatis diperpanjang.',
            }),

        removeSkip: (skipId: number) =>
            api.request<Subscription>(destroySkip.url(skipId), {
                method: 'DELETE',
                successToast: 'Jadwal skip dibatalkan.',
            }),

        fetchCustomers: () =>
            api.request<Customer[]>(listCustomers.url(), {
                query: { per_page: 100, is_active: '1' },
            }),

        fetchPlans: () => api.request<SubscriptionPlan[]>(listPlans.url()),

        fetchTimeSlots: () => api.request<TimeSlot[]>(listTimeSlots.url()),
    };
}
