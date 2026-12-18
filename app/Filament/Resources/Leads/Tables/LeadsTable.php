<?php

namespace App\Filament\Resources\Leads\Tables;

use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Services\CRM\LeadService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class LeadsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->label('Kontak')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('company')
                    ->label('Perusahaan')
                    ->searchable(),
                TextColumn::make('phone')
                    ->label('Telepon'),
                TextColumn::make('source')
                    ->label('Sumber')
                    ->badge()
                    ->color('gray')
                    ->placeholder('-'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (LeadStatus $state) => $state->label())
                    ->color(fn (LeadStatus $state) => $state->color()),
                TextColumn::make('estimated_value')
                    ->label('Estimasi Nilai')
                    ->formatStateUsing(fn ($state) => 'Rp ' . number_format((float) $state, 0, ',', '.'))
                    ->alignEnd(),
                TextColumn::make('customer.code')
                    ->label('Pelanggan')
                    ->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(collect(LeadStatus::cases())
                        ->mapWithKeys(fn (LeadStatus $case) => [$case->value => $case->label()])
                        ->all()),
            ])
            ->recordActions([
                Action::make('convert')
                    ->label('Jadi Pelanggan')
                    ->icon(\Filament\Support\Icons\Heroicon::OutlinedUserPlus)
                    ->color('success')
                    ->visible(fn (Lead $record) => ! $record->customer_id && ! in_array($record->status, [LeadStatus::Lost], true))
                    ->requiresConfirmation()
                    ->modalDescription('Lead akan menjadi pelanggan baru dengan status Menang. Lanjutkan?')
                    ->action(function (Lead $record) {
                        $customer = app(LeadService::class)->convertToCustomer($record);
                        Notification::make()
                            ->title('Lead dikonversi menjadi pelanggan ' . $customer->code)
                            ->success()
                            ->send();
                    }),
                EditAction::make(),
            ])
            ->toolbarActions([]);
    }
}
