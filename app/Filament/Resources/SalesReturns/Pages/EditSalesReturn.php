<?php

namespace App\Filament\Resources\SalesReturns\Pages;

use App\Filament\Resources\SalesReturns\SalesReturnResource;
use App\Models\Setting;
use App\Services\Sales\SalesReturnService;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSalesReturn extends EditRecord
{
    protected static string $resource = SalesReturnResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        $return = $this->getRecord();

        app(SalesReturnService::class)->recalcTotals($return->fresh(), (float) Setting::get('default_tax_rate', '0'));
    }
}
