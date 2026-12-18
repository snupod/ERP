<?php

namespace App\Filament\Resources\SalesOrders\Pages;

use App\Filament\Actions\ExportCsvAction;
use App\Filament\Concerns\ExportsTableCsv;
use App\Filament\Resources\SalesOrders\SalesOrderResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSalesOrders extends ListRecords
{
    use ExportsTableCsv;

    protected static string $resource = SalesOrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ExportCsvAction::make(),
            CreateAction::make(),
        ];
    }
}
