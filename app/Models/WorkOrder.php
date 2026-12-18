<?php

namespace App\Models;

use App\Enums\WorkOrderStatus;
use App\Models\Concerns\HasAttachments;
use App\Services\DocumentNumberService;
use App\Models\Concerns\HasDocumentActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class WorkOrder extends Model
{
    use HasAttachments;
    use HasDocumentActivity;

    protected $attributes = ['status' => 'draft'];

    protected $fillable = [
        'code',
        'bom_id',
        'warehouse_id',
        'status',
        'qty',
        'order_date',
        'planned_start',
        'planned_end',
        'total_cost',
        'notes',
        'created_by',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => WorkOrderStatus::class,
            'qty' => 'decimal:2',
            'order_date' => 'date',
            'planned_start' => 'date',
            'planned_end' => 'date',
            'total_cost' => 'decimal:2',
            'completed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (WorkOrder $order) {
            if (empty($order->code)) {
                $order->code = app(DocumentNumberService::class)->generate('WO', $order->order_date ?? now());
            }
        });
    }

    public function bom(): BelongsTo
    {
        return $this->belongsTo(Bom::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function qcChecks(): MorphMany
    {
        return $this->morphMany(QcCheck::class, 'qcable');
    }

    /**
     * QC lulus tersedia (validasi sebelum selesai bila setting aktif).
     */
    public function hasPassedQc(): bool
    {
        return $this->qcChecks()->where('status', 'passed')->exists();
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
