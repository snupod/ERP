<?php

namespace App\Services\HR;

use App\Models\Employee;
use App\Models\JobApplicant;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class RecruitmentService
{
    /**
     * Terima pelamar → jadi karyawan baru otomatis.
     */
    public function hire(JobApplicant $applicant, array $employeeData = []): Employee
    {
        if ($applicant->status !== 'offered') {
            throw new RuntimeException('Hanya pelamar berstatus offered yang bisa direkrut.');
        }

        if ($applicant->employee_id) {
            throw new RuntimeException('Pelamar ini sudah menjadi karyawan.');
        }

        return DB::transaction(function () use ($applicant, $employeeData) {
            $employee = Employee::create([
                'employee_code' => $employeeData['employee_code'] ?? 'EMP-' . str_pad((string) (Employee::max('id') + 1), 4, '0', STR_PAD_LEFT),
                'name' => $applicant->name,
                'email' => $applicant->email,
                'phone' => $applicant->phone,
                'position_id' => $applicant->vacancy->position_id,
                'join_date' => now(),
                'status' => 'active',
            ]);

            $applicant->update([
                'status' => 'hired',
                'employee_id' => $employee->id,
            ]);

            $applicant->activities()->create([
                'type' => 'note',
                'summary' => 'Direkrut menjadi karyawan ' . $employee->employee_code,
                'activity_date' => now(),
                'created_by' => auth()->id(),
            ]);

            // Tutup lowongan bila semua pelamar selesai diproses
            $vacancy = $applicant->vacancy;
            $pending = $vacancy->applicants()->whereNotIn('status', ['hired', 'rejected'])->count();

            if ($pending === 0) {
                $vacancy->update(['status' => 'closed']);
            }

            return $employee;
        });
    }
}
