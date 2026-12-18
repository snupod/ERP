<?php

namespace App\Filament\Resources\PurchaseRequests\Tables;

use App\Enums\PurchaseRequestStatus;
use App\Models\PurchaseRequest;
use App\Services\ApprovalGate;
use App\Services\Purchasing\RfqService;
use App\Services\SCM\ReorderService;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PurchaseRequestsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('request_date', 'desc')
            ->columns([
                TextColumn::make('code')
                    ->label('Nomor')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('request_date')
                    ->label('Tanggal')
                    ->date('d-m-Y')
                    ->sortable(),
                TextColumn::make('needed_date')
                    ->label('Dibutuhkan')
                    ->date('d-m-Y')
                    ->placeholder('-'),
                TextColumn::make('items_count')
                    ->label('Item')
                    ->counts('items'),
                TextColumn::make('reason')
                    ->label('Alasan')
                    ->limit(40)
                    ->toggleable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (PurchaseRequestStatus $state) => $state->label())
                    ->color(fn (PurchaseRequestStatus $state) => $state->color()),
            ])
            ->filters([
                \Filament\Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(collect(PurchaseRequestStatus::cases())
                        ->mapWithKeys(fn (PurchaseRequestStatus $case) => [$case->value => $case->label()])
                        ->all()),
            ])
            ->recordActions([
                Action::make('submit')
                    ->label('Ajukan')
                    ->visible(fn (PurchaseRequest $record) => $record->status === PurchaseRequestStatus::Draft)
                    ->requiresConfirmation()
                    ->action(function (PurchaseRequest $record) {
                        $record->update(['status' => PurchaseRequestStatus::Submitted]);
                        $record->logActivity('status_changed', 'Diajukan untuk approval');
                        ApprovalGate::notifyRoles(
                            ['Purchasing', 'Admin'],
                            'PR menunggu approval',
                            $record->code . ' — ' . $record->reason,
                            '/admin/purchase-requests',
                        );
                        Notification::make()->title('PR diajukan.')->success()->send();
                    }),
                Action::make('approve')
                    ->label('Setujui')
                    ->visible(fn (PurchaseRequest $record) => $record->status === PurchaseRequestStatus::Submitted)
                    ->requiresConfirmation()
                    ->action(function (PurchaseRequest $record) {
                        try {
                            app(\App\Services\Purchasing\PurchaseRequestService::class)->approve($record);
                            Notification::make()->title('PR disetujui.')->success()->send();
                        } catch (\Throwable $e) {
                            Notification::make()->title('Gagal')->body($e->getMessage())->danger()->send();
                        }
                    }),
                Action::make('compare')
                    ->label('Bandingkan Penawaran')
                    ->visible(fn (PurchaseRequest $record) => $record->rfqs()->whereIn('status', ['quoted', 'won'])->exists())
                    ->modalContent(function (PurchaseRequest $record) {
                        $rfqs = $record->rfqs()->whereIn('status', ['quoted', 'won'])->with(['supplier', 'items.product'])->get();

                        return view('filament.rfq-comparison', ['rfqs' => $rfqs, 'request' => $record]);
                    }),
                Action::make('cancel')
                    ->label('Batalkan')
                    ->color('danger')
                    ->visible(fn (PurchaseRequest $record) => in_array($record->status, [PurchaseRequestStatus::Draft, PurchaseRequestStatus::Submitted], true))
                    ->requiresConfirmation()
                    ->action(function (PurchaseRequest $record) {
                        $record->update(['status' => PurchaseRequestStatus::Cancelled]);
                        $record->logActivity('status_changed', 'Dibatalkan');
                        Notification::make()->title('PR dibatalkan.')->success()->send();
                    }),
                EditAction::make()
                    ->visible(fn (PurchaseRequest $record) => $record->status === PurchaseRequestStatus::Draft),
            ])
            ->toolbarActions([
                DeleteBulkAction::make(),
            ]);
    }
}
