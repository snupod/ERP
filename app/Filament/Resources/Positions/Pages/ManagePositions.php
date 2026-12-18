<?php

namespace App\Filament\Resources\Positions\Pages;

use App\Filament\Actions\ExportCsvAction;
use App\Filament\Concerns\ExportsTableCsv;
use App\Filament\Resources\Positions\PositionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManagePositions extends ManageRecords
{
    use ExportsTableCsv;

    protected static string $resource = PositionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ExportCsvAction::make(),
            CreateAction::make(),
        ];
    }
}
