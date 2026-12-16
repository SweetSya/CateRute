import { useApi } from '@/composables/useApi';
import { show as showKitchenSheet } from '@/routes/api/kitchen-sheet';
import type { TimeSlot } from '@/types';

export type KitchenSheetItem = {
    id: number;
    customer_name: string;
    source_type: 'subscription' | 'daily_order';
    menu_name: string | null;
    portions: number;
    is_standard_menu: boolean;
    dietary_tags: string[];
    dietary_notes: string | null;
    status: string;
};

export type KitchenSheetMenuBreakdown = {
    menu_name: string;
    total_portions: number;
    standard_portions: number;
    modified_portions: number;
    modifications: { label: string; portions: number }[];
};

export type KitchenSheetData = {
    batch: {
        id: number;
        dispatch_date: string;
        status: string;
        time_slot_id: number;
        time_slot_code: string;
        time_slot_name: string;
        time_range: string;
        total_stops: number;
        total_boxes: number;
    };
    summary: {
        total_portions: number;
        standard_portions: number;
        modified_portions: number;
        subscription_portions: number;
        daily_order_portions: number;
        total_stops: number;
    };
    by_menu: KitchenSheetMenuBreakdown[];
    by_dietary_tag: {
        label: string;
        portions: number;
        customers_count: number;
    }[];
    special_items: KitchenSheetItem[];
    all_items: KitchenSheetItem[];
};

export type KitchenSheetPayload = {
    date: string;
    available_time_slots: TimeSlot[];
    sheet: KitchenSheetData | null;
};

export function useKitchenSheetApi() {
    const api = useApi();

    return {
        ...api,
        fetchSheet: (params: { date?: string; time_slot_id?: number } = {}) =>
            api.request<KitchenSheetPayload>(showKitchenSheet.url(), {
                query: params,
            }),
    };
}
