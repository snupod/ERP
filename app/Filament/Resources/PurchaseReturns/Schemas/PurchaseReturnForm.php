<?php

namespace App\Filament\Resources\PurchaseReturns\Schemas;

use App\Models\Product;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class PurchaseReturnForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('purchase_order_id')
                    ->label('Dari PO (opsional)')
                    ->relationship('purchaseOrder', 'code')
                    ->searchable()
                    ->preload()
                    ->nullable()
                    ->columnSpanFull(),
                Select::make('supplier_id')
                    ->label('Pemasok')
                    ->relationship('supplier', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('warehouse_id')
                    ->label('Gudang')
                    ->relationship('warehouse', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                DatePicker::make('return_date')
                    ->label('Tanggal Retur')
                    ->default(now())
                    ->required(),
                Textarea::make('reason')
                    ->label('Alasan Retur')
                    ->rows(2)
                    ->columnSpanFull(),
                Repeater::make('items')
                    ->label('Item Diretur')
                    ->relationship('items')
                    ->schema([
                        Select::make('product_id')
                            ->label('Produk')
                            ->options(fn () => Product::where('is_active', true)
                                ->where('type', 'goods')
                                ->orderBy('name')
                                ->get()
                                ->mapWithKeys(fn (Product $product) => [$product->id => $product->sku . ' - ' . $product->name])
                                ->all())
                            ->searchable()
                            ->required()
                            ->live()
                            ->afterStateUpdated(function (Get $get, Set $set) {
                                $product = Product::find($get('product_id'));

                                if ($product) {
                                    $set('unit_price', (float) $product->purchase_price);
                                    self::recalcLine($get, $set);
                                }
                            })
                            ->distinct()
                            ->columnSpan(3),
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
                            ->label('Harga Satuan (dasar)')
                            ->numeric()
                            ->prefix('Rp')
                            ->default(0)
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn (Get $get, Set $set) => self::recalcLine($get, $set))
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
                    ->columns(6)
                    ->defaultItems(1)
                    ->addActionLabel('Tambah Item')
                    ->columnSpanFull(),
            ]);
    }

    protected static function recalcLine(Get $get, Set $set): void
    {
        $set('subtotal', round((float) $get('qty') * (float) $get('unit_price'), 2));
    }
}
