<?php

namespace App\Filament\Resources\Accounts\Tables;

use App\Enums\AccountType;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AccountsTable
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
                    ->label('Nama Akun')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('type')
                    ->label('Tipe')
                    ->badge()
                    ->formatStateUsing(fn (AccountType $state) => $state->label())
                    ->color(fn (AccountType $state) => match ($state) {
                        AccountType::Asset => 'success',
                        AccountType::Liability => 'danger',
                        AccountType::Equity => 'warning',
                        AccountType::Revenue => 'info',
                        AccountType::Expense => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('parent.name')
                    ->label('Induk'),
                IconColumn::make('is_cash')
                    ->label('Kas/Bank')
                    ->boolean(),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label('Tipe')
                    ->options(collect(AccountType::cases())
                        ->mapWithKeys(fn (AccountType $case) => [$case->value => $case->label()])
                        ->all()),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
