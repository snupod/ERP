<?php

namespace App\Filament\Resources\Employees\RelationManagers;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SalaryComponentsRelationManager extends RelationManager
{
    protected static string $relationship = 'salaryComponents';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Komponen Gaji')
            ->columns([
                TextColumn::make('type')
                    ->label('Tipe')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => $state === 'allowance' ? 'Tunjangan' : 'Potongan')
                    ->color(fn (string $state) => $state === 'allowance' ? 'success' : 'danger'),
                TextColumn::make('name')
                    ->label('Nama'),
                TextColumn::make('amount')
                    ->label('Nominal')
                    ->formatStateUsing(fn ($state) => 'Rp ' . number_format((float) $state, 0, ',', '.')),
            ])
            ->filters([])
            ->headerActions([
                CreateAction::make()
                    ->form([
                        Select::make('type')
                            ->label('Tipe')
                            ->options([
                                'allowance' => 'Tunjangan',
                                'deduction' => 'Potongan',
                            ])
                            ->required(),
                        TextInput::make('name')
                            ->label('Nama Komponen')
                            ->required(),
                        TextInput::make('amount')
                            ->label('Nominal')
                            ->numeric()
                            ->prefix('Rp')
                            ->required(),
                    ]),
            ])
            ->recordActions([
                EditAction::make()
                    ->form([
                        Select::make('type')
                            ->label('Tipe')
                            ->options([
                                'allowance' => 'Tunjangan',
                                'deduction' => 'Potongan',
                            ])
                            ->required(),
                        TextInput::make('name')
                            ->label('Nama Komponen')
                            ->required(),
                        TextInput::make('amount')
                            ->label('Nominal')
                            ->numeric()
                            ->prefix('Rp')
                            ->required(),
                    ]),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
