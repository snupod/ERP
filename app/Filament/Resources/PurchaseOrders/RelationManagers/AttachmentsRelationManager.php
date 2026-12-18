<?php

namespace App\Filament\Resources\PurchaseOrders\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\FileUpload;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AttachmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'attachments';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Lampiran')
            ->recordTitleAttribute('file_name')
            ->columns([
                TextColumn::make('file_name')
                    ->label('Nama File'),
                TextColumn::make('created_at')
                    ->label('Diunggah')
                    ->dateTime('d-m-Y H:i'),
                TextColumn::make('createdBy.name')
                    ->label('Oleh')
                    ->placeholder('-'),
            ])
            ->filters([])
            ->headerActions([
                CreateAction::make()
                    ->label('Tambah Lampiran')
                    ->form([
                        FileUpload::make('file_path')
                            ->label('File')
                            ->disk('public')
                            ->directory('attachments')
                            ->storeFileNamesIn('file_name')
                            ->required()
                            ->maxSize(10240),
                    ])
                    ->using(function (array $data) {
                        return $this->getOwnerRecord()->attachments()->create($data + [
                            'created_by' => auth()->id(),
                        ]);
                    }),
            ])
            ->recordActions([
                DeleteAction::make(),
                \Filament\Actions\Action::make('download')
                    ->label('Unduh')
                    ->icon(\Filament\Support\Icons\Heroicon::OutlinedArrowDownTray)
                    ->url(fn ($record) => $record->downloadUrl())
                    ->openUrlInNewTab(),
            ]);
    }
}
