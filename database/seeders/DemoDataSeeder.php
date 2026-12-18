<?php

namespace Database\Seeders;

use App\Enums\OpnameStatus;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\StockOpname;
use App\Models\StockOpnameItem;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Purchasing\PurchaseOrderService;
use App\Services\PaymentService;
use App\Services\Sales\SalesOrderService;
use App\Services\Stock\StockService;
use App\Services\HR\AttendanceService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $warehouse = Warehouse::where('code', 'WH01')->first();
        $pcs = Unit::where('code', 'PCS')->first();
        $box = Unit::where('code', 'BOX')->first();
        $kg = Unit::where('code', 'KG')->first();

        // ===== Produk =====
        $products = [];
        $products[] = Product::firstOrCreate(['sku' => 'P001'], [
            'name' => 'Kopi Arabika 250g', 'unit_id' => $pcs->id, 'purchase_price' => 45000, 'sale_price' => 65000, 'min_stock' => 20,
        ]);
        $products[] = Product::firstOrCreate(['sku' => 'P002'], [
            'name' => 'Gula Pasir 1kg', 'unit_id' => $kg->id, 'purchase_price' => 15000, 'sale_price' => 18000, 'min_stock' => 50,
        ]);
        $products[] = Product::firstOrCreate(['sku' => 'P003'], [
            'name' => 'Minyak Goreng 2L', 'unit_id' => $pcs->id, 'purchase_price' => 38000, 'sale_price' => 47000, 'min_stock' => 30,
        ]);
        $products[] = Product::firstOrCreate(['sku' => 'P004'], [
            'name' => 'Teh Celup Box 25', 'unit_id' => $box->id, 'purchase_price' => 21000, 'sale_price' => 28000, 'min_stock' => 25,
        ]);
        $products[] = Product::firstOrCreate(['sku' => 'P005'], [
            'name' => 'Beras Premium 5kg', 'unit_id' => $box->id, 'purchase_price' => 68000, 'sale_price' => 82000, 'min_stock' => 15,
        ]);

        // ===== Pemasok & Pelanggan =====
        $suppliers = [];
        $suppliers[] = Supplier::firstOrCreate(['code' => 'SUP-001'], ['name' => 'PT Sumber Pangan Nusantara', 'city' => 'Jakarta']);
        $suppliers[] = Supplier::firstOrCreate(['code' => 'SUP-002'], ['name' => 'CV Dagang Jaya', 'city' => 'Bandung']);

        $customers = [];
        $customers[] = Customer::firstOrCreate(['code' => 'CUS-001'], ['name' => 'Toko Sembako Barokah', 'city' => 'Jakarta']);
        $customers[] = Customer::firstOrCreate(['code' => 'CUS-002'], ['name' => 'Warung Bu Sri', 'city' => 'Depok']);
        $customers[] = Customer::firstOrCreate(['code' => 'CUS-003'], ['name' => 'Minimarket Sejahtera', 'city' => 'Bogor']);

        // ===== User role demo =====
        $demoUsers = [
            ['name' => 'Sales Demo', 'email' => 'sales@frp.local', 'role' => 'Sales'],
            ['name' => 'Purchasing Demo', 'email' => 'purchasing@frp.local', 'role' => 'Purchasing'],
            ['name' => 'Gudang Demo', 'email' => 'gudang@frp.local', 'role' => 'Gudang'],
            ['name' => 'Keuangan Demo', 'email' => 'keuangan@frp.local', 'role' => 'Keuangan'],
            ['name' => 'HR Demo', 'email' => 'hr@frp.local', 'role' => 'HR'],
        ];

        foreach ($demoUsers as $demo) {
            $user = User::firstOrCreate(['email' => $demo['email']], [
                'name' => $demo['name'],
                'password' => Hash::make('demo123'),
            ]);
            if (! $user->hasRole($demo['role'])) {
                $user->assignRole($demo['role']);
            }
        }

        // ===== Karyawan (link ke user admin untuk demo presensi) =====
        $departments = ['Operasional', 'Penjualan', 'Keuangan'];
        $adminUser = User::where('email', 'admin@frp.local')->first();

        $employee = Employee::firstOrCreate(['employee_code' => 'EMP-001'], [
            'name' => 'Admin FRP',
            'user_id' => $adminUser?->id,
            'join_date' => now()->subYear(),
        ]);

        foreach ([
            ['EMP-002', 'Budi Santoso'],
            ['EMP-003', 'Siti Aminah'],
            ['EMP-004', 'Ahmad Fauzi'],
        ] as [$code, $name]) {
            Employee::firstOrCreate(['employee_code' => $code], [
                'name' => $name,
                'join_date' => now()->subMonths(6),
            ]);
        }

        $poService = app(PurchaseOrderService::class);
        $soService = app(SalesOrderService::class);
        $paymentService = app(PaymentService::class);
        $stockService = app(StockService::class);

        $bank = \App\Models\Account::where('code', '1200')->first();

        if (! $bank) {
            return;
        }

        // ===== Setoran modal awal agar kas/bank realistis =====
        app(\App\Services\PostingService::class)->post(
            'Setoran modal awal',
            now()->subDays(30),
            [
                ['account' => $bank, 'debit' => 50_000_000],
                ['account' => \App\Models\Account::where('code', '3100')->first(), 'credit' => 50_000_000],
            ],
        );

        // ===== Top-up kas kecil awal =====
        app(\App\Services\Finance\PettyCashService::class)->topUp(
            2_000_000,
            now()->subDays(20),
            $bank,
            'Top-up kas kecil awal',
        );

        // ===== PO #1: siklus penuh (terima + tagihan + lunas) =====
        if (PurchaseOrder::count() === 0) {
            $po = PurchaseOrder::create([
                'supplier_id' => $suppliers[0]->id,
                'warehouse_id' => $warehouse->id,
                'order_date' => now()->subDays(10),
            ]);

            PurchaseOrderItem::create([
                'purchase_order_id' => $po->id,
                'product_id' => $products[0]->id, 'qty' => 100, 'unit_price' => 45000,
            ]);
            PurchaseOrderItem::create([
                'purchase_order_id' => $po->id,
                'product_id' => $products[2]->id, 'qty' => 80, 'unit_price' => 38000,
            ]);

            $poService->recalcItemSubtotals($po);
            $poService->recalcTotals($po->fresh(), 11);
            $poService->confirm($po->fresh());
            $poService->receive($po->fresh());

            $bill = $poService->createBill($po->fresh());
            $paymentService->paySupplierBill($bill->fresh(), $bank, (float) $bill->total, now()->subDays(5), 'Pembayaran penuh');

            // ===== PO #2: menunggu terima barang =====
            $po2 = PurchaseOrder::create([
                'supplier_id' => $suppliers[1]->id,
                'warehouse_id' => $warehouse->id,
                'order_date' => now()->subDay(),
            ]);

            PurchaseOrderItem::create([
                'purchase_order_id' => $po2->id,
                'product_id' => $products[4]->id, 'qty' => 50, 'unit_price' => 68000,
            ]);

            $poService->recalcItemSubtotals($po2);
            $poService->recalcTotals($po2->fresh(), 11);
            $poService->confirm($po2->fresh());

            // ===== SO #1: siklus penuh =====
            $so = SalesOrder::create([
                'customer_id' => $customers[0]->id,
                'warehouse_id' => $warehouse->id,
                'order_date' => now()->subDays(4),
            ]);

            SalesOrderItem::create([
                'sales_order_id' => $so->id,
                'product_id' => $products[0]->id, 'qty' => 40, 'unit_price' => 65000,
            ]);
            SalesOrderItem::create([
                'sales_order_id' => $so->id,
                'product_id' => $products[2]->id, 'qty' => 30, 'unit_price' => 47000,
            ]);

            $soService->recalcItemSubtotals($so);
            $soService->recalcTotals($so->fresh(), 11);
            $soService->confirm($so->fresh());
            $soService->deliver($so->fresh());
            $invoice = $soService->createInvoice($so->fresh(), now(), now()->addDays(14));
            $paymentService->receiveInvoicePayment($invoice->fresh(), $bank, (float) $invoice->total, now(), 'Pembayaran penuh');

            // ===== SO #2: draft =====
            $so2 = SalesOrder::create([
                'customer_id' => $customers[2]->id,
                'warehouse_id' => $warehouse->id,
                'order_date' => now(),
            ]);

            SalesOrderItem::create([
                'sales_order_id' => $so2->id,
                'product_id' => $products[3]->id, 'qty' => 60, 'unit_price' => 28000,
            ]);

            $soService->recalcItemSubtotals($so2);
            $soService->recalcTotals($so2->fresh(), 11);

            // ===== Stok di bawah minimum (simulasi) =====
            $stockService->adjust($warehouse, $products[1], -0, now()); // no-op jaga-jaga

            // ===== Presensi hari ini untuk admin =====
            try {
                app(AttendanceService::class)->checkIn($employee);
            } catch (\Throwable) {
                // sudah check-in
            }

            // ===== Pengajuan cuti menunggu persetujuan =====
            $annual = \App\Models\LeaveType::where('name', 'Cuti Tahunan')->first();

            if ($annual && \App\Models\LeaveRequest::count() === 0) {
                \App\Models\LeaveRequest::create([
                    'employee_id' => $employee->id,
                    'leave_type_id' => $annual->id,
                    'start_date' => now()->addDays(7),
                    'end_date' => now()->addDays(9),
                    'days' => 3,
                    'reason' => 'Acara keluarga',
                ]);
            }
        }
    }
}
