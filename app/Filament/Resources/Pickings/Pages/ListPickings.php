<?php

namespace App\Filament\Resources\Pickings\Pages;

use App\Filament\Actions\ExportCsvAction;
use App\Filament\Resources\Pickings\PickingResource;
use App\Models\SalesOrder;
use App\Services\WMS\PickingService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListPickings extends ListRecords
{
    protected static string $resource = PickingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ExportCsvAction::make(),
            Action::make('createPicking')
                ->label('Buat dari SO')
                ->icon(\Filament\Support\Icons\Heroicon::OutlinedPlusCircle)
                ->color('primary')
                ->form([
                    Select::make('sales_order_id')
                        ->label('Sales Order (status dikonfirmasi)')
                        ->options(function () {
                            return SalesOrder::where('status', 'confirmed')
                                ->whereDoesntHave('pickings', fn ($q) => $q->where('status', '!=', 'cancelled'))
                                ->orderBy('code')
                                ->pluck('code', 'id')
                                ->all();
                        })
                        ->searchable()
                        ->required()
                        ->helperText('Item picking dibuat otomatis dari barang di SO.'),
                ])
                ->action(function (array $data) {
                    try {
                        $order = SalesOrder::findOrFail($data['sales_order_id']);
                        $picking = app(PickingService::class)->createFromSalesOrder($order);
                        Notification::make()->title('Picking list ' . $picking->code . ' dibuat.')->success()->send();
                    } catch (\Throwable $e) {
                        Notification::make()->title('Gagal')->body($e->getMessage())->danger()->send();
                    }
                }),
        ];
    }
}
