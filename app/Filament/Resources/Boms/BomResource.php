<?php

namespace App\Filament\Resources\Boms;

use App\Filament\Resources\Boms\Pages\CreateBom;
use App\Filament\Resources\Boms\Pages\EditBom;
use App\Filament\Resources\Boms\Pages\ListBoms;
use App\Filament\Resources\Boms\Schemas\BomForm;
use App\Filament\Resources\Boms\Tables\BomsTable;
use App\Models\Bom;
use App\Filament\Concerns\RestrictsNavigation;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use UnitEnum;

class BomResource extends Resource
{
    use RestrictsNavigation;

    protected static ?string $modulePermission = 'manufaktur.view';

    protected static ?string $model = Bom::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquaresPlus;

    protected static string|UnitEnum|null $navigationGroup = 'Manufaktur';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Resep (BOM)';

    protected static ?string $modelLabel = 'Resep (BOM)';

    protected static ?string $pluralModelLabel = 'Resep (BOM)';

    public static function form(Schema $schema): Schema
    {
        return BomForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BomsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBoms::route('/'),
            'create' => CreateBom::route('/create'),
            'edit' => EditBom::route('/{record}/edit'),
        ];
    }
}
