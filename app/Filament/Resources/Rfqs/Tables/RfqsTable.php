<?php

namespace App\Filament\Resources\Rfqs\Tables;

use App\Enums\RfqStatus;
use App\Models\Rfq;
use App\Services\Purchasing\RfqService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class RfqsTable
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
                TextColumn::make('supplier.name')
                    ->label('Pemasok')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('purchaseRequest.code')
                    ->label('Dari PR')
                    ->placeholder('-'),
                TextColumn::make('items_count')
                    ->label('Item')
                    ->counts('items'),
                TextColumn::make('quoted')
                    ->label('Nilai Penawaran')
                    ->formatStateUsing(fn ($record) => $record->quotedTotal() > 0 ? 'Rp ' . number_format($record->quotedTotal(), 0, ',', '.') : '-')
                    ->alignEnd(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (RfqStatus $state) => $state->label())
                    ->color(fn (RfqStatus $state) => $state->color()),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(collect(RfqStatus::cases())
                        ->mapWithKeys(fn (RfqStatus $case) => [$case->value => $case->label()])
                        ->all()),
            ])
            ->recordActions([
                Action::make('quote')
                    ->label('Catat Penawaran')
                    ->visible(fn (Rfq $record) => in_array($record->status, [RfqStatus::Sent, RfqStatus::Quoted], true))
                    ->form(function (Rfq $record) {
                        $fields = [
                            DatePicker::make('quotation_date')
                                ->label('Tanggal Penawaran')
                                ->default(now()),
                        ];

                        foreach ($record->items as $item) {
                            $fields[] = TextInput::make('price_' . $item->id)
                                ->label($item->product->name . ' (' . $item->qty . ')')
                                ->numeric()
                                ->prefix('Rp')
                                ->default((float) $item->quoted_price);
                        }

                        return $fields;
                    })
                    ->action(function (Rfq $record, array $data) {
                        try {
                            $prices = [];
                            foreach ($record->items as $item) {
                                $prices[$item->id] = $data['price_' . $item->id] ?? 0;
                            }

                            app(RfqService::class)->recordQuote($record->fresh(), $prices);
                            Notification::make()->title('Penawaran dicatat.')->success()->send();
                        } catch (\Throwable $e) {
                            Notification::make()->title('Gagal')->body($e->getMessage())->danger()->send();
                        }
                    }),
                Action::make('won')
                    ->label('Menang → Jadi PO')
                    ->color('success')
                    ->visible(fn (Rfq $record) => $record->status === RfqStatus::Quoted)
                    ->form([
                        Select::make('warehouse_id')
                            ->label('Gudang Tujuan PO')
                            ->required()
                            ->options(fn () => \App\Models\Warehouse::orderBy('name')->pluck('name', 'id')->all()),
                    ])
                    ->requiresConfirmation()
                    ->action(function (Rfq $record, array $data) {
                        try {
                            $po = app(RfqService::class)->markWonAndCreatePo(
                                $record->fresh(),
                                (int) $data['warehouse_id'],
                            );
                            Notification::make()->title('PO ' . $po->code . ' dibuat dari RFQ.')->success()->send();
                        } catch (\Throwable $e) {
                            Notification::make()->title('Gagal')->body($e->getMessage())->danger()->send();
                        }
                    }),
                Action::make('lost')
                    ->label('Kalah')
                    ->color('gray')
                    ->visible(fn (Rfq $record) => in_array($record->status, [RfqStatus::Sent, RfqStatus::Quoted], true))
                    ->requiresConfirmation()
                    ->action(function (Rfq $record) {
                        try {
                            app(RfqService::class)->markLost($record->fresh());
                            Notification::make()->title('RFQ ditandai kalah.')->success()->send();
                        } catch (\Throwable $e) {
                            Notification::make()->title('Gagal')->body($e->getMessage())->danger()->send();
                        }
                    }),
                EditAction::make()
                    ->visible(fn (Rfq $record) => $record->status === RfqStatus::Sent),
            ])
            ->toolbarActions([]);
    }
}
