<?php

namespace App\Filament\Resources\DeliveryNotes;

use App\Filament\Resources\DeliveryNotes\Pages\ManageDeliveryNotes;
use App\Models\DeliveryNote;
use App\Filament\Concerns\RestrictsNavigation;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Support\Icons\Heroicon;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class DeliveryNoteResource extends Resource
{
    use RestrictsNavigation;

    protected static ?string $modulePermission = 'wms.view';

    protected static ?string $model = DeliveryNote::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static string|UnitEnum|null $navigationGroup = 'WMS';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Surat Jalan';

    protected static ?string $modelLabel = 'Surat Jalan';

    protected static ?string $pluralModelLabel = 'Surat Jalan';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('shipped_at', 'desc')
            ->columns([
                TextColumn::make('code')
                    ->label('Nomor')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('salesOrder.code')
                    ->label('SO')
                    ->sortable(),
                TextColumn::make('shipped_at')
                    ->label('Tanggal Kirim')
                    ->date('d-m-Y')
                    ->sortable(),
                TextColumn::make('courier')
                    ->label('Kurir')
                    ->placeholder('-'),
                TextColumn::make('tracking_number')
                    ->label('No. Resi')
                    ->placeholder('-'),
            ])
            ->filters([])
            ->recordActions([
                Action::make('pdf')
                    ->label('PDF')
                    ->icon(Heroicon::OutlinedPrinter)
                    ->color('gray')
                    ->url(fn (DeliveryNote $record) => route('document.pdf', ['type' => 'dn', 'id' => $record->id]))
                    ->openUrlInNewTab(),
            ])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageDeliveryNotes::route('/'),
        ];
    }
}
