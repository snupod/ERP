<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\RestrictsNavigation;
use App\Models\StockBalance;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LowStockWidget extends TableWidget
{
    use RestrictsNavigation;

    protected static ?string $modulePermission = 'inventori.view';

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Stok Di Bawah Minimum')
            ->query(
                StockBalance::query()
                    ->join('products', 'products.id', '=', 'stock_balances.product_id')
                    ->whereColumn('stock_balances.qty', '<=', 'products.min_stock')
                    ->where('products.min_stock', '>', 0)
                    ->select('stock_balances.*')
            )
            ->columns([
                TextColumn::make('product.sku')
                    ->label('SKU'),
                TextColumn::make('product.name')
                    ->label('Produk'),
                TextColumn::make('warehouse.name')
                    ->label('Gudang'),
                TextColumn::make('qty')
                    ->label('Stok')
                    ->color('danger')
                    ->formatStateUsing(fn ($state) => number_format((float) $state, 2, ',', '.')),
                TextColumn::make('product.min_stock')
                    ->label('Minimum')
                    ->formatStateUsing(fn ($state) => number_format((float) $state, 2, ',', '.')),
            ])
            ->recordActions([])
            ->toolbarActions([]);
    }
}
