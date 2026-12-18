<?php

namespace App\Filament\Pages\FinancialReports;

use App\Models\Account;
use App\Services\Reports\AccountingReportService;
use App\Filament\Concerns\RestrictsNavigation;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use UnitEnum;

class GeneralLedger extends Page
{
    use RestrictsNavigation;

    protected static ?string $modulePermission = 'keuangan.view';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static string|UnitEnum|null $navigationGroup = 'Keuangan';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Buku Besar';

    protected string $view = 'filament.pages.general-ledger';

    protected static ?string $title = 'Buku Besar';

    public ?int $accountId = null;

    public ?string $from = null;

    public ?string $until = null;

    protected function getViewData(): array
    {
        $data = null;

        if ($this->accountId) {
            $account = Account::find($this->accountId);

            if ($account) {
                $data = app(AccountingReportService::class)->ledger(
                    $account,
                    $this->from ? Carbon::parse($this->from) : null,
                    $this->until ? Carbon::parse($this->until) : null,
                );
            }
        }

        return array_merge(parent::getViewData(), [
            'accounts' => Account::where('is_active', true)->orderBy('code')->get(),
            'data' => $data,
        ]);
    }
}
