<?php

namespace App\Filament\Resources\Projects\RelationManagers;

use App\Models\Invoice;
use App\Services\Projects\ProjectService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MilestonesRelationManager extends RelationManager
{
    protected static string $relationship = 'milestones';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Milestone & Penagihan Progres')
            ->columns([
                TextColumn::make('name')
                    ->label('Milestone'),
                TextColumn::make('value')
                    ->label('Nilai')
                    ->formatStateUsing(fn ($state) => 'Rp ' . number_format((float) $state, 0, ',', '.'))
                    ->alignEnd(),
                TextColumn::make('percentage')
                    ->label('Progres'),
                TextColumn::make('invoice.code')
                    ->label('Invoice')
                    ->placeholder('-'),
                TextColumn::make('invoiced_at')
                    ->label('Diinvois')
                    ->dateTime('d-m-Y')
                    ->placeholder('-'),
            ])
            ->filters([])
            ->headerActions([
                CreateAction::make()
                    ->form([
                        TextInput::make('name')
                            ->label('Nama Milestone')
                            ->required(),
                        TextInput::make('value')
                            ->label('Nilai Tagihan')
                            ->numeric()
                            ->prefix('Rp')
                            ->required(),
                        TextInput::make('percentage')
                            ->label('Progres (%)')
                            ->numeric()
                            ->default(0)
                            ->minValue(0)
                            ->maxValue(100),
                    ]),
            ])
            ->recordActions([
                Action::make('invoice')
                    ->label('Buat Invoice')
                    ->color('success')
                    ->visible(fn ($record) => ! $record->invoice_id)
                    ->requiresConfirmation()
                    ->modalDescription('Invoice akan dibuat senilai milestone dan jurnal piutang tercatat. Lanjutkan?')
                    ->action(function ($record) {
                        try {
                            $invoice = app(ProjectService::class)->invoiceMilestone($record->fresh());
                            Notification::make()->title('Invoice ' . $invoice->code . ' dibuat.')->success()->send();
                        } catch (\Throwable $e) {
                            Notification::make()->title('Gagal')->body($e->getMessage())->danger()->send();
                        }
                    }),
                DeleteAction::make()
                    ->visible(fn ($record) => ! $record->invoice_id),
            ]);
    }
}
