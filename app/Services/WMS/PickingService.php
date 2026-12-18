<?php

namespace App\Services\WMS;

use App\Enums\PickingStatus;
use App\Models\DeliveryNote;
use App\Models\Picking;
use App\Models\SalesOrder;
use App\Services\Sales\SalesOrderService;
use App\Services\Stock\StockService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PickingService
{
    public function __construct(
        protected StockService $stockService,
        protected SalesOrderService $salesOrderService,
    ) {}

    /**
     * Buat picking list dari SO yang sudah dikonfirmasi.
     */
    public function createFromSalesOrder(SalesOrder $order): Picking
    {
        $order->load('items.product');

        $goods = $order->items->filter(fn ($item) => $item->product->type->value === 'goods');

        if ($goods->isEmpty()) {
            throw new RuntimeException('SO ini tidak memiliki item barang.');
        }

        if (Picking::where('sales_order_id', $order->id)->where('status', '!=', PickingStatus::Cancelled->value)->exists()) {
            throw new RuntimeException('SO ini sudah memiliki picking list aktif.');
        }

        return DB::transaction(function () use ($order, $goods) {
            $picking = Picking::create([
                'sales_order_id' => $order->id,
                'warehouse_id' => $order->warehouse_id,
                'created_by' => Auth::id(),
            ]);

            foreach ($goods as $item) {
                $picking->items()->create([
                    'product_id' => $item->product_id,
                    'qty' => $item->baseQty(),
                ]);
            }

            return $picking;
        });
    }

    /**
     * Tandai semua item diambil dari lokasi. Validasi ketersediaan saja —
     * stok benar-benar berkurang saat SO dikirim (markShipped → deliver)
     * agar tidak ada pengurangan ganda.
     */
    public function markPicked(Picking $picking, array $pickedQtyByItemId, array $locationByItemId = []): void
    {
        if ($picking->status !== PickingStatus::Draft) {
            throw new RuntimeException('Hanya picking draft yang bisa diproses.');
        }

        DB::transaction(function () use ($picking, $pickedQtyByItemId, $locationByItemId) {
            $picking->load('items.product');

            foreach ($picking->items as $item) {
                $qty = (float) ($pickedQtyByItemId[$item->id] ?? $item->qty);
                $locationId = $locationByItemId[$item->id] ?? null;

                $available = $this->stockService->availableQty($picking->warehouse, $item->product);

                if ($available < $qty) {
                    throw new RuntimeException(sprintf(
                        'Stok %s tidak cukup: tersedia %s, diminta %s.',
                        $item->product->name,
                        number_format($available, 2, ',', '.'),
                        number_format($qty, 2, ',', '.'),
                    ));
                }

                if ($locationId !== null && $this->stockService->locationQty($locationId, $item->product) < $qty) {
                    throw new RuntimeException('Stok di lokasi terpilih tidak cukup untuk ' . $item->product->name . '.');
                }

                $item->update([
                    'picked_qty' => $qty,
                    'warehouse_location_id' => $locationId,
                ]);
            }

            $picking->update(['status' => PickingStatus::Picked]);
            $picking->logActivity('status_changed', 'Barang diambil dari lokasi gudang');
        });
    }

    public function markPacked(Picking $picking): void
    {
        if ($picking->status !== PickingStatus::Picked) {
            throw new RuntimeException('Picking harus berstatus diambil sebelum dikemas.');
        }

        $picking->update(['status' => PickingStatus::Packed]);
        $picking->logActivity('status_changed', 'Barang dikemas');
    }

    /**
     * Kirim → buat surat jalan + auto-deliver SO (stok keluar sekali,
     * lokasi dikonsumsi sesuai picking, HPP tercatat).
     */
    public function markShipped(Picking $picking, ?string $courier = null, ?string $trackingNumber = null, ?string $notes = null): DeliveryNote
    {
        if ($picking->status !== PickingStatus::Packed) {
            throw new RuntimeException('Picking harus berstatus dikemas sebelum dikirim.');
        }

        return DB::transaction(function () use ($picking, $courier, $trackingNumber, $notes) {
            $order = $picking->salesOrder;

            // Auto-deliver SO bila belum — stok & HPP hanya di sini
            if ($order->status->value === 'confirmed') {
                app(SalesOrderService::class)->deliver($order->fresh(), $picking->fresh());
            }

            $note = DeliveryNote::create([
                'sales_order_id' => $picking->sales_order_id,
                'picking_id' => $picking->id,
                'courier' => $courier,
                'tracking_number' => $trackingNumber,
                'shipped_at' => now(),
                'notes' => $notes,
                'created_by' => Auth::id(),
            ]);

            $picking->update(['status' => PickingStatus::Shipped]);
            $picking->logActivity('status_changed', 'Barang dikirim dengan surat jalan ' . $note->code);

            return $note;
        });
    }
}
