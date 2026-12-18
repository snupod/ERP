<?php

namespace App\Filament\Resources\Projects\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TasksRelationManager extends RelationManager
{
    protected static string $relationship = 'tasks';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Tugas')
            ->columns([
                TextColumn::make('name')
                    ->label('Tugas'),
                TextColumn::make('assignee.name')
                    ->label('PIC')
                    ->placeholder('-'),
                ProgressColumn::make('progress')
                    ->label('Progres'),
                TextColumn::make('due_date')
                    ->label('Tenggat')
                    ->date('d-m-Y')
                    ->placeholder('-')
                    ->color(fn ($record) => $record->due_date && $record->due_date->isPast() && $record->status !== 'done' ? 'danger' : null),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        'todo' => 'Menunggu',
                        'in_progress' => 'Dikerjakan',
                        'done' => 'Selesai',
                        default => $state,
                    })
                    ->color(fn (string $state) => match ($state) {
                        'todo' => 'gray',
                        'in_progress' => 'info',
                        'done' => 'success',
                    }),
            ])
            ->filters([])
            ->headerActions([
                CreateAction::make()
                    ->form([
                        TextInput::make('name')
                            ->label('Nama Tugas')
                            ->required(),
                        Select::make('assignee_id')
                            ->label('PIC')
                            ->relationship('assignee', 'name')
                            ->searchable()
                            ->nullable(),
                        TextInput::make('progress')
                            ->label('Progres (%)')
                            ->numeric()
                            ->default(0)
                            ->minValue(0)
                            ->maxValue(100),
                        DatePicker::make('due_date')
                            ->label('Tenggat')
                            ->nullable(),
                        Select::make('status')
                            ->label('Status')
                            ->options([
                                'todo' => 'Menunggu',
                                'in_progress' => 'Dikerjakan',
                                'done' => 'Selesai',
                            ])
                            ->default('todo')
                            ->required(),
                    ]),
            ])
            ->recordActions([
                DeleteAction::make(),
            ]);
    }
}
