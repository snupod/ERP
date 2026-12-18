<?php

namespace Tests\Feature;

use App\Enums\PickingStatus;
use App\Enums\PurchaseRequestStatus;
use App\Enums\RfqStatus;
use App\Models\Customer;
use App\Models\LocationStock;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestItem;
use App\Models\PurchaseRequest as PurchaseRequestModel;
use App\Models\Rfq;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Models\WarehouseLocation;
use App\Services\Purchasing\PurchaseRequestService;
use App\Services\Purchasing\RfqService;
use App\Services\SCM\ReorderService;
use App\Services\WMS\PickingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Wave4FeaturesTest extends TestCase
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
            'unit_id' => \App\Models\Unit::firstOrCreate(['code' => 'PCS', 'name' => 'Pieces'])->id,
            'purchase_price' => $price,
            'sale_price' => $price * 1.5,
            'min_stock' => 10,
        ]);
    }

    // ===== PR → RFQ → PO =====

    public function test_pr_rfq_po_chain(): void
    {
        $p1 = $this->product('PRD-1');
        $p2 = $this->product('PRD-2');
        $supplierA = Supplier::create(['code' => 'SUP-A', 'name' => 'Pemasok A', 'lead_time_days' => 3]);
        $supplierB = Supplier::create(['code' => 'SUP-B', 'name' => 'Pemasok B', 'lead_time_days' => 7]);

        // 1. PR
        $request = PurchaseRequest::create(['request_date' => now(), 'reason' => 'Stok menipis']);
        PurchaseRequestItem::create(['purchase_request_id' => $request->id, 'product_id' => $p1->id, 'qty' => 50]);
        PurchaseRequestItem::create(['purchase_request_id' => $request->id, 'product_id' => $p2->id, 'qty' => 20]);

        app(PurchaseRequestService::class)->approve($request->fresh()->update(['status' => 'submitted']) ? $request->fresh() : $request->fresh());
        $this->assertSame(PurchaseRequestStatus::Approved, $request->fresh()->status);

        $rfqService = app(RfqService::class);

        // 2. RFQ ke 2 pemasok
        $rfqA = $rfqService->createFromRequest($request->fresh(), $supplierA->id);
        $rfqB = $rfqService->createFromRequest($request->fresh(), $supplierB->id);
        $this->assertSame(RfqStatus::Sent, $rfqA->status);

        // 3. Catat penawaran: A lebih murah
        $rfqService->recordQuote($rfqA, [
            $rfqA->items[0]->id => 9000,
            $rfqA->items[1]->id => 8000,
        ]);
        $rfqService->recordQuote($rfqB, [
            $rfqB->items[0]->id => 11000,
            $rfqB->items[1]->id => 9500,
        ]);
        $this->assertSame(RfqStatus::Quoted, $rfqA->fresh()->status);
        $this->assertSame(610000.0, $rfqA->fresh()->quotedTotal()); // 50×9000 + 20×8000

        // 4. RFQ A menang → PO dibuat, RFQ B kalah, PR converted
        $po = $rfqService->markWonAndCreatePo($rfqA->fresh(), $this->warehouse->id);

        $this->assertSame(RfqStatus::Won, $rfqA->fresh()->status);
        $this->assertSame(RfqStatus::Lost, $rfqB->fresh()->status);
        $this->assertSame(PurchaseRequestStatus::Converted, $request->fresh()->status);
        $this->assertSame(9000.0, (float) $po->items[0]->unit_price);
        $this->assertSame(8000.0, (float) $po->items[1]->unit_price);
    }

    // ===== WMS =====

    public function test_picking_flow_with_locations(): void
    {
        $stock = app(\App\Services\Stock\StockService::class);
        $p1 = $this->product('PRD-1');
        $customer = Customer::create(['code' => 'CUS', 'name' => 'Pelanggan']);

        $location = WarehouseLocation::create(['warehouse_id' => $this->warehouse->id, 'code' => 'WH-A-01']);

        // Terima 100 dengan lokasi
        $stock->receive($this->warehouse, $p1, 100, now(), 10000, null, null, null, $location->id);
        $this->assertSame(100.0, $stock->availableQty($this->warehouse, $p1));
        $this->assertSame(100.0, app(\App\Services\Stock\StockService::class)->locationQty($location->id, $p1));

        // SO + picking (SO harus dikonfirmasi dulu — alur nyata)
        $so = \App\Models\SalesOrder::create([
            'customer_id' => $customer->id,
            'warehouse_id' => $this->warehouse->id,
            'order_date' => now(),
        ]);
        \App\Models\SalesOrderItem::create([
            'sales_order_id' => $so->id,
            'product_id' => $p1->id,
            'qty' => 30,
            'unit_price' => 15000,
        ]);

        app(\App\Services\Sales\SalesOrderService::class)->recalcItemSubtotals($so);
        app(\App\Services\Sales\SalesOrderService::class)->recalcTotals($so->fresh(), 0);
        app(\App\Services\Sales\SalesOrderService::class)->confirm($so->fresh());

        $pickingService = app(PickingService::class);
        $picking = $pickingService->createFromSalesOrder($so->fresh());
        $this->assertSame(1, $picking->items->count());

        // Pick dengan lokasi — validasi saja, stok belum berkurang
        $pickingService->markPicked($picking->fresh(), [$picking->items[0]->id => 30], [$picking->items[0]->id => $location->id]);
        $this->assertSame(PickingStatus::Picked, $picking->fresh()->status);
        $this->assertSame(100.0, $stock->availableQty($this->warehouse, $p1));
        $this->assertSame(100.0, app(\App\Services\Stock\StockService::class)->locationQty($location->id, $p1));

        // Pack + Ship → surat jalan + auto-deliver SO (stok berkurang SEKALI)
        $pickingService->markPacked($picking->fresh());
        $note = $pickingService->markShipped($picking->fresh(), 'JNE', 'JNE123');
        $this->assertSame(PickingStatus::Shipped, $picking->fresh()->status);
        $this->assertStringStartsWith('DN-', $note->code);

        // Stok berkurang sekali: 100 − 30 = 70 (tidak dobel dari picking+deliver)
        $this->assertSame(70.0, $stock->availableQty($this->warehouse, $p1));
        $this->assertSame(70.0, app(\App\Services\Stock\StockService::class)->locationQty($location->id, $p1));
        $this->assertSame(\App\Enums\SalesOrderStatus::Delivered, $so->fresh()->status);
    }

    // ===== SCM =====

    public function test_reorder_suggestions_math(): void
    {
        $stock = app(\App\Services\Stock\StockService::class);
        $p1 = $this->product('PRD-1'); // min_stock 10

        // Stok 5 (di bawah min 10). Tanpa riwayat penjualan 30 hari → daily_sales 0
        // → saran = max(min − avail, daily × 14 − avail) = max(5, -5) = 5
        $stock->receive($this->warehouse, $p1, 5);

        $suggestions = app(ReorderService::class)->suggestions();
        $row = $suggestions->firstWhere('product.id', $p1->id);

        $this->assertNotNull($row);
        $this->assertSame(5.0, $row->available);
        $this->assertSame(5.0, $row->suggested_qty);

        // Dengan riwayat penjualan 30 unit → 1/hari → saran = max(5, 14-5) = 9
        $customer = Customer::create(['code' => 'CUS', 'name' => 'Pelanggan']);
        $so = \App\Models\SalesOrder::create([
            'customer_id' => $customer->id,
            'warehouse_id' => $this->warehouse->id,
            'order_date' => now()->subDays(10),
            'status' => 'confirmed',
        ]);
        \App\Models\SalesOrderItem::create([
            'sales_order_id' => $so->id,
            'product_id' => $p1->id,
            'qty' => 30,
            'unit_price' => 15000,
        ]);

        $row2 = app(ReorderService::class)->suggestions()->firstWhere('product.id', $p1->id);
        $this->assertEqualsWithDelta(9.0, $row2->suggested_qty, 0.01);

        // Buat PR dari saran
        $request = app(ReorderService::class)->createPurchaseRequest([$p1->id => 9.0]);
        $this->assertSame(1, $request->items->count());
        $this->assertSame(9.0, (float) $request->items[0]->qty);

        // Regresi: halaman Saran Pembelian → aksi Buat PR dari seleksi
        $page = new \App\Filament\Pages\SCM\ReorderSuggestions();
        $this->assertTrue($page->rows()->isNotEmpty());
        $page->selected = [$p1->id => true];
        $page->createPr();
        $this->assertDatabaseHas('purchase_requests', ['reason' => 'Reorder otomatis']);
    }
}
