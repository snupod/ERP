<?php

namespace App\Filament\Resources\StockOpnames\Schemas;

use App\Enums\OpnameStatus;
use App\Models\Product;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class StockOpnameForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('warehouse_id')
                    ->label('Gudang')
                    ->relationship('warehouse', 'name')
                    ->searchable()
                    ->preload()
                    ->required()
                    ->disabled(fn ($record) => $record !== null && $record->status === OpnameStatus::Confirmed)
                    ->dehydrated(true),
                DatePicker::make('opname_date')
                    ->label('Tanggal Opname')
                    ->default(now())
                    ->required(),
                Textarea::make('notes')
                    ->label('Catatan')
                    ->rows(2)
                    ->columnSpanFull(),
                Repeater::make('items')
                    ->label('Item Dihitung')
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
                            ->columnSpan(1),
                        TextInput::make('counted_qty')
                            ->label('Qty Fisik')
                            ->numeric()
                            ->required()
                            ->default(0)
                            ->columnSpan(1),
                        TextInput::make('system_qty')
                            ->label('Qty Sistem')
                            ->numeric()
                            ->disabled()
                            ->dehydrated(false)
                            ->visible(fn ($record) => $record !== null)
                            ->columnSpan(1),
                        TextInput::make('diff')
                            ->label('Selisih')
                            ->numeric()
                            ->disabled()
                            ->dehydrated(false)
                            ->visible(fn ($record) => $record !== null)
                            ->columnSpan(1),
                    ])
                    ->columns(4)
                    ->defaultItems(1)
                    ->addActionLabel('Tambah Item')
                    ->columnSpanFull(),
            ]);
    }
}
