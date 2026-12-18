<?php

namespace App\Services\Assets;

use App\Models\Account;
use App\Models\AssetDepreciation;
use App\Models\FixedAsset;
use App\Services\AccountResolver;
use App\Services\PostingService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DepreciationService
{
    public function __construct(
        protected PostingService $posting,
    ) {}

    /**
     * Posting penyusutan bulan berjalan untuk semua aset aktif.
     * Metode garis lurus; satu jurnal massal per bulan.
     */
    public function postCurrentMonth(?string $period = null, ?Carbon $date = null): array
    {
        $period ??= now()->format('Y-m');
        $date ??= Carbon::parse($period . '-01')->endOfMonth();
        $posted = [];

        DB::transaction(function () use ($period, $date, &$posted) {
            $lines = [];
            $depreciationAccount = Account::where('code', '5700')->first();
            $accumulatedAccount = Account::where('code', '1600')->first();
            $total = 0.0;

            $assets = FixedAsset::where('status', 'active')
                ->whereDate('acquired_at', '<=', $date->toDateString())
                ->get();

            foreach ($assets as $asset) {
                // Hanya periode >= bulan perolehan, dan belum diposting
                if ($period < $asset->acquired_at->format('Y-m')) {
                    continue;
                }

                if ($asset->depreciations()->where('period', $period)->exists()) {
                    continue;
                }

                // Berhenti bila akumulasi sudah mencapai nilai penyusutan penuh
                $depreciable = (float) $asset->cost - (float) $asset->salvage_value;

                if ($asset->accumulatedDepreciation() >= $depreciable - 0.01) {
                    continue;
                }

                $amount = min($asset->monthlyDepreciation(), max(0, $depreciable - $asset->accumulatedDepreciation()));

                if ($amount <= 0) {
                    continue;
                }

                $depreciation = AssetDepreciation::create([
                    'fixed_asset_id' => $asset->id,
                    'period' => $period,
                    'amount' => $amount,
                ]);

                $lines[] = ['account' => $depreciationAccount, 'debit' => $amount, 'description' => $asset->code . ' - ' . $asset->name];
                $lines[] = ['account' => $accumulatedAccount, 'credit' => $amount, 'description' => $asset->code . ' - ' . $asset->name];
                $total += $amount;
                $posted[] = $asset->code;
            }

            if (! empty($lines)) {
                $entry = $this->posting->post(
                    'Penyusutan aset tetap periode ' . $period,
                    $date,
                    $lines,
                    'asset_depreciation',
                    null,
                );

                AssetDepreciation::where('period', $period)->whereNull('journal_entry_id')->update([
                    'journal_entry_id' => $entry->id,
                ]);
            }
        });

        return $posted;
    }
}
