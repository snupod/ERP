<?php

namespace App\Filament\Resources\WorkOrders\Tables;

use App\Enums\WorkOrderStatus;
use App\Models\WorkOrder;
use App\Services\Manufacturing\WorkOrderService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class WorkOrdersTable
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
                TextColumn::make('bom.name')
                    ->label('Resep')
                    ->sortable(),
                TextColumn::make('bom.product.name')
                    ->label('Barang Jadi')
                    ->searchable(),
                TextColumn::make('warehouse.name')
                    ->label('Gudang')
                    ->toggleable(),
                TextColumn::make('qty')
                    ->label('Qty'),
                TextColumn::make('order_date')
                    ->label('Tanggal')
                    ->date('d-m-Y')
                    ->sortable(),
                TextColumn::make('planned_start')
                    ->label('Rencana Mulai')
                    ->date('d-m-Y')
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('planned_end')
                    ->label('Rencana Selesai')
                    ->date('d-m-Y')
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('total_cost')
                    ->label('Biaya Produksi')
                    ->formatStateUsing(fn ($state) => $state > 0 ? 'Rp ' . number_format((float) $state, 0, ',', '.') : '-')
                    ->alignEnd(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (WorkOrderStatus $state) => $state->label())
                    ->color(fn (WorkOrderStatus $state) => $state->color()),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(collect(WorkOrderStatus::cases())
                        ->mapWithKeys(fn (WorkOrderStatus $case) => [$case->value => $case->label()])
                        ->all()),
            ])
            ->recordActions([
                Action::make('qc')
                    ->label('QC')
                    ->icon(\Filament\Support\Icons\Heroicon::OutlinedShieldCheck)
                    ->color('info')
                    ->visible(fn (WorkOrder $record) => $record->status === WorkOrderStatus::Draft)
                    ->form([
                        \Filament\Forms\Components\TextInput::make('qty_checked')
                            ->label('Qty Diperiksa')
                            ->numeric()
                            ->default(fn (WorkOrder $record) => (float) $record->qty)
                            ->required(),
                        \Filament\Forms\Components\TextInput::make('qty_passed')
                            ->label('Qty Lulus')
                            ->numeric()
                            ->default(fn (WorkOrder $record) => (float) $record->qty)
                            ->required(),
                        \Filament\Forms\Components\Textarea::make('notes')
                            ->label('Catatan')
                            ->rows(2)
                            ->columnSpanFull(),
                    ])
                    ->action(function (WorkOrder $record, array $data) {
                        $passed = (float) $data['qty_passed'];
                        $checked = (float) $data['qty_checked'];

                        $record->qcChecks()->create([
                            'product_id' => $record->bom->product_id,
                            'qty_checked' => $checked,
                            'qty_passed' => $passed,
                            'qty_failed' => round($checked - $passed, 2),
                            'status' => $passed >= $checked ? 'passed' : ($passed > 0 ? 'partial' : 'failed'),
                            'notes' => $data['notes'] ?? null,
                            'inspector_id' => auth()->id(),
                        ]);

                        Notification::make()->title('Pemeriksaan QC tercatat.')->success()->send();
                    }),
                Action::make('complete')
                    ->label('Selesaikan')
                    ->visible(fn (WorkOrder $record) => $record->status === WorkOrderStatus::Draft)
                    ->requiresConfirmation()
                    ->modalDescription('Komponen akan dikonsumsi dari stok, barang jadi masuk gudang, dan jurnal reclass dibuat. Lanjutkan?')
                    ->action(function (WorkOrder $record) {
                        try {
                            app(WorkOrderService::class)->complete($record);
                            Notification::make()->title('Work order selesai, stok & jurnal tercatat.')->success()->send();
                        } catch (\Throwable $e) {
                            Notification::make()->title('Gagal')->body($e->getMessage())->danger()->send();
                        }
                    }),
                Action::make('cancel')
                    ->label('Batalkan')
                    ->color('danger')
                    ->visible(fn (WorkOrder $record) => $record->status === WorkOrderStatus::Draft)
                    ->requiresConfirmation()
                    ->action(function (WorkOrder $record) {
                        app(WorkOrderService::class)->cancel($record);
                        Notification::make()->title('WO dibatalkan.')->success()->send();
                    }),
                EditAction::make()
                    ->visible(fn (WorkOrder $record) => $record->status === WorkOrderStatus::Draft),
            ])
            ->toolbarActions([]);
    }
}
