<?php

namespace App\Filament\Resources\SupplierBills\Pages;

use App\Filament\Actions\ExportCsvAction;
use App\Filament\Concerns\ExportsTableCsv;
use App\Filament\Resources\SupplierBills\SupplierBillResource;
use Filament\Resources\Pages\ManageRecords;

class ManageSupplierBills extends ManageRecords
{
    use ExportsTableCsv;

    protected function getHeaderActions(): array
    {
        return [
            ExportCsvAction::make(),
        ];
    }

    protected static string $resource = SupplierBillResource::class;
}
