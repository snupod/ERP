<?php

namespace App\Services\Sales;

use App\Enums\InvoiceStatus;
use App\Enums\SalesOrderStatus;
use App\Models\Invoice;
use App\Models\SalesOrder;
use App\Services\AccountResolver;
use App\Services\ApprovalGate;
use App\Services\DocumentNumberService;
use App\Services\PostingService;
use App\Services\Stock\StockService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SalesOrderService
{
    public function __construct(
        protected DocumentNumberService $documentNumber,
        protected StockService $stockService,
        protected PostingService $posting,
    ) {}

    public function recalcTotals(SalesOrder $order, float $taxRate = 0): void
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

    public function confirm(SalesOrder $order): void
    {
        if ($order->status !== SalesOrderStatus::Draft) {
            throw new RuntimeException('Hanya SO berstatus draft yang bisa dikonfirmasi.');
        }

        if ($order->items()->count() === 0) {
            throw new RuntimeException('SO harus memiliki minimal satu item.');
        }

        ApprovalGate::assertCanApprove((float) $order->total, 'SO ' . $order->code);

        DB::transaction(function () use ($order) {
            $order->update([
                'status' => SalesOrderStatus::Confirmed,
                'confirmed_by' => Auth::id(),
                'confirmed_at' => now(),
            ]);

            $order->logActivity('status_changed', 'Dikonfirmasi oleh ' . (Auth::user()?->name ?? '-'));
        });

        ApprovalGate::notifyRoles(
            ['Sales', 'Gudang'],
            'SO dikonfirmasi',
            $order->code . ' — ' . $order->customer->name . ' (Rp ' . number_format((float) $order->total, 0, ',', '.') . ')',
            '/admin/sales-orders',
        );
    }

    /**
     * Confirmed → delivered: stok keluar + jurnal HPP (Dr HPP, Cr Persediaan).
     * Bila picking diberikan, stok dikonsumsi per lokasi rak (WMS).
     */
    public function deliver(SalesOrder $order, ?\App\Models\Picking $picking = null): void
    {
        if ($order->status !== SalesOrderStatus::Confirmed) {
            throw new RuntimeException('Hanya SO yang sudah dikonfirmasi bisa dikirim.');
        }

        DB::transaction(function () use ($order, $picking) {
            $date = now();
            $cogsValue = 0.0;

            $order->load('items.product');
            $picking?->load('items');

            foreach ($order->items as $item) {
                $product = $item->product;

                if ($product->type->value === 'service') {
                    $item->update(['qty_delivered' => $item->qty]);
                    continue;
                }

                // Lokasi konsumsi berasal dari picking item yang cocok
                $locationId = $picking?->items
                    ->firstWhere('product_id', $product->id)
                    ?->warehouse_location_id;

                $this->stockService->issue(
                    $order->warehouse,
                    $product,
                    $item->baseQty(),
                    $date,
                    'sales_order',
                    $order->id,
                    'Pengiriman SO ' . $order->code,
                    true,
                    $locationId,
                );

                $cogsValue += $item->baseQty() * (float) $product->purchase_price;
                $item->update(['qty_delivered' => $item->qty]);
            }

            $cogsValue = round($cogsValue, 2);

            if ($cogsValue > 0) {
                $this->posting->post(
                    'HPP pengiriman ' . $order->code . ' - ' . $order->customer->name,
                    $date,
                    [
                        ['account' => AccountResolver::cogs(), 'debit' => $cogsValue],
                        ['account' => AccountResolver::inventory(), 'credit' => $cogsValue],
                    ],
                    'sales_order',
                    $order->id,
                );
            }

            $order->update([
                'status' => SalesOrderStatus::Delivered,
                'delivered_at' => now(),
            ]);

            $order->logActivity('status_changed', 'Barang dikirim, stok berkurang & HPP tercatat');
        });
    }

    /**
     * Delivered → invoiced: buat invoice + jurnal (Dr Piutang, Cr Penjualan, Cr Utang PPN).
     */
    public function createInvoice(SalesOrder $order, Carbon|string|null $date = null, ?string $dueDate = null): Invoice
    {
        if ($order->status !== SalesOrderStatus::Delivered) {
            throw new RuntimeException('Hanya SO yang sudah dikirim bisa diinvois.');
        }

        $date = $date ? Carbon::parse($date) : now();

        return DB::transaction(function () use ($order, $date, $dueDate) {
            $invoice = Invoice::create([
                'code' => $this->documentNumber->generate('INV', $date),
                'customer_id' => $order->customer_id,
                'sales_order_id' => $order->id,
                'status' => InvoiceStatus::Unpaid,
                'invoice_date' => $date,
                'due_date' => $dueDate,
                'subtotal' => $order->subtotal,
                'discount' => $order->discount,
                'tax' => $order->tax,
                'total' => $order->total,
                'created_by' => Auth::id(),
            ]);

            // Jurnal: Dr Piutang (total), Cr Pendapatan (net), Cr Utang PPN (tax)
            $revenue = round((float) $order->subtotal - (float) $order->discount, 2);
            $lines = [
                ['account' => AccountResolver::receivable(), 'debit' => (float) $order->total],
                ['account' => AccountResolver::salesRevenue(), 'credit' => $revenue],
            ];

            if ((float) $order->tax > 0) {
                $lines[] = ['account' => AccountResolver::taxPayable(), 'credit' => (float) $order->tax];
            }

            $this->posting->post(
                'Invoice ' . $invoice->code . ' - ' . $order->customer->name,
                $date,
                $lines,
                'invoice',
                $invoice->id,
            );

            $order->update(['status' => SalesOrderStatus::Invoiced]);

            return $invoice;
        });
    }

    public function cancel(SalesOrder $order): void
    {
        if (! in_array($order->status, [SalesOrderStatus::Draft, SalesOrderStatus::Confirmed], true)) {
            throw new RuntimeException('SO yang sudah dikirim tidak bisa dibatalkan.');
        }

        $order->update(['status' => SalesOrderStatus::Cancelled]);
        $order->logActivity('status_changed', 'Dibatalkan oleh ' . (Auth::user()?->name ?? '-'));
    }

    public function recalcItemSubtotals(SalesOrder $order): void
    {
        foreach ($order->items as $item) {
            $item->update([
                'subtotal' => round((float) $item->qty * (float) $item->unit_price - (float) $item->discount, 2),
            ]);
        }
    }
}
