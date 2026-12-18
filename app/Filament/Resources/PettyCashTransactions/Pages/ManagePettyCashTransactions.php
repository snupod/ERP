<?php

namespace App\Filament\Resources\PettyCashTransactions\Pages;

use App\Filament\Actions\ExportCsvAction;
use App\Filament\Concerns\ExportsTableCsv;
use App\Filament\Resources\PettyCashTransactions\PettyCashTransactionResource;
use App\Models\Account;
use App\Services\Finance\PettyCashService;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;

class ManagePettyCashTransactions extends ManageRecords
{
    use ExportsTableCsv;

    protected static string $resource = PettyCashTransactionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ExportCsvAction::make(),
            Action::make('record')
                ->label('Catat Transaksi')
                ->icon(\Filament\Support\Icons\Heroicon::OutlinedPlusCircle)
                ->color('primary')
                ->form([
                    Select::make('type')
                        ->label('Tipe')
                        ->options([
                            'in' => 'Top-Up (Masuk)',
                            'out' => 'Pengeluaran',
                        ])
                        ->default('out')
                        ->required()
                        ->live()
                        ->afterStateUpdated(fn ($set) => $set('account_id', null)),
                    DatePicker::make('transaction_date')
                        ->label('Tanggal')
                        ->default(now())
                        ->required(),
                    TextInput::make('amount')
                        ->label('Nominal')
                        ->numeric()
                        ->prefix('Rp')
                        ->required(),
                    Select::make('account_id')
                        ->label(fn (Get $get) => $get('type') === 'in' ? 'Sumber Dana' : 'Akun Beban')
                        ->options(function (Get $get) {
                            if ($get('type') === 'in') {
                                return Account::where('is_cash', true)
                                    ->where('code', '!=', '1110')
                                    ->where('is_active', true)
                                    ->orderBy('code')
                                    ->get()
                                    ->mapWithKeys(fn (Account $a) => [$a->id => $a->code . ' - ' . $a->name])
                                    ->all();
                            }

                            return Account::where('type', 'expense')
                                ->where('is_active', true)
                                ->orderBy('code')
                                ->get()
                                ->mapWithKeys(fn (Account $a) => [$a->id => $a->code . ' - ' . $a->name])
                                ->all();
                        })
                        ->required()
                        ->live(),
                    Textarea::make('description')
                        ->label('Keterangan')
                        ->required()
                        ->rows(2),
                ])
                ->action(function (array $data) {
                    try {
                        $service = app(PettyCashService::class);
                        $account = Account::findOrFail($data['account_id']);

                        if ($data['type'] === 'in') {
                            $service->topUp((float) $data['amount'], $data['transaction_date'] ?? now(), $account, $data['description']);
                        } else {
                            $service->spend((float) $data['amount'], $data['transaction_date'] ?? now(), $account, $data['description']);
                        }

                        Notification::make()->title('Transaksi kas kecil tercatat.')->success()->send();
                    } catch (\Throwable $e) {
                        Notification::make()->title('Gagal')->body($e->getMessage())->danger()->send();
                    }
                }),
        ];
    }
}
