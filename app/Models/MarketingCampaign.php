<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MarketingCampaign extends Model
{
    protected $fillable = [
        'code',
        'name',
        'channel',
        'budget',
        'start_date',
        'end_date',
        'status',
        'notes',
    ];

    protected $attributes = ['status' => 'draft'];

    protected function casts(): array
    {
        return [
            'budget' => 'decimal:2',
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (MarketingCampaign $campaign) {
            if (empty($campaign->code)) {
                $campaign->code = 'CMP-' . str_pad((string) ((static::max('id') ?? 0) + 1), 4, '0', STR_PAD_LEFT);
            }
        });
    }

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class, 'campaign_id');
    }

    /**
     * Statistik kampanye sederhana.
     */
    public function statistics(): array
    {
        $leads = $this->leads;

        return [
            'leads' => $leads->count(),
            'won' => $leads->where('status', 'won')->count(),
            'lost' => $leads->where('status', 'lost')->count(),
            'potential_value' => (float) $leads->whereNotIn('status', ['lost'])->sum('estimated_value'),
            'won_value' => (float) $leads->where('status', 'won')->sum('estimated_value'),
        ];
    }
}
