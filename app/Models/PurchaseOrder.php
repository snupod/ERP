<?php

namespace App\Models;

use App\Models\Concerns\HasAttachments;
use App\Models\Concerns\HasDocumentActivity;
use App\Enums\PurchaseOrderStatus;
use App\Services\DocumentNumberService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseOrder extends Model
{
    use HasAttachments;
    use HasDocumentActivity;

    protected static function booted(): void
    {
        static::creating(function (PurchaseOrder $order) {
            if (empty($order->code)) {
                $order->code = app(DocumentNumberService::class)->generate('PO', $order->order_date ?? now());
            }
        });
    }

    protected $fillable = [
        'code',
        'supplier_id',
        'warehouse_id',
        'status',
        'order_date',
        'expected_date',
        'subtotal',
        'discount',
        'tax',
        'total',
        'notes',
        'created_by',
        'confirmed_by',
        'confirmed_at',
        'received_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => PurchaseOrderStatus::class,
            'order_date' => 'date',
            'expected_date' => 'date',
            'confirmed_at' => 'datetime',
            'received_at' => 'datetime',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'tax' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function bills(): HasMany
    {
        return $this->hasMany(SupplierBill::class);
    }
}
