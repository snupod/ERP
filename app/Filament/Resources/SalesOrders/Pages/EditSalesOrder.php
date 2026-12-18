<?php

namespace App\Filament\Resources\SalesOrders\Pages;

use App\Filament\Resources\SalesOrders\SalesOrderResource;
use App\Models\Setting;
use App\Services\Sales\SalesOrderService;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSalesOrder extends EditRecord
{
    protected static string $resource = SalesOrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        $order = $this->getRecord();

        app(SalesOrderService::class)->recalcItemSubtotals($order);
        app(SalesOrderService::class)->recalcTotals($order->fresh(), (float) Setting::get('default_tax_rate', '0'));
    }
}
