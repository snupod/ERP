<?php

namespace App\Filament\Resources\PurchaseOrders\Pages;

use App\Filament\Resources\PurchaseOrders\PurchaseOrderResource;
use App\Models\Setting;
use App\Services\Purchasing\PurchaseOrderService;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPurchaseOrder extends EditRecord
{
    protected static string $resource = PurchaseOrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        $order = $this->getRecord();

        app(PurchaseOrderService::class)->recalcItemSubtotals($order);
        app(PurchaseOrderService::class)->recalcTotals($order->fresh(), (float) Setting::get('default_tax_rate', '0'));
    }
}
