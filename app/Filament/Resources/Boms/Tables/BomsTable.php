<?php

namespace App\Filament\Resources\Boms\Tables;

use App\Models\Bom;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class BomsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Resep')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('product.name')
                    ->label('Barang Jadi')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('items_count')
                    ->label('Komponen')
                    ->counts('items'),
                TextColumn::make('estimated_cost')
                    ->label('Estimasi Biaya/Unit')
                    ->formatStateUsing(fn ($record) => 'Rp ' . number_format($record->estimatedCost(), 0, ',', '.')),
            ])
            ->filters([])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
