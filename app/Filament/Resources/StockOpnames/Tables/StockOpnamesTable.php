<?php

namespace App\Filament\Resources\StockOpnames\Tables;

use App\Enums\OpnameStatus;
use App\Services\Stock\StockOpnameService;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class StockOpnamesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('code')
                    ->label('Nomor')
                    ->searchable()
                    ->placeholder('-'),
                TextColumn::make('opname_date')
                    ->label('Tanggal')
                    ->date('d-m-Y')
                    ->sortable(),
                TextColumn::make('warehouse.name')
                    ->label('Gudang')
                    ->sortable(),
                TextColumn::make('items_count')
                    ->label('Jumlah Item')
                    ->counts('items'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (OpnameStatus $state) => $state->label())
                    ->color(fn (OpnameStatus $state) => match ($state) {
                        OpnameStatus::Draft => 'warning',
                        OpnameStatus::Confirmed => 'success',
                    }),
            ])
            ->filters([])
            ->recordActions([
                Action::make('confirm')
                    ->label('Konfirmasi')
                    ->visible(fn ($record) => $record->status === OpnameStatus::Draft)
                    ->requiresConfirmation()
                    ->modalDescription('Selisih item akan menjadi penyesuaian stok dan tercatat di jurnal. Lanjutkan?')
                    ->action(function ($record) {
                        app(StockOpnameService::class)->confirm($record);
                    }),
                EditAction::make()
                    ->visible(fn ($record) => $record->status === OpnameStatus::Draft),
            ])
            ->toolbarActions([
                DeleteBulkAction::make()
                    ->visible(fn () => false),
            ]);
    }
}
