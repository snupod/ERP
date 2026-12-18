<?php

namespace App\Filament\Resources\Leads\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ActivitiesRelationManager extends RelationManager
{
    protected static string $relationship = 'activities';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Aktivitas Follow-Up')
            ->defaultSort('activity_date', 'desc')
            ->columns([
                TextColumn::make('activity_date')
                    ->label('Tanggal')
                    ->date('d-m-Y'),
                TextColumn::make('type')
                    ->label('Tipe')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        'call' => 'Telepon',
                        'meeting' => 'Meeting',
                        'whatsapp' => 'WhatsApp',
                        'quote' => 'Penawaran',
                        default => 'Catatan',
                    })
                    ->color(fn (string $state) => match ($state) {
                        'call' => 'info',
                        'meeting' => 'primary',
                        'whatsapp' => 'success',
                        'quote' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('summary')
                    ->label('Ringkasan'),
            ])
            ->filters([])
            ->headerActions([
                CreateAction::make()
                    ->label('Catat Follow-Up')
                    ->form([
                        Select::make('type')
                            ->label('Tipe')
                            ->options([
                                'call' => 'Telepon',
                                'meeting' => 'Meeting',
                                'whatsapp' => 'WhatsApp',
                                'quote' => 'Penawaran',
                                'note' => 'Catatan',
                            ])
                            ->default('note')
                            ->required(),
                        DatePicker::make('activity_date')
                            ->label('Tanggal')
                            ->default(now())
                            ->required(),
                        Textarea::make('summary')
                            ->label('Ringkasan')
                            ->required()
                            ->rows(3),
                    ]),
            ])
            ->recordActions([
                DeleteAction::make(),
            ]);
    }
}
