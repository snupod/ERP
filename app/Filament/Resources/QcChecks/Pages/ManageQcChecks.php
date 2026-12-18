<?php

namespace App\Filament\Resources\QcChecks\Pages;

use App\Filament\Resources\QcChecks\QcCheckResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageQcChecks extends ManageRecords
{
    protected static string $resource = QcCheckResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
