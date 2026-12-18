<?php

namespace App\Filament\Resources\QcChecks;

use App\Filament\Resources\QcChecks\Pages\ManageQcChecks;
use App\Models\QcCheck;
use App\Filament\Concerns\RestrictsNavigation;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class QcCheckResource extends Resource
{
    use RestrictsNavigation;

    protected static ?string $modulePermission = 'manufaktur.view';

    protected static ?string $model = QcCheck::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Manufaktur';

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'QC';

    protected static ?string $modelLabel = 'Pemeriksaan QC';

    protected static ?string $pluralModelLabel = 'Pemeriksaan QC';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Tanggal')
                    ->dateTime('d-m-Y H:i')
                    ->sortable(),
                TextColumn::make('qcable_type')
                    ->label('Dokumen')
                    ->formatStateUsing(fn (string $state) => $state === \App\Models\WorkOrder::class ? 'Work Order' : class_basename($state)),
                TextColumn::make('product.name')
                    ->label('Produk')
                    ->placeholder('-'),
                TextColumn::make('qty_checked')
                    ->label('Diperiksa'),
                TextColumn::make('qty_passed')
                    ->label('Lulus')
                    ->color('success'),
                TextColumn::make('qty_failed')
                    ->label('Gagal')
                    ->color(fn ($state) => $state > 0 ? 'danger' : null),
                TextColumn::make('inspector.name')
                    ->label('Inspektor')
                    ->placeholder('-'),
            ])
            ->filters([])
            ->recordActions([])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageQcChecks::route('/'),
        ];
    }
}
