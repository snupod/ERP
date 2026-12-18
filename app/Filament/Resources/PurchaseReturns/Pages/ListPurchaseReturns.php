<?php

namespace App\Filament\Resources\PurchaseReturns\Pages;

use App\Filament\Actions\ExportCsvAction;
use App\Filament\Concerns\ExportsTableCsv;
use App\Filament\Resources\PurchaseReturns\PurchaseReturnResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPurchaseReturns extends ListRecords
{
    use ExportsTableCsv;

    protected static string $resource = PurchaseReturnResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ExportCsvAction::make(),
            CreateAction::make(),
        ];
    }
}
