<?php

namespace App\Filament\Pages\FinancialReports;

use App\Services\Reports\AccountingReportService;
use App\Filament\Concerns\RestrictsNavigation;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use UnitEnum;

class TrialBalance extends Page
{
    use RestrictsNavigation;

    protected static ?string $modulePermission = 'keuangan.view';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTableCells;

    protected static string|UnitEnum|null $navigationGroup = 'Keuangan';

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'Neraca Saldo';

    protected string $view = 'filament.pages.trial-balance';

    protected static ?string $title = 'Neraca Saldo';

    public ?string $until = null;

    protected function getViewData(): array
    {
        return array_merge(parent::getViewData(), [
            'data' => app(AccountingReportService::class)->trialBalance(
                $this->until ? Carbon::parse($this->until) : null,
            ),
        ]);
    }
}
