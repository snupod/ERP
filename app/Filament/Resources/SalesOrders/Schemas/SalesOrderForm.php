<?php

namespace App\Filament\Resources\SalesOrders\Schemas;

use App\Models\Product;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\DatePicker;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class SalesOrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('customer_id')
                    ->label('Pelanggan')
                    ->relationship('customer', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('warehouse_id')
                    ->label('Gudang Asal')
                    ->relationship('warehouse', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                DatePicker::make('order_date')
                    ->label('Tanggal SO')
                    ->default(now())
                    ->required(),
                Textarea::make('notes')
                    ->label('Catatan')
                    ->rows(2)
                    ->columnSpanFull(),
                Repeater::make('items')
                    ->label('Item Pesanan')
                    ->relationship('items')
                    ->schema([
                        Select::make('product_id')
                            ->label('Produk')
                            ->options(fn () => Product::where('is_active', true)
                                ->orderBy('name')
                                ->get()
                                ->mapWithKeys(fn (Product $product) => [
                                    $product->id => $product->sku . ' - ' . $product->name,
                                ])
                                ->all())
                            ->searchable()
                            ->required()
                            ->live()
                            ->afterStateUpdated(function (Get $get, Set $set) {
                                $product = Product::find($get('product_id'));

                                if ($product) {
                                    $set('unit_price', (float) $product->sale_price);
                                    $set('uom_id', null);
                                    $set('factor', 1);
                                    self::recalcLine($get, $set);
                                }
                            })
                            ->distinct()
                            ->columnSpan(2),
                        Select::make('uom_id')
                            ->label('Satuan')
                            ->options(function (Get $get) {
                                $product = Product::with('uoms.unit')->find($get('product_id'));

                                if (! $product) {
                                    return [];
                                }

                                $options = [$product->unit_id => ($product->unit?->code ?? 'Dasar') . ' (Dasar)'];

                                foreach ($product->uoms as $uom) {
                                    $options[$uom->unit_id] = sprintf(
                                        '%s (1 = %s %s)',
                                        $uom->unit?->code,
                                        rtrim(rtrim(number_format((float) $uom->factor, 4, '.', ''), '0'), '.'),
                                        $product->unit?->code,
                                    );
                                }

                                return $options;
                            })
                            ->live()
                            ->afterStateUpdated(function (Get $get, Set $set) {
                                $factor = self::resolveFactor($get('product_id'), $get('uom_id'));
                                $set('factor', $factor);
                                self::recalcLine($get, $set);
                            })
                            ->columnSpan(1),
                        TextInput::make('qty')
                            ->label('Qty')
                            ->numeric()
                            ->default(1)
                            ->minValue(0.01)
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn (Get $get, Set $set) => self::recalcLine($get, $set))
                            ->columnSpan(1),
                        TextInput::make('unit_price')
                            ->label('Harga Satuan')
                            ->numeric()
                            ->prefix('Rp')
                            ->default(0)
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn (Get $get, Set $set) => self::recalcLine($get, $set))
                            ->columnSpan(1),
                        TextInput::make('discount')
                            ->label('Diskon')
                            ->numeric()
                            ->prefix('Rp')
                            ->default(0)
                            ->live()
                            ->afterStateUpdated(fn (Get $get, Set $set) => self::recalcLine($get, $set))
                            ->columnSpan(1),
                        TextInput::make('factor')
                            ->label('Faktor')
                            ->numeric()
                            ->default(1)
                            ->disabled()
                            ->dehydrated()
                            ->columnSpan(1),
                        TextInput::make('subtotal')
                            ->label('Subtotal')
                            ->numeric()
                            ->prefix('Rp')
                            ->default(0)
                            ->disabled()
                            ->dehydrated()
                            ->columnSpan(1),
                    ])
                    ->columns(8)
                    ->defaultItems(1)
                    ->addActionLabel('Tambah Item')
                    ->columnSpanFull(),
            ]);
    }

    protected static function recalcLine(Get $get, Set $set): void
    {
        $subtotal = max(0, (float) $get('qty') * (float) $get('unit_price') - (float) $get('discount'));
        $set('subtotal', round($subtotal, 2));
    }

    /**
     * Faktor konversi: unit dasar = 1, UOM tambahan sesuai product_uoms.
     */
    protected static function resolveFactor(?int $productId, ?int $unitId): float
    {
        if (! $productId || ! $unitId) {
            return 1.0;
        }

        $product = Product::with('uoms')->find($productId);

        if ($product && $product->unit_id === $unitId) {
            return 1.0;
        }

        $factor = $product?->uoms->firstWhere('unit_id', $unitId)?->factor;

        return (float) ($factor ?? 1);
    }
}
