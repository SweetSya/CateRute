export type UserRole = 'owner' | 'admin' | 'kitchen_staff' | 'courier';

export type KitchenOrderMode = 'subscription' | 'daily_order' | 'hybrid';

export type LabelFormat =
    | 'thermal_58'
    | 'thermal_80'
    | 'sticker_50x30'
    | 'sticker_70x50'
    | 'a4_grid';

export type AuthUser = {
    id: number;
    kitchen_id: number;
    name: string;
    email: string;
    phone: string | null;
    role: UserRole;
    role_label: string;
    courier_code: string | null;
    is_active: boolean;
};

export type AuthKitchen = {
    id: number;
    name: string;
    slug: string;
    order_mode: KitchenOrderMode;
    order_mode_label: string;
    supports_subscriptions: boolean;
    supports_daily_orders: boolean;
    timezone: string;
    default_label_format: LabelFormat;
    logo_url: string | null;
    latitude: string | null;
    longitude: string | null;
};

export type Auth = {
    user: AuthUser | null;
    kitchen: AuthKitchen | null;
};
