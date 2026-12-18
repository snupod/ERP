<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicantActivity extends Model
{
    protected $fillable = [
        'job_applicant_id',
        'type',
        'summary',
        'activity_date',
        'created_by',
    ];

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(JobApplicant::class, 'job_applicant_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
