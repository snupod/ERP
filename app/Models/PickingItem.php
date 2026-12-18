<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PickingItem extends Model
{
    protected $fillable = [
        'picking_id',
        'product_id',
        'warehouse_location_id',
        'qty',
        'picked_qty',
    ];

    protected function casts(): array
    {
        return [
            'qty' => 'decimal:2',
            'picked_qty' => 'decimal:2',
        ];
    }

    public function picking(): BelongsTo
    {
        return $this->belongsTo(Picking::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(WarehouseLocation::class, 'warehouse_location_id');
    }
}
