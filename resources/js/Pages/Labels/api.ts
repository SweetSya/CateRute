import { useApi } from '@/composables/useApi';
import { show as showLabelsRoute } from '@/routes/api/labels';
import type { LabelFormat, TimeSlot } from '@/types';

export type PrintableLabel = {
    key: string;
    delivery_id: number;
    header_code: string;
    time_slot_code: string;
    zone_code: string;
    courier_code: string;
    sequence_number: number | null;
    customer_name: string;
    customer_phone: string;
    short_address: string;
    landmark: string | null;
    menu_name: string | null;
    portions: number;
    box_label: string;
    is_standard_menu: boolean;
    dietary_tags: string[];
    dietary_notes: string | null;
};

export type LabelPrintPayload = {
    date: string;
    available_time_slots: TimeSlot[];
    selected_time_slot_id: number | null;
    print_data: {
        is_printable: boolean;
        batch_status: string;
        dispatch_date?: string;
        default_format: LabelFormat;
        kitchen_name: string;
        zones: {
            id: number;
            zone_code: string;
            courier_name: string;
            total_stops: number;
            total_boxes: number;
        }[];
        labels: PrintableLabel[];
    } | null;
};

export function useLabelsApi() {
    const api = useApi();

    return {
        ...api,
        fetchLabels: (
            params: {
                date?: string;
                time_slot_id?: number;
                zone_id?: number | string;
                reverse_order?: boolean;
                expand_per_box?: boolean;
            } = {},
        ) =>
            api.request<LabelPrintPayload>(showLabelsRoute.url(), {
                query: {
                    date: params.date,
                    time_slot_id: params.time_slot_id,
                    zone_id:
                        params.zone_id === 'all' ? undefined : params.zone_id,
                    reverse_order: params.reverse_order ? 1 : 0,
                    expand_per_box: params.expand_per_box ? 1 : 0,
                },
            }),
    };
}
