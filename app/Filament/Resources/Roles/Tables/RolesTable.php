<?php

namespace App\Filament\Resources\Roles\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RolesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Role')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('users_count')
                    ->label('Jumlah User')
                    ->counts('users'),
                TextColumn::make('permissions_count')
                    ->label('Modul Diizinkan')
                    ->counts('permissions')
                    ->formatStateUsing(fn ($state) => $state >= 14 ? 'Semua modul' : $state . ' modul'),
            ])
            ->filters([])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([]);
    }
}
