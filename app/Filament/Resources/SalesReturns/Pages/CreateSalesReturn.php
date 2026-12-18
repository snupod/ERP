<?php

namespace App\Filament\Resources\SalesReturns\Pages;

use App\Filament\Resources\SalesReturns\SalesReturnResource;
use App\Models\Setting;
use App\Services\Sales\SalesReturnService;
use Filament\Resources\Pages\CreateRecord;

class CreateSalesReturn extends CreateRecord
{
    protected static string $resource = SalesReturnResource::class;

    protected function afterCreate(): void
    {
        $return = $this->getRecord();

        app(SalesReturnService::class)->recalcTotals($return->fresh(), (float) Setting::get('default_tax_rate', '0'));
        $return->refresh()->logActivity('created', 'Retur penjualan dibuat');
    }
}
