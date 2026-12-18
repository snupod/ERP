<?php

namespace App\Filament\Resources\StockBalances\Pages;

use App\Filament\Actions\ExportCsvAction;
use App\Filament\Concerns\ExportsTableCsv;
use App\Filament\Resources\StockBalances\StockBalanceResource;
use Filament\Resources\Pages\ManageRecords;

class ManageStockBalances extends ManageRecords
{
    use ExportsTableCsv;

    protected function getHeaderActions(): array
    {
        return [
            ExportCsvAction::make(),
        ];
    }

    protected static string $resource = StockBalanceResource::class;
}
