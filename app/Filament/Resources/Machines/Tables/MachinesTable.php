<?php

namespace App\Filament\Resources\Machines\Tables;

use App\Models\Account;
use App\Models\Machine;
use App\Services\DocumentNumberService;
use App\Services\PostingService;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Actions\Action;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;

class MachinesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('Kode')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Mesin')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('location')
                    ->label('Lokasi')
                    ->placeholder('-'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        'active' => 'Aktif',
                        'maintenance' => 'Diperbaiki',
                        'broken' => 'Rusak',
                        default => $state,
                    })
                    ->color(fn (string $state) => match ($state) {
                        'active' => 'success',
                        'maintenance' => 'warning',
                        'broken' => 'danger',
                    }),
                TextColumn::make('last_maintained_at')
                    ->label('Terakhir Dirawat')
                    ->date('d-m-Y')
                    ->placeholder('-'),
                TextColumn::make('next_due')
                    ->label('Jadwal Berikutnya')
                    ->formatStateUsing(fn ($record) => $record->nextDueDate()?->format('d-m-Y') ?? '-')
                    ->color(fn ($record) => $record->nextDueDate() && $record->nextDueDate()->isPast() ? 'danger' : null),
            ])
            ->filters([])
            ->recordActions([
                Action::make('maintain')
                    ->label('Catat Perawatan')
                    ->icon(\Filament\Support\Icons\Heroicon::OutlinedWrench)
                    ->color('warning')
                    ->form([
                        Select::make('type')
                            ->label('Tipe')
                            ->options([
                                'preventive' => 'Perawatan Preventif',
                                'repair' => 'Perbaikan',
                            ])
                            ->default('preventive')
                            ->required(),
                        DatePicker::make('log_date')
                            ->label('Tanggal')
                            ->default(now())
                            ->required(),
                        TextInput::make('cost')
                            ->label('Biaya')
                            ->numeric()
                            ->prefix('Rp')
                            ->default(0),
                        DatePicker::make('next_due_date')
                            ->label('Jadwal Berikutnya')
                            ->nullable(),
                        Select::make('pay_account_id')
                            ->label('Bayar Dari (jurnal biaya)')
                            ->options(fn () => Account::where('is_cash', true)
                                ->where('is_active', true)
                                ->orderBy('code')
                                ->get()
                                ->mapWithKeys(fn (Account $a) => [$a->id => $a->code . ' - ' . $a->name])
                                ->all())
                            ->required(),
                        Textarea::make('description')
                            ->label('Deskripsi')
                            ->required()
                            ->rows(2),
                    ])
                    ->action(function (Machine $record, array $data) {
                        try {
                            $cost = (float) ($data['cost'] ?? 0);

                            DB::transaction(function () use ($record, $data, $cost) {
                                $journalId = null;

                                if ($cost > 0) {
                                    $maintenanceAccount = Account::where('code', '5900')->first();
                                    $payAccount = Account::findOrFail($data['pay_account_id']);

                                    $entry = app(PostingService::class)->post(
                                        'Perawatan mesin ' . $record->code . ' — ' . $data['description'],
                                        $data['log_date'] ?? now(),
                                        [
                                            ['account' => $maintenanceAccount, 'debit' => $cost],
                                            ['account' => $payAccount, 'credit' => $cost],
                                        ],
                                        'maintenance',
                                        $record->id,
                                    );
                                    $journalId = $entry->id;
                                }

                                $record->maintenanceLogs()->create([
                                    'type' => $data['type'],
                                    'log_date' => $data['log_date'] ?? now(),
                                    'cost' => $cost,
                                    'next_due_date' => $data['next_due_date'] ?? null,
                                    'description' => $data['description'],
                                    'journal_entry_id' => $journalId,
                                    'created_by' => auth()->id(),
                                ]);

                                $record->update([
                                    'last_maintained_at' => $data['log_date'] ?? now(),
                                    'status' => 'active',
                                ]);
                            });

                            Notification::make()->title('Perawatan tercatat.')->success()->send();
                        } catch (\Throwable $e) {
                            Notification::make()->title('Gagal')->body($e->getMessage())->danger()->send();
                        }
                    }),
                EditAction::make(),
            ])
            ->toolbarActions([]);
    }
}
