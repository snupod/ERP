<?php

namespace App\Filament\Resources\PurchaseRequests\Schemas;

use App\Models\Product;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PurchaseRequestForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                DatePicker::make('request_date')
                    ->label('Tanggal Permintaan')
                    ->default(now())
                    ->required(),
                DatePicker::make('needed_date')
                    ->label('Dibutuhkan Tanggal')
                    ->nullable(),
                Textarea::make('reason')
                    ->label('Alasan / Keperluan')
                    ->rows(2)
                    ->columnSpanFull(),
                Repeater::make('items')
                    ->label('Item Diminta')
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
                            ->distinct()
                            ->columnSpan(3),
                        TextInput::make('qty')
                            ->label('Qty')
                            ->numeric()
                            ->required()
                            ->default(1)
                            ->minValue(0.01)
                            ->columnSpan(1),
                        TextInput::make('notes')
                            ->label('Catatan')
                            ->maxLength(255)
                            ->columnSpan(2),
                    ])
                    ->columns(6)
                    ->defaultItems(1)
                    ->addActionLabel('Tambah Item')
                    ->columnSpanFull(),
            ]);
    }
}
