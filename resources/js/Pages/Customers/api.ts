import { useApi } from '@/composables/useApi';
import { parse as parseCoordinateRoute } from '@/routes/api/coordinates';
import {
    destroy as destroyCustomer,
    index as listCustomers,
    show as showCustomer,
    store as storeCustomer,
    update as updateCustomer,
} from '@/routes/api/customers';
import { index as listDietaryTags } from '@/routes/api/settings/dietary-tags';
import type { Customer, DietaryTag } from '@/types';

export type CustomerFilters = {
    search?: string;
    is_active?: string;
    is_vip?: string;
    page?: number;
    per_page?: number;
};

export function useCustomersApi() {
    const api = useApi();

    return {
        ...api,

        fetchList: (filters: CustomerFilters = {}) =>
            api.request<Customer[]>(listCustomers.url(), {
                query: filters,
            }),

        fetchDetail: (id: number) =>
            api.request<Customer>(showCustomer.url(id)),

        create: (payload: Record<string, unknown>) =>
            api.request<Customer>(storeCustomer.url(), {
                method: 'POST',
                body: payload,
                successToast: 'Pelanggan berhasil ditambahkan.',
            }),

        update: (id: number, payload: Record<string, unknown>) =>
            api.request<Customer>(updateCustomer.url(id), {
                method: 'PUT',
                body: payload,
                successToast: 'Data pelanggan berhasil diperbarui.',
            }),

        remove: (id: number) =>
            api.request<null>(destroyCustomer.url(id), {
                method: 'DELETE',
                successToast: 'Pelanggan berhasil dihapus.',
            }),

        fetchDietaryTags: () =>
            api.request<DietaryTag[]>(listDietaryTags.url()),

        parseCoordinateUrl: (input: string) =>
            api.request<{ latitude: number; longitude: number }>(
                parseCoordinateRoute.url(),
                {
                    method: 'POST',
                    body: { input },
                    silentError: true,
                },
            ),
    };
}
