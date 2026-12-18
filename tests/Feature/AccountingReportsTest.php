<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Services\Reports\AccountingReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountingReportsTest extends TestCase
{
    use RefreshDatabase;

    protected function runFullCycle(): void
    {
        $this->seed([
            \Database\Seeders\RolesAndPermissionsSeeder::class,
            \Database\Seeders\SettingsSeeder::class,
            \Database\Seeders\ChartOfAccountsSeeder::class,
        ]);

        $warehouse = \App\Models\Warehouse::create(['code' => 'WH', 'name' => 'Gudang Test']);
        $unit = \App\Models\Unit::create(['code' => 'PCS', 'name' => 'Pieces']);
        $product = \App\Models\Product::create([
            'sku' => 'SKU-1',
            'name' => 'Produk Test',
            'unit_id' => $unit->id,
            'purchase_price' => 10000,
            'sale_price' => 15000,
        ]);
        $supplier = \App\Models\Supplier::create(['code' => 'SUP', 'name' => 'Pemasok']);
        $customer = \App\Models\Customer::create(['code' => 'CUS', 'name' => 'Pelanggan']);

        // PO 100 × 10.000 + PPN 11%
        $po = \App\Models\PurchaseOrder::create([
            'supplier_id' => $supplier->id,
            'warehouse_id' => $warehouse->id,
            'order_date' => now(),
        ]);
        \App\Models\PurchaseOrderItem::create([
            'purchase_order_id' => $po->id,
            'product_id' => $product->id,
            'qty' => 100,
            'unit_price' => 10000,
        ]);
        $poService = app(\App\Services\Purchasing\PurchaseOrderService::class);
        $poService->recalcItemSubtotals($po);
        $poService->recalcTotals($po->fresh(), 11);
        $poService->confirm($po->fresh());
        $poService->receive($po->fresh());

        // SO 40 × 15.000 + PPN 11% → kirim → invoice → bayar
        $so = \App\Models\SalesOrder::create([
            'customer_id' => $customer->id,
            'warehouse_id' => $warehouse->id,
            'order_date' => now(),
        ]);
        \App\Models\SalesOrderItem::create([
            'sales_order_id' => $so->id,
            'product_id' => $product->id,
            'qty' => 40,
            'unit_price' => 15000,
        ]);
        $soService = app(\App\Services\Sales\SalesOrderService::class);
        $soService->recalcItemSubtotals($so);
        $soService->recalcTotals($so->fresh(), 11);
        $soService->confirm($so->fresh());
        $soService->deliver($so->fresh());
        $invoice = $soService->createInvoice($so->fresh());

        $bank = Account::where('code', '1200')->first();
        app(\App\Services\PaymentService::class)->receiveInvoicePayment($invoice->fresh(), $bank, 666000.0, now());
    }

    public function test_trial_balance_is_balanced(): void
    {
        $this->runFullCycle();

        $data = app(AccountingReportService::class)->trialBalance();

        $this->assertEquals($data['total_debit'], $data['total_credit']);
        $this->assertTrue($data['total_debit'] > 0);
    }

    public function test_profit_loss_matches_expected_values(): void
    {
        $this->runFullCycle();

        $data = app(AccountingReportService::class)->profitLoss();

        // Penjualan 600.000, HPP 400.000 → laba 200.000
        $this->assertEquals(600000.0, $data['total_revenue']);
        $this->assertEquals(400000.0, $data['total_expense']);
        $this->assertEquals(200000.0, $data['profit']);
    }

    public function test_balance_sheet_equation_holds(): void
    {
        $this->runFullCycle();

        $data = app(AccountingReportService::class)->balanceSheet();

        // Aset: Persediaan 600.000 + PPN Masukan 110.000 + Bank 666.000 = 1.376.000
        $this->assertEquals(1376000.0, $data['total_assets']);
        // Kewajiban: Utang 1.110.000 + Utang PPN 66.000 = 1.176.000
        $this->assertEquals(1176000.0, $data['total_liabilities']);
        // Laba berjalan 200.000
        $this->assertEquals(200000.0, $data['net_profit']);
        $this->assertEquals(
            $data['total_assets'],
            $data['total_liabilities_and_equity'],
        );
    }

    public function test_ledger_shows_running_balance(): void
    {
        $this->runFullCycle();

        $inventory = Account::where('code', '1400')->first();
        $data = app(AccountingReportService::class)->ledger($inventory);

        $this->assertCount(2, $data['rows']);
        $this->assertEquals(1000000.0, $data['total_debit']);
        $this->assertEquals(400000.0, $data['total_credit']);
        $this->assertEquals(600000.0, $data['closing']);
    }
}
