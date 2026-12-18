<?php

namespace App\Filament\Resources\PurchaseOrders\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DocumentActivitiesRelationManager extends RelationManager
{
    protected static string $relationship = 'documentActivities';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Riwayat Dokumen')
            ->paginated(false)
            ->columns([
                TextColumn::make('created_at')
                    ->label('Waktu')
                    ->dateTime('d-m-Y H:i:s'),
                TextColumn::make('event')
                    ->label('Kejadian')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        'created' => 'Dibuat',
                        'status_changed' => 'Ubah Status',
                        'updated' => 'Diedit',
                        default => $state,
                    })
                    ->color(fn (string $state) => match ($state) {
                        'created' => 'info',
                        'status_changed' => 'success',
                        default => 'gray',
                    }),
                TextColumn::make('description')
                    ->label('Keterangan'),
                TextColumn::make('user.name')
                    ->label('User')
                    ->placeholder('Sistem'),
            ])
            ->filters([])
            ->recordActions([])
            ->headerActions([]);
    }
}
