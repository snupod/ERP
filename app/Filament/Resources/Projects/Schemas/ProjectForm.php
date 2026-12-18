<?php

namespace App\Filament\Resources\Projects\Schemas;

use App\Enums\ProjectStatus;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ProjectForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama Proyek')
                    ->required()
                    ->maxLength(255),
                Select::make('customer_id')
                    ->label('Pelanggan')
                    ->relationship('customer', 'name')
                    ->searchable()
                    ->preload()
                    ->required()
                    ->helperText('Diperlukan untuk penagihan milestone.'),
                TextInput::make('budget')
                    ->label('Anggaran Biaya')
                    ->numeric()
                    ->prefix('Rp')
                    ->default(0),
                Select::make('status')
                    ->label('Status')
                    ->options(collect(ProjectStatus::cases())
                        ->mapWithKeys(fn (ProjectStatus $case) => [$case->value => $case->label()])
                        ->all())
                    ->default('planning')
                    ->required(),
                DatePicker::make('start_date')
                    ->label('Mulai')
                    ->nullable(),
                DatePicker::make('end_date')
                    ->label('Target Selesai')
                    ->nullable(),
                Textarea::make('description')
                    ->label('Deskripsi')
                    ->rows(3)
                    ->columnSpanFull(),
            ]);
    }
}
