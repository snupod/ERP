<?php

namespace App\Filament\Pages\SCM;

use App\Models\Product;
use App\Models\Setting;
use App\Models\Warehouse;
use App\Services\SCM\ReorderService;
use App\Filament\Concerns\RestrictsNavigation;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class ReorderSuggestions extends Page
{
    use RestrictsNavigation;

    protected static ?string $modulePermission = 'scm.view';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowTrendingUp;

    protected static string|UnitEnum|null $navigationGroup = 'SCM';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Saran Pembelian';

    protected string $view = 'filament.pages.reorder-suggestions';

    protected static ?string $title = 'Saran Pembelian';

    public array $selected = [];

    public function createPr(): void
    {
        try {
            $quantities = collect($this->selected)
                ->filter(fn ($checked) => $checked)
                ->mapWithKeys(fn ($checked, $productId) => [(int) $productId => (float) ($this->suggestionQty($productId))])
                ->all();

            $request = app(ReorderService::class)->createPurchaseRequest($quantities);

            $this->selected = [];

            Notification::make()
                ->title('PR ' . $request->code . ' dibuat (' . $request->items->count() . ' item).')
                ->success()
                ->send();
        } catch (\Throwable $e) {
            Notification::make()->title('Gagal')->body($e->getMessage())->danger()->send();
        }
    }

    protected function suggestionQty(int $productId): float
    {
        return (float) ($this->rows()->firstWhere('product.id', $productId)?->suggested_qty ?? 0);
    }

    /**
     * Daftar saran reorder yang dipakai view dan aksi Buat PR.
     */
    public function rows(): \Illuminate\Support\Collection
    {
        return app(ReorderService::class)->suggestions();
    }

    protected function getViewData(): array
    {
        return array_merge(parent::getViewData(), [
            'rows' => $this->rows(),
            'coverageDays' => Setting::get('reorder_coverage_days', '14'),
        ]);
    }
}
