<?php

namespace App\Filament\Resources\FixedAssets\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class FixedAssetsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('Kode')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Nama Aset')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('acquired_at')
                    ->label('Perolehan')
                    ->date('d-m-Y')
                    ->sortable(),
                TextColumn::make('cost')
                    ->label('Nilai Perolehan')
                    ->formatStateUsing(fn ($state) => 'Rp ' . number_format((float) $state, 0, ',', '.'))
                    ->alignEnd(),
                TextColumn::make('useful_life_months')
                    ->label('Umur')
                    ->formatStateUsing(fn ($state) => $state . ' bln'),
                TextColumn::make('monthly')
                    ->label('Penyusutan/Bln')
                    ->formatStateUsing(fn ($record) => 'Rp ' . number_format($record->monthlyDepreciation(), 0, ',', '.')),
                TextColumn::make('accumulated')
                    ->label('Akumulasi')
                    ->formatStateUsing(fn ($record) => 'Rp ' . number_format($record->accumulatedDepreciation(), 0, ',', '.')),
                TextColumn::make('book')
                    ->label('Nilai Buku')
                    ->formatStateUsing(fn ($record) => 'Rp ' . number_format($record->bookValue(), 0, ',', '.'))
                    ->alignEnd(),
            ])
            ->filters([])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([]);
    }
}
