<?php

namespace App\Services\Purchasing;

use App\Enums\PurchaseRequestStatus;
use App\Models\PurchaseRequest;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

class PurchaseRequestService
{
    public function approve(PurchaseRequest $request): void
    {
        if ($request->status !== PurchaseRequestStatus::Submitted) {
            throw new RuntimeException('Hanya PR berstatus diajukan yang bisa disetujui.');
        }

        if ($request->items()->count() === 0) {
            throw new RuntimeException('PR tidak memiliki item.');
        }

        $request->update([
            'status' => PurchaseRequestStatus::Approved,
            'approved_by' => Auth::id(),
            'approved_at' => now(),
        ]);

        $request->logActivity('status_changed', 'Disetujui oleh ' . (Auth::user()?->name ?? '-'));
    }
}
