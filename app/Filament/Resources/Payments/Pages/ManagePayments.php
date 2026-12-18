<?php

namespace App\Filament\Resources\Payments\Pages;

use App\Filament\Actions\ExportCsvAction;
use App\Filament\Concerns\ExportsTableCsv;
use App\Filament\Resources\Payments\PaymentResource;
use Filament\Resources\Pages\ManageRecords;

class ManagePayments extends ManageRecords
{
    use ExportsTableCsv;

    protected function getHeaderActions(): array
    {
        return [
            ExportCsvAction::make(),
        ];
    }

    protected static string $resource = PaymentResource::class;
}
