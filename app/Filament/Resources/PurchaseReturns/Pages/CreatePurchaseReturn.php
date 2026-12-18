<?php

namespace App\Filament\Resources\PurchaseReturns\Pages;

use App\Filament\Resources\PurchaseReturns\PurchaseReturnResource;
use App\Models\Setting;
use App\Services\Purchasing\PurchaseReturnService;
use Filament\Resources\Pages\CreateRecord;

class CreatePurchaseReturn extends CreateRecord
{
    protected static string $resource = PurchaseReturnResource::class;

    protected function afterCreate(): void
    {
        $return = $this->getRecord();

        app(PurchaseReturnService::class)->recalcTotals($return->fresh(), (float) Setting::get('default_tax_rate', '0'));
        $return->refresh()->logActivity('created', 'Retur pembelian dibuat');
    }
}
