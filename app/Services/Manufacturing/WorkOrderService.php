<?php

namespace App\Services\Manufacturing;

use App\Enums\WorkOrderStatus;
use App\Models\Account;
use App\Models\Bom;
use App\Models\Setting;
use App\Models\WorkOrder;
use App\Services\AccountResolver;
use App\Services\PostingService;
use App\Services\Stock\StockService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class WorkOrderService
{
    public function __construct(
        protected StockService $stockService,
        protected PostingService $posting,
    ) {}

    /**
     * Selesaikan work order: konsumsi komponen BOM, hasilkan barang jadi,
     * dan posting jurnal reclass persediaan. QC wajib bila setting aktif.
     */
    public function complete(WorkOrder $workOrder): void
    {
        if ($workOrder->status !== WorkOrderStatus::Draft) {
            throw new RuntimeException('Hanya work order berstatus draft yang bisa diselesaikan.');
        }

        if ((bool) Setting::get('require_qc_before_wo', '0') && ! $workOrder->hasPassedQc()) {
            throw new RuntimeException('WO belum lulus QC — catat pemeriksaan kualitas terlebih dahulu.');
        }

        $bom = $workOrder->bom;

        if ($bom->items()->count() === 0) {
            throw new RuntimeException('BOM harus memiliki komponen terlebih dahulu.');
        }

        DB::transaction(function () use ($workOrder, $bom) {
            $date = $workOrder->order_date;
            $componentCost = 0.0;

            $bom->load('items.product');

            foreach ($bom->items as $item) {
                $product = $item->product;
                $qtyNeeded = round((float) $item->qty * (float) $workOrder->qty, 4);

                $this->stockService->issue(
                    $workOrder->warehouse,
                    $product,
                    $qtyNeeded,
                    $date,
                    'work_order',
                    $workOrder->id,
                    'Konsumsi WO ' . $workOrder->code,
                );

                $componentCost += $qtyNeeded * (float) $product->purchase_price;
            }

            $finishedCost = round($componentCost, 2);

            $this->stockService->receive(
                $workOrder->warehouse,
                $bom->product,
                (float) $workOrder->qty,
                $date,
                $workOrder->qty > 0 ? $finishedCost / (float) $workOrder->qty : 0,
                'work_order',
                $workOrder->id,
                'Hasil produksi WO ' . $workOrder->code,
            );

            // Jurnal reclass: Dr Persediaan Barang Jadi / Cr Persediaan komponen
            $finishedAccount = Account::where('code', '1410')->first();

            $this->posting->post(
                'Produksi ' . $workOrder->code . ' — ' . $bom->product->name . ' × ' . $workOrder->qty,
                $date,
                [
                    ['account' => $finishedAccount, 'debit' => $finishedCost],
                    ['account' => AccountResolver::inventory(), 'credit' => $finishedCost],
                ],
                'work_order',
                $workOrder->id,
            );

            $workOrder->update([
                'status' => WorkOrderStatus::Completed,
                'total_cost' => $finishedCost,
                'completed_at' => now(),
            ]);

            $workOrder->logActivity('status_changed', 'Produksi selesai: komponen dikonsumsi & barang jadi dihasilkan');
        });
    }

    public function cancel(WorkOrder $workOrder): void
    {
        if ($workOrder->status !== WorkOrderStatus::Draft) {
            throw new RuntimeException('Work order yang sudah selesai tidak bisa dibatalkan.');
        }

        $workOrder->update(['status' => WorkOrderStatus::Cancelled]);
        $workOrder->logActivity('status_changed', 'Dibatalkan oleh ' . (Auth::user()?->name ?? '-'));
    }
}
