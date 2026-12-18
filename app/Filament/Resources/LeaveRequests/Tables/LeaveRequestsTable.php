<?php

namespace App\Filament\Resources\LeaveRequests\Tables;

use App\Enums\LeaveStatus;
use App\Models\LeaveRequest;
use App\Services\HR\LeaveService;
use Filament\Actions\EditAction;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class LeaveRequestsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('employee.name')
                    ->label('Karyawan')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('leaveType.name')
                    ->label('Tipe')
                    ->sortable(),
                TextColumn::make('start_date')
                    ->label('Mulai')
                    ->date('d-m-Y')
                    ->sortable(),
                TextColumn::make('end_date')
                    ->label('Selesai')
                    ->date('d-m-Y')
                    ->sortable(),
                TextColumn::make('days')
                    ->label('Hari'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (LeaveStatus $state) => $state->label())
                    ->color(fn (LeaveStatus $state) => $state->color()),
                TextColumn::make('approvedBy.name')
                    ->label('Disetujui Oleh')
                    ->toggleable()
                    ->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(collect(LeaveStatus::cases())
                        ->mapWithKeys(fn (LeaveStatus $case) => [$case->value => $case->label()])
                        ->all()),
                SelectFilter::make('employee')
                    ->label('Karyawan')
                    ->relationship('employee', 'name')
                    ->searchable(),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Setujui')
                    ->color('success')
                    ->visible(fn (LeaveRequest $record) => $record->status === LeaveStatus::Pending)
                    ->requiresConfirmation()
                    ->action(function (LeaveRequest $record) {
                        try {
                            app(LeaveService::class)->approve($record);
                            Notification::make()->title('Cuti disetujui.')->success()->send();
                        } catch (\Throwable $e) {
                            Notification::make()->title('Gagal')->body($e->getMessage())->danger()->send();
                        }
                    }),
                Action::make('reject')
                    ->label('Tolak')
                    ->color('danger')
                    ->visible(fn (LeaveRequest $record) => $record->status === LeaveStatus::Pending)
                    ->requiresConfirmation()
                    ->action(function (LeaveRequest $record) {
                        app(LeaveService::class)->reject($record);
                        Notification::make()->title('Cuti ditolak.')->success()->send();
                    }),
                EditAction::make()
                    ->visible(fn (LeaveRequest $record) => $record->status === LeaveStatus::Pending),
            ])
            ->toolbarActions([]);
    }
}
