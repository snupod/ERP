<?php

namespace App\Services\HR;

use App\Enums\LeaveStatus;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Enums\AttendanceStatus;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class LeaveService
{
    /**
     * Hitung jumlah hari kerja (kalender sederhana: selisih tanggal + 1).
     */
    public function calculateDays(string $startDate, string $endDate): int
    {
        $start = \Illuminate\Support\Carbon::parse($startDate);
        $end = \Illuminate\Support\Carbon::parse($endDate);

        if ($end->lt($start)) {
            throw new RuntimeException('Tanggal akhir tidak boleh sebelum tanggal mulai.');
        }

        return (int) $start->diffInDays($end) + 1;
    }

    /**
     * Total hari cuti yang sudah disetujui untuk karyawan + tipe + tahun.
     */
    public function usedQuota(Employee $employee, int $leaveTypeId, int $year): int
    {
        return (int) LeaveRequest::where('employee_id', $employee->id)
            ->where('leave_type_id', $leaveTypeId)
            ->where('status', LeaveStatus::Approved)
            ->whereYear('start_date', $year)
            ->sum('days');
    }

    /**
     * Setujui pengajuan cuti: validasi kuota, tandai absensi sebagai cuti.
     */
    public function approve(LeaveRequest $request): void
    {
        if ($request->status !== LeaveStatus::Pending) {
            throw new RuntimeException('Pengajuan ini sudah diproses.');
        }

        DB::transaction(function () use ($request) {
            $employee = $request->employee;
            $quota = $request->leaveType->quota_days;

            if ($quota > 0) {
                $used = $this->usedQuota($employee, $request->leave_type_id, $request->start_date->year);
                $pending = $used + $request->days;

                if ($pending > $quota) {
                    throw new RuntimeException(sprintf(
                        'Kuota cuti tidak cukup: terpakai %d dari %d hari, pengajuan ini +%d hari.',
                        $used,
                        $quota,
                        $request->days,
                    ));
                }
            }

            $request->update([
                'status' => LeaveStatus::Approved,
                'approved_by' => Auth::id(),
                'approved_at' => now(),
            ]);

            // Tandai absensi sebagai cuti untuk rentang tanggal
            $dates = [];
            $cursor = $request->start_date->copy();

            while ($cursor->lte($request->end_date)) {
                $dates[] = $cursor->toDateString();
                $cursor->addDay();
            }

            foreach ($dates as $date) {
                AttendanceRecord::updateOrCreate(
                    ['employee_id' => $employee->id, 'date' => $date],
                    ['status' => AttendanceStatus::Leave, 'notes' => 'Cuti: ' . $request->leaveType->name],
                );
            }
        });
    }

    public function reject(LeaveRequest $request): void
    {
        if ($request->status !== LeaveStatus::Pending) {
            throw new RuntimeException('Pengajuan ini sudah diproses.');
        }

        $request->update([
            'status' => LeaveStatus::Rejected,
            'approved_by' => Auth::id(),
            'approved_at' => now(),
        ]);
    }
}
