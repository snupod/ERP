<?php

namespace App\Filament\Resources\JobApplicants;

use App\Filament\Resources\JobApplicants\Pages\CreateJobApplicant;
use App\Filament\Resources\JobApplicants\Pages\EditJobApplicant;
use App\Filament\Resources\JobApplicants\Pages\ListJobApplicants;
use App\Filament\Resources\JobApplicants\RelationManagers\ActivitiesRelationManager;
use App\Models\JobApplicant;
use App\Services\HR\RecruitmentService;
use App\Filament\Concerns\RestrictsNavigation;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class JobApplicantResource extends Resource
{
    use RestrictsNavigation;

    protected static ?string $modulePermission = 'rekrutmen.view';

    protected static ?string $model = JobApplicant::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static string|UnitEnum|null $navigationGroup = 'Rekrutmen';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'Pelamar';

    protected static ?string $pluralModelLabel = 'Pelamar';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('job_vacancy_id')
                    ->label('Lowongan')
                    ->relationship('vacancy', 'title')
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('name')
                    ->label('Nama')
                    ->required()
                    ->maxLength(255),
                TextInput::make('email')
                    ->label('Email')
                    ->email(),
                TextInput::make('phone')
                    ->label('Telepon')
                    ->maxLength(30),
                DatePicker::make('applied_at')
                    ->label('Tanggal Melamar')
                    ->default(now())
                    ->required(),
                Select::make('status')
                    ->label('Status')
                    ->options([
                        'applied' => 'Melamar',
                        'interview' => 'Wawancara',
                        'offered' => 'Ditawari',
                        'hired' => 'Direkrut',
                        'rejected' => 'Ditolak',
                    ])
                    ->default('applied')
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('applied_at', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('vacancy.title')
                    ->label('Lowongan'),
                TextColumn::make('phone')
                    ->label('Telepon'),
                TextColumn::make('applied_at')
                    ->label('Melamar')
                    ->date('d-m-Y'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        'applied' => 'Melamar',
                        'interview' => 'Wawancara',
                        'offered' => 'Ditawari',
                        'hired' => 'Direkrut',
                        'rejected' => 'Ditolak',
                    })
                    ->color(fn (string $state) => match ($state) {
                        'applied' => 'gray',
                        'interview' => 'info',
                        'offered' => 'warning',
                        'hired' => 'success',
                        'rejected' => 'danger',
                    }),
                TextColumn::make('employee.employee_code')
                    ->label('Karyawan')
                    ->placeholder('-'),
            ])
            ->filters([])
            ->recordActions([
                Action::make('hire')
                    ->label('Rekrut')
                    ->color('success')
                    ->visible(fn (JobApplicant $record) => $record->status === 'offered' && ! $record->employee_id)
                    ->form([
                        TextInput::make('employee_code')
                            ->label('NIP Karyawan Baru')
                            ->required()
                            ->default(fn () => 'EMP-' . str_pad((string) (\App\Models\Employee::max('id') + 1), 4, '0', STR_PAD_LEFT)),
                    ])
                    ->action(function (JobApplicant $record, array $data) {
                        try {
                            $employee = app(RecruitmentService::class)->hire($record->fresh(), $data);
                            Notification::make()->title('Karyawan ' . $employee->employee_code . ' dibuat.')->success()->send();
                        } catch (\Throwable $e) {
                            Notification::make()->title('Gagal')->body($e->getMessage())->danger()->send();
                        }
                    }),
                EditAction::make(),
            ])
            ->toolbarActions([
                DeleteBulkAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            ActivitiesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListJobApplicants::route('/'),
            'create' => CreateJobApplicant::route('/create'),
            'edit' => EditJobApplicant::route('/{record}/edit'),
        ];
    }
}
