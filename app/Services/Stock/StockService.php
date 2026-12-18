<?php

namespace App\Services\Stock;

use App\Enums\MovementType;
use App\Models\LocationStock;
use App\Models\Product;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

/**
 * Satu-satunya jalur perubahan stok. Setiap metode berjalan dalam transaksi
 * DB, mencatat stock_movements, dan menyinkronkan stock_balances.
 */
class StockService
{
    /**
     * Terima barang (stok masuk).
     */
    public function receive(
        Warehouse $warehouse,
        Product $product,
        float $qty,
        ?Carbon $date = null,
        float $unitCost = 0,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $notes = null,
        ?int $locationId = null,
    ): StockMovement {
        if ($qty <= 0) {
            throw new InvalidArgumentException('Qty penerimaan harus lebih dari 0.');
        }

        return $this->record(
            $warehouse, $product, MovementType::Receipt, $qty,
            $unitCost, $date, $referenceType, $referenceId, $notes, $locationId,
        );
    }

    /**
     * Keluarkan barang (stok keluar). Validasi stok tersedia.
     */
    public function issue(
        Warehouse $warehouse,
        Product $product,
        float $qty,
        ?Carbon $date = null,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $notes = null,
        bool $checkAvailability = true,
        ?int $locationId = null,
    ): StockMovement {
        if ($qty <= 0) {
            throw new InvalidArgumentException('Qty pengeluaran harus lebih dari 0.');
        }

        if ($checkAvailability) {
            $available = $this->availableQty($warehouse, $product);

            if ($available < $qty) {
                throw new RuntimeException(sprintf(
                    'Stok tidak cukup: tersedia %s %s, diminta %s di %s.',
                    number_format($available, 2, ',', '.'),
                    $product->unit?->code ?? '-',
                    number_format($qty, 2, ',', '.'),
                    $warehouse->name,
                ));
            }

            if ($locationId !== null && $this->locationQty($locationId, $product) < $qty) {
                throw new RuntimeException('Stok di lokasi terpilih tidak cukup.');
            }
        }

        return $this->record(
            $warehouse, $product, MovementType::Issue, -$qty,
            0, $date, $referenceType, $referenceId, $notes, $locationId,
        );
    }

    /**
     * Transfer antar gudang: satu transaksi, dua movement.
     */
    public function transfer(
        Warehouse $from,
        Warehouse $to,
        Product $product,
        float $qty,
        ?Carbon $date = null,
        ?string $notes = null,
    ): array {
        if ($from->id === $to->id) {
            throw new InvalidArgumentException('Gudang asal dan tujuan tidak boleh sama.');
        }

        $date ??= now();

        return DB::transaction(function () use ($from, $to, $product, $qty, $date, $notes) {
            $out = $this->issue($from, $product, $qty, $date, 'stock_transfer', null, $notes);
            $in = $this->record(
                $to, $product, MovementType::TransferIn, $qty, 0, $date, 'stock_transfer', $out->id, $notes,
            );

            return [$out, $in];
        });
    }

    /**
     * Penyesuaian stok (dapat positif atau negatif).
     */
    public function adjust(
        Warehouse $warehouse,
        Product $product,
        float $diff,
        ?Carbon $date = null,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $notes = null,
    ): ?StockMovement {
        if ($diff == 0) {
            return null;
        }

        if ($diff < 0) {
            $available = $this->availableQty($warehouse, $product);

            if (abs($diff) > $available + 1e-9) {
                throw new RuntimeException(sprintf(
                    'Penyesuaian minus melebihi stok tersedia (%s).',
                    number_format($available, 2, ',', '.'),
                ));
            }
        }

        return $this->record(
            $warehouse, $product, MovementType::Adjustment, $diff,
            (float) $product->purchase_price, $date, $referenceType, $referenceId, $notes,
        );
    }

    /**
     * Stok tersedia per gudang.
     */
    public function availableQty(Warehouse $warehouse, Product $product): float
    {
        $balance = StockBalance::where('warehouse_id', $warehouse->id)
            ->where('product_id', $product->id)
            ->first();

        return (float) ($balance?->qty ?? 0);
    }

    /**
     * Stok per lokasi rak.
     */
    public function locationQty(int $locationId, Product $product): float
    {
        $stock = LocationStock::where('warehouse_location_id', $locationId)
            ->where('product_id', $product->id)
            ->first();

        return (float) ($stock?->qty ?? 0);
    }

    protected function record(
        Warehouse $warehouse,
        Product $product,
        MovementType $type,
        float $qty,
        float $unitCost,
        ?Carbon $date = null,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $notes = null,
        ?int $locationId = null,
    ): StockMovement {
        return DB::transaction(function () use ($warehouse, $product, $type, $qty, $unitCost, $date, $referenceType, $referenceId, $notes, $locationId) {
            $movement = StockMovement::create([
                'warehouse_id' => $warehouse->id,
                'warehouse_location_id' => $locationId,
                'product_id' => $product->id,
                'type' => $type,
                'qty' => $qty,
                'unit_cost' => $unitCost,
                'movement_date' => $date ?? now(),
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'notes' => $notes,
                'created_by' => Auth::id(),
            ]);

            $balance = StockBalance::firstOrNew([
                'product_id' => $product->id,
                'warehouse_id' => $warehouse->id,
            ]);

            $balance->qty = (float) ($balance->qty ?? 0) + $qty;
            $balance->save();

            // Sinkronkan saldo per lokasi bila lokasi ditentukan
            if ($locationId !== null) {
                $locationStock = LocationStock::firstOrNew([
                    'warehouse_location_id' => $locationId,
                    'product_id' => $product->id,
                ]);
                $locationStock->qty = (float) ($locationStock->qty ?? 0) + $qty;
                $locationStock->save();
            }

            return $movement;
        });
    }
}
