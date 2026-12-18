<?php

namespace App\Filament\Resources\FixedAssets\Pages;

use App\Filament\Actions\ExportCsvAction;
use App\Filament\Concerns\ExportsTableCsv;
use App\Filament\Resources\FixedAssets\FixedAssetResource;
use App\Services\Assets\DepreciationService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListFixedAssets extends ListRecords
{
    use ExportsTableCsv;

    protected static string $resource = FixedAssetResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ExportCsvAction::make(),
            Action::make('postDepreciation')
                ->label('Posting Penyusutan Bulan Ini')
                ->icon(\Filament\Support\Icons\Heroicon::OutlinedArrowDownCircle)
                ->color('success')
                ->requiresConfirmation()
                ->action(function () {
                    $posted = app(DepreciationService::class)->postCurrentMonth();

                    if (empty($posted)) {
                        Notification::make()->title('Tidak ada penyusutan baru untuk diposting.')->info()->send();
                    } else {
                        Notification::make()
                            ->title('Penyusutan diposting untuk ' . count($posted) . ' aset.')
                            ->success()
                            ->send();
                    }
                }),
            CreateAction::make(),
        ];
    }
}
