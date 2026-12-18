<?php

namespace App\Filament\Resources\Pickings;

use App\Filament\Resources\Pickings\Pages\ListPickings;
use App\Filament\Resources\Pickings\Schemas\PickingForm;
use App\Filament\Resources\Pickings\Tables\PickingsTable;
use App\Models\Picking;
use App\Filament\Concerns\RestrictsNavigation;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use UnitEnum;

class PickingResource extends Resource
{
    use RestrictsNavigation;

    protected static ?string $modulePermission = 'wms.view';

    protected static ?string $model = Picking::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'WMS';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Picking List';

    protected static ?string $modelLabel = 'Picking List';

    protected static ?string $pluralModelLabel = 'Picking List';

    public static function form(Schema $schema): Schema
    {
        return PickingForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PickingsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPickings::route('/'),
        ];
    }
}
