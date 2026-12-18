<?php

namespace App\Models;

use App\Enums\ReturnStatus;
use App\Models\Concerns\HasAttachments;
use App\Services\DocumentNumberService;
use App\Models\Concerns\HasDocumentActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseReturn extends Model
{
    use HasAttachments;
    use HasDocumentActivity;

    protected $attributes = ['status' => 'draft'];

    protected $fillable = [
        'code',
        'purchase_order_id',
        'supplier_id',
        'warehouse_id',
        'status',
        'return_date',
        'subtotal',
        'tax',
        'total',
        'reason',
        'created_by',
        'confirmed_by',
        'confirmed_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => ReturnStatus::class,
            'return_date' => 'date',
            'confirmed_at' => 'datetime',
            'subtotal' => 'decimal:2',
            'tax' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (PurchaseReturn $return) {
            if (empty($return->code)) {
                $return->code = app(DocumentNumberService::class)->generate('PRB', $return->return_date ?? now());
            }
        });
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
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
        return $this->hasMany(PurchaseReturnItem::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }
}
