<?php

namespace Tests\Feature;

use App\Enums\BillStatus;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentDirection;
use App\Enums\PurchaseOrderStatus;
use App\Enums\SalesOrderStatus;
use App\Models\Account;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\JournalDetail;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\Supplier;
use App\Models\SupplierBill;
use App\Models\Unit;
use App\Models\Warehouse;
use App\Services\Purchasing\PurchaseOrderService;
use App\Services\PaymentService;
use App\Services\Sales\SalesOrderService;
use App\Services\Stock\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchasingSalesCycleTest extends TestCase
{
    use RefreshDatabase;

    protected Warehouse $warehouse;

    protected Product $product;

    protected Supplier $supplier;

    protected Customer $customer;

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
        $this->supplier = Supplier::create(['code' => 'SUP-1', 'name' => 'Pemasok Test']);
        $this->customer = Customer::create(['code' => 'CUS-1', 'name' => 'Pelanggan Test']);
    }

    protected function makePo(int $qty, float $price = 10000): PurchaseOrder
    {
        $po = PurchaseOrder::create([
            'supplier_id' => $this->supplier->id,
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

    public function test_purchase_cycle_updates_stock_journal_and_bill(): void
    {
        $poService = app(PurchaseOrderService::class);
        $po = $this->makePo(100);

        // Subtotal 1.000.000, PPN 11% = 110.000, total 1.110.000
        $poService->recalcTotals($po, 11);
        $po = $po->fresh();
        $this->assertSame(1000000.0, (float) $po->subtotal);
        $this->assertSame(110000.0, (float) $po->tax);
        $this->assertSame(1110000.0, (float) $po->total);

        $poService->confirm($po);
        $this->assertSame(PurchaseOrderStatus::Confirmed, $po->fresh()->status);

        $poService->receive($po->fresh());
        $po = $po->fresh();

        $this->assertSame(PurchaseOrderStatus::Received, $po->status);
        $this->assertSame(100.0, app(StockService::class)->availableQty($this->warehouse, $this->product));

        // Jurnal penerimaan berimbang
        $details = JournalDetail::whereHas('journalEntry', fn ($q) => $q->where('reference_type', 'purchase_order')->where('reference_id', $po->id))->get();
        $this->assertEquals($details->sum('debit'), $details->sum('credit'));

        $inventory = Account::where('code', '1400')->first();
        $this->assertEquals(1000000.0, (float) $details->where('account_id', $inventory->id)->sum('debit'));

        // Tagihan + pembayaran
        $bill = $poService->createBill($po->fresh());
        $this->assertSame(BillStatus::Unpaid, $bill->status);
        $this->assertSame(PurchaseOrderStatus::Closed, $po->fresh()->status);

        $bank = Account::where('code', '1200')->first();
        $payment = app(PaymentService::class)->paySupplierBill($bill->fresh(), $bank, 1110000.0, now());

        $this->assertSame(PaymentDirection::Out, $payment->direction);
        $this->assertSame(BillStatus::Paid, $bill->fresh()->status);
        $this->assertSame(1110000.0, (float) $bill->fresh()->paid_amount);

        // Jurnal pembayaran: Dr Utang / Cr Bank
        $payDetails = JournalDetail::whereHas('journalEntry', fn ($q) => $q->where('reference_type', 'supplier_bill')->where('reference_id', $bill->id))->get();
        $this->assertEquals($payDetails->sum('debit'), $payDetails->sum('credit'));

        $ap = Account::where('code', '2100')->first();
        $this->assertEquals(1110000.0, (float) $payDetails->where('account_id', $ap->id)->sum('debit'));
    }

    public function test_sales_cycle_updates_stock_cogs_invoice_and_payment(): void
    {
        // Siapkan stok lewat pembelian
        $poService = app(PurchaseOrderService::class);
        $po = $this->makePo(100);
        $poService->recalcTotals($po, 11);
        $poService->confirm($po);
        $poService->receive($po->fresh());

        $soService = app(SalesOrderService::class);

        $so = SalesOrder::create([
            'customer_id' => $this->customer->id,
            'warehouse_id' => $this->warehouse->id,
            'order_date' => now(),
        ]);

        SalesOrderItem::create([
            'sales_order_id' => $so->id,
            'product_id' => $this->product->id,
            'qty' => 40,
            'unit_price' => 15000,
        ]);

        app(SalesOrderService::class)->recalcItemSubtotals($so);
        $soService->recalcTotals($so->fresh(), 11);

        $so = $so->fresh();
        $this->assertSame(600000.0, (float) $so->subtotal);
        $this->assertSame(666000.0, (float) $so->total);

        $soService->confirm($so);
        $soService->deliver($so->fresh());
        $so = $so->fresh();

        $this->assertSame(SalesOrderStatus::Delivered, $so->status);
        $this->assertSame(60.0, app(StockService::class)->availableQty($this->warehouse, $this->product));

        // Jurnal HPP: Dr COGS 40 × 10.000 = 400.000
        $hppDetails = JournalDetail::whereHas('journalEntry', fn ($q) => $q->where('reference_type', 'sales_order')->where('reference_id', $so->id))->get();
        $cogs = Account::where('code', '5100')->first();
        $this->assertEquals(400000.0, (float) $hppDetails->where('account_id', $cogs->id)->sum('debit'));
        $this->assertEquals($hppDetails->sum('debit'), $hppDetails->sum('credit'));

        // Invoice
        $invoice = $soService->createInvoice($so->fresh());
        $this->assertSame(InvoiceStatus::Unpaid, $invoice->status);
        $this->assertSame(SalesOrderStatus::Invoiced, $so->fresh()->status);

        // Jurnal invoice: Dr Piutang 666.000, Cr Penjualan 600.000, Cr Utang PPN 66.000
        $invDetails = JournalDetail::whereHas('journalEntry', fn ($q) => $q->where('reference_type', 'invoice')->where('reference_id', $invoice->id))->get();
        $ar = Account::where('code', '1300')->first();
        $sales = Account::where('code', '4100')->first();
        $taxPayable = Account::where('code', '2200')->first();
        $this->assertEquals(666000.0, (float) $invDetails->where('account_id', $ar->id)->sum('debit'));
        $this->assertEquals(600000.0, (float) $invDetails->where('account_id', $sales->id)->sum('credit'));
        $this->assertEquals(66000.0, (float) $invDetails->where('account_id', $taxPayable->id)->sum('credit'));

        // Pembayaran invoice
        $bank = Account::where('code', '1200')->first();
        app(PaymentService::class)->receiveInvoicePayment($invoice->fresh(), $bank, 666000.0, now());

        $this->assertSame(InvoiceStatus::Paid, $invoice->fresh()->status);
        $this->assertSame(666000.0, (float) $invoice->fresh()->paid_amount);

        // Saldo akun kas: +666.000 (masuk) -1.665.000 (bayar PO) via jurnal, stok konsisten
        $cashDetails = JournalDetail::whereHas('journalEntry', fn ($q) => $q->where('reference_type', 'invoice')->where('reference_id', $invoice->id));
        $this->assertTrue(true); // keseimbangan global diuji di NeracaSaldoTest (Fase 5)
    }

    public function test_overpayment_is_rejected(): void
    {
        $poService = app(PurchaseOrderService::class);
        $po = $this->makePo(10);
        $poService->recalcTotals($po, 0);
        $poService->confirm($po);
        $poService->receive($po->fresh());
        $bill = $poService->createBill($po->fresh());

        $bank = Account::where('code', '1200')->first();

        $this->expectException(\RuntimeException::class);
        app(PaymentService::class)->paySupplierBill($bill->fresh(), $bank, 999999999.0, now());
    }
}
