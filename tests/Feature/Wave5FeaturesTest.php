<?php

namespace Tests\Feature;

use App\Enums\PurchaseRequestStatus;
use App\Models\Account;
use App\Models\Bom;
use App\Models\BomItem;
use App\Models\Customer;
use App\Models\JournalDetail;
use App\Models\Project;
use App\Models\ProjectMilestone;
use App\Models\Setting;
use App\Models\Unit;
use App\Models\Warehouse;
use App\Services\Manufacturing\MrpService;
use App\Services\Manufacturing\WorkOrderService;
use App\Services\Projects\ProjectService;
use App\Services\Stock\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Wave5FeaturesTest extends TestCase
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

    protected function product(string $sku, float $price = 10000): \App\Models\Product
    {
        return \App\Models\Product::create([
            'sku' => $sku,
            'name' => 'Produk ' . $sku,
            'unit_id' => Unit::firstOrCreate(['code' => 'PCS', 'name' => 'Pieces'])->id,
            'purchase_price' => $price,
        ]);
    }

    // ===== MRP =====

    public function test_mrp_calculates_net_requirements(): void
    {
        $stock = app(StockService::class);
        $fg = $this->product('FG-1');
        $komponen = $this->product('KOMP-1', 5000);

        // SO minta 10 FG; stok FG 3
        $stock->receive($this->warehouse, $fg, 3);
        // Komponen tersedia 12 (butuh 10×2=20 → kurang 8)
        $stock->receive($this->warehouse, $komponen, 12);

        $bom = Bom::create(['product_id' => $fg->id, 'name' => 'Resep']);
        BomItem::create(['bom_id' => $bom->id, 'product_id' => $komponen->id, 'qty' => 2]);

        $customer = Customer::create(['code' => 'CUS', 'name' => 'Pelanggan']);
        $so = \App\Models\SalesOrder::create([
            'customer_id' => $customer->id,
            'warehouse_id' => $this->warehouse->id,
            'order_date' => now(),
            'status' => 'confirmed',
        ]);
        \App\Models\SalesOrderItem::create([
            'sales_order_id' => $so->id,
            'product_id' => $fg->id,
            'qty' => 10,
            'unit_price' => 20000,
        ]);

        $result = app(MrpService::class)->calculateForSalesOrder($so->fresh());

        // FG butuh 7
        $this->assertSame(7.0, $result['fg_needs'][0]->needed_qty);

        // Komponen kurang 8 (butuh 20, ada 12)
        $component = $result['component_needs']->firstWhere('product.id', $komponen->id);
        $this->assertNotNull($component);
        $this->assertSame(20.0, $component->required);
        $this->assertSame(8.0, $component->shortage);

        // Buat WO dari kebutuhan FG
        $wo = app(MrpService::class)->createWorkOrder($bom, $this->warehouse, 7.0);
        $this->assertSame(7.0, (float) $wo->qty);

        // Buat PR dari kekurangan komponen
        $request = app(MrpService::class)->createPurchaseRequest($result['component_needs'], $this->warehouse);
        $this->assertSame(PurchaseRequestStatus::Draft, $request->status);
        $this->assertSame(8.0, (float) $request->items[0]->qty);
    }

    // ===== QC =====

    public function test_qc_gate_blocks_work_order_when_required(): void
    {
        Setting::set('require_qc_before_wo', '1');

        $fg = $this->product('FG-QC');
        $komponen = $this->product('KOMP-QC');

        $stock = app(StockService::class);
        $stock->receive($this->warehouse, $komponen, 100);

        $bom = Bom::create(['product_id' => $fg->id, 'name' => 'Resep QC']);
        BomItem::create(['bom_id' => $bom->id, 'product_id' => $komponen->id, 'qty' => 1]);

        $wo = \App\Models\WorkOrder::create([
            'bom_id' => $bom->id,
            'warehouse_id' => $this->warehouse->id,
            'qty' => 5,
            'order_date' => now(),
        ]);

        $service = app(WorkOrderService::class);

        // Tanpa QC → ditolak
        try {
            $service->complete($wo->fresh());
            $this->fail('Harusnya ditolak tanpa QC');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('QC', $e->getMessage());
        }

        // Catat QC lulus → selesai
        $wo->fresh()->qcChecks()->create([
            'product_id' => $fg->id,
            'qty_checked' => 5,
            'qty_passed' => 5,
            'qty_failed' => 0,
            'status' => 'passed',
            'inspector_id' => null,
        ]);

        $service->complete($wo->fresh());
        $this->assertSame(\App\Enums\WorkOrderStatus::Completed, $wo->fresh()->status);
    }

    // ===== Maintenance =====

    public function test_maintenance_log_posts_journal(): void
    {
        $machine = \App\Models\Machine::create([
            'code' => 'MCH-1',
            'name' => 'Mesin Press',
        ]);

        $bank = Account::where('code', '1200')->first();
        $cost = 500000;

        DB_TRAN: {
            \Illuminate\Support\Facades\DB::transaction(function () use ($machine, $bank, $cost) {
                $entry = app(\App\Services\PostingService::class)->post(
                    'Perawatan mesin MCH-1',
                    now(),
                    [
                        ['account' => Account::where('code', '5900')->first(), 'debit' => $cost],
                        ['account' => $bank, 'credit' => $cost],
                    ],
                    'maintenance',
                    $machine->id,
                );

                $machine->maintenanceLogs()->create([
                    'type' => 'preventive',
                    'log_date' => now(),
                    'cost' => $cost,
                    'next_due_date' => now()->addDays(7),
                    'description' => 'Ganti oli',
                    'journal_entry_id' => $entry->id,
                ]);

                $machine->update(['last_maintained_at' => now(), 'status' => 'active']);
            });
        }

        $this->assertSame(1, $machine->maintenanceLogs()->count());
        $this->assertSame(500000.0, (float) $machine->maintenanceLogs()->first()->cost);
        $this->assertNotNull($machine->maintenanceLogs()->first()->journal_entry_id);

        // Jurnal berimbang
        $details = JournalDetail::whereHas('journalEntry', fn ($q) => $q->where('reference_type', 'maintenance')->where('reference_id', $machine->id))->get();
        $this->assertEquals($details->sum('debit'), $details->sum('credit'));
    }

    // ===== Proyek =====

    public function test_project_milestone_invoicing_and_budget(): void
    {
        $customer = Customer::create(['code' => 'CUS-PRJ', 'name' => 'Pelanggan Proyek']);
        $project = Project::create([
            'name' => 'Renovasi Gudang',
            'customer_id' => $customer->id,
            'budget' => 100000000,
            'status' => 'active',
        ]);

        $m1 = ProjectMilestone::create(['project_id' => $project->id, 'name' => 'Tahap 1', 'value' => 50000000, 'percentage' => 50]);
        ProjectMilestone::create(['project_id' => $project->id, 'name' => 'Tahap 2', 'value' => 50000000, 'percentage' => 100]);

        // Biaya realisasi 30jt via jurnal
        $bank = Account::where('code', '1200')->first();
        $beban = Account::where('code', '5500')->first();

        app(\App\Services\PostingService::class)->post('Biaya proyek', now(), [
            ['account' => $beban, 'debit' => 30000000],
            ['account' => $bank, 'credit' => 30000000],
        ]);
        $project->expenses()->create([
            'expense_account_id' => $beban->id,
            'amount' => 30000000,
            'expense_date' => now(),
            'description' => 'Material',
        ]);

        // Invoice milestone 1
        $invoice = app(ProjectService::class)->invoiceMilestone($m1->fresh());

        $this->assertSame(50000000.0, (float) $invoice->total);
        $this->assertNotNull($m1->fresh()->invoice_id);
        $this->assertSame($invoice->id, $m1->fresh()->invoice_id);

        // Double invoice ditolak
        try {
            app(ProjectService::class)->invoiceMilestone($m1->fresh());
            $this->fail('Harusnya ditolak');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('sudah diinvois', $e->getMessage());
        }

        // Laporan anggaran
        $report = app(ProjectService::class)->budgetReport($project->fresh());
        $this->assertSame(100000000.0, $report['budget']);
        $this->assertSame(100000000.0, $report['contract_value']);
        $this->assertSame(50000000.0, $report['invoiced']);
        $this->assertSame(30000000.0, $report['expenses']);
        $this->assertSame(70000000.0, $report['remaining_budget']);
    }
}
