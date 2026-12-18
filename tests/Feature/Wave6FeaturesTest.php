<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Employee;
use App\Models\EmployeeShift;
use App\Models\Invoice;
use App\Models\JobApplicant;
use App\Models\JobVacancy;
use App\Models\MarketingCampaign;
use App\Models\Position;
use App\Models\SupportTicket;
use App\Models\SalesOrder;
use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Services\HR\AttendanceService;
use App\Services\HR\RecruitmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class Wave6FeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            \Database\Seeders\RolesAndPermissionsSeeder::class,
            \Database\Seeders\SettingsSeeder::class,
            \Database\Seeders\ChartOfAccountsSeeder::class,
        ]);
    }

    // ===== Rekrutmen =====

    public function test_hire_applicant_creates_employee(): void
    {
        $position = Position::create(['code' => 'DEV', 'name' => 'Developer']);
        $vacancy = JobVacancy::create(['position_id' => $position->id, 'title' => 'Backend Dev']);

        $applicant = JobApplicant::create([
            'job_vacancy_id' => $vacancy->id,
            'name' => 'Rudi Hartono',
            'email' => 'rudi@mail.com',
            'phone' => '0812',
            'applied_at' => now(),
            'status' => 'offered',
        ]);

        $employee = app(RecruitmentService::class)->hire($applicant->fresh(), ['employee_code' => 'EMP-0099']);

        $this->assertSame('Rudi Hartono', $employee->name);
        $this->assertSame('hired', $applicant->fresh()->status);
        $this->assertSame($employee->id, $applicant->fresh()->employee_id);

        // Hire ulang ditolak
        $this->expectException(\RuntimeException::class);
        app(RecruitmentService::class)->hire($applicant->fresh());
    }

    // ===== Shift =====

    public function test_shift_changes_late_detection(): void
    {
        $employee = Employee::create(['employee_code' => 'EMP-1', 'name' => 'Karyawan Shift']);
        $service = app(AttendanceService::class);

        // Shift malam mulai 22:00 → check-in 09:00 TIDAK terlambat
        $shift = \App\Models\WorkShift::create(['name' => 'Malam', 'start_time' => '22:00', 'end_time' => '06:00']);
        EmployeeShift::create([
            'employee_id' => $employee->id,
            'date' => Carbon::today(),
            'work_shift_id' => $shift->id,
        ]);

        $record = $service->checkIn($employee, Carbon::today()->setTime(9, 0));
        $this->assertSame(\App\Enums\AttendanceStatus::Present, $record->status);

        // Karyawan tanpa shift → fallback jam kerja 08:00 → check-in 09:00 terlambat
        $employee2 = Employee::create(['employee_code' => 'EMP-2', 'name' => 'Karyawan Umum']);
        $record2 = $service->checkIn($employee2, Carbon::today()->setTime(9, 0));
        $this->assertSame(\App\Enums\AttendanceStatus::Late, $record2->status);
    }

    // ===== Tiket =====

    public function test_ticket_workflow(): void
    {
        $customer = Customer::create(['code' => 'CUS', 'name' => 'Pelanggan']);

        $ticket = SupportTicket::create([
            'customer_id' => $customer->id,
            'subject' => 'Barang rusak saat kirim',
            'priority' => 'high',
        ]);

        $this->assertStringStartsWith('TKT-', $ticket->code);
        $this->assertSame('open', $ticket->status);

        $ticket->update(['status' => 'in_progress']);
        $ticket->replies()->create([
            'author_name' => 'CS FRP',
            'message' => 'Kami proses penggantian.',
        ]);

        $this->assertSame(1, $ticket->replies()->count());
    }

    // ===== Kampanye =====

    public function test_campaign_statistics(): void
    {
        $campaign = MarketingCampaign::create([
            'name' => 'Promo Ramadan',
            'channel' => 'instagram',
            'budget' => 5000000,
            'status' => 'running',
        ]);

        Lead::create([
            'name' => 'Lead A',
            'status' => LeadStatus::Won->value,
            'estimated_value' => 3000000,
            'campaign_id' => $campaign->id,
        ]);
        Lead::create([
            'name' => 'Lead B',
            'status' => LeadStatus::Lost->value,
            'campaign_id' => $campaign->id,
        ]);
        Lead::create([
            'name' => 'Lead C',
            'status' => LeadStatus::Quoted->value,
            'estimated_value' => 2000000,
            'campaign_id' => $campaign->id,
        ]);

        $stats = $campaign->fresh()->statistics();

        $this->assertSame(3, $stats['leads']);
        $this->assertSame(1, $stats['won']);
        $this->assertSame(1, $stats['lost']);
        $this->assertSame(3000000.0, $stats['won_value']);
        $this->assertSame(5000000.0, $stats['potential_value']); // won + quoted
    }

    // ===== Pelanggan 360° data =====

    public function test_customer_360_data_aggregates(): void
    {
        $customer = Customer::create(['code' => 'CUS', 'name' => 'Pelanggan 360']);

        $so = \App\Models\SalesOrder::create([
            'customer_id' => $customer->id,
            'warehouse_id' => \App\Models\Warehouse::create(['code' => 'WH', 'name' => 'Gudang'])->id,
            'order_date' => now(),
            'status' => 'invoiced',
            'total' => 1000000,
        ]);

        $invoice = Invoice::create([
            'code' => 'INV-360',
            'customer_id' => $customer->id,
            'status' => InvoiceStatus::class ? 'unpaid' : 'unpaid',
            'invoice_date' => now(),
            'total' => 1000000,
        ]);

        $ticket = SupportTicket::create([
            'customer_id' => $customer->id,
            'subject' => 'Tanya stok',
        ]);

        $this->assertSame(1000000.0, (float) SalesOrder::where('customer_id', $customer->id)->sum('total'));
        $this->assertSame(1, SupportTicket::where('customer_id', $customer->id)->count());
        $this->assertSame($customer->id, $invoice->customer_id);
    }
}
