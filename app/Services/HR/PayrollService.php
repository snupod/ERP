<?php

namespace App\Services\HR;

use App\Enums\AttendanceStatus;
use App\Enums\PayrollStatus;
use App\Models\Account;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\Payroll;
use App\Models\PayrollItem;
use App\Services\AccountResolver;
use App\Services\PostingService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PayrollService
{
    public function __construct(
        protected PostingService $posting,
    ) {}

    /**
     * Generate payslip semua karyawan aktif untuk satu periode (YYYY-MM).
     */
    public function generate(string $period, bool $deductAbsences = false, ?string $notes = null): Payroll
    {
        if (Payroll::where('period', $period)->exists()) {
            throw new RuntimeException("Payroll periode {$period} sudah ada.");
        }

        $employees = Employee::where('status', 'active')->get();

        if ($employees->isEmpty()) {
            throw new RuntimeException('Tidak ada karyawan aktif.');
        }

        return DB::transaction(function () use ($period, $deductAbsences, $notes, $employees) {
            $payroll = Payroll::create([
                'period' => $period,
                'notes' => $notes,
                'created_by' => Auth::id(),
            ]);

            [$from, $until] = $this->periodRange($period);
            $tariffSetting = (float) (\App\Models\Setting::get('absent_deduction_per_day', '0'));

            foreach ($employees as $employee) {
                $allowances = (float) $employee->salaryComponents()
                    ->where('type', 'allowance')->sum('amount');
                $deductions = (float) $employee->salaryComponents()
                    ->where('type', 'deduction')->sum('amount');

                $absentDays = 0;
                $absentDeduction = 0.0;

                if ($deductAbsences && $tariffSetting > 0) {
                    $absentDays = AttendanceRecord::where('employee_id', $employee->id)
                        ->whereBetween('date', [$from->toDateString(), $until->toDateString()])
                        ->where('status', AttendanceStatus::Absent)
                        ->count();
                    $absentDeduction = round($absentDays * $tariffSetting, 2);
                }

                $net = round((float) $employee->base_salary + $allowances - $deductions - $absentDeduction, 2);

                PayrollItem::create([
                    'payroll_id' => $payroll->id,
                    'employee_id' => $employee->id,
                    'base_salary' => (float) $employee->base_salary,
                    'allowances' => $allowances,
                    'deductions' => $deductions,
                    'absent_deduction' => $absentDeduction,
                    'net' => $net,
                ]);
            }

            $this->recalcTotals($payroll->fresh());

            return $payroll->fresh();
        });
    }

    public function recalcTotals(Payroll $payroll): void
    {
        $payroll->load('items');

        $payroll->update([
            'total_gross' => $payroll->items->sum(fn ($item) => (float) $item->base_salary + (float) $item->allowances),
            'total_deduction' => $payroll->items->sum(fn ($item) => (float) $item->deductions + (float) $item->absent_deduction),
            'total_net' => $payroll->items->sum('net'),
        ]);
    }

    /**
     * Posting payroll: Dr Beban Gaji (gross) / Cr Kas/Bank (net), selisih potongan → Utang Gaji.
     */
    public function post(Payroll $payroll, Account $paymentAccount): void
    {
        if ($payroll->status !== PayrollStatus::Draft) {
            throw new RuntimeException('Payroll ini sudah diposting.');
        }

        DB::transaction(function () use ($payroll, $paymentAccount) {
            $salaryAccount = AccountResolver::setting('account_salary_expense');
            $gross = (float) $payroll->total_gross;
            $net = (float) $payroll->total_net;
            $deductions = (float) $payroll->total_deduction;

            $lines = [
                ['account' => $salaryAccount, 'debit' => $gross],
                ['account' => $paymentAccount, 'credit' => $net],
            ];

            if ($deductions > 0) {
                // Potongan (belum dibayarkan karyawan) menjadi utang gaji 2300
                $salaryPayable = Account::firstOrCreate(
                    ['code' => '2300'],
                    ['name' => 'Utang Gaji', 'type' => 'liability', 'is_cash' => false, 'is_active' => true],
                );
                $lines[] = ['account' => $salaryPayable, 'credit' => $deductions];
            }

            $entry = $this->posting->post(
                'Payroll periode ' . $payroll->period,
                Carbon::parse($payroll->period . '-01')->endOfMonth(),
                $lines,
                'payroll',
                $payroll->id,
            );

            $payroll->update([
                'status' => PayrollStatus::Posted,
                'posted_by' => Auth::id(),
                'posted_at' => now(),
                'journal_entry_id' => $entry->id,
            ]);
        });
    }

    protected function periodRange(string $period): array
    {
        $start = Carbon::parse($period . '-01')->startOfMonth();
        $end = $start->copy()->endOfMonth();

        return [$start, $end];
    }
}
