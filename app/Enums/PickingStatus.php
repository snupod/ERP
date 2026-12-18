<?php

namespace App\Enums;

enum PickingStatus: string
{
    case Draft = 'draft';
    case Picked = 'picked';
    case Packed = 'packed';
    case Shipped = 'shipped';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Picked => 'Diambil',
            self::Packed => 'Dikemas',
            self::Shipped => 'Dikirim',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Picked => 'warning',
            self::Packed => 'info',
            self::Shipped => 'success',
            self::Cancelled => 'danger',
        };
    }
}
