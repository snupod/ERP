<?php

namespace App\Services\Manufacturing;

use App\Models\Bom;
use App\Models\Product;
use App\Models\Warehouse;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestItem;
use App\Models\Setting;
use App\Models\WorkOrder;
use App\Services\Stock\StockService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class MrpService
{
    public function __construct(
        protected StockService $stockService,
    ) {}

    /**
     * Hitung kebutuhan bahan (net requirement) untuk satu SO.
     *
     * Untuk setiap item barang jadi dengan BOM aktif:
     *  - kebutuhan FG = qty SO − stok FG tersedia
     *  - kebutuhan komponen = kebutuhan FG × qty BOM − stok komponen
     *
     * @return array{ fg_needs: Collection, component_needs: Collection, fg_available: float }
     */
    public function calculateForSalesOrder(\App\Models\SalesOrder $order): array
    {
        $order->load('items.product');
        $fgNeeds = collect();
        $componentNeeds = collect();
        $totalFgAvailable = 0.0;

        foreach ($order->items as $item) {
            $product = $item->product;

            if ($product->type->value !== 'goods') {
                continue;
            }

            $bom = Bom::where('product_id', $product->id)->where('is_active', true)->first();

            if (! $bom) {
                continue;
            }

            $needed = max(0, $item->baseQty() - $this->stockService->availableQty($order->warehouse, $product));
            $totalFgAvailable += $this->stockService->availableQty($order->warehouse, $product);

            if ($needed > 0) {
                $fgNeeds->push((object) [
                    'product' => $product,
                    'bom' => $bom,
                    'needed_qty' => round($needed, 2),
                ]);
            }

            // Kebutuhan komponen dari seluruh qty SO (bukan hanya kekurangan FG)
            $bom->load('items.product');

            foreach ($bom->items as $bomItem) {
                $required = round((float) $bomItem->qty * $item->baseQty(), 2);
                $available = $this->stockService->availableQty($order->warehouse, $bomItem->product);
                $shortage = max(0, $required - $available);

                $existing = $componentNeeds->firstWhere('product.id', $bomItem->product->id);

                if ($existing) {
                    $existing->required += $required;
                    $existing->available = $available;
                    $existing->shortage = max(0, $existing->required - $available);
                } else {
                    $componentNeeds->push((object) [
                        'product' => $bomItem->product,
                        'required' => $required,
                        'available' => $available,
                        'shortage' => $shortage,
                    ]);
                }
            }
        }

        return [
            'fg_needs' => $fgNeeds,
            'component_needs' => $componentNeeds->filter(fn ($n) => $n->shortage > 0)->values(),
            'fg_available' => $totalFgAvailable,
        ];
    }

    /**
     * Buat work order dari kebutuhan FG hasil MRP.
     */
    public function createWorkOrder(Bom $bom, Warehouse $warehouse, float $qty): WorkOrder
    {
        return DB::transaction(function () use ($bom, $warehouse, $qty) {
            return WorkOrder::create([
                'bom_id' => $bom->id,
                'warehouse_id' => $warehouse->id,
                'qty' => $qty,
                'order_date' => now(),
            ]);
        });
    }

    /**
     * Buat PR dari kekurangan komponen hasil MRP.
     */
    public function createPurchaseRequest(Collection $componentNeeds, Warehouse $warehouse): PurchaseRequest
    {
        $needs = $componentNeeds->filter(fn ($n) => $n->shortage > 0);

        if ($needs->isEmpty()) {
            throw new \RuntimeException('Tidak ada kekurangan bahan baku.');
        }

        return DB::transaction(function () use ($needs) {
            $request = PurchaseRequest::create([
                'request_date' => now(),
                'reason' => 'MRP — kekurangan bahan baku untuk SO',
                'created_by' => auth()->id(),
            ]);

            foreach ($needs as $need) {
                PurchaseRequestItem::create([
                    'purchase_request_id' => $request->id,
                    'product_id' => $need->product->id,
                    'qty' => round($need->shortage, 2),
                    'notes' => 'Kebutuhan ' . $need->required . ' − tersedia ' . $need->available,
                ]);
            }

            return $request;
        });
    }
}
