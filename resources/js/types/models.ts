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

export type MapsPreviewChunk = {
    label: string;
    start_sequence: number;
    end_sequence: number;
    url: string;
};

export type DeliveryStatus =
    | 'scheduled'
    | 'packed'
    | 'out_for_delivery'
    | 'delivered'
    | 'failed'
    | 'cancelled';

export type Delivery = {
    id: number;
    dispatch_batch_id: number;
    dispatch_zone_id: number | null;
    customer_id: number;
    source_type: 'subscription' | 'daily_order';
    delivery_date: string;
    sequence_number: number | null;
    polar_angle_deg: number | null;
    distance_from_prev_km: number | null;
    menu_name_snapshot: string | null;
    portions: number;
    is_standard_menu: boolean;
    dietary_tags_snapshot: string[];
    dietary_notes_snapshot: string | null;
    customer_name_snapshot: string;
    customer_phone_snapshot: string;
    whatsapp_url: string;
    address_snapshot: string;
    short_address_snapshot: string | null;
    landmark_snapshot: string | null;
    latitude: number;
    longitude: number;
    navigation_url: string;
    is_vip: boolean;
    status: DeliveryStatus;
    delivered_at: string | null;
    delivery_notes: string | null;
};

export type DispatchZoneStatus =
    | 'pending'
    | 'assigned'
    | 'in_progress'
    | 'completed';

export type DispatchZone = {
    id: number;
    dispatch_batch_id: number;
    courier_id: number | null;
    courier?: TeamMember | null;
    zone_number: number;
    zone_code: string;
    total_stops: number;
    total_boxes: number;
    delivered_stops: number;
    estimated_distance_km: number | null;
    is_manually_adjusted: boolean;
    status: DispatchZoneStatus;
    preview_maps_urls: MapsPreviewChunk[];
    deliveries?: Delivery[];
    started_at: string | null;
    completed_at: string | null;
};

export type DispatchBatchStatus =
    | 'draft'
    | 'zoned'
    | 'locked'
    | 'in_progress'
    | 'completed';

export type DispatchBatch = {
    id: number;
    time_slot_id: number;
    time_slot?: TimeSlot;
    dispatch_date: string;
    status: DispatchBatchStatus;
    hub_latitude: number;
    hub_longitude: number;
    max_boxes_per_zone: number;
    max_stops_per_zone: number;
    max_cluster_radius_km: number;
    total_zones: number;
    total_stops: number;
    total_boxes: number;
    generated_at: string | null;
    locked_at: string | null;
    locked_by_name?: string | null;
    zones?: DispatchZone[];
    unassigned_deliveries?: Delivery[];
};
