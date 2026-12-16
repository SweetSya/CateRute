import { useApi } from '@/composables/useApi';
import { assignments as courierAssignmentsRoute } from '@/routes/api/courier';
import { deliver as deliverStopRoute } from '@/routes/api/courier/deliveries';
import type { Delivery, DispatchZone } from '@/types';

export type CourierZoneAssignment = DispatchZone & {
    time_slot_code: string;
    time_slot_name: string;
    time_range: string;
};

export type CourierAssignmentsPayload = {
    date: string;
    is_standby: boolean;
    zones: CourierZoneAssignment[];
};

export function useCourierApi() {
    const api = useApi();

    return {
        ...api,

        fetchAssignments: (date?: string) =>
            api.request<CourierAssignmentsPayload>(
                courierAssignmentsRoute.url(),
                {
                    query: date ? { date } : undefined,
                    silentError: true,
                },
            ),

        markDelivered: (deliveryId: number, deliveryNotes?: string) =>
            api.request<Delivery>(deliverStopRoute.url(deliveryId), {
                method: 'POST',
                body: deliveryNotes ? { delivery_notes: deliveryNotes } : {},
                successToast: 'Pesanan ditandai terkirim!',
            }),
    };
}
