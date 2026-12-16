import { useApi } from '@/composables/useApi';
import {
    generate as generateDispatchRoute,
    lock as lockBatchRoute,
    show as showDispatchRoute,
    unlock as unlockBatchRoute,
} from '@/routes/api/dispatch';
import { move as moveDeliveryRoute } from '@/routes/api/dispatch/deliveries';
import {
    courier as assignCourierRoute,
    reorder as reorderZoneRoute,
} from '@/routes/api/dispatch/zones';
import type { DispatchBatch, TeamMember, TimeSlot } from '@/types';

export type DispatchShowPayload = {
    date: string;
    available_time_slots: TimeSlot[];
    available_couriers: TeamMember[];
    batch: DispatchBatch | null;
};

export function useDispatchApi() {
    const api = useApi();

    return {
        ...api,

        fetchDispatch: (
            params: { date?: string; time_slot_id?: number } = {},
        ) =>
            api.request<DispatchShowPayload>(showDispatchRoute.url(), {
                query: params,
            }),

        generate: (payload: {
            date: string;
            time_slot_id: number;
            max_boxes_per_zone?: number | null;
            max_stops_per_zone?: number | null;
            max_cluster_radius_km?: number | null;
        }) =>
            api.request<DispatchBatch>(generateDispatchRoute.url(), {
                method: 'POST',
                body: payload,
                successToast:
                    'Zona & urutan rute Haversine berhasil digenerate.',
            }),

        assignCourier: (zoneId: number, courierId: number | null) =>
            api.request<DispatchBatch>(assignCourierRoute.url(zoneId), {
                method: 'PATCH',
                body: { courier_id: courierId },
                successToast: 'Kurir berhasil ditugaskan ke zona.',
            }),

        reorderZone: (zoneId: number, deliveryIds: number[]) =>
            api.request<DispatchBatch>(reorderZoneRoute.url(zoneId), {
                method: 'PATCH',
                body: { delivery_ids: deliveryIds },
                successToast: 'Urutan rute zona diperbarui.',
            }),

        moveDelivery: (deliveryId: number, targetZoneId: number) =>
            api.request<DispatchBatch>(moveDeliveryRoute.url(deliveryId), {
                method: 'PATCH',
                body: { target_zone_id: targetZoneId },
                successToast: 'Titik berhasil dipindahkan ke zona tujuan.',
            }),

        lockBatch: (batchId: number) =>
            api.request<DispatchBatch>(lockBatchRoute.url(batchId), {
                method: 'POST',
                successToast:
                    'Rute dikunci! Siap cetak stiker label & tampil di Mode Kurir.',
            }),

        unlockBatch: (batchId: number) =>
            api.request<DispatchBatch>(unlockBatchRoute.url(batchId), {
                method: 'POST',
                successToast: 'Kunci rute dibuka kembali.',
            }),
    };
}
