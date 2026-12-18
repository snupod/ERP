<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Machine extends Model
{
    protected $attributes = ['status' => 'active'];

    protected $fillable = [
        'code',
        'name',
        'location',
        'status',
        'last_maintained_at',
    ];

    protected function casts(): array
    {
        return [
            'last_maintained_at' => 'date',
        ];
    }

    public function maintenanceLogs(): HasMany
    {
        return $this->hasMany(MaintenanceLog::class)->latest('log_date');
    }

    /**
     * Tanggal maintenance berikutnya (7 hari setelah terakhir dicatat, atau null).
     */
    public function nextDueDate(): ?\Illuminate\Support\Carbon
    {
        $last = $this->maintenanceLogs()->first();

        return $last?->next_due_date;
    }
}
