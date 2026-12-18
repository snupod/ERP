<?php

namespace App\Filament\Resources\Payrolls\Tables;

use App\Enums\PayrollStatus;
use App\Models\Account;
use App\Models\Payroll;
use App\Services\HR\PayrollService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PayrollsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('period', 'desc')
            ->columns([
                TextColumn::make('code')
                    ->label('Kode')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('period')
                    ->label('Periode')
                    ->sortable(),
                TextColumn::make('items_count')
                    ->label('Karyawan')
                    ->counts('items'),
                TextColumn::make('total_gross')
                    ->label('Gaji Kotor')
                    ->formatStateUsing(fn ($state) => 'Rp ' . number_format((float) $state, 0, ',', '.'))
                    ->alignEnd(),
                TextColumn::make('total_deduction')
                    ->label('Potongan')
                    ->formatStateUsing(fn ($state) => 'Rp ' . number_format((float) $state, 0, ',', '.'))
                    ->alignEnd(),
                TextColumn::make('total_net')
                    ->label('Total Dibayar')
                    ->formatStateUsing(fn ($state) => 'Rp ' . number_format((float) $state, 0, ',', '.'))
                    ->alignEnd(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (PayrollStatus $state) => $state->label())
                    ->color(fn (PayrollStatus $state) => $state->color()),
            ])
            ->filters([])
            ->recordActions([
                Action::make('post')
                    ->label('Posting')
                    ->color('success')
                    ->visible(fn (Payroll $record) => $record->status === PayrollStatus::Draft)
                    ->form([
                        Select::make('account_id')
                            ->label('Bayar Melalui')
                            ->options(fn () => Account::where('is_cash', true)
                                ->where('is_active', true)
                                ->orderBy('code')
                                ->get()
                                ->mapWithKeys(fn (Account $account) => [$account->id => $account->code . ' - ' . $account->name])
                                ->all())
                            ->required(),
                    ])
                    ->requiresConfirmation()
                    ->modalDescription('Jurnal beban gaji akan dibuat dan status menjadi Diposting. Lanjutkan?')
                    ->action(function (Payroll $record, array $data) {
                        try {
                            app(PayrollService::class)->post($record->fresh(), Account::findOrFail($data['account_id']));
                            Notification::make()->title('Payroll diposting.')->success()->send();
                        } catch (\Throwable $e) {
                            Notification::make()->title('Gagal')->body($e->getMessage())->danger()->send();
                        }
                    }),
                \Filament\Actions\DeleteAction::make()
                    ->visible(fn (Payroll $record) => $record->status === PayrollStatus::Draft),
            ])
            ->toolbarActions([]);
    }
}
