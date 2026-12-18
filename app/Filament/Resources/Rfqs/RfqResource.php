<?php

namespace App\Filament\Resources\Rfqs;

use App\Enums\RfqStatus;
use App\Filament\Resources\PurchaseOrders\RelationManagers\AttachmentsRelationManager;
use App\Filament\Resources\PurchaseOrders\RelationManagers\DocumentActivitiesRelationManager;
use App\Filament\Resources\Rfqs\Pages\CreateRfq;
use App\Filament\Resources\Rfqs\Pages\EditRfq;
use App\Filament\Resources\Rfqs\Pages\ListRfqs;
use App\Filament\Resources\Rfqs\Schemas\RfqForm;
use App\Filament\Resources\Rfqs\Tables\RfqsTable;
use App\Models\Rfq;
use App\Filament\Concerns\RestrictsNavigation;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class RfqResource extends Resource
{
    use RestrictsNavigation;

    protected static ?string $modulePermission = 'pengadaan.view';

    protected static ?string $model = Rfq::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static string|UnitEnum|null $navigationGroup = 'Pengadaan';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'RFQ';

    protected static ?string $pluralModelLabel = 'RFQ';

    public static function form(Schema $schema): Schema
    {
        return RfqForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RfqsTable::configure($table);
    }

    public static function canEdit(Model $record): bool
    {
        return $record->status === RfqStatus::Sent;
    }

    public static function getRelations(): array
    {
        return [
            AttachmentsRelationManager::class,
            DocumentActivitiesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRfqs::route('/'),
            'create' => CreateRfq::route('/create'),
            'edit' => EditRfq::route('/{record}/edit'),
        ];
    }
}
