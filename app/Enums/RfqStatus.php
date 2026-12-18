<?php

namespace App\Enums;

enum RfqStatus: string
{
    case Sent = 'sent';
    case Quoted = 'quoted';
    case Won = 'won';
    case Lost = 'lost';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Sent => 'Terkirim',
            self::Quoted => 'Ditawari',
            self::Won => 'Menang',
            self::Lost => 'Kalah',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Sent => 'info',
            self::Quoted => 'warning',
            self::Won => 'success',
            self::Lost => 'gray',
            self::Cancelled => 'danger',
        };
    }
}
