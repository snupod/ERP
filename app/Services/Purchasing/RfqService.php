<?php

namespace App\Services\Purchasing;

use App\Enums\PurchaseRequestStatus;
use App\Enums\RfqStatus;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseRequest;
use App\Models\Rfq;
use App\Models\RfqItem;
use App\Services\DocumentNumberService;
use App\Services\PostingService;
use App\Services\Stock\StockService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class RfqService
{
    public function __construct(
        protected StockService $stockService,
        protected PostingService $posting,
        protected DocumentNumberService $documentNumber,
    ) {}

    /**
     * Buat RFQ ke satu pemasok dari permintaan pembelian.
     */
    public function createFromRequest(PurchaseRequest $request, int $supplierId, ?string $notes = null): Rfq
    {
        if (! in_array($request->status, [PurchaseRequestStatus::Submitted, PurchaseRequestStatus::Approved], true)) {
            throw new RuntimeException('RFQ hanya bisa dibuat dari PR berstatus diajukan/disetujui.');
        }

        if ($request->items()->count() === 0) {
            throw new RuntimeException('PR tidak memiliki item.');
        }

        return DB::transaction(function () use ($request, $supplierId, $notes) {
            $rfq = Rfq::create([
                'purchase_request_id' => $request->id,
                'supplier_id' => $supplierId,
                'status' => RfqStatus::Sent,
                'notes' => $notes,
                'created_by' => Auth::id(),
            ]);

            foreach ($request->items as $item) {
                RfqItem::create([
                    'rfq_id' => $rfq->id,
                    'product_id' => $item->product_id,
                    'qty' => $item->qty,
                ]);
            }

            $rfq->logActivity('created', 'RFQ dikirim ke ' . $rfq->supplier->name);

            return $rfq;
        });
    }

    /**
     * Catat harga penawaran pemasok.
     */
    public function recordQuote(Rfq $rfq, array $pricesByItemId): void
    {
        if (! in_array($rfq->status, [RfqStatus::Sent, RfqStatus::Quoted], true)) {
            throw new RuntimeException('Hanya RFQ terkirim yang bisa diisi penawaran.');
        }

        DB::transaction(function () use ($rfq, $pricesByItemId) {
            $rfq->load('items');

            foreach ($rfq->items as $item) {
                if (isset($pricesByItemId[$item->id])) {
                    $item->update(['quoted_price' => (float) $pricesByItemId[$item->id]]);
                }
            }

            $rfq->update([
                'status' => RfqStatus::Quoted,
                'quotation_date' => now(),
            ]);

            $rfq->logActivity('status_changed', 'Penawaran pemasok dicatat');
        });
    }

    /**
     * Tandai RFQ menang → buat PO dari item + harga penawaran.
     */
    public function markWonAndCreatePo(Rfq $rfq, int $warehouseId, ?Carbon $date = null): PurchaseOrder
    {
        if ($rfq->status !== RfqStatus::Quoted) {
            throw new RuntimeException('Hanya RFQ berstatus ditawari yang bisa dijadikan PO.');
        }

        if ($rfq->purchase_request_id) {
            // Tolak RFQ lain dari PR yang sama
            Rfq::where('purchase_request_id', $rfq->purchase_request_id)
                ->where('id', '!=', $rfq->id)
                ->where('status', RfqStatus::Quoted)
                ->update(['status' => RfqStatus::Lost]);
        }

        $date ??= now();

        return DB::transaction(function () use ($rfq, $warehouseId, $date) {
            $rfq->update(['status' => RfqStatus::Won]);
            $rfq->logActivity('status_changed', 'Penawaran diterima → PO dibuat');

            $rfq->load('items.product');

            $po = PurchaseOrder::create([
                'supplier_id' => $rfq->supplier_id,
                'warehouse_id' => $warehouseId,
                'order_date' => $date,
            ]);

            foreach ($rfq->items as $item) {
                PurchaseOrderItem::create([
                    'purchase_order_id' => $po->id,
                    'product_id' => $item->product_id,
                    'qty' => $item->qty,
                    'unit_price' => $item->quoted_price > 0 ? $item->quoted_price : $item->product->purchase_price,
                ]);
            }

            app(PurchaseOrderService::class)->recalcItemSubtotals($po);

            if ($rfq->purchase_request_id) {
                $request = PurchaseRequest::find($rfq->purchase_request_id);
                $request?->update(['status' => PurchaseRequestStatus::Converted]);
                $request?->logActivity('status_changed', 'PR terpenuhi oleh PO ' . $po->code);
            }

            return $po->fresh();
        });
    }

    public function markLost(Rfq $rfq): void
    {
        if (! in_array($rfq->status, [RfqStatus::Sent, RfqStatus::Quoted], true)) {
            throw new RuntimeException('RFQ sudah diproses.');
        }

        $rfq->update(['status' => RfqStatus::Lost]);
        $rfq->logActivity('status_changed', 'Penawaran kalah/dibatalkan');
    }
}
