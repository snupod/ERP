<?php

namespace App\Filament\Resources\LeaveRequests\Schemas;

use App\Services\HR\LeaveService;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use RuntimeException;

class LeaveRequestForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('employee_id')
                    ->label('Karyawan')
                    ->relationship('employee', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('leave_type_id')
                    ->label('Tipe Cuti')
                    ->relationship('leaveType', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                DatePicker::make('start_date')
                    ->label('Tanggal Mulai')
                    ->required()
                    ->live()
                    ->afterStateUpdated(fn (Get $get, Set $set) => self::recalcDays($get, $set)),
                DatePicker::make('end_date')
                    ->label('Tanggal Selesai')
                    ->required()
                    ->live()
                    ->afterStateUpdated(fn (Get $get, Set $set) => self::recalcDays($get, $set)),
                TextInput::make('days')
                    ->label('Jumlah Hari')
                    ->numeric()
                    ->disabled()
                    ->dehydrated(),
                Textarea::make('reason')
                    ->label('Alasan')
                    ->rows(3)
                    ->columnSpanFull(),
            ]);
    }

    protected static function recalcDays(Get $get, Set $set): void
    {
        $start = $get('start_date');
        $end = $get('end_date');

        if (! $start || ! $end) {
            return;
        }

        try {
            $set('days', app(LeaveService::class)->calculateDays($start, $end));
        } catch (RuntimeException) {
            $set('days', 0);
        }
    }
}
