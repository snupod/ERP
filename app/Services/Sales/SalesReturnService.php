<?php

namespace App\Services\Sales;

use App\Enums\ReturnStatus;
use App\Models\SalesReturn;
use App\Services\AccountResolver;
use App\Services\DocumentNumberService;
use App\Services\PostingService;
use App\Services\Stock\StockService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SalesReturnService
{
    public function __construct(
        protected StockService $stockService,
        protected PostingService $posting,
        protected DocumentNumberService $documentNumber,
    ) {}

    public function recalcTotals(SalesReturn $return, float $taxRate = 0): void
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
     * Konfirmasi retur: stok masuk kembali + jurnal
     * (Dr Pendapatan contra / Cr Piutang) + (Dr Persediaan / Cr HPP).
     */
    public function confirm(SalesReturn $return): void
    {
        if ($return->status !== ReturnStatus::Draft) {
            throw new RuntimeException('Hanya retur berstatus draft yang bisa dikonfirmasi.');
        }

        if ($return->items()->count() === 0) {
            throw new RuntimeException('Retur harus memiliki minimal satu item.');
        }

        DB::transaction(function () use ($return) {
            $date = $return->return_date;
            $cogsValue = 0.0;

            $return->load('items.product');

            foreach ($return->items as $item) {
                $product = $item->product;

                if ($product->type->value === 'service') {
                    continue;
                }

                $this->stockService->receive(
                    $return->warehouse,
                    $product,
                    (float) $item->qty,
                    $date,
                    (float) $product->purchase_price,
                    'sales_return',
                    $return->id,
                    'Retur penjualan ' . $return->code,
                );

                $cogsValue += (float) $item->qty * (float) $product->purchase_price;
            }

            $cogsValue = round($cogsValue, 2);

            // Jurnal 1: kontra pendapatan
            $lines = [
                ['account' => AccountResolver::salesRevenue(), 'debit' => (float) $return->subtotal],
                ['account' => AccountResolver::receivable(), 'credit' => (float) $return->total],
            ];

            if ((float) $return->tax > 0) {
                $lines[] = ['account' => AccountResolver::taxPayable(), 'debit' => (float) $return->tax];
            }

            $this->posting->post(
                'Retur penjualan ' . $return->code . ' - ' . $return->customer->name,
                $date,
                $lines,
                'sales_return',
                $return->id,
            );

            // Jurnal 2: barang kembali ke persediaan
            if ($cogsValue > 0) {
                $this->posting->post(
                    'Persediaan kembali ' . $return->code,
                    $date,
                    [
                        ['account' => AccountResolver::inventory(), 'debit' => $cogsValue],
                        ['account' => AccountResolver::cogs(), 'credit' => $cogsValue],
                    ],
                    'sales_return',
                    $return->id,
                );
            }

            $return->update([
                'status' => ReturnStatus::Confirmed,
                'confirmed_by' => Auth::id(),
                'confirmed_at' => now(),
            ]);

            $return->logActivity('status_changed', 'Retur dikonfirmasi: stok masuk & jurnal tercatat');
        });
    }

    public function cancel(SalesReturn $return): void
    {
        if ($return->status !== ReturnStatus::Draft) {
            throw new RuntimeException('Retur yang sudah dikonfirmasi tidak bisa dibatalkan.');
        }

        $return->update(['status' => ReturnStatus::Cancelled]);
        $return->logActivity('status_changed', 'Dibatalkan oleh ' . (Auth::user()?->name ?? '-'));
    }
}
