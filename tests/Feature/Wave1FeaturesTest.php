<?php

namespace Tests\Feature;

use App\Enums\PurchaseOrderStatus;
use App\Enums\ReturnStatus;
use App\Models\Account;
use App\Models\JournalDetail;
use App\Models\Product;
use App\Models\ProductUom;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseReturn;
use App\Models\PurchaseReturnItem;
use App\Models\SalesOrder;
use App\Models\SalesReturn;
use App\Models\SalesReturnItem;
use App\Models\SupplierBill;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Purchasing\PurchaseOrderService;
use App\Services\Purchasing\PurchaseReturnService;
use App\Services\Sales\SalesOrderService;
use App\Services\Sales\SalesReturnService;
use App\Services\Stock\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class Wave1FeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected Warehouse $warehouse;

    protected Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            \Database\Seeders\RolesAndPermissionsSeeder::class,
            \Database\Seeders\SettingsSeeder::class,
            \Database\Seeders\ChartOfAccountsSeeder::class,
        ]);

        $this->warehouse = Warehouse::create(['code' => 'WH', 'name' => 'Gudang Test']);
        $this->product = Product::create([
            'sku' => 'SKU-1',
            'name' => 'Produk Test',
            'unit_id' => Unit::create(['code' => 'PCS', 'name' => 'Pieces'])->id,
            'purchase_price' => 10000,
            'sale_price' => 15000,
        ]);
    }

    // ===== Multi-UOM =====

    public function test_multi_uom_conversion_in_purchase_receive(): void
    {
        // 1 LUSIN = 12 PCS
        $lusin = Unit::create(['code' => 'LUSIN', 'name' => 'Lusin']);
        ProductUom::create(['product_id' => $this->product->id, 'unit_id' => $lusin->id, 'factor' => 12]);

        $po = PurchaseOrder::create([
            'supplier_id' => $this->supplier()->id,
            'warehouse_id' => $this->warehouse->id,
            'order_date' => now(),
        ]);

        // 5 LUSIN @ Rp 120.000/LUSIN (= 10.000/PCS) → 60 PCS masuk
        PurchaseOrderItem::create([
            'purchase_order_id' => $po->id,
            'product_id' => $this->product->id,
            'uom_id' => $lusin->id,
            'factor' => 12,
            'qty' => 5,
            'unit_price' => 120000,
        ]);

        $service = app(PurchaseOrderService::class);
        $service->recalcItemSubtotals($po);
        $service->recalcTotals($po->fresh(), 0);
        $service->confirm($po->fresh());
        $service->receive($po->fresh());

        $this->assertSame(60.0, app(StockService::class)->availableQty($this->warehouse, $this->product));

        // Harga per unit dasar = 120.000 / 12 = 10.000 → persediaan Rp 600.000
        $details = JournalDetail::whereHas('journalEntry', fn ($q) => $q->where('reference_type', 'purchase_order')->where('reference_id', $po->id))->get();
        $inventory = Account::where('code', '1400')->first();
        $this->assertEquals(600000.0, (float) $details->where('account_id', $inventory->id)->sum('debit'));
    }

    // ===== Retur Pembelian =====

    public function test_purchase_return_cycle(): void
    {
        $stockService = app(StockService::class);
        $poService = app(PurchaseOrderService::class);

        // Terima 100 PCS
        $po = $this->createPo(100);
        $poService->confirm($po);
        $poService->receive($po->fresh());
        $this->assertSame(100.0, $stockService->availableQty($this->warehouse, $this->product));

        // Retur 10 PCS @ 10.000
        $return = PurchaseReturn::create([
            'purchase_order_id' => $po->id,
            'supplier_id' => $this->supplier()->id,
            'warehouse_id' => $this->warehouse->id,
            'return_date' => now(),
            'reason' => 'Barang cacat',
        ]);

        PurchaseReturnItem::create([
            'purchase_return_id' => $return->id,
            'product_id' => $this->product->id,
            'qty' => 10,
            'unit_price' => 10000,
        ]);

        app(PurchaseReturnService::class)->recalcTotals($return->fresh(), 0);
        app(PurchaseReturnService::class)->confirm($return->fresh());

        $this->assertSame(90.0, $stockService->availableQty($this->warehouse, $this->product));
        $this->assertSame(ReturnStatus::Confirmed, $return->fresh()->status);

        // Jurnal retur: Dr Utang 100.000 / Cr Persediaan 100.000 — berimbang
        $details = JournalDetail::whereHas('journalEntry', fn ($q) => $q->where('reference_type', 'purchase_return')->where('reference_id', $return->id))->get();
        $this->assertEquals($details->sum('debit'), $details->sum('credit'));
        $ap = Account::where('code', '2100')->first();
        $this->assertEquals(100000.0, (float) $details->where('account_id', $ap->id)->sum('debit'));
    }

    // ===== Retur Penjualan =====

    public function test_sales_return_cycle(): void
    {
        $poService = app(PurchaseOrderService::class);
        $po = $this->createPo(100);
        $poService->confirm($po);
        $poService->receive($po->fresh());

        $soService = app(SalesOrderService::class);
        $so = SalesOrder::create([
            'customer_id' => $this->customer()->id,
            'warehouse_id' => $this->warehouse->id,
            'order_date' => now(),
        ]);
        \App\Models\SalesOrderItem::create([
            'sales_order_id' => $so->id,
            'product_id' => $this->product->id,
            'qty' => 40,
            'unit_price' => 15000,
        ]);
        $soService->recalcItemSubtotals($so);
        $soService->recalcTotals($so->fresh(), 0);
        $soService->confirm($so->fresh());
        $soService->deliver($so->fresh());

        // Retur 5 PCS @ 15.000
        $return = SalesReturn::create([
            'sales_order_id' => $so->id,
            'customer_id' => $this->customer()->id,
            'warehouse_id' => $this->warehouse->id,
            'return_date' => now(),
        ]);

        SalesReturnItem::create([
            'sales_return_id' => $return->id,
            'product_id' => $this->product->id,
            'qty' => 5,
            'unit_price' => 15000,
        ]);

        app(SalesReturnService::class)->recalcTotals($return->fresh(), 0);
        app(SalesReturnService::class)->confirm($return->fresh());

        // 100 - 40 + 5 = 65
        $this->assertSame(65.0, app(StockService::class)->availableQty($this->warehouse, $this->product));

        // Semua jurnal retur berimbang (kontra penjualan 75.000 + reclass persediaan 50.000)
        $details = JournalDetail::whereHas('journalEntry', fn ($q) => $q->where('reference_type', 'sales_return')->where('reference_id', $return->id))->get();
        $this->assertEquals($details->sum('debit'), $details->sum('credit'));
        $this->assertEquals(125000.0, (float) $details->sum('debit'));
    }

    // ===== Approval Berjenjang =====

    public function test_approval_gate_blocks_low_limit_user(): void
    {
        $user = User::create([
            'name' => 'Purchasing Limit',
            'email' => 'limit@frp.local',
            'password' => 'password',
            'approval_limit' => 1000000,
        ]);
        $user->assignRole('Purchasing');

        $this->actingAs($user);

        $poService = app(PurchaseOrderService::class);
        $po = $this->createPo(100); // total 1.110.000 dengan PPN
        $poService->recalcTotals($po->fresh(), 11);

        $this->expectException(RuntimeException::class);
        $poService->confirm($po->fresh());
    }

    public function test_super_admin_bypasses_approval_limit(): void
    {
        $user = User::create([
            'name' => 'Boss',
            'email' => 'boss@frp.local',
            'password' => 'password',
            'approval_limit' => 1,
        ]);
        $user->assignRole('Super Admin');

        $this->actingAs($user);

        $poService = app(PurchaseOrderService::class);
        $po = $this->createPo(100);
        $poService->recalcTotals($po->fresh(), 11);
        $poService->confirm($po->fresh());

        $this->assertSame(PurchaseOrderStatus::Confirmed, $po->fresh()->status);
    }

    // ===== Audit Trail =====

    public function test_document_activity_is_logged(): void
    {
        $poService = app(PurchaseOrderService::class);
        $po = $this->createPo(10);
        $poService->recalcTotals($po->fresh(), 0);
        $poService->confirm($po->fresh());

        $activities = $po->fresh()->documentActivities;
        $this->assertGreaterThanOrEqual(1, $activities->count());
        $this->assertTrue($activities->contains('event', 'status_changed'));
    }

    // ===== PDF =====

    public function test_pdf_render_for_documents(): void
    {
        $poService = app(PurchaseOrderService::class);
        $po = $this->createPo(10);
        $poService->recalcTotals($po->fresh(), 11);
        $poService->confirm($po->fresh());
        $poService->receive($po->fresh());
        $bill = $poService->createBill($po->fresh());

        $soService = app(SalesOrderService::class);
        $so = SalesOrder::create([
            'customer_id' => $this->customer()->id,
            'warehouse_id' => $this->warehouse->id,
            'order_date' => now(),
        ]);
        \App\Models\SalesOrderItem::create([
            'sales_order_id' => $so->id,
            'product_id' => $this->product->id,
            'qty' => 5,
            'unit_price' => 15000,
        ]);
        $soService->recalcItemSubtotals($so);
        $soService->recalcTotals($so->fresh(), 11);
        $soService->confirm($so->fresh());
        $soService->deliver($so->fresh());
        $invoice = $soService->createInvoice($so->fresh());

        $bank = Account::where('code', '1200')->first();
        $payment = app(\App\Services\PaymentService::class)->paySupplierBill($bill->fresh(), $bank, (float) $bill->total, now());

        $pdf = app(\App\Services\PdfService::class);

        foreach ([
            'po' => $po->id,
            'so' => $so->id,
            'invoice' => $invoice->id,
            'bill' => $bill->id,
            'receipt' => $payment->id,
        ] as $type => $id) {
            $output = null;
            $request = \Illuminate\Http\Request::create("/pdf/{$type}/{$id}");

            // Render langsung lewat service untuk cek binary
            $reflection = new \ReflectionClass($pdf);
            $content = $pdf->render('pdf.' . match ($type) {
                'po' => 'purchase-order',
                'so' => 'sales-order',
                'invoice' => 'invoice',
                'bill' => 'supplier-bill',
                'receipt' => 'payment-receipt',
            }, [
                'document' => match ($type) {
                    'po' => PurchaseOrder::with(['supplier', 'warehouse', 'items.product.unit', 'items.uom'])->find($id),
                    'so' => SalesOrder::with(['customer', 'warehouse', 'items.product.unit', 'items.uom'])->find($id),
                    'invoice' => Invoice::with(['customer', 'salesOrder', 'salesOrder.items'])->find($id),
                    'bill' => SupplierBill::with(['supplier', 'purchaseOrder'])->find($id),
                    'receipt' => Payment::with(['account'])->find($id),
                },
                'title' => 'TEST',
                'statusLabel' => 'TEST',
            ]);

            $this->assertGreaterThan(1000, strlen($content), "PDF {$type} terlalu kecil");
            $this->assertEquals('%PDF', substr($content, 0, 4), "PDF {$type} tidak valid");
        }
    }

    // ===== Helpers =====

    protected function supplier(): \App\Models\Supplier
    {
        return \App\Models\Supplier::firstOrCreate(['code' => 'SUP-1'], ['name' => 'Pemasok Test']);
    }

    protected function customer(): \App\Models\Customer
    {
        return \App\Models\Customer::firstOrCreate(['code' => 'CUS-1'], ['name' => 'Pelanggan Test']);
    }

    protected function createPo(int $qty, float $price = 10000): PurchaseOrder
    {
        $po = PurchaseOrder::create([
            'supplier_id' => $this->supplier()->id,
            'warehouse_id' => $this->warehouse->id,
            'order_date' => now(),
        ]);

        PurchaseOrderItem::create([
            'purchase_order_id' => $po->id,
            'product_id' => $this->product->id,
            'qty' => $qty,
            'unit_price' => $price,
        ]);

        app(PurchaseOrderService::class)->recalcItemSubtotals($po);

        return $po->fresh();
    }
}
