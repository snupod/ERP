<?php

namespace App\Filament\Resources\WarehouseLocations;

use App\Filament\Resources\WarehouseLocations\Pages\ManageWarehouseLocations;
use App\Models\WarehouseLocation;
use App\Filament\Concerns\RestrictsNavigation;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class WarehouseLocationResource extends Resource
{
    use RestrictsNavigation;

    protected static ?string $modulePermission = 'wms.view';

    protected static ?string $model = WarehouseLocation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static string|UnitEnum|null $navigationGroup = 'WMS';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Lokasi Rak';

    protected static ?string $modelLabel = 'Lokasi Rak';

    protected static ?string $pluralModelLabel = 'Lokasi Rak';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('warehouse_id')
                    ->label('Gudang')
                    ->relationship('warehouse', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('code')
                    ->label('Kode Lokasi')
                    ->required()
                    ->maxLength(30)
                    ->helperText('Contoh: WH01-A-01')
                    ->unique(ignoreRecord: true, modifyRuleUsing: fn ($rule, $get) => $rule->where('warehouse_id', $get('warehouse_id'))),
                TextInput::make('zone')
                    ->label('Zona')
                    ->maxLength(30),
                Toggle::make('is_active')
                    ->label('Aktif')
                    ->default(true)
                    ->inline(false),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('warehouse.name')
                    ->label('Gudang')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('code')
                    ->label('Kode')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('zone')
                    ->label('Zona')
                    ->placeholder('-'),
                TextColumn::make('stock_qty')
                    ->label('Jumlah SKU')
                    ->counts('stocks'),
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
            'index' => ManageWarehouseLocations::route('/'),
        ];
    }
}
