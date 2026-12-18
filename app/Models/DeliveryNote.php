<?php

namespace App\Models;

use App\Models\Concerns\HasDocumentActivity;
use App\Services\DocumentNumberService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryNote extends Model
{
    use HasDocumentActivity;

    protected $fillable = [
        'code',
        'sales_order_id',
        'picking_id',
        'courier',
        'tracking_number',
        'shipped_at',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'shipped_at' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (DeliveryNote $note) {
            if (empty($note->code)) {
                $note->code = app(DocumentNumberService::class)->generate('DN', $note->shipped_at ?? now());
            }
        });
    }

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class);
    }

    public function picking(): BelongsTo
    {
        return $this->belongsTo(Picking::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
