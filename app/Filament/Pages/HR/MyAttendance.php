<?php

namespace App\Filament\Pages\HR;

use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Services\HR\AttendanceService;
use App\Filament\Concerns\RestrictsNavigation;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class MyAttendance extends Page
{
    use RestrictsNavigation;

    protected static ?string $modulePermission = 'hr.view';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFingerPrint;

    protected static string|UnitEnum|null $navigationGroup = 'HR';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Presensi';

    protected string $view = 'filament.pages.my-attendance';

    protected static ?string $title = 'Presensi';

    public ?string $timezone = 'Asia/Jakarta';

    public function checkIn(): void
    {
        $employee = $this->myEmployee();

        if (! $employee) {
            return;
        }

        try {
            app(AttendanceService::class)->checkIn($employee);
            Notification::make()->title('Check-in berhasil. Selamat bekerja!')->success()->send();
        } catch (\Throwable $e) {
            Notification::make()->title('Gagal')->body($e->getMessage())->danger()->send();
        }
    }

    public function checkOut(): void
    {
        $employee = $this->myEmployee();

        if (! $employee) {
            return;
        }

        try {
            app(AttendanceService::class)->checkOut($employee);
            Notification::make()->title('Check-out berhasil. Terima kasih!')->success()->send();
        } catch (\Throwable $e) {
            Notification::make()->title('Gagal')->body($e->getMessage())->danger()->send();
        }
    }

    protected function myEmployee(): ?Employee
    {
        return Employee::where('user_id', auth()->id())->first();
    }

    protected function getViewData(): array
    {
        $employee = $this->myEmployee();
        $today = AttendanceRecord::where('employee_id', $employee?->id)
            ->whereDate('date', now()->toDateString())
            ->first();

        $summary = null;

        if ($employee) {
            $summary = app(AttendanceService::class)->summary(
                $employee,
                now()->startOfMonth(),
                now(),
            );
        }

        return array_merge(parent::getViewData(), [
            'employee' => $employee,
            'today' => $today,
            'summary' => $summary,
            'now' => now(),
        ]);
    }
}
