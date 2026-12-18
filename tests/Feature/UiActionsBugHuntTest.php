<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Employee;
use App\Models\FixedAsset;
use App\Models\JobVacancy;
use App\Models\PettyCashTransaction;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestItem;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\Customer;
use App\Models\Unit;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class UiActionsBugHuntTest extends TestCase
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

        $user = \App\Models\User::create(['name' => 'Admin', 'email' => 'a@a.a', 'password' => 'password']);
        $user->assignRole('Super Admin');
        $this->actingAs($user);
    }

    // Kas kecil: aksi header "record" — top-up lalu pengeluaran (tanggal string dari form)
    public function test_petty_cash_record_action_works(): void
    {
        $bank = Account::where('code', '1200')->first();
        $expense = Account::where('code', '5500')->first();

        // Top-up dulu (saldo mulai 0)
        Livewire::test(\App\Filament\Resources\PettyCashTransactions\Pages\ManagePettyCashTransactions::class)
            ->callAction('record', data: [
                'type' => 'in',
                'transaction_date' => now()->toDateString(),
                'amount' => '2000000',
                'account_id' => $bank->id,
                'description' => 'Top-up awal',
            ]);

        // Pengeluaran dengan tanggal string dari form
        Livewire::test(\App\Filament\Resources\PettyCashTransactions\Pages\ManagePettyCashTransactions::class)
            ->callAction('record', data: [
                'type' => 'out',
                'transaction_date' => now()->toDateString(),
                'amount' => '150000',
                'account_id' => $expense->id,
                'description' => 'Beli ATK kantor',
            ]);

        $this->assertSame(2, PettyCashTransaction::count());

        $transaction = PettyCashTransaction::where('description', 'Beli ATK kantor')->first();
        $this->assertNotNull($transaction, 'Pengeluaran harus tercatat');
        $this->assertNotNull($transaction->journal_entry_id, 'Jurnal harus terposting');

        // Aksi delete pada transaksi yang sudah diposting harus di-halt (tidak terhapus)
        Livewire::test(\App\Filament\Resources\PettyCashTransactions\Pages\ManagePettyCashTransactions::class)
            ->callTableAction('delete', $transaction);

        $this->assertDatabaseHas('petty_cash_transactions', ['id' => $transaction->id]);
    }

    // Payroll: aksi header "generate"
    public function test_payroll_generate_action_works(): void
    {
        Employee::create([
            'employee_code' => 'EMP-1',
            'name' => 'Karyawan',
            'base_salary' => 5000000,
            'join_date' => now()->subYear(),
        ]);

        Livewire::test(\App\Filament\Resources\Payrolls\Pages\ListPayrolls::class)
            ->callAction('generate', data: [
                'period' => now()->format('Y-m'),
                'deduct_absences' => false,
                'notes' => 'via UI',
            ]);

        $this->assertDatabaseHas('payrolls', [
            'period' => now()->format('Y-m'),
            'total_net' => 5000000,
        ]);
    }

    // Fixed asset: aksi header "postDepreciation"
    public function test_depreciation_header_action_works(): void
    {
        FixedAsset::create([
            'code' => 'AST-T1',
            'name' => 'Laptop',
            'acquired_at' => now()->subMonths(2)->startOfMonth(),
            'cost' => 6000000,
            'salvage_value' => 0,
            'useful_life_months' => 12,
        ]);

        Livewire::test(\App\Filament\Resources\FixedAssets\Pages\ListFixedAssets::class)
            ->callAction('postDepreciation');

        $this->assertDatabaseHas('asset_depreciations', [
            'fixed_asset_id' => FixedAsset::where('code', 'AST-T1')->first()->id,
            'period' => now()->format('Y-m'),
            'amount' => 500000,
        ]);
    }

    // Picking: aksi header "createPicking"
    public function test_create_picking_action_works(): void
    {
        $warehouse = Warehouse::create(['code' => 'WH', 'name' => 'Gudang']);
        $customer = Customer::create(['code' => 'CUS', 'name' => 'Pelanggan']);
        $product = \App\Models\Product::create([
            'sku' => 'PCK-1',
            'name' => 'Produk Pick',
            'unit_id' => Unit::firstOrCreate(['code' => 'PCS', 'name' => 'Pieces'])->id,
        ]);

        $so = SalesOrder::create([
            'customer_id' => $customer->id,
            'warehouse_id' => $warehouse->id,
            'order_date' => now(),
        ]);
        SalesOrderItem::create([
            'sales_order_id' => $so->id,
            'product_id' => $product->id,
            'qty' => 5,
            'unit_price' => 10000,
        ]);

        $soService = app(\App\Services\Sales\SalesOrderService::class);
        $soService->recalcItemSubtotals($so);
        $soService->confirm($so->fresh());

        Livewire::test(\App\Filament\Resources\Pickings\Pages\ListPickings::class)
            ->callAction('createPicking', data: ['sales_order_id' => $so->id]);

        $this->assertDatabaseHas('pickings', ['sales_order_id' => $so->id]);
        $picking = \App\Models\Picking::where('sales_order_id', $so->id)->first();
        $this->assertSame(5.0, (float) $picking->items[0]->qty);
    }

    // PR: aksi tabel submit + approve
    public function test_pr_submit_and_approve_table_actions(): void
    {
        $product = \App\Models\Product::create([
            'sku' => 'PR-P1',
            'name' => 'Produk PR',
            'unit_id' => Unit::firstOrCreate(['code' => 'PCS', 'name' => 'Pieces'])->id,
        ]);

        $request = PurchaseRequest::create(['request_date' => now(), 'reason' => 'tes aksi']);
        PurchaseRequestItem::create([
            'purchase_request_id' => $request->id,
            'product_id' => $product->id,
            'qty' => 3,
        ]);

        Livewire::test(\App\Filament\Resources\PurchaseRequests\Pages\ListPurchaseRequests::class)
            ->callTableAction('submit', $request);

        $this->assertDatabaseHas('purchase_requests', ['id' => $request->id, 'status' => 'submitted']);

        Livewire::test(\App\Filament\Resources\PurchaseRequests\Pages\ListPurchaseRequests::class)
            ->callTableAction('approve', $request->fresh());

        $this->assertDatabaseHas('purchase_requests', ['id' => $request->id, 'status' => 'approved']);
    }

    // Saran pembelian: aksi halaman createPr dengan seleksi
    public function test_reorder_page_create_pr_action(): void
    {
        $product = \App\Models\Product::create([
            'sku' => 'ROR-1',
            'name' => 'Produk Reorder',
            'unit_id' => Unit::firstOrCreate(['code' => 'PCS', 'name' => 'Pieces'])->id,
            'min_stock' => 20,
        ]);

        app(\App\Services\Stock\StockService::class)->receive(
            Warehouse::create(['code' => 'WH', 'name' => 'Gudang']),
            $product,
            5,
        );

        $page = new \App\Filament\Pages\SCM\ReorderSuggestions();
        $page->selected = [$product->id => true];
        $page->createPr();

        $request = PurchaseRequest::latest('id')->first();
        $this->assertNotNull($request, 'PR harus dibuat dari halaman saran pembelian');
        $this->assertSame(15.0, (float) $request->items[0]->qty); // 20 − 5
    }
}
