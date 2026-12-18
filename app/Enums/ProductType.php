<?php

namespace App\Enums;

enum ProductType: string
{
    case Goods = 'goods';
    case Service = 'service';

    public function label(): string
    {
        return match ($this) {
            self::Goods => 'Barang',
            self::Service => 'Jasa',
        };
    }
}
