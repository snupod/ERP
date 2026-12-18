<?php

namespace App\Models;

use App\Enums\PayrollStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payroll extends Model
{
    protected $attributes = ['status' => 'draft'];

    protected $fillable = [
        'code',
        'period',
        'status',
        'total_gross',
        'total_deduction',
        'total_net',
        'notes',
        'created_by',
        'posted_by',
        'posted_at',
        'journal_entry_id',
    ];

    protected function casts(): array
    {
        return [
            'status' => PayrollStatus::class,
            'total_gross' => 'decimal:2',
            'total_deduction' => 'decimal:2',
            'total_net' => 'decimal:2',
            'posted_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Payroll $payroll) {
            if (empty($payroll->code)) {
                $payroll->code = 'PAYR-' . $payroll->period;
            }
        });
    }

    public function items(): HasMany
    {
        return $this->hasMany(PayrollItem::class);
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function postedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }
}
