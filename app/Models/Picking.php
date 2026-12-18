<?php

namespace App\Models;

use App\Enums\PickingStatus;
use App\Models\Concerns\HasDocumentActivity;
use App\Services\DocumentNumberService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Picking extends Model
{
    use HasDocumentActivity;

    protected $attributes = ['status' => 'draft'];

    protected $fillable = [
        'code',
        'sales_order_id',
        'warehouse_id',
        'status',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => PickingStatus::class,
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Picking $picking) {
            if (empty($picking->code)) {
                $picking->code = app(DocumentNumberService::class)->generate('PCK', now());
            }
        });
    }

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PickingItem::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
