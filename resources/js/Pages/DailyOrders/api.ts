import { useApi } from '@/composables/useApi';
import { index as listCustomers } from '@/routes/api/customers';
import {
    destroy as destroyDailyOrder,
    index as listDailyOrders,
    show as showDailyOrder,
    store as storeDailyOrder,
    update as updateDailyOrder,
} from '@/routes/api/daily-orders';
import { index as listDietaryTags } from '@/routes/api/settings/dietary-tags';
import { index as listTimeSlots } from '@/routes/api/settings/time-slots';
import type { Customer, DailyOrder, DietaryTag, TimeSlot } from '@/types';

export type DailyOrderFilters = {
    order_date?: string;
    time_slot_id?: string | number;
    status?: string;
    search?: string;
    page?: number;
    per_page?: number;
};

export function useDailyOrdersApi() {
    const api = useApi();

    return {
        ...api,

        fetchList: (filters: DailyOrderFilters = {}) =>
            api.request<DailyOrder[]>(listDailyOrders.url(), {
                query: filters,
            }),

        fetchDetail: (id: number) =>
            api.request<DailyOrder>(showDailyOrder.url(id)),

        create: (payload: Record<string, unknown>) =>
            api.request<DailyOrder>(storeDailyOrder.url(), {
                method: 'POST',
                body: payload,
                successToast: 'Order harian berhasil ditambahkan.',
            }),

        update: (id: number, payload: Record<string, unknown>) =>
            api.request<DailyOrder>(updateDailyOrder.url(id), {
                method: 'PUT',
                body: payload,
                successToast: 'Order harian berhasil diperbarui.',
            }),

        remove: (id: number) =>
            api.request<null>(destroyDailyOrder.url(id), {
                method: 'DELETE',
                successToast: 'Order harian berhasil dihapus.',
            }),

        fetchCustomers: () =>
            api.request<Customer[]>(listCustomers.url(), {
                query: { per_page: 100, is_active: '1' },
            }),

        fetchTimeSlots: () => api.request<TimeSlot[]>(listTimeSlots.url()),

        fetchDietaryTags: () =>
            api.request<DietaryTag[]>(listDietaryTags.url()),
    };
}
