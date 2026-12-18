<?php

namespace App\Filament\Resources\StockMovements\Pages;

use App\Filament\Actions\ExportCsvAction;
use App\Filament\Concerns\ExportsTableCsv;
use App\Filament\Resources\StockMovements\StockMovementResource;
use Filament\Resources\Pages\ManageRecords;

class ManageStockMovements extends ManageRecords
{
    use ExportsTableCsv;

    protected function getHeaderActions(): array
    {
        return [
            ExportCsvAction::make(),
        ];
    }

    protected static string $resource = StockMovementResource::class;
}
