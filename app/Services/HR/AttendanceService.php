<?php

namespace App\Services\HR;

use App\Enums\AttendanceStatus;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\Setting;
use Illuminate\Support\Carbon;
use RuntimeException;

class AttendanceService
{
    /**
     * Check-in karyawan hari ini. Status late bila melewati jam masuk.
     */
    public function checkIn(Employee $employee, ?Carbon $at = null): AttendanceRecord
    {
        $at ??= now();

        $existing = AttendanceRecord::where('employee_id', $employee->id)
            ->whereDate('date', $at->toDateString())
            ->first();

        if ($existing) {
            throw new RuntimeException('Karyawan ini sudah check-in hari ini.');
        }

        $workStart = $this->shiftStartTime($employee, $at) ?? Setting::get('work_start_time', '08:00');

        return AttendanceRecord::create([
            'employee_id' => $employee->id,
            'date' => $at->toDateString(),
            'check_in' => $at->format('H:i:s'),
            'status' => $at->format('H:i') > $workStart ? AttendanceStatus::Late : AttendanceStatus::Present,
        ]);
    }

    /**
     * Check-out karyawan untuk record hari ini.
     */
    public function checkOut(Employee $employee, ?Carbon $at = null): AttendanceRecord
    {
        $at ??= now();

        $record = AttendanceRecord::where('employee_id', $employee->id)
            ->whereDate('date', $at->toDateString())
            ->first();

        if (! $record) {
            throw new RuntimeException('Belum ada check-in hari ini.');
        }

        if ($record->check_out) {
            throw new RuntimeException('Sudah check-out hari ini.');
        }

        $record->update(['check_out' => $at->format('H:i:s')]);

        return $record;
    }

    /**
     * Jam mulai shift karyawan untuk tanggal tertentu; null bila tidak dijadwalkan.
     */
    protected function shiftStartTime(Employee $employee, Carbon $date): ?string
    {
        $shift = \App\Models\EmployeeShift::where('employee_id', $employee->id)
            ->whereDate('date', $date->toDateString())
            ->first();

        $start = $shift?->shift?->start_time;

        return $start ? substr($start, 0, 5) : null;
    }

    /**
     * Rekap absensi satu karyawan dalam rentang tanggal.
     */
    public function summary(Employee $employee, Carbon $from, Carbon $until): array
    {
        $records = AttendanceRecord::where('employee_id', $employee->id)
            ->whereBetween('date', [$from->toDateString(), $until->toDateString()])
            ->get();

        $summary = [];

        foreach (AttendanceStatus::cases() as $status) {
            $summary[$status->value] = $records->where('status', $status)->count();
        }

        return $summary;
    }
}
