<?php

namespace App\Models;

use App\Models\Concerns\HasAttachments;
use App\Models\Concerns\HasDocumentActivity;
use App\Enums\ProjectStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    use HasAttachments;
    use HasDocumentActivity;

    protected $attributes = ['status' => 'planning'];

    protected $fillable = [
        'code',
        'name',
        'customer_id',
        'budget',
        'status',
        'start_date',
        'end_date',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'status' => ProjectStatus::class,
            'budget' => 'decimal:2',
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Project $project) {
            if (empty($project->code)) {
                $project->code = 'PRJ-' . str_pad((string) ((static::max('id') ?? 0) + 1), 4, '0', STR_PAD_LEFT);
            }
        });
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(ProjectTask::class);
    }

    public function milestones(): HasMany
    {
        return $this->hasMany(ProjectMilestone::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(ProjectExpense::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /**
     * Total realisasi biaya.
     */
    public function totalExpenses(): float
    {
        return (float) $this->expenses()->sum('amount');
    }

    /**
     * Nilai milestone yang sudah diinvois.
     */
    public function totalInvoiced(): float
    {
        return (float) $this->milestones()->whereNotNull('invoice_id')->sum('value');
    }

    /**
     * Rata-rata progres tugas (persen).
     */
    public function averageProgress(): int
    {
        $tasks = $this->tasks;

        if ($tasks->isEmpty()) {
            return 0;
        }

        return (int) round($tasks->avg('progress'));
    }
}
