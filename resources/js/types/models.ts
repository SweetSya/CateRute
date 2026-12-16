import type { KitchenOrderMode, LabelFormat, UserRole } from '@/types/auth';

export type KitchenSettings = {
    id: number;
    name: string;
    slug: string;
    order_mode: KitchenOrderMode;
    order_mode_label: string;
    supports_subscriptions: boolean;
    supports_daily_orders: boolean;
    phone: string | null;
    address: string | null;
    logo_path: string | null;
    logo_url: string | null;
    latitude: number | null;
    longitude: number | null;
    timezone: 'Asia/Jakarta' | 'Asia/Makassar' | 'Asia/Jayapura';
    cutoff_time: string;
    default_max_boxes_per_zone: number;
    default_max_stops_per_zone: number;
    default_max_cluster_radius_km: number;
    default_label_format: LabelFormat;
    default_label_format_label: string;
    is_active: boolean;
};

export type TimeSlot = {
    id: number;
    code: string;
    name: string;
    start_time: string;
    end_time: string;
    sort_order: number;
    is_active: boolean;
};

export type DietaryTag = {
    id: number;
    name: string;
    color: 'red' | 'amber' | 'emerald' | 'blue' | 'purple' | 'zinc';
    is_active: boolean;
};

export type SubscriptionPlan = {
    id: number;
    name: string;
    total_days: number;
    default_operating_days: number[];
    default_portions: number;
    price: number;
    is_active: boolean;
};

export type TeamMember = {
    id: number;
    kitchen_id: number;
    name: string;
    email: string;
    phone: string | null;
    role: UserRole;
    role_label: string;
    courier_code: string | null;
    max_boxes_override: number | null;
    max_stops_override: number | null;
    is_active: boolean;
};

export type Customer = {
    id: number;
    name: string;
    phone: string;
    whatsapp_url: string;
    address: string;
    short_address: string | null;
    landmark: string | null;
    latitude: number;
    longitude: number;
    maps_url: string;
    raw_maps_url: string | null;
    dietary_notes: string | null;
    dietary_tags?: DietaryTag[];
    dietary_tag_ids?: number[];
    is_vip: boolean;
    is_active: boolean;
    subscriptions_count?: number;
    daily_orders_count?: number;
    created_at: string | null;
};
