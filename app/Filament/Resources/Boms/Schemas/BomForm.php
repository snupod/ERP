<?php

namespace App\Filament\Resources\Boms\Schemas;

use App\Models\Product;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class BomForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('product_id')
                    ->label('Barang Jadi')
                    ->options(fn () => Product::where('is_active', true)
                        ->where('type', 'goods')
                        ->orderBy('name')
                        ->get()
                        ->mapWithKeys(fn (Product $product) => [$product->id => $product->sku . ' - ' . $product->name])
                        ->all())
                    ->searchable()
                    ->required(),
                TextInput::make('name')
                    ->label('Nama Resep')
                    ->required()
                    ->maxLength(255),
                Toggle::make('is_active')
                    ->label('Aktif')
                    ->default(true)
                    ->inline(false),
                Textarea::make('notes')
                    ->label('Catatan')
                    ->rows(2)
                    ->columnSpanFull(),
                Repeater::make('items')
                    ->label('Komponen')
                    ->relationship('items')
                    ->schema([
                        Select::make('product_id')
                            ->label('Komponen')
                            ->options(fn () => Product::where('is_active', true)
                                ->where('type', 'goods')
                                ->orderBy('name')
                                ->get()
                                ->mapWithKeys(fn (Product $product) => [$product->id => $product->sku . ' - ' . $product->name])
                                ->all())
                            ->searchable()
                            ->required()
                            ->distinct()
                            ->columnSpan(3),
                        TextInput::make('qty')
                            ->label('Qty per Unit')
                            ->numeric()
                            ->required()
                            ->default(1)
                            ->minValue(0.0001)
                            ->columnSpan(1),
                    ])
                    ->columns(4)
                    ->defaultItems(1)
                    ->addActionLabel('Tambah Komponen')
                    ->columnSpanFull(),
            ]);
    }
}
