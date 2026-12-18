<?php

namespace App\Filament\Resources\AttendanceRecords;

use App\Enums\AttendanceStatus;
use App\Filament\Resources\AttendanceRecords\Pages\ManageAttendanceRecords;
use App\Models\AttendanceRecord;
use App\Filament\Concerns\RestrictsNavigation;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TimePicker;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class AttendanceRecordResource extends Resource
{
    use RestrictsNavigation;

    protected static ?string $modulePermission = 'hr.view';

    protected static ?string $model = AttendanceRecord::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static string|UnitEnum|null $navigationGroup = 'HR';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Absensi';

    protected static ?string $modelLabel = 'Absensi';

    protected static ?string $pluralModelLabel = 'Absensi';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('employee_id')
                    ->label('Karyawan')
                    ->relationship('employee', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                DatePicker::make('date')
                    ->label('Tanggal')
                    ->default(now())
                    ->required(),
                Select::make('status')
                    ->label('Status')
                    ->options(collect(AttendanceStatus::cases())
                        ->mapWithKeys(fn (AttendanceStatus $case) => [$case->value => $case->label()])
                        ->all())
                    ->default('present')
                    ->required(),
                TimePicker::make('check_in')
                    ->label('Jam Masuk')
                    ->seconds(false)
                    ->nullable(),
                TimePicker::make('check_out')
                    ->label('Jam Keluar')
                    ->seconds(false)
                    ->nullable(),
                Textarea::make('notes')
                    ->label('Catatan')
                    ->rows(2)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('date', 'desc')
            ->columns([
                TextColumn::make('date')
                    ->label('Tanggal')
                    ->date('d-m-Y')
                    ->sortable(),
                TextColumn::make('employee.name')
                    ->label('Karyawan')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('employee.department.name')
                    ->label('Departemen')
                    ->toggleable(),
                TextColumn::make('check_in')
                    ->label('Masuk')
                    ->time('H:i')
                    ->placeholder('-'),
                TextColumn::make('check_out')
                    ->label('Keluar')
                    ->time('H:i')
                    ->placeholder('-'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (AttendanceStatus $state) => $state->label())
                    ->color(fn (AttendanceStatus $state) => $state->color()),
                TextColumn::make('notes')
                    ->label('Catatan')
                    ->limit(30)
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(collect(AttendanceStatus::cases())
                        ->mapWithKeys(fn (AttendanceStatus $case) => [$case->value => $case->label()])
                        ->all()),
                SelectFilter::make('employee')
                    ->label('Karyawan')
                    ->relationship('employee', 'name')
                    ->searchable(),
                Filter::make('date')
                    ->label('Rentang Tanggal')
                    ->form([
                        DatePicker::make('from')->label('Dari'),
                        DatePicker::make('until')->label('Sampai'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $q, $value) => $q->whereDate('date', '>=', $value))
                            ->when($data['until'] ?? null, fn (Builder $q, $value) => $q->whereDate('date', '<=', $value));
                    }),
            ])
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
            'index' => ManageAttendanceRecords::route('/'),
        ];
    }
}
