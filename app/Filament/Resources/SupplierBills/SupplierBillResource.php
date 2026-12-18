<?php

namespace App\Filament\Resources\SupplierBills;

use App\Enums\BillStatus;
use App\Filament\Resources\SupplierBills\Pages\ManageSupplierBills;
use App\Models\Account;
use App\Models\SupplierBill;
use App\Services\PaymentService;
use App\Filament\Concerns\RestrictsNavigation;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class SupplierBillResource extends Resource
{
    use RestrictsNavigation;

    protected static ?string $modulePermission = 'pengadaan.view';

    protected static ?string $model = SupplierBill::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = 'Pembelian';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Tagihan Pemasok';

    protected static ?string $modelLabel = 'Tagihan Pemasok';

    protected static ?string $pluralModelLabel = 'Tagihan Pemasok';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('bill_date', 'desc')
            ->columns([
                TextColumn::make('code')
                    ->label('Nomor')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('supplier.name')
                    ->label('Pemasok')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('bill_date')
                    ->label('Tanggal')
                    ->date('d-m-Y')
                    ->sortable(),
                TextColumn::make('due_date')
                    ->label('Jatuh Tempo')
                    ->date('d-m-Y')
                    ->color(fn ($record) => $record->due_date && $record->due_date->isPast() && $record->status !== BillStatus::Paid ? 'danger' : null)
                    ->placeholder('-'),
                TextColumn::make('total')
                    ->label('Total')
                    ->formatStateUsing(fn ($state) => 'Rp ' . number_format((float) $state, 0, ',', '.'))
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('paid_amount')
                    ->label('Dibayar')
                    ->formatStateUsing(fn ($state) => 'Rp ' . number_format((float) $state, 0, ',', '.'))
                    ->alignEnd(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (BillStatus $state) => $state->label())
                    ->color(fn (BillStatus $state) => $state->color()),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(collect(BillStatus::cases())
                        ->mapWithKeys(fn (BillStatus $case) => [$case->value => $case->label()])
                        ->all()),
                SelectFilter::make('supplier')
                    ->label('Pemasok')
                    ->relationship('supplier', 'name')
                    ->searchable(),
            ])
            ->recordActions([
                Action::make('pdf')
                    ->label('PDF')
                    ->icon(\Filament\Support\Icons\Heroicon::OutlinedPrinter)
                    ->color('gray')
                    ->url(fn (SupplierBill $record) => route('document.pdf', ['type' => 'bill', 'id' => $record->id]))
                    ->openUrlInNewTab(),
                Action::make('pay')
                    ->label('Bayar')
                    ->visible(fn (SupplierBill $record) => $record->status !== BillStatus::Paid)
                    ->form(function (SupplierBill $record) {
                        return [
                            Select::make('account_id')
                                ->label('Kas/Bank')
                                ->options(fn () => Account::where('is_cash', true)
                                    ->where('is_active', true)
                                    ->orderBy('code')
                                    ->get()
                                    ->mapWithKeys(fn (Account $account) => [$account->id => $account->code . ' - ' . $account->name])
                                    ->all())
                                ->required(),
                            TextInput::make('amount')
                                ->label('Nominal')
                                ->numeric()
                                ->prefix('Rp')
                                ->default($record->outstandingAmount())
                                ->required(),
                            DatePicker::make('payment_date')
                                ->label('Tanggal Bayar')
                                ->default(now())
                                ->required(),
                            Textarea::make('notes')
                                ->label('Catatan')
                                ->rows(2)
                                ->columnSpanFull(),
                        ];
                    })
                    ->action(function (SupplierBill $record, array $data) {
                        try {
                            $payment = app(PaymentService::class)->paySupplierBill(
                                $record,
                                Account::findOrFail($data['account_id']),
                                (float) $data['amount'],
                                $data['payment_date'] ?? now(),
                                $data['notes'] ?? null,
                            );
                            Notification::make()
                                ->title('Pembayaran ' . $payment->code . ' tercatat.')
                                ->success()
                                ->send();
                        } catch (\Throwable $e) {
                            Notification::make()->title('Gagal')->body($e->getMessage())->danger()->send();
                        }
                    }),
            ])
            ->toolbarActions([]);
    }

    public static function getRelations(): array
    {
        return [
            \App\Filament\Resources\PurchaseOrders\RelationManagers\AttachmentsRelationManager::class,
            \App\Filament\Resources\PurchaseOrders\RelationManagers\DocumentActivitiesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageSupplierBills::route('/'),
        ];
    }
}
