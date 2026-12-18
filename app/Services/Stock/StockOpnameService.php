<?php

namespace App\Services\Stock;

use App\Enums\OpnameStatus;
use App\Models\StockBalance;
use App\Models\StockOpname;
use App\Services\AccountResolver;
use App\Services\DocumentNumberService;
use App\Services\PostingService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class StockOpnameService
{
    public function __construct(
        protected StockService $stockService,
        protected DocumentNumberService $documentNumber,
        protected PostingService $posting,
    ) {}

    /**
     * Sinkronkan system_qty dan diff dengan saldo stok saat ini.
     * Dipanggil setelah create/update draft.
     */
    public function syncItems(StockOpname $opname): void
    {
        foreach ($opname->items as $item) {
            $systemQty = (float) (StockBalance::where('warehouse_id', $opname->warehouse_id)
                ->where('product_id', $item->product_id)
                ->value('qty') ?? 0);

            $item->update([
                'system_qty' => $systemQty,
                'diff' => round($item->counted_qty - $systemQty, 2),
            ]);
        }
    }

    /**
     * Konfirmasi opname: selisih menjadi movement penyesuaian + jurnal.
     */
    public function confirm(StockOpname $opname): void
    {
        if ($opname->status !== OpnameStatus::Draft) {
            abort(422, 'Opname ini sudah dikonfirmasi.');
        }

        DB::transaction(function () use ($opname) {
            $opname->code ??= $this->documentNumber->generate('OPN', $opname->opname_date);

            $this->syncItems($opname);

            $date = $opname->opname_date;
            $inventoryAccount = AccountResolver::inventory();
            $adjustmentAccount = AccountResolver::inventoryAdjustment();

            foreach ($opname->items as $item) {
                $diff = (float) $item->diff;

                if ($diff == 0) {
                    continue;
                }

                $value = abs($diff) * (float) $item->product->purchase_price;

                $this->stockService->adjust(
                    $opname->warehouse,
                    $item->product,
                    $diff,
                    $date,
                    'stock_opname',
                    $opname->id,
                    'Opname ' . $opname->code,
                );

                if ($diff > 0) {
                    // Stok lebih: Dr Persediaan, Cr Selisih Persediaan
                    $this->posting->post(
                        'Selisih lebih persediaan - ' . $item->product->name . ' (' . $opname->code . ')',
                        $date,
                        [
                            ['account' => $inventoryAccount, 'debit' => $value],
                            ['account' => $adjustmentAccount, 'credit' => $value],
                        ],
                        'stock_opname',
                        $opname->id,
                    );
                } else {
                    // Stok kurang: Dr Selisih Persediaan, Cr Persediaan
                    $this->posting->post(
                        'Selisih kurang persediaan - ' . $item->product->name . ' (' . $opname->code . ')',
                        $date,
                        [
                            ['account' => $adjustmentAccount, 'debit' => $value],
                            ['account' => $inventoryAccount, 'credit' => $value],
                        ],
                        'stock_opname',
                        $opname->id,
                    );
                }
            }

            $opname->update([
                'status' => OpnameStatus::Confirmed,
                'confirmed_by' => Auth::id(),
                'confirmed_at' => now(),
            ]);
        });
    }
}
