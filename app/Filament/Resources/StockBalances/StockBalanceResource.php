<?php

namespace App\Filament\Resources\StockBalances;

use App\Filament\Resources\StockBalances\Pages\ManageStockBalances;
use App\Models\StockBalance;
use App\Filament\Concerns\RestrictsNavigation;
use BackedEnum;
use UnitEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class StockBalanceResource extends Resource
{
    use RestrictsNavigation;

    protected static ?string $modulePermission = 'inventori.view';

    protected static ?string $model = StockBalance::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static string|UnitEnum|null $navigationGroup = 'Inventori';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Stok Gudang';

    protected static ?string $modelLabel = 'Stok';

    protected static ?string $pluralModelLabel = 'Stok Gudang';

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('product.sku')
                    ->label('SKU')
                    ->searchable(),
                TextColumn::make('product.name')
                    ->label('Produk')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('warehouse.name')
                    ->label('Gudang')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('qty')
                    ->label('Stok')
                    ->alignEnd()
                    ->sortable()
                    ->formatStateUsing(function ($record) {
                        $unit = $record->product->unit?->code ?? '-';

                        return number_format((float) $record->qty, 2, ',', '.') . ' ' . $unit;
                    })
                    ->color(function ($record) {
                        $minStock = (float) $record->product->min_stock;

                        return (float) $record->qty <= $minStock ? 'danger' : null;
                    })
                    ->description(function ($record) {
                        $minStock = (float) $record->product->min_stock;
                        if ($minStock > 0 && (float) $record->qty <= $minStock) {
                            return 'Di bawah stok minimum';
                        }

                        return null;
                    }),
            ])
            ->filters([
                SelectFilter::make('warehouse')
                    ->label('Gudang')
                    ->relationship('warehouse', 'name'),
                SelectFilter::make('product')
                    ->label('Produk')
                    ->relationship('product', 'name')
                    ->searchable(),
            ])
            ->recordActions([])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageStockBalances::route('/'),
        ];
    }
}
