<?php

namespace App\Filament\Widgets;

use App\Enums\PayrollStatus;
use App\Filament\Concerns\RestrictsNavigation;
use App\Models\Payroll;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class PayrollStatusWidget extends StatsOverviewWidget
{
    use RestrictsNavigation;

    protected static ?string $modulePermission = 'hr.view';

    protected ?string $pollingInterval = null;

    protected int|string|array $columnSpan = 'full';

    protected function getStats(): array
    {
        $current = Payroll::where('period', now()->format('Y-m'))->first();

        return [
            Stat::make(
                'Payroll ' . now()->translatedFormat('F Y'),
                $current ? $current->status->label() : 'Belum Dibuat',
            )
                ->description($current
                    ? 'Total dibayar Rp ' . number_format((float) $current->total_net, 0, ',', '.') . ' (' . $current->items->count() . ' karyawan)'
                    : 'Gunakan menu HR → Payroll → Generate')
                ->color($current && $current->status === PayrollStatus::Posted ? 'success' : 'warning')
                ->icon('heroicon-o-banknotes'),
        ];
    }
}
