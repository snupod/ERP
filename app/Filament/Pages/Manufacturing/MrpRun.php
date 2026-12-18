<?php

namespace App\Filament\Pages\Manufacturing;

use App\Models\SalesOrder;
use App\Services\Manufacturing\MrpService;
use App\Services\Manufacturing\WorkOrderService;
use App\Filament\Concerns\RestrictsNavigation;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class MrpRun extends Page
{
    use RestrictsNavigation;

    protected static ?string $modulePermission = 'manufaktur.view';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalculator;

    protected static string|UnitEnum|null $navigationGroup = 'Manufaktur';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'MRP';

    protected string $view = 'filament.pages.mrp-run';

    protected static ?string $title = 'Hitung Kebutuhan Bahan (MRP)';

    public ?int $salesOrderId = null;

    public ?array $result = null;

    public function calculate(): void
    {
        if (! $this->salesOrderId) {
            return;
        }

        $order = SalesOrder::findOrFail($this->salesOrderId);
        $this->result = app(MrpService::class)->calculateForSalesOrder($order);
    }

    public function createWorkOrder(int $bomId, float $qty): void
    {
        try {
            $bom = \App\Models\Bom::findOrFail($bomId);
            $order = SalesOrder::findOrFail($this->salesOrderId);
            $wo = app(MrpService::class)->createWorkOrder($bom, $order->warehouse, $qty);

            Notification::make()->title('WO ' . $wo->code . ' dibuat.')->success()->send();
            $this->calculate();
        } catch (\Throwable $e) {
            Notification::make()->title('Gagal')->body($e->getMessage())->danger()->send();
        }
    }

    public function createPurchaseRequest(): void
    {
        try {
            $needs = collect($this->result['component_needs'] ?? []);
            $order = SalesOrder::findOrFail($this->salesOrderId);
            $request = app(MrpService::class)->createPurchaseRequest($needs, $order->warehouse);

            Notification::make()->title('PR ' . $request->code . ' dibuat (' . $request->items->count() . ' item).')->success()->send();
            $this->calculate();
        } catch (\Throwable $e) {
            Notification::make()->title('Gagal')->body($e->getMessage())->danger()->send();
        }
    }

    protected function getViewData(): array
    {
        return array_merge(parent::getViewData(), [
            'salesOrders' => SalesOrder::whereIn('status', ['confirmed', 'delivered', 'invoiced'])
                ->orderByDesc('order_date')
                ->get(),
        ]);
    }
}
