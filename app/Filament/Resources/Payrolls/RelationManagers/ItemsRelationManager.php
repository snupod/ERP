<?php

namespace App\Filament\Resources\Payrolls\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Slip Karyawan')
            ->columns([
                TextColumn::make('employee.employee_code')
                    ->label('NIP'),
                TextColumn::make('employee.name')
                    ->label('Karyawan')
                    ->searchable(),
                TextColumn::make('base_salary')
                    ->label('Gaji Pokok')
                    ->formatStateUsing(fn ($state) => 'Rp ' . number_format((float) $state, 0, ',', '.')),
                TextColumn::make('allowances')
                    ->label('Tunjangan')
                    ->formatStateUsing(fn ($state) => 'Rp ' . number_format((float) $state, 0, ',', '.')),
                TextColumn::make('deductions')
                    ->label('Potongan')
                    ->formatStateUsing(fn ($state) => 'Rp ' . number_format((float) $state, 0, ',', '.')),
                TextColumn::make('absent_deduction')
                    ->label('Pot. Absen')
                    ->formatStateUsing(fn ($state) => $state > 0 ? 'Rp ' . number_format((float) $state, 0, ',', '.') : '-'),
                TextColumn::make('net')
                    ->label('Gaji Bersih')
                    ->formatStateUsing(fn ($state) => 'Rp ' . number_format((float) $state, 0, ',', '.'))
                    ->weight('bold'),
            ])
            ->filters([])
            ->recordActions([])
            ->headerActions([]);
    }
}
