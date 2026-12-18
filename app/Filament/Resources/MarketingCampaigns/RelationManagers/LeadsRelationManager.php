<?php

namespace App\Filament\Resources\MarketingCampaigns\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class LeadsRelationManager extends RelationManager
{
    protected static string $relationship = 'leads';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Leads dari Kampanye')
            ->columns([
                TextColumn::make('name')
                    ->label('Kontak'),
                TextColumn::make('company')
                    ->label('Perusahaan')
                    ->placeholder('-'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        'new' => 'Baru',
                        'contacted' => 'Dihubungi',
                        'quoted' => 'Ditawari',
                        'won' => 'Menang',
                        'lost' => 'Hilang',
                    })
                    ->color(fn (string $state) => match ($state) {
                        'new' => 'info',
                        'contacted' => 'warning',
                        'quoted' => 'primary',
                        'won' => 'success',
                        'lost' => 'danger',
                    }),
                TextColumn::make('estimated_value')
                    ->label('Estimasi')
                    ->formatStateUsing(fn ($state) => 'Rp ' . number_format((float) $state, 0, ',', '.')),
            ])
            ->filters([])
            ->recordActions([]);
    }
}
