<?php

namespace App\Enums;

enum UserRole: string
{
    case Owner = 'owner';
    case Admin = 'admin';
    case KitchenStaff = 'kitchen_staff';
    case Courier = 'courier';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Pemilik Dapur',
            self::Admin => 'Admin',
            self::KitchenStaff => 'Tim Dapur',
            self::Courier => 'Kurir',
        };
    }

    public function isManager(): bool
    {
        return $this === self::Owner || $this === self::Admin;
    }
}
