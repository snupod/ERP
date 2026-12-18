<?php

namespace App\Filament\Resources\Projects\RelationManagers;

use App\Models\Account;
use App\Services\PostingService;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;

class ExpensesRelationManager extends RelationManager
{
    protected static string $relationship = 'expenses';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Biaya Realisasi')
            ->defaultSort('expense_date', 'desc')
            ->columns([
                TextColumn::make('expense_date')
                    ->label('Tanggal')
                    ->date('d-m-Y'),
                TextColumn::make('expenseAccount.name')
                    ->label('Akun Beban'),
                TextColumn::make('description')
                    ->label('Keterangan'),
                TextColumn::make('amount')
                    ->label('Nilai')
                    ->formatStateUsing(fn ($state) => 'Rp ' . number_format((float) $state, 0, ',', '.'))
                    ->alignEnd(),
                TextColumn::make('journalEntry.code')
                    ->label('Jurnal')
                    ->placeholder('-'),
            ])
            ->filters([])
            ->headerActions([
                CreateAction::make()
                    ->label('Catat Biaya')
                    ->form([
                        Select::make('expense_account_id')
                            ->label('Akun Beban')
                            ->options(fn () => Account::where('type', 'expense')
                                ->where('is_active', true)
                                ->orderBy('code')
                                ->get()
                                ->mapWithKeys(fn (Account $a) => [$a->id => $a->code . ' - ' . $a->name])
                                ->all())
                            ->searchable()
                            ->required(),
                        TextInput::make('amount')
                            ->label('Nilai')
                            ->numeric()
                            ->prefix('Rp')
                            ->required(),
                        DatePicker::make('expense_date')
                            ->label('Tanggal')
                            ->default(now())
                            ->required(),
                        Select::make('paid_from_account_id')
                            ->label('Bayar Dari (jurnal)')
                            ->options(fn () => Account::where('is_cash', true)
                                ->where('is_active', true)
                                ->orderBy('code')
                                ->get()
                                ->mapWithKeys(fn (Account $a) => [$a->id => $a->code . ' - ' . $a->name])
                                ->all())
                            ->searchable()
                            ->nullable()
                            ->helperText('Kosongkan = catat tanpa jurnal (hanya realisasi anggaran).'),
                        Textarea::make('description')
                            ->label('Keterangan')
                            ->required()
                            ->rows(2),
                    ])
                    ->using(function (array $data) {
                        return DB::transaction(function () use ($data) {
                            $journalId = null;

                            if (! empty($data['paid_from_account_id'])) {
                                $payAccount = Account::findOrFail($data['paid_from_account_id']);

                                $entry = app(PostingService::class)->post(
                                    'Biaya proyek ' . $this->getOwnerRecord()->code . ' — ' . $data['description'],
                                    $data['expense_date'] ?? now(),
                                    [
                                        ['account' => $data['expense_account_id'], 'debit' => $data['amount']],
                                        ['account' => $payAccount, 'credit' => $data['amount']],
                                    ],
                                    'project_expense',
                                    $this->getOwnerRecord()->id,
                                );
                                $journalId = $entry->id;
                            }

                            return $this->getOwnerRecord()->expenses()->create($data + [
                                'journal_entry_id' => $journalId,
                                'created_by' => auth()->id(),
                            ]);
                        });
                    }),
            ])
            ->recordActions([
                DeleteAction::make(),
            ]);
    }
}
