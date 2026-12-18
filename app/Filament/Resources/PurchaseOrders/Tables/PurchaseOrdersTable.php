<?php

namespace App\Filament\Resources\PurchaseOrders\Tables;

use App\Enums\PurchaseOrderStatus;
use App\Models\PurchaseOrder;
use App\Services\Purchasing\PurchaseOrderService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PurchaseOrdersTable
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
                TextColumn::make('supplier.name')
                    ->label('Pemasok')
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
                    ->formatStateUsing(fn (PurchaseOrderStatus $state) => $state->label())
                    ->color(fn (PurchaseOrderStatus $state) => $state->color()),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(collect(PurchaseOrderStatus::cases())
                        ->mapWithKeys(fn (PurchaseOrderStatus $case) => [$case->value => $case->label()])
                        ->all()),
                SelectFilter::make('supplier')
                    ->label('Pemasok')
                    ->relationship('supplier', 'name')
                    ->searchable(),
            ])
            ->recordActions([
                Action::make('pdf')
                    ->label('PDF')
                    ->icon(Heroicon::OutlinedPrinter)
                    ->color('gray')
                    ->url(fn (PurchaseOrder $record) => route('document.pdf', ['type' => 'po', 'id' => $record->id]))
                    ->openUrlInNewTab(),
                Action::make('confirm')
                    ->label('Konfirmasi')
                    ->visible(fn (PurchaseOrder $record) => $record->status === PurchaseOrderStatus::Draft)
                    ->requiresConfirmation()
                    ->action(function (PurchaseOrder $record) {
                        try {
                            app(PurchaseOrderService::class)->confirm($record);
                            Notification::make()->title('PO dikonfirmasi.')->success()->send();
                        } catch (\Throwable $e) {
                            Notification::make()->title('Gagal')->body($e->getMessage())->danger()->send();
                        }
                    }),
                Action::make('receive')
                    ->label('Terima Barang')
                    ->visible(fn (PurchaseOrder $record) => $record->status === PurchaseOrderStatus::Confirmed)
                    ->requiresConfirmation()
                    ->modalDescription('Stok akan bertambah dan jurnal persediaan dibuat otomatis. Lanjutkan?')
                    ->action(function (PurchaseOrder $record) {
                        try {
                            app(PurchaseOrderService::class)->receive($record);
                            Notification::make()->title('Barang diterima, stok & jurnal tercatat.')->success()->send();
                        } catch (\Throwable $e) {
                            Notification::make()->title('Gagal')->body($e->getMessage())->danger()->send();
                        }
                    }),
                Action::make('createBill')
                    ->label('Buat Tagihan')
                    ->visible(fn (PurchaseOrder $record) => $record->status === PurchaseOrderStatus::Received)
                    ->form([
                        DatePicker::make('bill_date')
                            ->label('Tanggal Tagihan')
                            ->default(now())
                            ->required(),
                        DatePicker::make('due_date')
                            ->label('Jatuh Tempo')
                            ->nullable(),
                    ])
                    ->action(function (PurchaseOrder $record, array $data) {
                        try {
                            app(PurchaseOrderService::class)->createBill(
                                $record,
                                $data['bill_date'] ?? now(),
                                $data['due_date'] ?? null,
                            );
                            Notification::make()->title('Tagihan dibuat.')->success()->send();
                        } catch (\Throwable $e) {
                            Notification::make()->title('Gagal')->body($e->getMessage())->danger()->send();
                        }
                    }),
                Action::make('close')
                    ->label('Tutup')
                    ->visible(fn (PurchaseOrder $record) => $record->status === PurchaseOrderStatus::Received)
                    ->requiresConfirmation()
                    ->action(function (PurchaseOrder $record) {
                        app(PurchaseOrderService::class)->close($record);
                        Notification::make()->title('PO ditutup.')->success()->send();
                    }),
                Action::make('cancel')
                    ->label('Batalkan')
                    ->color('danger')
                    ->visible(fn (PurchaseOrder $record) => in_array($record->status, [PurchaseOrderStatus::Draft, PurchaseOrderStatus::Confirmed], true))
                    ->requiresConfirmation()
                    ->action(function (PurchaseOrder $record) {
                        try {
                            app(PurchaseOrderService::class)->cancel($record);
                            Notification::make()->title('PO dibatalkan.')->success()->send();
                        } catch (\Throwable $e) {
                            Notification::make()->title('Gagal')->body($e->getMessage())->danger()->send();
                        }
                    }),
                EditAction::make()
                    ->visible(fn (PurchaseOrder $record) => $record->status === PurchaseOrderStatus::Draft),
            ])
            ->toolbarActions([]);
    }
}
