import { useApi } from '@/composables/useApi';
import { index as dashboardApiRoute } from '@/routes/api/dashboard';

export type DashboardZoneProgress = {
    id: number;
    zone_code: string;
    courier_name: string;
    courier_code: string | null;
    total_stops: number;
    total_boxes: number;
    delivered_stops: number;
    progress_percent: number;
    status: string;
};

export type DashboardBatchProgress = {
    id: number;
    time_slot_id: number;
    time_slot_code: string;
    time_slot_name: string;
    time_range: string;
    status: string;
    total_zones: number;
    total_stops: number;
    total_boxes: number;
    delivered_stops: number;
    progress_percent: number;
    zones: DashboardZoneProgress[];
};

export type DashboardOverview = {
    date: string;
    metrics: {
        total_boxes: number;
        total_stops: number;
        delivered_stops: number;
        total_zones: number;
        active_couriers: number;
        active_customers: number;
        active_subscriptions: number;
        confirmed_daily_orders: number;
    };
    batches: DashboardBatchProgress[];
};

export function useDashboardApi() {
    const api = useApi();

    return {
        ...api,
        fetchOverview: (date?: string) =>
            api.request<DashboardOverview>(dashboardApiRoute.url(), {
                query: date ? { date } : undefined,
            }),
    };
}
