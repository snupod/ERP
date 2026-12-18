<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PerformanceReview extends Model
{
    protected $fillable = [
        'employee_id',
        'period',
        'reviewer_id',
        'quality_score',
        'discipline_score',
        'teamwork_score',
        'notes',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function averageScore(): float
    {
        return round(($this->quality_score + $this->discipline_score + $this->teamwork_score) / 3, 1);
    }
}
