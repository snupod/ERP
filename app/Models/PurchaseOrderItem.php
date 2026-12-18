<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseOrderItem extends Model
{
    protected $fillable = [
        'purchase_order_id',
        'product_id',
        'uom_id',
        'factor',
        'qty',
        'qty_received',
        'unit_price',
        'discount',
        'subtotal',
    ];

    protected function casts(): array
    {
        return [
            'qty' => 'decimal:2',
            'factor' => 'decimal:4',
            'qty_received' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'discount' => 'decimal:2',
            'subtotal' => 'decimal:2',
        ];
    }

    /**
     * Qty dalam unit dasar produk (untuk pergerakan stok).
     */
    public function baseQty(): float
    {
        return round((float) $this->qty * (float) $this->factor, 4);
    }

    /**
     * Harga per unit dasar.
     */
    public function baseUnitPrice(): float
    {
        $factor = max(0.0001, (float) $this->factor);

        return round((float) $this->unit_price / $factor, 2);
    }

    public function uom(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
