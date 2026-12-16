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

export type SubscriptionStatus =
    | 'active'
    | 'paused'
    | 'completed'
    | 'cancelled';

export type SubscriptionTimeSlot = {
    id: number;
    subscription_id: number;
    time_slot_id: number;
    time_slot?: TimeSlot;
    portions: number;
    total_days: number;
    start_date: string;
    end_date: string;
    is_active: boolean;
};

export type SubscriptionSkip = {
    id: number;
    subscription_id: number;
    subscription_time_slot_id: number;
    subscription_time_slot?: SubscriptionTimeSlot;
    skip_date: string;
    reason: string | null;
};

export type Subscription = {
    id: number;
    customer_id: number;
    customer?: Customer;
    subscription_plan_id: number | null;
    plan?: SubscriptionPlan | null;
    total_days: number;
    operating_days: number[];
    start_date: string;
    end_date: string;
    status: SubscriptionStatus;
    notes: string | null;
    time_slots?: SubscriptionTimeSlot[];
    skips?: SubscriptionSkip[];
    created_at: string | null;
};

export type DailyOrderStatus = 'pending' | 'confirmed' | 'cancelled';

export type DailyOrder = {
    id: number;
    customer_id: number;
    customer?: Customer;
    time_slot_id: number;
    time_slot?: TimeSlot;
    order_date: string;
    order_number: string | null;
    menu_name: string | null;
    portions: number;
    dietary_notes: string | null;
    dietary_tags?: DietaryTag[];
    dietary_tag_ids?: number[];
    address_override: string | null;
    short_address_override: string | null;
    landmark_override: string | null;
    latitude_override: number | null;
    longitude_override: number | null;
    has_address_override: boolean;
    total_price: number;
    status: DailyOrderStatus;
    notes: string | null;
    created_at: string | null;
};
