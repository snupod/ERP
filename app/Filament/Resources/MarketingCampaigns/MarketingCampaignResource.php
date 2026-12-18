<?php

namespace App\Filament\Resources\MarketingCampaigns;

use App\Filament\Resources\MarketingCampaigns\Pages\CreateMarketingCampaign;
use App\Filament\Resources\MarketingCampaigns\Pages\EditMarketingCampaign;
use App\Filament\Resources\MarketingCampaigns\Pages\ListMarketingCampaigns;
use App\Filament\Resources\MarketingCampaigns\RelationManagers\LeadsRelationManager;
use App\Models\MarketingCampaign;
use App\Filament\Concerns\RestrictsNavigation;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class MarketingCampaignResource extends Resource
{
    use RestrictsNavigation;

    protected static ?string $modulePermission = 'pemasaran.view';

    protected static ?string $model = MarketingCampaign::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static string|UnitEnum|null $navigationGroup = 'Pemasaran';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'Kampanye';

    protected static ?string $pluralModelLabel = 'Kampanye';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama Kampanye')
                    ->required()
                    ->maxLength(255),
                TextInput::make('channel')
                    ->label('Saluran')
                    ->maxLength(50)
                    ->placeholder('Instagram, Google Ads, Email...'),
                TextInput::make('budget')
                    ->label('Anggaran')
                    ->numeric()
                    ->prefix('Rp')
                    ->default(0),
                DatePicker::make('start_date')
                    ->label('Mulai')
                    ->nullable(),
                DatePicker::make('end_date')
                    ->label('Selesai')
                    ->nullable(),
                Select::make('status')
                    ->label('Status')
                    ->options([
                        'draft' => 'Draft',
                        'running' => 'Berjalan',
                        'done' => 'Selesai',
                        'cancelled' => 'Dibatalkan',
                    ])
                    ->default('draft')
                    ->required(),
                Textarea::make('notes')
                    ->label('Catatan')
                    ->rows(2)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('code')
                    ->label('Kode')
                    ->searchable(),
                TextColumn::make('name')
                    ->label('Kampanye')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('channel')
                    ->label('Saluran')
                    ->placeholder('-'),
                TextColumn::make('budget')
                    ->label('Anggaran')
                    ->formatStateUsing(fn ($state) => 'Rp ' . number_format((float) $state, 0, ',', '.'))
                    ->alignEnd(),
                TextColumn::make('leads_count')
                    ->label('Leads')
                    ->counts('leads'),
                TextColumn::make('stats')
                    ->label('Menang / Nilai')
                    ->formatStateUsing(fn ($record) => $record->statistics()['won'] . ' / Rp ' . number_format($record->statistics()['won_value'], 0, ',', '.')),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        'draft' => 'Draft',
                        'running' => 'Berjalan',
                        'done' => 'Selesai',
                        'cancelled' => 'Dibatalkan',
                    })
                    ->color(fn (string $state) => match ($state) {
                        'draft' => 'gray',
                        'running' => 'info',
                        'done' => 'success',
                        'cancelled' => 'danger',
                    }),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'draft' => 'Draft',
                        'running' => 'Berjalan',
                        'done' => 'Selesai',
                        'cancelled' => 'Dibatalkan',
                    ]),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([]);
    }

    public static function getRelations(): array
    {
        return [
            LeadsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMarketingCampaigns::route('/'),
            'create' => CreateMarketingCampaign::route('/create'),
            'edit' => EditMarketingCampaign::route('/{record}/edit'),
        ];
    }
}
