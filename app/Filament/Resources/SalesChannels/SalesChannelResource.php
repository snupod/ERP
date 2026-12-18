<?php

namespace App\Filament\Resources\SalesChannels;

use App\Filament\Resources\SalesChannels\Pages\ManageSalesChannels;
use App\Models\SalesChannel;
use App\Filament\Concerns\RestrictsNavigation;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class SalesChannelResource extends Resource
{
    use RestrictsNavigation;

    protected static ?string $modulePermission = 'penjualan.view';

    protected static ?string $model = SalesChannel::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAlt;

    protected static string|UnitEnum|null $navigationGroup = 'Penjualan';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Saluran Penjualan';

    protected static ?string $modelLabel = 'Saluran Penjualan';

    protected static ?string $pluralModelLabel = 'Saluran Penjualan';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama Saluran')
                    ->required()
                    ->maxLength(255),
                Select::make('type')
                    ->label('Tipe')
                    ->options([
                        'own' => 'Toko Sendiri',
                        'marketplace' => 'Marketplace',
                        'reseller' => 'Reseller',
                    ])
                    ->default('own')
                    ->required(),
                Toggle::make('is_active')
                    ->label('Aktif')
                    ->default(true)
                    ->inline(false),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('type')
                    ->label('Tipe')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        'own' => 'Toko Sendiri',
                        'marketplace' => 'Marketplace',
                        'reseller' => 'Reseller',
                    }),
                TextColumn::make('orders_count')
                    ->label('Jumlah SO')
                    ->counts('salesOrders'),
                TextColumn::make('total_sales')
                    ->label('Total Penjualan')
                    ->formatStateUsing(function ($record) {
                        $total = (float) $record->salesOrders()->whereIn('status', ['confirmed', 'delivered', 'invoiced'])->sum('total');

                        return 'Rp ' . number_format($total, 0, ',', '.');
                    })
                    ->alignEnd(),
                \Filament\Tables\Columns\IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->filters([])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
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
            'index' => ManageSalesChannels::route('/'),
        ];
    }
}
