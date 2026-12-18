<?php

namespace App\Filament\Resources\JournalEntries;

use App\Filament\Resources\JournalEntries\Pages\ManageJournalEntries;
use App\Models\JournalEntry;
use App\Filament\Concerns\RestrictsNavigation;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class JournalEntryResource extends Resource
{
    use RestrictsNavigation;

    protected static ?string $modulePermission = 'keuangan.view';

    protected static ?string $model = JournalEntry::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static string|UnitEnum|null $navigationGroup = 'Keuangan';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Jurnal Umum';

    protected static ?string $modelLabel = 'Jurnal';

    protected static ?string $pluralModelLabel = 'Jurnal Umum';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('entry_date', 'desc')
            ->columns([
                TextColumn::make('code')
                    ->label('Nomor')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('entry_date')
                    ->label('Tanggal')
                    ->date('d-m-Y')
                    ->sortable(),
                TextColumn::make('description')
                    ->label('Deskripsi')
                    ->searchable()
                    ->limit(60),
                TextColumn::make('details_sum_debit')
                    ->label('Nilai')
                    ->sum('details', 'debit')
                    ->formatStateUsing(fn ($state) => 'Rp ' . number_format((float) $state, 0, ',', '.'))
                    ->alignEnd(),
                TextColumn::make('reference_type')
                    ->label('Referensi')
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'purchase_order' => 'PO',
                        'sales_order' => 'SO',
                        'invoice' => 'Invoice',
                        'supplier_bill' => 'Tagihan',
                        'stock_opname' => 'Opname',
                        default => $state ?? '-',
                    })
                    ->toggleable(),
            ])
            ->filters([
                Filter::make('entry_date')
                    ->label('Rentang Tanggal')
                    ->form([
                        DatePicker::make('from')->label('Dari'),
                        DatePicker::make('until')->label('Sampai'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $q, $value) => $q->whereDate('entry_date', '>=', $value))
                            ->when($data['until'] ?? null, fn (Builder $q, $value) => $q->whereDate('entry_date', '<=', $value));
                    }),
            ])
            ->recordActions([
                Action::make('detail')
                    ->label('Detail')
                    ->modalHeading(fn (JournalEntry $record) => $record->code . ' — ' . $record->description)
                    ->modalContent(fn (JournalEntry $record) => view('filament.journal-details', [
                        'entry' => $record->load('details.account'),
                    ])),
            ])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageJournalEntries::route('/'),
        ];
    }
}
