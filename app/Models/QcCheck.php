<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class QcCheck extends Model
{
    protected $fillable = [
        'qcable_type',
        'qcable_id',
        'product_id',
        'qty_checked',
        'qty_passed',
        'qty_failed',
        'status',
        'notes',
        'inspector_id',
    ];

    protected function casts(): array
    {
        return [
            'qty_checked' => 'decimal:2',
            'qty_passed' => 'decimal:2',
            'qty_failed' => 'decimal:2',
        ];
    }

    public function qcable(): MorphTo
    {
        return $this->morphTo();
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspector_id');
    }
}
