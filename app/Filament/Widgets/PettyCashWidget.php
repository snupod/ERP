<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\RestrictsNavigation;
use App\Services\Finance\PettyCashService;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class PettyCashWidget extends StatsOverviewWidget
{
    use RestrictsNavigation;

    protected static ?string $modulePermission = 'keuangan.view';

    protected ?string $pollingInterval = null;

    protected int|string|array $columnSpan = 'full';

    protected function getStats(): array
    {
        $service = app(PettyCashService::class);
        $balance = $service->balance();
        $monthOut = (float) \App\Models\PettyCashTransaction::where('type', 'out')
            ->whereMonth('transaction_date', now()->month)
            ->whereYear('transaction_date', now()->year)
            ->sum('amount');

        return [
            Stat::make('Saldo Kas Kecil', 'Rp ' . number_format($balance, 0, ',', '.'))
                ->description($balance < 200000 ? 'Perlu top-up' : 'Aman')
                ->color($balance < 200000 ? 'danger' : 'success')
                ->icon('heroicon-o-wallet'),
            Stat::make('Pengeluaran Bulan Ini', 'Rp ' . number_format($monthOut, 0, ',', '.'))
                ->description('Total transaksi keluar')
                ->color('warning')
                ->icon('heroicon-o-arrow-trending-down'),
        ];
    }
}
