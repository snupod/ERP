<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JournalEntry extends Model
{
    protected $fillable = [
        'code',
        'entry_date',
        'description',
        'reference_type',
        'reference_id',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'entry_date' => 'date',
        ];
    }

    public function details(): HasMany
    {
        return $this->hasMany(JournalDetail::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Total debit (harus sama dengan total kredit).
     */
    public function totalDebit(): float
    {
        return (float) $this->details()->sum('debit');
    }

    public function totalCredit(): float
    {
        return (float) $this->details()->sum('credit');
    }
}
