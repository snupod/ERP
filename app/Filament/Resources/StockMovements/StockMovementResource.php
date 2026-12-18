<?php

namespace App\Filament\Resources\StockMovements;

use App\Enums\MovementType;
use App\Filament\Resources\StockMovements\Pages\ManageStockMovements;
use App\Models\StockMovement;
use App\Filament\Concerns\RestrictsNavigation;
use BackedEnum;
use UnitEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Builder;

class StockMovementResource extends Resource
{
    use RestrictsNavigation;

    protected static ?string $modulePermission = 'inventori.view';

    protected static ?string $model = StockMovement::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static string|UnitEnum|null $navigationGroup = 'Inventori';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Kartu Stok';

    protected static ?string $modelLabel = 'Kartu Stok';

    protected static ?string $pluralModelLabel = 'Kartu Stok';

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('movement_date', 'desc')
            ->columns([
                TextColumn::make('movement_date')
                    ->label('Tanggal')
                    ->date('d-m-Y')
                    ->sortable(),
                TextColumn::make('product.name')
                    ->label('Produk')
                    ->searchable()
                    ->description(fn ($record) => $record->product->sku),
                TextColumn::make('warehouse.name')
                    ->label('Gudang')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('type')
                    ->label('Tipe')
                    ->badge()
                    ->formatStateUsing(fn (MovementType $state) => $state->label())
                    ->color(fn (MovementType $state) => match ($state) {
                        MovementType::Receipt => 'success',
                        MovementType::Issue => 'danger',
                        MovementType::TransferIn, MovementType::TransferOut => 'info',
                        MovementType::Adjustment => 'warning',
                    }),
                TextColumn::make('qty')
                    ->label('Qty')
                    ->alignEnd()
                    ->formatStateUsing(function ($record) {
                        $unit = $record->product->unit?->code ?? '-';
                        $sign = (float) $record->qty > 0 ? '+' : '';

                        return $sign . number_format((float) $record->qty, 2, ',', '.') . ' ' . $unit;
                    })
                    ->color(fn ($state) => (float) $state >= 0 ? 'success' : 'danger'),
                TextColumn::make('notes')
                    ->label('Keterangan')
                    ->limit(50)
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('warehouse')
                    ->label('Gudang')
                    ->relationship('warehouse', 'name'),
                SelectFilter::make('product')
                    ->label('Produk')
                    ->relationship('product', 'name')
                    ->searchable(),
                SelectFilter::make('type')
                    ->label('Tipe')
                    ->options(collect(MovementType::cases())
                        ->mapWithKeys(fn (MovementType $case) => [$case->value => $case->label()])
                        ->all()),
                Filter::make('movement_date')
                    ->label('Rentang Tanggal')
                    ->form([
                        DatePicker::make('from')->label('Dari'),
                        DatePicker::make('until')->label('Sampai'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $q, $value) => $q->whereDate('movement_date', '>=', $value))
                            ->when($data['until'] ?? null, fn (Builder $q, $value) => $q->whereDate('movement_date', '<=', $value));
                    }),
            ])
            ->recordActions([])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageStockMovements::route('/'),
        ];
    }
}
