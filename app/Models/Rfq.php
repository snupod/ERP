<?php

namespace App\Models;

use App\Enums\RfqStatus;
use App\Models\Concerns\HasDocumentActivity;
use App\Services\DocumentNumberService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rfq extends Model
{
    use HasDocumentActivity;

    protected $attributes = ['status' => 'sent'];

    protected $fillable = [
        'code',
        'purchase_request_id',
        'supplier_id',
        'status',
        'quotation_date',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => RfqStatus::class,
            'quotation_date' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Rfq $rfq) {
            if (empty($rfq->code)) {
                $rfq->code = app(DocumentNumberService::class)->generate('RFQ', now());
            }
        });
    }

    public function purchaseRequest(): BelongsTo
    {
        return $this->belongsTo(PurchaseRequest::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(RfqItem::class);
    }

    /**
     * Total nilai penawaran (qty × harga penawaran per item).
     */
    public function quotedTotal(): float
    {
        $this->loadMissing('items');

        return round($this->items->sum(fn (RfqItem $item) => (float) $item->qty * (float) $item->quoted_price), 2);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
