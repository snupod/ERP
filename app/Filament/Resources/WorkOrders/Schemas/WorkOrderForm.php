<?php

namespace App\Filament\Resources\WorkOrders\Schemas;

use App\Models\Bom;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class WorkOrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('bom_id')
                    ->label('Resep (BOM)')
                    ->options(fn () => Bom::with('product')
                        ->where('is_active', true)
                        ->get()
                        ->mapWithKeys(fn (Bom $bom) => [
                            $bom->id => $bom->name . ' → ' . $bom->product->name,
                        ])
                        ->all())
                    ->searchable()
                    ->required()
                    ->live()
                    ->hint(fn (Get $get) => self::hintBomCost($get)),
                Select::make('warehouse_id')
                    ->label('Gudang Produksi')
                    ->relationship('warehouse', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('qty')
                    ->label('Jumlah Produksi')
                    ->numeric()
                    ->required()
                    ->default(1)
                    ->minValue(0.01),
                DatePicker::make('order_date')
                    ->label('Tanggal')
                    ->default(now())
                    ->required(),
                DatePicker::make('planned_start')
                    ->label('Rencana Mulai')
                    ->nullable(),
                DatePicker::make('planned_end')
                    ->label('Rencana Selesai')
                    ->nullable(),
                Textarea::make('notes')
                    ->label('Catatan')
                    ->rows(2)
                    ->columnSpanFull(),
            ]);
    }

    protected static function hintBomCost(Get $get): ?string
    {
        if (! $get('bom_id')) {
            return null;
        }

        $bom = Bom::find($get('bom_id'));

        return $bom ? 'Estimasi Rp ' . number_format($bom->estimatedCost(), 0, ',', '.') . '/unit' : null;
    }
}
