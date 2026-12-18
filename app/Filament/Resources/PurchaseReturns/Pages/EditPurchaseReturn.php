<?php

namespace App\Filament\Resources\PurchaseReturns\Pages;

use App\Filament\Resources\PurchaseReturns\PurchaseReturnResource;
use App\Models\Setting;
use App\Services\Purchasing\PurchaseReturnService;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPurchaseReturn extends EditRecord
{
    protected static string $resource = PurchaseReturnResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        $return = $this->getRecord();

        app(PurchaseReturnService::class)->recalcTotals($return->fresh(), (float) Setting::get('default_tax_rate', '0'));
    }
}
