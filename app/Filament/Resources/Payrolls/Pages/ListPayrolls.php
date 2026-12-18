<?php

namespace App\Filament\Resources\Payrolls\Pages;

use App\Filament\Actions\ExportCsvAction;
use App\Filament\Concerns\ExportsTableCsv;
use App\Filament\Resources\Payrolls\PayrollResource;
use App\Models\Payroll;
use App\Services\HR\PayrollService;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListPayrolls extends ListRecords
{
    use ExportsTableCsv;

    protected static string $resource = PayrollResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ExportCsvAction::make(),
            Action::make('generate')
                ->label('Generate Payroll')
                ->icon(\Filament\Support\Icons\Heroicon::OutlinedCalculator)
                ->color('primary')
                ->form([
                    TextInput::make('period')
                        ->label('Periode (YYYY-MM)')
                        ->default(now()->format('Y-m'))
                        ->required(),
                    Toggle::make('deduct_absences')
                        ->label('Potong gaji dari hari absen')
                        ->default(false)
                        ->helperText('Tarif per hari diatur di Pengaturan (absent_deduction_per_day).'),
                    TextInput::make('notes')
                        ->label('Catatan')
                        ->maxLength(255),
                ])
                ->action(function (array $data) {
                    try {
                        $payroll = app(PayrollService::class)->generate(
                            $data['period'],
                            (bool) ($data['deduct_absences'] ?? false),
                            $data['notes'] ?? null,
                        );

                        Notification::make()
                            ->title('Payroll ' . $payroll->code . ' dibuat (' . $payroll->items->count() . ' karyawan).')
                            ->success()
                            ->send();
                    } catch (\Throwable $e) {
                        Notification::make()->title('Gagal')->body($e->getMessage())->danger()->send();
                    }
                }),
        ];
    }
}
