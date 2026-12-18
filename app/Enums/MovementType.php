<?php

namespace App\Enums;

enum MovementType: string
{
    case Receipt = 'receipt';
    case Issue = 'issue';
    case TransferIn = 'transfer_in';
    case TransferOut = 'transfer_out';
    case Adjustment = 'adjustment';

    public function label(): string
    {
        return match ($this) {
            self::Receipt => 'Penerimaan',
            self::Issue => 'Pengeluaran',
            self::TransferIn => 'Transfer Masuk',
            self::TransferOut => 'Transfer Keluar',
            self::Adjustment => 'Penyesuaian',
        };
    }

    /**
     * Movement dengan qty positif (stok bertambah).
     */
    public function isIn(): bool
    {
        return in_array($this, [self::Receipt, self::TransferIn], true);
    }
}
