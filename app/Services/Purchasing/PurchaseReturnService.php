<?php

namespace App\Services\Purchasing;

use App\Enums\ReturnStatus;
use App\Models\PurchaseReturn;
use App\Models\PurchaseReturnItem;
use App\Services\AccountResolver;
use App\Services\DocumentNumberService;
use App\Services\PostingService;
use App\Services\Stock\StockService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PurchaseReturnService
{
    public function __construct(
        protected StockService $stockService,
        protected PostingService $posting,
        protected DocumentNumberService $documentNumber,
    ) {}

    public function recalcTotals(PurchaseReturn $return, float $taxRate = 0): void
    {
        $return->load('items');

        foreach ($return->items as $item) {
            $item->update(['subtotal' => round((float) $item->qty * (float) $item->unit_price, 2)]);
        }

        $subtotal = (float) $return->items()->sum('subtotal');
        $tax = round($subtotal * ($taxRate / 100), 2);

        $return->update([
            'subtotal' => $subtotal,
            'tax' => $tax,
            'total' => $subtotal + $tax,
        ]);
    }

    /**
     * Konfirmasi retur: stok keluar + jurnal (Dr Utang Usaha / Cr Persediaan / Cr PPN Masukan).
     */
    public function confirm(PurchaseReturn $return): void
    {
        if ($return->status !== ReturnStatus::Draft) {
            throw new RuntimeException('Hanya retur berstatus draft yang bisa dikonfirmasi.');
        }

        if ($return->items()->count() === 0) {
            throw new RuntimeException('Retur harus memiliki minimal satu item.');
        }

        DB::transaction(function () use ($return) {
            $date = $return->return_date;

            $return->load('items.product');

            foreach ($return->items as $item) {
                $product = $item->product;

                if ($product->type->value === 'service') {
                    continue;
                }

                $this->stockService->issue(
                    $return->warehouse,
                    $product,
                    (float) $item->qty,
                    $date,
                    'purchase_return',
                    $return->id,
                    'Retur pembelian ' . $return->code,
                );
            }

            // Jurnal: Dr Utang Usaha (total), Cr Persediaan (net), Cr PPN Masukan (tax)
            $lines = [
                ['account' => AccountResolver::payable(), 'debit' => (float) $return->total],
                ['account' => AccountResolver::inventory(), 'credit' => (float) $return->subtotal],
            ];

            if ((float) $return->tax > 0) {
                $lines[] = ['account' => AccountResolver::taxReceivable(), 'credit' => (float) $return->tax];
            }

            $this->posting->post(
                'Retur pembelian ' . $return->code . ' - ' . $return->supplier->name,
                $date,
                $lines,
                'purchase_return',
                $return->id,
            );

            $return->update([
                'status' => ReturnStatus::Confirmed,
                'confirmed_by' => Auth::id(),
                'confirmed_at' => now(),
            ]);

            $return->logActivity('status_changed', 'Retur dikonfirmasi: stok keluar & jurnal tercatat');
        });
    }

    public function cancel(PurchaseReturn $return): void
    {
        if ($return->status !== ReturnStatus::Draft) {
            throw new RuntimeException('Retur yang sudah dikonfirmasi tidak bisa dibatalkan.');
        }

        $return->update(['status' => ReturnStatus::Cancelled]);
        $return->logActivity('status_changed', 'Dibatalkan oleh ' . (Auth::user()?->name ?? '-'));
    }
}
