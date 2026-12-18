<?php

namespace App\Filament\Resources\PurchaseReturns\Tables;

use App\Enums\ReturnStatus;
use App\Models\PurchaseReturn;
use App\Services\Purchasing\PurchaseReturnService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PurchaseReturnsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('return_date', 'desc')
            ->columns([
                TextColumn::make('code')
                    ->label('Nomor')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('supplier.name')
                    ->label('Pemasok')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('warehouse.name')
                    ->label('Gudang')
                    ->toggleable(),
                TextColumn::make('return_date')
                    ->label('Tanggal')
                    ->date('d-m-Y')
                    ->sortable(),
                TextColumn::make('total')
                    ->label('Total')
                    ->formatStateUsing(fn ($state) => 'Rp ' . number_format((float) $state, 0, ',', '.'))
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('reason')
                    ->label('Alasan')
                    ->limit(40)
                    ->toggleable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (ReturnStatus $state) => $state->label())
                    ->color(fn (ReturnStatus $state) => $state->color()),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(collect(ReturnStatus::cases())
                        ->mapWithKeys(fn (ReturnStatus $case) => [$case->value => $case->label()])
                        ->all()),
            ])
            ->recordActions([
                Action::make('confirm')
                    ->label('Konfirmasi')
                    ->visible(fn (PurchaseReturn $record) => $record->status === ReturnStatus::Draft)
                    ->requiresConfirmation()
                    ->modalDescription('Stok akan berkurang dan jurnal retur dibuat otomatis. Lanjutkan?')
                    ->action(function (PurchaseReturn $record) {
                        try {
                            app(PurchaseReturnService::class)->confirm($record);
                            Notification::make()->title('Retur dikonfirmasi, stok & jurnal tercatat.')->success()->send();
                        } catch (\Throwable $e) {
                            Notification::make()->title('Gagal')->body($e->getMessage())->danger()->send();
                        }
                    }),
                Action::make('cancel')
                    ->label('Batalkan')
                    ->color('danger')
                    ->visible(fn (PurchaseReturn $record) => $record->status === ReturnStatus::Draft)
                    ->requiresConfirmation()
                    ->action(function (PurchaseReturn $record) {
                        app(PurchaseReturnService::class)->cancel($record);
                        Notification::make()->title('Retur dibatalkan.')->success()->send();
                    }),
                EditAction::make()
                    ->visible(fn (PurchaseReturn $record) => $record->status === ReturnStatus::Draft),
            ])
            ->toolbarActions([]);
    }
}
