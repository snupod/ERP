<?php

namespace App\Services;

use App\Models\DocumentSequence;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DocumentNumberService
{
    /**
     * Generate nomor dokumen berurutan per tipe per bulan.
     * Format: {TYPE}-{YYYYMM}-{0001}. Harus dipanggil di dalam transaksi DB
     * agar sequence di-lock dan tidak bentrok.
     */
    public function generate(string $type, ?Carbon $date = null): string
    {
        $date ??= now();
        $period = $date->format('Ym');

        $sequence = DocumentSequence::query()
            ->where('type', $type)
            ->where('period', $period)
            ->lockForUpdate()
            ->first();

        if ($sequence === null) {
            $sequence = DocumentSequence::create([
                'type' => $type,
                'period' => $period,
                'next_number' => 1,
            ]);
        }

        $number = $sequence->next_number;
        $sequence->increment('next_number');

        return sprintf('%s-%s-%04d', strtoupper($type), $period, $number);
    }
}
