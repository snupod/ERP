<?php

namespace App\Filament\Resources\Leads\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class LeadForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama Kontak')
                    ->required()
                    ->maxLength(255),
                TextInput::make('company')
                    ->label('Perusahaan')
                    ->maxLength(255),
                TextInput::make('phone')
                    ->label('Telepon')
                    ->tel()
                    ->maxLength(30),
                TextInput::make('email')
                    ->label('Email')
                    ->email(),
                TextInput::make('source')
                    ->label('Sumber')
                    ->maxLength(50)
                    ->placeholder('Referensi, Website, Event...'),
                Select::make('status')
                    ->label('Status Pipa')
                    ->options(collect(\App\Enums\LeadStatus::cases())
                        ->mapWithKeys(fn (\App\Enums\LeadStatus $case) => [$case->value => $case->label()])
                        ->all())
                    ->default('new')
                    ->required(),
                TextInput::make('estimated_value')
                    ->label('Estimasi Nilai')
                    ->numeric()
                    ->prefix('Rp')
                    ->default(0),
                Textarea::make('notes')
                    ->label('Catatan')
                    ->rows(3)
                    ->columnSpanFull(),
            ]);
    }
}
