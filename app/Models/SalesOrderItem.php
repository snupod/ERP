<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalesOrderItem extends Model
{
    protected $fillable = [
        'sales_order_id',
        'product_id',
        'uom_id',
        'factor',
        'qty',
        'qty_delivered',
        'unit_price',
        'discount',
        'subtotal',
    ];

    protected function casts(): array
    {
        return [
            'qty' => 'decimal:2',
            'factor' => 'decimal:4',
            'qty_delivered' => 'decimal:2',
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
     * Harga per unit dasar (untuk HPP memakai harga produk).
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

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
