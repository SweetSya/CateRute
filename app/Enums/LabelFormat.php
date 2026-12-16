<?php

namespace App\Enums;

enum LabelFormat: string
{
    case Thermal58 = 'thermal_58';
    case Thermal80 = 'thermal_80';
    case Sticker50x30 = 'sticker_50x30';
    case Sticker70x50 = 'sticker_70x50';
    case A4Grid = 'a4_grid';

    public function label(): string
    {
        return match ($this) {
            self::Thermal58 => 'Thermal 58mm',
            self::Thermal80 => 'Thermal 80mm',
            self::Sticker50x30 => 'Stiker 50x30mm',
            self::Sticker70x50 => 'Stiker 70x50mm',
            self::A4Grid => 'Grid A4 (HVS / Tom & Jerry)',
        };
    }
}
