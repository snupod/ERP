<?php

namespace App\Filament\Resources\JobApplicants\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ActivitiesRelationManager extends RelationManager
{
    protected static string $relationship = 'activities';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Riwayat Seleksi')
            ->defaultSort('activity_date', 'desc')
            ->columns([
                TextColumn::make('activity_date')
                    ->label('Tanggal')
                    ->date('d-m-Y'),
                TextColumn::make('type')
                    ->label('Tahap')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        'screening' => 'Screening',
                        'interview' => 'Wawancara',
                        'offer' => 'Offering',
                        default => 'Catatan',
                    }),
                TextColumn::make('summary')
                    ->label('Hasil'),
            ])
            ->filters([])
            ->headerActions([
                CreateAction::make()
                    ->form([
                        Select::make('type')
                            ->label('Tahap')
                            ->options([
                                'screening' => 'Screening',
                                'interview' => 'Wawancara',
                                'offer' => 'Offering',
                                'note' => 'Catatan',
                            ])
                            ->default('note')
                            ->required(),
                        DatePicker::make('activity_date')
                            ->label('Tanggal')
                            ->default(now())
                            ->required(),
                        TextInput::make('summary')
                            ->label('Hasil/Catatan')
                            ->required(),
                    ]),
            ])
            ->recordActions([]);
    }
}
