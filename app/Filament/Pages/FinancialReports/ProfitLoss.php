<?php

namespace App\Filament\Pages\FinancialReports;

use App\Services\Reports\AccountingReportService;
use App\Filament\Concerns\RestrictsNavigation;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use UnitEnum;

class ProfitLoss extends Page
{
    use RestrictsNavigation;

    protected static ?string $modulePermission = 'keuangan.view';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPresentationChartLine;

    protected static string|UnitEnum|null $navigationGroup = 'Keuangan';

    protected static ?int $navigationSort = 6;

    protected static ?string $navigationLabel = 'Laba Rugi';

    protected string $view = 'filament.pages.profit-loss';

    protected static ?string $title = 'Laba Rugi';

    public ?string $from = null;

    public ?string $until = null;

    protected function getViewData(): array
    {
        return array_merge(parent::getViewData(), [
            'data' => app(AccountingReportService::class)->profitLoss(
                $this->from ? Carbon::parse($this->from) : null,
                $this->until ? Carbon::parse($this->until) : null,
            ),
        ]);
    }
}
