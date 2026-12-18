<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobApplicant extends Model
{
    protected $fillable = [
        'job_vacancy_id',
        'name',
        'email',
        'phone',
        'cv_path',
        'status',
        'applied_at',
        'employee_id',
    ];

    protected function casts(): array
    {
        return [
            'applied_at' => 'date',
        ];
    }

    protected $attributes = ['status' => 'applied'];

    public function vacancy(): BelongsTo
    {
        return $this->belongsTo(JobVacancy::class, 'job_vacancy_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(ApplicantActivity::class)->latest('activity_date');
    }
}
