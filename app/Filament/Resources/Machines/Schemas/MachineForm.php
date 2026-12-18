<?php

namespace App\Filament\Resources\Machines\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class MachineForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->label('Kode')
                    ->required()
                    ->maxLength(20)
                    ->unique(ignoreRecord: true)
                    ->default(fn () => 'MCH-' . strtoupper(substr(uniqid(), -5))),
                TextInput::make('name')
                    ->label('Nama Mesin')
                    ->required()
                    ->maxLength(255),
                TextInput::make('location')
                    ->label('Lokasi')
                    ->maxLength(255),
                Select::make('status')
                    ->label('Status')
                    ->options([
                        'active' => 'Aktif',
                        'maintenance' => 'Diperbaiki',
                        'broken' => 'Rusak',
                    ])
                    ->default('active')
                    ->required(),
                DatePicker::make('last_maintained_at')
                    ->label('Terakhir Dirawat')
                    ->nullable(),
            ]);
    }
}
