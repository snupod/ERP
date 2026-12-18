<?php

namespace App\Filament\Resources\FixedAssets\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class FixedAssetForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->label('Kode')
                    ->required()
                    ->maxLength(30)
                    ->unique(ignoreRecord: true)
                    ->default(fn () => 'AST-' . strtoupper(substr(uniqid(), -6))),
                TextInput::make('name')
                    ->label('Nama Aset')
                    ->required()
                    ->maxLength(255),
                DatePicker::make('acquired_at')
                    ->label('Tanggal Perolehan')
                    ->required()
                    ->default(now()),
                TextInput::make('cost')
                    ->label('Nilai Perolehan')
                    ->numeric()
                    ->prefix('Rp')
                    ->required(),
                TextInput::make('salvage_value')
                    ->label('Nilai Sisa')
                    ->numeric()
                    ->prefix('Rp')
                    ->default(0),
                TextInput::make('useful_life_months')
                    ->label('Umur Ekonomis (bulan)')
                    ->numeric()
                    ->required()
                    ->default(60)
                    ->minValue(1),
                Select::make('status')
                    ->label('Status')
                    ->options([
                        'active' => 'Aktif',
                        'disposed' => 'Dihapus',
                    ])
                    ->default('active')
                    ->required(),
                Textarea::make('notes')
                    ->label('Catatan')
                    ->rows(2)
                    ->columnSpanFull(),
            ]);
    }
}
