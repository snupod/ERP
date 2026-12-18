<?php

namespace App\Models;

use App\Models\Concerns\HasAttachments;
use App\Models\Concerns\HasDocumentActivity;
use App\Enums\SalesOrderStatus;
use App\Services\DocumentNumberService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SalesOrder extends Model
{
    use HasAttachments;
    use HasDocumentActivity;

    protected static function booted(): void
    {
        static::creating(function (SalesOrder $order) {
            if (empty($order->code)) {
                $order->code = app(DocumentNumberService::class)->generate('SO', $order->order_date ?? now());
            }
        });
    }

    protected $fillable = [
        'code',
        'customer_id',
        'channel_id',
        'warehouse_id',
        'status',
        'order_date',
        'subtotal',
        'discount',
        'tax',
        'total',
        'notes',
        'created_by',
        'confirmed_by',
        'confirmed_at',
        'delivered_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => SalesOrderStatus::class,
            'order_date' => 'date',
            'confirmed_at' => 'datetime',
            'delivered_at' => 'datetime',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'tax' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SalesOrderItem::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function channel(): BelongsTo
    {
        return $this->belongsTo(SalesChannel::class, 'channel_id');
    }

    public function pickings(): HasMany
    {
        return $this->hasMany(Picking::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }
}
