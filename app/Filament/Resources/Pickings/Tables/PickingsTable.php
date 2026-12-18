<?php

namespace App\Filament\Resources\Pickings\Tables;

use App\Enums\PickingStatus;
use App\Models\Picking;
use App\Services\WMS\PickingService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PickingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('code')
                    ->label('Nomor')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('salesOrder.code')
                    ->label('SO')
                    ->sortable(),
                TextColumn::make('warehouse.name')
                    ->label('Gudang'),
                TextColumn::make('items_count')
                    ->label('Item')
                    ->counts('items'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (PickingStatus $state) => $state->label())
                    ->color(fn (PickingStatus $state) => $state->color()),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(collect(PickingStatus::cases())
                        ->mapWithKeys(fn (PickingStatus $case) => [$case->value => $case->label()])
                        ->all()),
            ])
            ->recordActions([
                Action::make('pick')
                    ->label('Proses Ambil')
                    ->visible(fn (Picking $record) => $record->status === PickingStatus::Draft)
                    ->form(function (Picking $record) {
                        $fields = [];

                        foreach ($record->items as $item) {
                            $fields[] = TextInput::make('qty_' . $item->id)
                                ->label($item->product->name . ' (butuh ' . $item->qty . ')')
                                ->numeric()
                                ->default((float) $item->qty);
                            $fields[] = Select::make('loc_' . $item->id)
                                ->label('Lokasi ' . $item->product->name)
                                ->options(fn () => \App\Models\WarehouseLocation::where('warehouse_id', $record->warehouse_id)
                                    ->where('is_active', true)
                                    ->orderBy('code')
                                    ->pluck('code', 'id')
                                    ->all())
                                ->searchable()
                                ->nullable();
                        }

                        return $fields;
                    })
                    ->action(function (Picking $record, array $data) {
                        try {
                            $qty = [];
                            $loc = [];

                            foreach ($record->items as $item) {
                                $qty[$item->id] = $data['qty_' . $item->id] ?? $item->qty;
                                $loc[$item->id] = $data['loc_' . $item->id] ?? null;
                            }

                            app(PickingService::class)->markPicked($record->fresh(), $qty, $loc);
                            Notification::make()->title('Barang diambil, stok berkurang.')->success()->send();
                        } catch (\Throwable $e) {
                            Notification::make()->title('Gagal')->body($e->getMessage())->danger()->send();
                        }
                    }),
                Action::make('pack')
                    ->label('Kemas')
                    ->visible(fn (Picking $record) => $record->status === PickingStatus::Picked)
                    ->requiresConfirmation()
                    ->action(function (Picking $record) {
                        app(PickingService::class)->markPacked($record->fresh());
                        Notification::make()->title('Barang dikemas.')->success()->send();
                    }),
                Action::make('ship')
                    ->label('Kirim (Surat Jalan)')
                    ->color('success')
                    ->visible(fn (Picking $record) => $record->status === PickingStatus::Packed)
                    ->form([
                        TextInput::make('courier')
                            ->label('Kurir/Ekspedisi')
                            ->maxLength(100),
                        TextInput::make('tracking_number')
                            ->label('No. Resi')
                            ->maxLength(100),
                        Textarea::make('notes')
                            ->label('Catatan')
                            ->rows(2),
                    ])
                    ->action(function (Picking $record, array $data) {
                        $note = app(PickingService::class)->markShipped(
                            $record->fresh(),
                            $data['courier'] ?? null,
                            $data['tracking_number'] ?? null,
                            $data['notes'] ?? null,
                        );
                        Notification::make()->title('Surat jalan ' . $note->code . ' dibuat.')->success()->send();
                    }),
                DeleteAction::make()
                    ->visible(fn (Picking $record) => $record->status === PickingStatus::Draft),
            ])
            ->toolbarActions([]);
    }
}
