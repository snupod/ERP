<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\LeaveStatus;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Services\HR\AttendanceService;
use App\Services\HR\LeaveService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use RuntimeException;
use Tests\TestCase;

class HrServiceTest extends TestCase
{
    use RefreshDatabase;

    protected Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            \Database\Seeders\RolesAndPermissionsSeeder::class,
            \Database\Seeders\SettingsSeeder::class,
            \Database\Seeders\LeaveTypesSeeder::class,
        ]);

        $this->employee = Employee::create([
            'employee_code' => 'EMP-1',
            'name' => 'Karyawan Test',
        ]);
    }

    public function test_check_in_and_out_flow(): void
    {
        $service = app(AttendanceService::class);

        // Masuk pada 07:30 (sebelum jam kerja 08:00) → hadir
        $morning = Carbon::today()->setTime(7, 30);
        $record = $service->checkIn($this->employee, $morning);

        $this->assertSame(AttendanceStatus::Present, $record->status);
        $this->assertSame('07:30:00', $record->check_in->format('H:i:s'));

        $service->checkOut($this->employee, $morning->copy()->setTime(17, 0));
        $record = $record->fresh();

        $this->assertSame('17:00:00', $record->check_out->format('H:i:s'));
    }

    public function test_late_check_in_is_flagged(): void
    {
        $service = app(AttendanceService::class);

        $late = Carbon::today()->setTime(9, 15);
        $record = $service->checkIn($this->employee, $late);

        $this->assertSame(AttendanceStatus::Late, $record->status);
    }

    public function test_duplicate_check_in_is_rejected(): void
    {
        $service = app(AttendanceService::class);
        $service->checkIn($this->employee);

        $this->expectException(RuntimeException::class);
        $service->checkIn($this->employee);
    }

    public function test_leave_request_and_quota_validation(): void
    {
        $leaveService = app(LeaveService::class);
        $type = LeaveType::where('name', 'Cuti Tahunan')->first(); // kuota 12 hari

        $this->assertSame(3, $leaveService->calculateDays('2026-07-01', '2026-07-03'));

        $request = LeaveRequest::create([
            'employee_id' => $this->employee->id,
            'leave_type_id' => $type->id,
            'start_date' => '2026-07-01',
            'end_date' => '2026-07-03',
            'days' => 3,
            'status' => LeaveStatus::Pending->value,
        ]);

        $leaveService->approve($request);
        $request = $request->fresh();

        $this->assertSame(LeaveStatus::Approved, $request->status);
        $this->assertSame(3, $leaveService->usedQuota($this->employee, $type->id, 2026));

        // Absensi 3 hari ditandai cuti
        $marked = AttendanceRecord::where('employee_id', $this->employee->id)
            ->where('status', AttendanceStatus::Leave)
            ->count();
        $this->assertSame(3, $marked);

        // Pengajuan kedua yang melebihi kuota ditolak
        $second = LeaveRequest::create([
            'employee_id' => $this->employee->id,
            'leave_type_id' => $type->id,
            'start_date' => '2026-08-01',
            'end_date' => '2026-08-10',
            'days' => 10,
            'status' => LeaveStatus::Pending->value,
        ]);

        $this->expectException(RuntimeException::class);
        $leaveService->approve($second);
    }
}
