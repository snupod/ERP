<?php

namespace App\Filament\Widgets;

use App\Enums\LeadStatus;
use App\Filament\Concerns\RestrictsNavigation;
use App\Models\Lead;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class CrmPipelineWidget extends StatsOverviewWidget
{
    use RestrictsNavigation;

    protected static ?string $modulePermission = 'crm.view';

    protected ?string $pollingInterval = null;

    protected int|string|array $columnSpan = 'full';

    protected function getStats(): array
    {
        $stats = [];

        foreach (LeadStatus::cases() as $status) {
            $count = Lead::where('status', $status->value)->count();
            $value = (float) Lead::where('status', $status->value)->sum('estimated_value');

            $stats[] = Stat::make($status->label(), $count)
                ->description('Potensi Rp ' . number_format($value, 0, ',', '.'))
                ->color($status->color());
        }

        return $stats;
    }
}
