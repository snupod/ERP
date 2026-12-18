<?php

namespace App\Filament\Resources\Products\RelationManagers;

use App\Models\Unit;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Resources\RelationManagers\RelationManager;

class UomsRelationManager extends RelationManager
{
    protected static string $relationship = 'uoms';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Satuan Tambahan (Multi-UOM)')
            ->recordTitleAttribute('id')
            ->columns([
                TextColumn::make('unit.code')
                    ->label('Satuan')
                    ->sortable(),
                TextColumn::make('unit.name')
                    ->label('Nama'),
                TextColumn::make('factor')
                    ->label('Faktor')
                    ->formatStateUsing(fn ($state) => '1 = ' . number_format((float) $state, 4, ',', '.') . ' ' . ($this->getOwnerRecord()->unit?->code ?? 'dasar')),
            ])
            ->filters([])
            ->headerActions([
                CreateAction::make()
                    ->form([
                        Select::make('unit_id')
                            ->label('Satuan')
                            ->options(fn () => Unit::orderBy('code')->pluck('name', 'id')->all())
                            ->required()
                            ->unique(modifyRuleUsing: fn ($rule) => $rule->where('product_id', $this->getOwnerRecord()->id)),
                        TextInput::make('factor')
                            ->label('Faktor Konversi')
                            ->numeric()
                            ->required()
                            ->default(1)
                            ->helperText('1 satuan ini = berapa ' . ($this->getOwnerRecord()->unit?->code ?? 'unit dasar') . '? Contoh: 1 LUSIN = 12 PCS.'),
                    ]),
            ])
            ->recordActions([
                EditAction::make()
                    ->form([
                        Select::make('unit_id')
                            ->label('Satuan')
                            ->disabled()
                            ->dehydrated(),
                        TextInput::make('factor')
                            ->label('Faktor Konversi')
                            ->numeric()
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
