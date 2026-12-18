<?php

namespace App\Filament\Resources\WorkAssignments\Pages;

use App\Filament\Resources\WorkAssignments\WorkAssignmentResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageWorkAssignments extends ManageRecords
{
    protected static string $resource = WorkAssignmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
