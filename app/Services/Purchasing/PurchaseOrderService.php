<?php

namespace App\Services\Purchasing;

use App\Enums\BillStatus;
use App\Enums\PurchaseOrderStatus;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\SupplierBill;
use App\Services\AccountResolver;
use App\Services\ApprovalGate;
use App\Services\DocumentNumberService;
use App\Services\PostingService;
use App\Services\Stock\StockService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PurchaseOrderService
{
    public function __construct(
        protected DocumentNumberService $documentNumber,
        protected StockService $stockService,
        protected PostingService $posting,
    ) {}

    /**
     * Hitung ulang total dari items: subtotal - discount + tax.
     */
    public function recalcTotals(PurchaseOrder $order, float $taxRate = 0): void
    {
        $subtotal = (float) $order->items()->sum('subtotal');
        $net = max(0, $subtotal - (float) $order->discount);
        $tax = round($net * ($taxRate / 100), 2);

        $order->update([
            'subtotal' => $subtotal,
            'tax' => $tax,
            'total' => $net + $tax,
        ]);
    }

    /**
     * Draft → confirmed. Total terkunci. Tunduk pada limit approval user.
     */
    public function confirm(PurchaseOrder $order): void
    {
        if ($order->status !== PurchaseOrderStatus::Draft) {
            throw new RuntimeException('Hanya PO berstatus draft yang bisa dikonfirmasi.');
        }

        if ($order->items()->count() === 0) {
            throw new RuntimeException('PO harus memiliki minimal satu item.');
        }

        ApprovalGate::assertCanApprove((float) $order->total, 'PO ' . $order->code);

        DB::transaction(function () use ($order) {
            $order->update([
                'status' => PurchaseOrderStatus::Confirmed,
                'confirmed_by' => Auth::id(),
                'confirmed_at' => now(),
            ]);

            $order->logActivity('status_changed', 'Dikonfirmasi oleh ' . (Auth::user()?->name ?? '-'));
        });

        ApprovalGate::notifyRoles(
            ['Purchasing', 'Gudang'],
            'PO dikonfirmasi',
            $order->code . ' — ' . $order->supplier->name . ' (Rp ' . number_format((float) $order->total, 0, ',', '.') . ')',
            '/admin/purchase-orders',
        );
    }

    /**
     * Confirmed → received: stok masuk + jurnal (Dr Persediaan, Dr PPN Masukan, Cr Utang).
     */
    public function receive(PurchaseOrder $order): void
    {
        if ($order->status !== PurchaseOrderStatus::Confirmed) {
            throw new RuntimeException('Hanya PO yang sudah dikonfirmasi bisa diterima barangnya.');
        }

        DB::transaction(function () use ($order) {
            $date = now();

            $order->load('items.product');

            foreach ($order->items as $item) {
                $product = $item->product;

                if ($product->type->value === 'service') {
                    $item->update(['qty_received' => $item->qty]);
                    continue;
                }

                $this->stockService->receive(
                    $order->warehouse,
                    $product,
                    $item->baseQty(),
                    $date,
                    $item->baseUnitPrice(),
                    'purchase_order',
                    $order->id,
                    'Penerimaan PO ' . $order->code,
                );

                $item->update(['qty_received' => $item->qty]);
            }

            // Jurnal: Dr Persediaan (net), Dr PPN Masukan, Cr Utang Usaha
            // (dilewati bila nilai nol — mis. PO tanpa total)
            $inventoryValue = round((float) $order->subtotal - (float) $order->discount, 2);

            if ($inventoryValue > 0 || (float) $order->tax > 0) {
                $lines = [
                    ['account' => AccountResolver::inventory(), 'debit' => $inventoryValue],
                ];

                if ((float) $order->tax > 0) {
                    $lines[] = ['account' => AccountResolver::taxReceivable(), 'debit' => (float) $order->tax];
                }

                $lines[] = ['account' => AccountResolver::payable(), 'credit' => (float) $order->total];

                $this->posting->post(
                    'Penerimaan barang ' . $order->code . ' - ' . $order->supplier->name,
                    $date,
                    $lines,
                    'purchase_order',
                    $order->id,
                );
            }

            $order->update([
                'status' => PurchaseOrderStatus::Received,
                'received_at' => now(),
            ]);

            $order->logActivity('status_changed', 'Barang diterima, stok & jurnal persediaan tercatat');
        });
    }

    /**
     * Received → closed (manual).
     */
    public function close(PurchaseOrder $order): void
    {
        if ($order->status !== PurchaseOrderStatus::Received) {
            throw new RuntimeException('Hanya PO yang sudah diterima bisa ditutup.');
        }

        $order->update(['status' => PurchaseOrderStatus::Closed]);
    }

    /**
     * Draft/confirmed → cancelled.
     */
    public function cancel(PurchaseOrder $order): void
    {
        if (! in_array($order->status, [PurchaseOrderStatus::Draft, PurchaseOrderStatus::Confirmed], true)) {
            throw new RuntimeException('PO yang sudah menerima barang tidak bisa dibatalkan.');
        }

        $order->update(['status' => PurchaseOrderStatus::Cancelled]);
        $order->logActivity('status_changed', 'Dibatalkan oleh ' . (Auth::user()?->name ?? '-'));
    }

    /**
     * Recalculate item subtotals (qty × unit_price - discount).
     */
    public function recalcItemSubtotals(PurchaseOrder $order): void
    {
        foreach ($order->items as $item) {
            $item->update([
                'subtotal' => round((float) $item->qty * (float) $item->unit_price - (float) $item->discount, 2),
            ]);
        }
    }

    /**
     * Buat tagihan supplier dari PO (untuk pelacakan pembayaran).
     */
    public function createBill(PurchaseOrder $order, Carbon|string|null $billDate = null, Carbon|string|null $dueDate = null): SupplierBill
    {
        if (! in_array($order->status, [PurchaseOrderStatus::Received, PurchaseOrderStatus::Closed], true)) {
            throw new RuntimeException('Tagihan hanya bisa dibuat untuk PO yang sudah diterima.');
        }

        if ($order->bills()->exists()) {
            throw new RuntimeException('PO ini sudah memiliki tagihan.');
        }

        $billDate = $billDate ? Carbon::parse($billDate) : now();
        $dueDate = $dueDate ? Carbon::parse($dueDate) : null;

        return DB::transaction(function () use ($order, $billDate, $dueDate) {
            $bill = SupplierBill::create([
                'code' => $this->documentNumber->generate('BILL', $billDate ?? now()),
                'supplier_id' => $order->supplier_id,
                'purchase_order_id' => $order->id,
                'status' => BillStatus::Unpaid,
                'bill_date' => $billDate ?? now(),
                'due_date' => $dueDate,
                'total' => $order->total,
                'created_by' => Auth::id(),
            ]);

            $order->update(['status' => PurchaseOrderStatus::Closed]);

            return $bill;
        });
    }
}
