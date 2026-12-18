<?php

namespace App\Filament\Resources\Pickings\Schemas;

use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;

class PickingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('sales_order_id')
                    ->label('Sales Order')
                    ->relationship('salesOrder', 'code')
                    ->searchable()
                    ->preload()
                    ->required(),
            ]);
    }
}
