<?php

namespace App\Models\Concerns;

use App\Models\DocumentActivity;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Dokumen bisnis yang mencatat riwayat kejadian (audit trail).
 */
trait HasDocumentActivity
{
    public function documentActivities(): HasMany
    {
        return $this->hasMany(DocumentActivity::class, 'document_id')
            ->where('document_type', static::class);
    }

    public function logActivity(string $event, ?string $description = null): DocumentActivity
    {
        return DocumentActivity::create([
            'document_type' => static::class,
            'document_id' => $this->id,
            'event' => $event,
            'description' => $description,
            'user_id' => auth()->id(),
        ]);
    }
}
