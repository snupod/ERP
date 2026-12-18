<?php

namespace Tests\Feature;

use App\Enums\LeadStatus;
use App\Enums\PayrollStatus;
use App\Enums\WorkOrderStatus;
use App\Models\Account;
use App\Models\Bom;
use App\Models\BomItem;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\JournalDetail;
use App\Models\Lead;
use App\Models\Payroll;
use App\Models\Product;
use App\Models\SalaryComponent;
use App\Models\Unit;
use App\Models\Warehouse;
use App\Services\Assets\DepreciationService;
use App\Services\CRM\LeadService;
use App\Services\Finance\PettyCashService;
use App\Services\HR\PayrollService;
use App\Services\Manufacturing\WorkOrderService;
use App\Models\WorkOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Wave2FeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected Warehouse $warehouse;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            \Database\Seeders\RolesAndPermissionsSeeder::class,
            \Database\Seeders\SettingsSeeder::class,
            \Database\Seeders\ChartOfAccountsSeeder::class,
        ]);

        $this->warehouse = Warehouse::create(['code' => 'WH', 'name' => 'Gudang Test']);
    }

    protected function makeProduct(string $sku, float $price): Product
    {
        return Product::create([
            'sku' => $sku,
            'name' => 'Produk ' . $sku,
            'unit_id' => Unit::firstOrCreate(['code' => 'PCS', 'name' => 'Pieces'])->id,
            'purchase_price' => $price,
        ]);
    }

    // ===== Manufaktur =====

    public function test_work_order_consumes_components_and_produces(): void
    {
        $stock = app(\App\Services\Stock\StockService::class);

        $komponenA = $this->makeProduct('KOMP-A', 5000);
        $komponenB = $this->makeProduct('KOMP-B', 2000);
        $barangJadi = $this->makeProduct('FG-1', 0);

        $stock->receive($this->warehouse, $komponenA, 100, now(), 5000);
        $stock->receive($this->warehouse, $komponenB, 100, now(), 2000);

        $bom = Bom::create(['product_id' => $barangJadi->id, 'name' => 'Resep FG-1']);
        BomItem::create(['bom_id' => $bom->id, 'product_id' => $komponenA->id, 'qty' => 2]);
        BomItem::create(['bom_id' => $bom->id, 'product_id' => $komponenB->id, 'qty' => 3]);

        $wo = WorkOrder::create([
            'bom_id' => $bom->id,
            'warehouse_id' => $this->warehouse->id,
            'qty' => 10,
            'order_date' => now(),
        ]);

        app(WorkOrderService::class)->complete($wo->fresh());

        // Konsumsi: A 20, B 30; Hasil: FG 10
        $this->assertSame(80.0, $stock->availableQty($this->warehouse, $komponenA));
        $this->assertSame(70.0, $stock->availableQty($this->warehouse, $komponenB));
        $this->assertSame(10.0, $stock->availableQty($this->warehouse, $barangJadi));

        // Biaya = (2×10×5000) + (3×10×2000) = 100.000 + 60.000 = 160.000
        $this->assertSame(160000.0, (float) $wo->fresh()->total_cost);

        // Jurnal reclass berimbang, Dr Persediaan Barang Jadi 160.000
        $details = JournalDetail::whereHas('journalEntry', fn ($q) => $q->where('reference_type', 'work_order')->where('reference_id', $wo->id))->get();
        $this->assertEquals($details->sum('debit'), $details->sum('credit'));
        $fg = Account::where('code', '1410')->first();
        $this->assertEquals(160000.0, (float) $details->where('account_id', $fg->id)->sum('debit'));
    }

    // ===== Aset Tetap =====

    public function test_depreciation_posts_monthly_and_does_not_double(): void
    {
        $asset = \App\Models\FixedAsset::create([
            'code' => 'AST-001',
            'name' => 'Laptop',
            'acquired_at' => now()->subMonths(1)->startOfMonth(),
            'cost' => 12000000,
            'salvage_value' => 0,
            'useful_life_months' => 12,
        ]);

        $service = app(DepreciationService::class);
        $posted = $service->postCurrentMonth(now()->format('Y-m'));

        $this->assertContains('AST-001', $posted);
        $this->assertSame(1000000.0, $asset->accumulatedDepreciation()); // 12jt / 12

        // Posting ulang → tidak ada tambahan
        $posted2 = $service->postCurrentMonth(now()->format('Y-m'));
        $this->assertEmpty($posted2);
        $this->assertSame(1000000.0, $asset->fresh()->accumulatedDepreciation());

        // Jurnal berimbang
        $details = JournalDetail::whereHas('journalEntry', fn ($q) => $q->where('reference_type', 'asset_depreciation'))->get();
        $this->assertEquals(1000000.0, (float) $details->sum('debit'));
        $this->assertEquals($details->sum('debit'), $details->sum('credit'));
    }

    // ===== CRM =====

    public function test_lead_conversion_creates_customer(): void
    {
        $lead = Lead::create([
            'name' => 'Pak Budi',
            'company' => 'CV Maju Bersama',
            'phone' => '08123456789',
            'status' => LeadStatus::Quoted->value,
            'estimated_value' => 5000000,
        ]);

        $customer = app(LeadService::class)->convertToCustomer($lead->fresh());

        $this->assertSame('CV Maju Bersama', $customer->name);
        $this->assertSame(LeadStatus::Won, $lead->fresh()->status);
        $this->assertSame($customer->id, $lead->fresh()->customer_id);
    }

    // ===== Kas Kecil =====

    public function test_petty_cash_topup_and_spend(): void
    {
        $service = app(PettyCashService::class);
        $bank = Account::where('code', '1200')->first();
        $beban = Account::where('code', '5500')->first();

        $service->topUp(1000000, now(), $bank, 'Top-up awal');
        $this->assertSame(1000000.0, $service->balance());

        $service->spend(250000, now(), $beban, 'Beli alat tulis');
        $this->assertSame(750000.0, $service->balance());

        // Semua jurnal kas kecil berimbang
        $details = JournalDetail::whereHas('journalEntry', fn ($q) => $q->where('reference_type', 'petty_cash'))->get();
        $this->assertEquals($details->sum('debit'), $details->sum('credit'));

        // Pengeluaran melebihi saldo ditolak
        $this->expectException(\RuntimeException::class);
        $service->spend(999999999, now(), $beban, 'Borong kantor');
    }

    // ===== Payroll =====

    public function test_payroll_generate_and_post(): void
    {
        $employee = Employee::create([
            'employee_code' => 'EMP-1',
            'name' => 'Karyawan Test',
            'base_salary' => 5000000,
            'join_date' => now()->subYear(),
        ]);

        SalaryComponent::create(['employee_id' => $employee->id, 'type' => 'allowance', 'name' => 'Transport', 'amount' => 500000]);
        SalaryComponent::create(['employee_id' => $employee->id, 'type' => 'deduction', 'name' => 'Koperasi', 'amount' => 200000]);

        $payroll = app(PayrollService::class)->generate(now()->format('Y-m'), false, 'Payroll test');

        $item = $payroll->items->first();
        $this->assertSame(5000000.0, (float) $item->base_salary);
        $this->assertSame(500000.0, (float) $item->allowances);
        $this->assertSame(200000.0, (float) $item->deductions);
        $this->assertSame(5300000.0, (float) $item->net); // 5jt + 500rb - 200rb

        // Gaji kotor = 5.500.000, potongan = 200.000, net = 5.300.000
        $this->assertSame(5500000.0, (float) $payroll->total_gross);
        $this->assertSame(200000.0, (float) $payroll->total_deduction);
        $this->assertSame(5300000.0, (float) $payroll->total_net);

        $bank = Account::where('code', '1200')->first();
        app(PayrollService::class)->post($payroll->fresh(), $bank);

        $this->assertSame(PayrollStatus::Posted, $payroll->fresh()->status);

        // Jurnal: Dr Beban Gaji 5.500.000 / Cr Bank 5.300.000 / Cr Utang Gaji 200.000
        $details = JournalDetail::whereHas('journalEntry', fn ($q) => $q->where('reference_type', 'payroll')->where('reference_id', $payroll->id))->get();
        $this->assertEquals(5500000.0, (float) $details->sum('debit'));
        $this->assertEquals(5500000.0, (float) $details->sum('credit'));

        // Double post ditolak
        $this->expectException(\RuntimeException::class);
        app(PayrollService::class)->post($payroll->fresh(), $bank);
    }
}
