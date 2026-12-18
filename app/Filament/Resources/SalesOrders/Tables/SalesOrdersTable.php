<?php

namespace App\Filament\Resources\SalesOrders\Tables;

use App\Enums\SalesOrderStatus;
use App\Models\SalesOrder;
use App\Services\Sales\SalesOrderService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class SalesOrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('order_date', 'desc')
            ->columns([
                TextColumn::make('code')
                    ->label('Nomor')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('customer.name')
                    ->label('Pelanggan')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('warehouse.name')
                    ->label('Gudang')
                    ->toggleable(),
                TextColumn::make('order_date')
                    ->label('Tanggal')
                    ->date('d-m-Y')
                    ->sortable(),
                TextColumn::make('total')
                    ->label('Total')
                    ->formatStateUsing(fn ($state) => 'Rp ' . number_format((float) $state, 0, ',', '.'))
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (SalesOrderStatus $state) => $state->label())
                    ->color(fn (SalesOrderStatus $state) => $state->color()),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(collect(SalesOrderStatus::cases())
                        ->mapWithKeys(fn (SalesOrderStatus $case) => [$case->value => $case->label()])
                        ->all()),
                SelectFilter::make('customer')
                    ->label('Pelanggan')
                    ->relationship('customer', 'name')
                    ->searchable(),
            ])
            ->recordActions([
                Action::make('pdf')
                    ->label('PDF')
                    ->icon(Heroicon::OutlinedPrinter)
                    ->color('gray')
                    ->url(fn (SalesOrder $record) => route('document.pdf', ['type' => 'so', 'id' => $record->id]))
                    ->openUrlInNewTab(),
                Action::make('confirm')
                    ->label('Konfirmasi')
                    ->visible(fn (SalesOrder $record) => $record->status === SalesOrderStatus::Draft)
                    ->requiresConfirmation()
                    ->action(function (SalesOrder $record) {
                        try {
                            app(SalesOrderService::class)->confirm($record);
                            Notification::make()->title('SO dikonfirmasi.')->success()->send();
                        } catch (\Throwable $e) {
                            Notification::make()->title('Gagal')->body($e->getMessage())->danger()->send();
                        }
                    }),
                Action::make('deliver')
                    ->label('Kirim Barang')
                    ->visible(fn (SalesOrder $record) => $record->status === SalesOrderStatus::Confirmed)
                    ->requiresConfirmation()
                    ->modalDescription('Stok akan berkurang dan jurnal HPP dibuat otomatis. Lanjutkan?')
                    ->action(function (SalesOrder $record) {
                        try {
                            app(SalesOrderService::class)->deliver($record);
                            Notification::make()->title('Barang dikirim, stok & HPP tercatat.')->success()->send();
                        } catch (\Throwable $e) {
                            Notification::make()->title('Gagal')->body($e->getMessage())->danger()->send();
                        }
                    }),
                Action::make('createInvoice')
                    ->label('Buat Invoice')
                    ->visible(fn (SalesOrder $record) => $record->status === SalesOrderStatus::Delivered)
                    ->form([
                        DatePicker::make('invoice_date')
                            ->label('Tanggal Invoice')
                            ->default(now())
                            ->required(),
                        DatePicker::make('due_date')
                            ->label('Jatuh Tempo')
                            ->nullable(),
                    ])
                    ->action(function (SalesOrder $record, array $data) {
                        try {
                            $invoice = app(SalesOrderService::class)->createInvoice(
                                $record,
                                $data['invoice_date'] ?? now(),
                                $data['due_date'] ?? null,
                            );
                            Notification::make()->title('Invoice ' . $invoice->code . ' dibuat.')->success()->send();
                        } catch (\Throwable $e) {
                            Notification::make()->title('Gagal')->body($e->getMessage())->danger()->send();
                        }
                    }),
                Action::make('cancel')
                    ->label('Batalkan')
                    ->color('danger')
                    ->visible(fn (SalesOrder $record) => in_array($record->status, [SalesOrderStatus::Draft, SalesOrderStatus::Confirmed], true))
                    ->requiresConfirmation()
                    ->action(function (SalesOrder $record) {
                        try {
                            app(SalesOrderService::class)->cancel($record);
                            Notification::make()->title('SO dibatalkan.')->success()->send();
                        } catch (\Throwable $e) {
                            Notification::make()->title('Gagal')->body($e->getMessage())->danger()->send();
                        }
                    }),
                EditAction::make()
                    ->visible(fn (SalesOrder $record) => $record->status === SalesOrderStatus::Draft),
            ])
            ->toolbarActions([]);
    }
}
