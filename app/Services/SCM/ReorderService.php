<?php

namespace App\Services\SCM;

use App\Models\Product;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestItem;
use App\Models\Setting;
use App\Models\Warehouse;
use App\Services\Stock\StockService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReorderService
{
    public function __construct(
        protected StockService $stockService,
    ) {}

    /**
     * Daftar produk yang perlu dibeli ulang beserta saran qty.
     * Saran = cakupan hari × rata-rata penjualan harian − stok tersedia + stok minimum.
     */
    public function suggestions(?Warehouse $warehouse = null): Collection
    {
        $coverageDays = (float) (Setting::get('reorder_coverage_days', '14') ?: 14);

        return Product::where('is_active', true)
            ->where('type', 'goods')
            ->where('min_stock', '>', 0)
            ->get()
            ->map(function (Product $product) use ($coverageDays, $warehouse) {
                $available = $warehouse
                    ? $this->stockService->availableQty($warehouse, $product)
                    : (float) $product->stockBalances()->sum('qty');

                if ($available > (float) $product->min_stock) {
                    return null;
                }

                $dailySales = $this->averageDailySales($product);
                $suggested = max(
                    (float) $product->min_stock - $available,
                    $dailySales * $coverageDays - $available,
                );
                $suggested = round(max(0, $suggested), 2);

                if ($suggested <= 0) {
                    return null;
                }

                return (object) [
                    'product' => $product,
                    'available' => $available,
                    'min_stock' => (float) $product->min_stock,
                    'daily_sales' => round($dailySales, 2),
                    'coverage_days' => $coverageDays,
                    'suggested_qty' => $suggested,
                ];
            })
            ->filter()
            ->values();
    }

    /**
     * Buat PR dari saran yang dipilih. $quantitiesByProductId = [productId => qty].
     */
    public function createPurchaseRequest(array $quantitiesByProductId, string $reason = 'Reorder otomatis'): PurchaseRequest
    {
        if (empty($quantitiesByProductId)) {
            throw new \RuntimeException('Tidak ada produk yang dipilih.');
        }

        return DB::transaction(function () use ($quantitiesByProductId, $reason) {
            $request = PurchaseRequest::create([
                'request_date' => now(),
                'reason' => $reason,
                'created_by' => auth()->id(),
            ]);

            foreach ($quantitiesByProductId as $productId => $qty) {
                if ((float) $qty <= 0) {
                    continue;
                }

                PurchaseRequestItem::create([
                    'purchase_request_id' => $request->id,
                    'product_id' => $productId,
                    'qty' => (float) $qty,
                ]);
            }

            if ($request->items()->count() === 0) {
                $request->delete();
                throw new \RuntimeException('Qty saran kosong — PR tidak dibuat.');
            }

            return $request;
        });
    }

    /**
     * Rata-rata penjualan harian 30 hari terakhir (unit dasar).
     */
    protected function averageDailySales(Product $product): float
    {
        $sold = \App\Models\SalesOrderItem::query()
            ->where('product_id', $product->id)
            ->whereHas('salesOrder', fn ($q) => $q->whereIn('status', ['confirmed', 'delivered', 'invoiced'])
                ->whereDate('order_date', '>=', now()->subDays(30)))
            ->sum('qty');

        return (float) $sold / 30;
    }
}
