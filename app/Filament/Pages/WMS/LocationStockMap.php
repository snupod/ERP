<?php

namespace App\Filament\Pages\WMS;

use App\Models\Warehouse;
use App\Models\WarehouseLocation;
use App\Filament\Concerns\RestrictsNavigation;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class LocationStockMap extends Page
{
    use RestrictsNavigation;

    protected static ?string $modulePermission = 'wms.view';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMap;

    protected static string|UnitEnum|null $navigationGroup = 'WMS';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Peta Stok Lokasi';

    protected string $view = 'filament.pages.location-stock-map';

    protected static ?string $title = 'Peta Stok Lokasi';

    public ?int $warehouseId = null;

    public function mount(): void
    {
        $this->warehouseId = Warehouse::first()?->id;
    }

    protected function getViewData(): array
    {
        $locations = collect();

        if ($this->warehouseId) {
            $locations = WarehouseLocation::where('warehouse_id', $this->warehouseId)
                ->with(['stocks.product.unit'])
                ->orderBy('code')
                ->get();
        }

        return array_merge(parent::getViewData(), [
            'warehouses' => Warehouse::orderBy('name')->get(),
            'locations' => $locations,
        ]);
    }
}
