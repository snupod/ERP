<?php

namespace App\Filament\Resources\WorkShifts;

use App\Filament\Resources\WorkShifts\Pages\ManageWorkShifts;
use App\Models\WorkShift;
use App\Filament\Concerns\RestrictsNavigation;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class WorkShiftResource extends Resource
{
    use RestrictsNavigation;

    protected static ?string $modulePermission = 'hr.view';

    protected static ?string $model = WorkShift::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static string|UnitEnum|null $navigationGroup = 'HR';

    protected static ?int $navigationSort = 7;

    protected static ?string $navigationLabel = 'Shift Kerja';

    protected static ?string $modelLabel = 'Shift Kerja';

    protected static ?string $pluralModelLabel = 'Shift Kerja';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama Shift')
                    ->required()
                    ->maxLength(255),
                TextInput::make('start_time')
                    ->label('Jam Masuk')
                    ->type('time')
                    ->required(),
                TextInput::make('end_time')
                    ->label('Jam Keluar')
                    ->type('time')
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('start_time')
                    ->label('Masuk'),
                TextColumn::make('end_time')
                    ->label('Keluar'),
            ])
            ->filters([])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageWorkShifts::route('/'),
        ];
    }
}
