<?php

namespace App\Filament\Resources\Invoices;

use App\Enums\InvoiceStatus;
use App\Filament\Resources\Invoices\Pages\ManageInvoices;
use App\Models\Account;
use App\Models\Invoice;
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
use UnitEnum;

class InvoiceResource extends Resource
{
    use RestrictsNavigation;

    protected static ?string $modulePermission = 'penjualan.view';

    protected static ?string $model = Invoice::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    protected static string|UnitEnum|null $navigationGroup = 'Penjualan';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'Invoice';

    protected static ?string $pluralModelLabel = 'Invoice';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('invoice_date', 'desc')
            ->columns([
                TextColumn::make('code')
                    ->label('Nomor')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('customer.name')
                    ->label('Pelanggan')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('invoice_date')
                    ->label('Tanggal')
                    ->date('d-m-Y')
                    ->sortable(),
                TextColumn::make('due_date')
                    ->label('Jatuh Tempo')
                    ->date('d-m-Y')
                    ->color(fn ($record) => $record->due_date && $record->due_date->isPast() && $record->status !== InvoiceStatus::Paid ? 'danger' : null)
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
                    ->formatStateUsing(fn (InvoiceStatus $state) => $state->label())
                    ->color(fn (InvoiceStatus $state) => $state->color()),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(collect(InvoiceStatus::cases())
                        ->mapWithKeys(fn (InvoiceStatus $case) => [$case->value => $case->label()])
                        ->all()),
                SelectFilter::make('customer')
                    ->label('Pelanggan')
                    ->relationship('customer', 'name')
                    ->searchable(),
            ])
            ->recordActions([
                Action::make('pdf')
                    ->label('PDF')
                    ->icon(\Filament\Support\Icons\Heroicon::OutlinedPrinter)
                    ->color('gray')
                    ->url(fn (Invoice $record) => route('document.pdf', ['type' => 'invoice', 'id' => $record->id]))
                    ->openUrlInNewTab(),
                Action::make('receivePayment')
                    ->label('Terima Pembayaran')
                    ->visible(fn (Invoice $record) => $record->status !== InvoiceStatus::Paid)
                    ->form(function (Invoice $record) {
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
                                ->label('Tanggal Terima')
                                ->default(now())
                                ->required(),
                            Textarea::make('notes')
                                ->label('Catatan')
                                ->rows(2)
                                ->columnSpanFull(),
                        ];
                    })
                    ->action(function (Invoice $record, array $data) {
                        try {
                            $payment = app(PaymentService::class)->receiveInvoicePayment(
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
            'index' => ManageInvoices::route('/'),
        ];
    }
}
