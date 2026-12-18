<?php

namespace App\Services;

use Illuminate\Support\Facades\Auth;
use RuntimeException;

class ApprovalGate
{
    /**
     * Validasi user yang login boleh meng-approve dokumen bernilai $total.
     * Super Admin bebas limit; user tanpa limit (NULL) juga bebas.
     */
    public static function assertCanApprove(float $total, string $docLabel): void
    {
        $user = Auth::user();

        if (! $user) {
            return;
        }

        if ($user->hasRole('Super Admin')) {
            return;
        }

        $limit = $user->approval_limit;

        if ($limit !== null && $total > (float) $limit) {
            throw new RuntimeException(sprintf(
                '%s senilai Rp %s melebihi limit approval Anda (Rp %s). Minta konfirmasi dari user dengan limit lebih tinggi.',
                $docLabel,
                number_format($total, 0, ',', '.'),
                number_format((float) $limit, 0, ',', '.'),
            ));
        }
    }

    /**
     * Kirim notifikasi database ke semua user yang memiliki salah satu role.
     */
    public static function notifyRoles(array $roles, string $title, string $body, ?string $url = null): void
    {
        $recipients = \App\Models\User::role($roles)->where('is_active', true)->get();

        if ($recipients->isEmpty()) {
            return;
        }

        $notification = \Filament\Notifications\Notification::make()
            ->title($title)
            ->body($body);

        if ($url !== null) {
            $notification->actions([
                \Filament\Actions\Action::make('Lihat')->url($url),
            ]);
        }

        $notification->sendToDatabase($recipients);
    }
}
