<?php

namespace App\Filament\Resources\SupportTickets\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Forms\Components\Textarea;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RepliesRelationManager extends RelationManager
{
    protected static string $relationship = 'replies';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Balasan')
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Waktu')
                    ->dateTime('d-m-Y H:i'),
                TextColumn::make('author_name')
                    ->label('Oleh'),
                TextColumn::make('message')
                    ->label('Pesan'),
            ])
            ->filters([])
            ->headerActions([
                CreateAction::make()
                    ->label('Tambah Balasan')
                    ->form([
                        Textarea::make('message')
                            ->label('Pesan')
                            ->required()
                            ->rows(3),
                    ])
                    ->using(function (array $data) {
                        return $this->getOwnerRecord()->replies()->create($data + [
                            'author_name' => auth()->user()?->name ?? 'CS',
                            'user_id' => auth()->id(),
                        ]);
                    }),
            ])
            ->recordActions([]);
    }
}
