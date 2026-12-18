<?php

namespace App\Filament\Resources\Payments;

use App\Enums\PaymentDirection;
use App\Enums\PaymentMethod;
use App\Filament\Resources\Payments\Pages\ManagePayments;
use App\Models\Payment;
use App\Filament\Concerns\RestrictsNavigation;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class PaymentResource extends Resource
{
    use RestrictsNavigation;

    protected static ?string $modulePermission = 'keuangan.view';

    protected static ?string $model = Payment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static string|UnitEnum|null $navigationGroup = 'Keuangan';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'Pembayaran';

    protected static ?string $pluralModelLabel = 'Pembayaran';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('payment_date', 'desc')
            ->columns([
                TextColumn::make('code')
                    ->label('Nomor')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('direction')
                    ->label('Arah')
                    ->badge()
                    ->formatStateUsing(fn (PaymentDirection $state) => $state->label())
                    ->color(fn (PaymentDirection $state) => $state === PaymentDirection::In ? 'success' : 'danger'),
                TextColumn::make('payment_date')
                    ->label('Tanggal')
                    ->date('d-m-Y')
                    ->sortable(),
                TextColumn::make('party_name')
                    ->label('Pihak')
                    ->searchable(),
                TextColumn::make('method')
                    ->label('Metode')
                    ->formatStateUsing(fn (PaymentMethod $state) => $state->label()),
                TextColumn::make('account.code')
                    ->label('Kas/Bank'),
                TextColumn::make('amount')
                    ->label('Nominal')
                    ->formatStateUsing(fn ($state) => 'Rp ' . number_format((float) $state, 0, ',', '.'))
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('notes')
                    ->label('Catatan')
                    ->limit(40)
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('direction')
                    ->label('Arah')
                    ->options([
                        PaymentDirection::In->value => PaymentDirection::In->label(),
                        PaymentDirection::Out->value => PaymentDirection::Out->label(),
                    ]),
                Filter::make('payment_date')
                    ->label('Rentang Tanggal')
                    ->form([
                        DatePicker::make('from')->label('Dari'),
                        DatePicker::make('until')->label('Sampai'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $q, $value) => $q->whereDate('payment_date', '>=', $value))
                            ->when($data['until'] ?? null, fn (Builder $q, $value) => $q->whereDate('payment_date', '<=', $value));
                    }),
            ])
            ->recordActions([
                \Filament\Actions\Action::make('receipt')
                    ->label('Kwitansi')
                    ->icon(\Filament\Support\Icons\Heroicon::OutlinedPrinter)
                    ->color('gray')
                    ->url(fn (Payment $record) => route('document.pdf', ['type' => 'receipt', 'id' => $record->id]))
                    ->openUrlInNewTab(),
            ])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManagePayments::route('/'),
        ];
    }
}
