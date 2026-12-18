<?php

namespace App\Filament\Resources\Employees\Pages;

use App\Filament\Actions\ExportCsvAction;
use App\Filament\Concerns\ExportsTableCsv;
use App\Filament\Resources\Employees\EmployeeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListEmployees extends ListRecords
{
    use ExportsTableCsv;

    protected static string $resource = EmployeeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ExportCsvAction::make(),
            CreateAction::make(),
        ];
    }
}
