<?php

namespace App\Filament\Resources\Employees\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PerformanceReviewsRelationManager extends RelationManager
{
    protected static string $relationship = 'performanceReviews';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Penilaian Kinerja')
            ->defaultSort('period', 'desc')
            ->columns([
                TextColumn::make('period')
                    ->label('Periode'),
                TextColumn::make('quality_score')
                    ->label('Kualitas'),
                TextColumn::make('discipline_score')
                    ->label('Disiplin'),
                TextColumn::make('teamwork_score')
                    ->label('Kerjasama'),
                TextColumn::make('avg')
                    ->label('Rata-rata')
                    ->formatStateUsing(fn ($record) => $record->averageScore())
                    ->badge()
                    ->color(fn ($record) => $record->averageScore() >= 7 ? 'success' : ($record->averageScore() >= 5 ? 'warning' : 'danger')),
                TextColumn::make('reviewer.name')
                    ->label('Penilai')
                    ->placeholder('-'),
            ])
            ->filters([])
            ->headerActions([
                CreateAction::make()
                    ->form([
                        TextInput::make('period')
                            ->label('Periode (YYYY-MM)')
                            ->default(now()->format('Y-m'))
                            ->required(),
                        TextInput::make('quality_score')
                            ->label('Skor Kualitas (1-10)')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(10)
                            ->required(),
                        TextInput::make('discipline_score')
                            ->label('Skor Disiplin (1-10)')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(10)
                            ->required(),
                        TextInput::make('teamwork_score')
                            ->label('Skor Kerjasama (1-10)')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(10)
                            ->required(),
                        Textarea::make('notes')
                            ->label('Catatan')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),
            ])
            ->recordActions([
                DeleteAction::make(),
            ]);
    }
}
