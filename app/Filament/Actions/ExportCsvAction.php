<?php

namespace App\Filament\Actions;

use Filament\Actions\Action;

class ExportCsvAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'exportCsv';
    }

    public static function make(?string $name = null): static
    {
        return parent::make($name ?? static::getDefaultName())
            ->label('Export CSV')
            ->color('gray')
            ->icon(\Filament\Support\Icons\Heroicon::OutlinedArrowDownTray)
            ->action('exportCsv');
    }
}
