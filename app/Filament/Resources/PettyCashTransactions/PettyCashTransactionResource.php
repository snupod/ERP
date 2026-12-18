<?php

namespace App\Filament\Resources\PettyCashTransactions;

use App\Filament\Resources\PettyCashTransactions\Pages\ManagePettyCashTransactions;
use App\Models\Account;
use App\Models\PettyCashTransaction;
use App\Services\Finance\PettyCashService;
use App\Filament\Concerns\RestrictsNavigation;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class PettyCashTransactionResource extends Resource
{
    use RestrictsNavigation;

    protected static ?string $modulePermission = 'keuangan.view';

    protected static ?string $model = PettyCashTransaction::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWallet;

    protected static string|UnitEnum|null $navigationGroup = 'Keuangan';

    protected static ?int $navigationSort = 8;

    protected static ?string $navigationLabel = 'Kas Kecil';

    protected static ?string $modelLabel = 'Kas Kecil';

    protected static ?string $pluralModelLabel = 'Kas Kecil';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('type')
                    ->label('Tipe')
                    ->options([
                        'in' => 'Top-Up (Masuk)',
                        'out' => 'Pengeluaran',
                    ])
                    ->default('out')
                    ->required()
                    ->live()
                    ->afterStateUpdated(fn ($set) => $set('expense_account_id', null)),
                DatePicker::make('transaction_date')
                    ->label('Tanggal')
                    ->default(now())
                    ->required(),
                TextInput::make('amount')
                    ->label('Nominal')
                    ->numeric()
                    ->prefix('Rp')
                    ->required(),
                Select::make('expense_account_id')
                    ->label('Akun Beban')
                    ->options(fn () => Account::whereIn('type', ['expense'])
                        ->where('is_active', true)
                        ->orderBy('code')
                        ->get()
                        ->mapWithKeys(fn (Account $account) => [$account->id => $account->code . ' - ' . $account->name])
                        ->all())
                    ->searchable()
                    ->visible(fn (Get $get) => $get('type') === 'out'),
                Select::make('source_account_id')
                    ->label('Sumber Dana')
                    ->options(fn () => Account::where('is_cash', true)
                        ->where('is_active', true)
                        ->where('code', '!=', '1110')
                        ->orderBy('code')
                        ->get()
                        ->mapWithKeys(fn (Account $account) => [$account->id => $account->code . ' - ' . $account->name])
                        ->all())
                    ->searchable()
                    ->visible(fn (Get $get) => $get('type') === 'in'),
                Textarea::make('description')
                    ->label('Keterangan')
                    ->required()
                    ->rows(2)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('transaction_date', 'desc')
            ->columns([
                TextColumn::make('code')
                    ->label('Nomor')
                    ->searchable(),
                TextColumn::make('transaction_date')
                    ->label('Tanggal')
                    ->date('d-m-Y')
                    ->sortable(),
                TextColumn::make('type')
                    ->label('Tipe')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => $state === 'in' ? 'Top-Up' : 'Keluar')
                    ->color(fn (string $state) => $state === 'in' ? 'success' : 'danger'),
                TextColumn::make('description')
                    ->label('Keterangan')
                    ->searchable()
                    ->limit(50),
                TextColumn::make('expenseAccount.name')
                    ->label('Akun Beban')
                    ->placeholder('-'),
                TextColumn::make('amount')
                    ->label('Nominal')
                    ->formatStateUsing(fn ($state) => 'Rp ' . number_format((float) $state, 0, ',', '.'))
                    ->alignEnd(),
            ])
            ->filters([])
            ->recordActions([
                DeleteAction::make()
                    ->before(function (PettyCashTransaction $record) {
                        if ($record->journal_entry_id) {
                            Notification::make()
                                ->title('Transaksi sudah diposting — hapus jurnal manual terlebih dahulu.')
                                ->danger()
                                ->send();

                            throw new \Filament\Support\Exceptions\Halt();
                        }
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManagePettyCashTransactions::route('/'),
        ];
    }
}
