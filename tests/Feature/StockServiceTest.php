<?php

namespace Tests\Feature;

use App\Enums\OpnameStatus;
use App\Models\Account;
use App\Models\JournalDetail;
use App\Models\Product;
use App\Models\StockBalance;
use App\Models\StockOpname;
use App\Models\StockOpnameItem;
use App\Models\Warehouse;
use App\Services\DocumentNumberService;
use App\Services\PostingService;
use App\Services\Stock\StockOpnameService;
use App\Services\Stock\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class StockServiceTest extends TestCase
{
    use RefreshDatabase;

    protected StockService $service;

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

        $this->service = app(StockService::class);
        $this->warehouse = Warehouse::create(['code' => 'WH', 'name' => 'Gudang Test']);
        $this->product = Product::create([
            'sku' => 'SKU-1',
            'name' => 'Produk Test',
            'unit_id' => \App\Models\Unit::create(['code' => 'PCS', 'name' => 'Pieces'])->id,
            'purchase_price' => 10000,
            'sale_price' => 15000,
        ]);
    }

    public function test_receive_increases_stock(): void
    {
        $this->service->receive($this->warehouse, $this->product, 100, now(), 10000);

        $this->assertSame(100.0, $this->service->availableQty($this->warehouse, $this->product));
    }

    public function test_issue_decreases_stock_and_validates_availability(): void
    {
        $this->service->receive($this->warehouse, $this->product, 100);

        $this->service->issue($this->warehouse, $this->product, 30);
        $this->assertSame(70.0, $this->service->availableQty($this->warehouse, $this->product));

        $this->expectException(RuntimeException::class);
        $this->service->issue($this->warehouse, $this->product, 500);
    }

    public function test_transfer_moves_stock_between_warehouses(): void
    {
        $target = Warehouse::create(['code' => 'WH2', 'name' => 'Gudang Dua']);

        $this->service->receive($this->warehouse, $this->product, 50);
        [$out, $in] = $this->service->transfer($this->warehouse, $target, $this->product, 20);

        $this->assertSame(30.0, $this->service->availableQty($this->warehouse, $this->product));
        $this->assertSame(20.0, $this->service->availableQty($target, $this->product));
        $this->assertTrue($out->qty < 0 && $in->qty > 0);
    }

    public function test_adjustment_can_go_negative_and_positive(): void
    {
        $this->service->receive($this->warehouse, $this->product, 40);
        $this->service->adjust($this->warehouse, $this->product, -10);
        $this->assertSame(30.0, $this->service->availableQty($this->warehouse, $this->product));

        $this->service->adjust($this->warehouse, $this->product, 5);
        $this->assertSame(35.0, $this->service->availableQty($this->warehouse, $this->product));
    }

    public function test_movements_balance_with_stock_balances(): void
    {
        $this->service->receive($this->warehouse, $this->product, 100);
        $this->service->issue($this->warehouse, $this->product, 25);
        $this->service->adjust($this->warehouse, $this->product, -5);

        $movementSum = (float) DB::table('stock_movements')
            ->where('product_id', $this->product->id)
            ->where('warehouse_id', $this->warehouse->id)
            ->sum('qty');

        $balance = (float) StockBalance::where('product_id', $this->product->id)
            ->where('warehouse_id', $this->warehouse->id)
            ->value('qty');

        $this->assertEquals($balance, $movementSum);
    }
}

class PostingServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_balanced_journal_is_posted(): void
    {
        $this->seed([
            \Database\Seeders\RolesAndPermissionsSeeder::class,
            \Database\Seeders\SettingsSeeder::class,
            \Database\Seeders\ChartOfAccountsSeeder::class,
        ]);

        $posting = app(PostingService::class);

        $entry = DB::transaction(function () use ($posting) {
            return $posting->post('Tes jurnal', now(), [
                ['account' => '1100', 'debit' => 100000],
                ['account' => '4100', 'credit' => 100000],
            ]);
        });

        $this->assertEquals($entry->totalDebit(), $entry->totalCredit());
        $this->assertSame('JE', explode('-', $entry->code)[0]);
    }

    public function test_unbalanced_journal_is_rejected(): void
    {
        $this->seed([
            \Database\Seeders\SettingsSeeder::class,
            \Database\Seeders\ChartOfAccountsSeeder::class,
        ]);

        $posting = app(PostingService::class);

        $this->expectException(\InvalidArgumentException::class);

        $posting->post('Jurnal timpang', now(), [
            ['account' => '1100', 'debit' => 100000],
            ['account' => '4100', 'credit' => 90000],
        ]);
    }

    public function test_document_numbers_increment_per_type_per_month(): void
    {
        $this->seed(\Database\Seeders\SettingsSeeder::class);

        $service = app(DocumentNumberService::class);

        $first = DB::transaction(fn () => $service->generate('SO'));
        $second = DB::transaction(fn () => $service->generate('SO'));

        $this->assertEquals('SO-' . now()->format('Ym') . '-0001', $first);
        $this->assertEquals('SO-' . now()->format('Ym') . '-0002', $second);
    }
}

class StockOpnameServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_confirm_posts_adjustments_and_journal(): void
    {
        $this->seed([
            \Database\Seeders\RolesAndPermissionsSeeder::class,
            \Database\Seeders\SettingsSeeder::class,
            \Database\Seeders\ChartOfAccountsSeeder::class,
        ]);

        $warehouse = Warehouse::create(['code' => 'WH', 'name' => 'Gudang Test']);
        $unit = \App\Models\Unit::create(['code' => 'PCS', 'name' => 'Pieces']);
        $product = Product::create([
            'sku' => 'SKU-1',
            'name' => 'Produk Test',
            'unit_id' => $unit->id,
            'purchase_price' => 10000,
        ]);

        $stockService = app(StockService::class);
        $stockService->receive($warehouse, $product, 100);

        $opname = StockOpname::create([
            'code' => null,
            'warehouse_id' => $warehouse->id,
            'status' => OpnameStatus::Draft->value,
            'opname_date' => now(),
        ]);

        // Fisik 90 (kurang 10) + produk kedua lebih 5
        $product2 = Product::create([
            'sku' => 'SKU-2',
            'name' => 'Produk Dua',
            'unit_id' => $unit->id,
            'purchase_price' => 20000,
        ]);
        $stockService->receive($warehouse, $product2, 50);

        StockOpnameItem::create([
            'stock_opname_id' => $opname->id,
            'product_id' => $product->id,
            'counted_qty' => 90,
        ]);
        StockOpnameItem::create([
            'stock_opname_id' => $opname->id,
            'product_id' => $product2->id,
            'counted_qty' => 55,
        ]);

        app(StockOpnameService::class)->confirm($opname->fresh());

        $opname = $opname->fresh();
        $this->assertSame(OpnameStatus::Confirmed, $opname->status);
        $this->assertNotNull($opname->code);
        $this->assertSame(90.0, $stockService->availableQty($warehouse, $product));
        $this->assertSame(55.0, $stockService->availableQty($warehouse, $product2));

        // Jurnal berimbang
        $details = JournalDetail::whereHas('journalEntry', fn ($q) => $q->where('reference_type', 'stock_opname')->where('reference_id', $opname->id))->get();
        $this->assertTrue($details->sum('debit') > 0);
        $this->assertEquals($details->sum('debit'), $details->sum('credit'));

        $inventory = Account::where('code', '1400')->first();
        $debitInventory = (float) $details->where('account_id', $inventory->id)->sum('debit');
        $creditInventory = (float) $details->where('account_id', $inventory->id)->sum('credit');
        // 10 × 10.000 (kurang) vs 5 × 20.000 (lebih) → persediaan net +0? 90.000 debit lebih vs 100.000 kredit kurang → -10.000
        $this->assertEquals(90000.0, $debitInventory);
        $this->assertEquals(100000.0, $creditInventory);
    }
}
