<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FixedAsset extends Model
{
    protected $attributes = ['status' => 'active'];

    protected $fillable = [
        'code',
        'name',
        'acquired_at',
        'cost',
        'salvage_value',
        'useful_life_months',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'acquired_at' => 'date',
            'cost' => 'decimal:2',
            'salvage_value' => 'decimal:2',
        ];
    }

    public function depreciations(): HasMany
    {
        return $this->hasMany(AssetDepreciation::class);
    }

    /**
     * Beban penyusutan per bulan (garis lurus).
     */
    public function monthlyDepreciation(): float
    {
        $depreciable = (float) $this->cost - (float) $this->salvage_value;

        return round($depreciable / max(1, $this->useful_life_months), 2);
    }

    /**
     * Akumulasi penyusutan yang sudah diposting.
     */
    public function accumulatedDepreciation(): float
    {
        return (float) $this->depreciations()->sum('amount');
    }

    /**
     * Nilai buku saat ini.
     */
    public function bookValue(): float
    {
        return round((float) $this->cost - $this->accumulatedDepreciation(), 2);
    }

    /**
     * Periode berjalan berikutnya yang belum diposting (YYYY-MM).
     */
    public function nextPeriod(): ?string
    {
        $last = $this->depreciations()->orderByDesc('period')->first();

        if ($last) {
            $next = \Illuminate\Support\Carbon::parse($last->period . '-01')->addMonth();

            return $next->format('Y-m');
        }

        return $this->acquired_at->format('Y-m');
    }
}
