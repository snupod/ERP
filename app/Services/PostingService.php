<?php

namespace App\Services;

use App\Models\Account;
use App\Models\JournalDetail;
use App\Models\JournalEntry;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PostingService
{
    public function __construct(
        protected DocumentNumberService $documentNumber,
    ) {}

    /**
     * Posting jurnal berimbang. Harus dipanggil di dalam transaksi DB yang sama
     * dengan kejadian bisnisnya.
     *
     * @param  array<int, array{account: \App\Models\Account|int|string, debit?: float|string, credit?: float|string, description?: string}>  $lines
     */
    public function post(
        string $description,
        Carbon|string|null $date,
        array $lines,
        ?string $referenceType = null,
        ?int $referenceId = null,
    ): JournalEntry {
        $date = $date ? Carbon::parse($date) : now();

        $details = [];

        foreach ($lines as $line) {
            $debit = (float) ($line['debit'] ?? 0);
            $credit = (float) ($line['credit'] ?? 0);

            if ($debit <= 0 && $credit <= 0) {
                continue;
            }

            if ($debit > 0 && $credit > 0) {
                throw new InvalidArgumentException('Satu baris jurnal tidak boleh debit dan kredit sekaligus.');
            }

            $details[] = [
                'account' => $line['account'],
                'description' => $line['description'] ?? null,
                'debit' => $debit,
                'credit' => $credit,
            ];
        }

        if (empty($details)) {
            throw new InvalidArgumentException('Jurnal harus memiliki minimal satu baris bernilai.');
        }

        $totalDebit = array_sum(array_column($details, 'debit'));
        $totalCredit = array_sum(array_column($details, 'credit'));

        if (round($totalDebit - $totalCredit, 2) !== 0.0) {
            throw new InvalidArgumentException(
                sprintf('Jurnal tidak berimbang: debit %.2f vs kredit %.2f.', $totalDebit, $totalCredit)
            );
        }

        $entry = JournalEntry::create([
            'code' => $this->documentNumber->generate('JE', $date),
            'entry_date' => $date,
            'description' => $description,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'created_by' => Auth::id(),
        ]);

        foreach ($details as $detail) {
            JournalDetail::create([
                'journal_entry_id' => $entry->id,
                'account_id' => $this->resolveAccountId($detail['account']),
                'description' => $detail['description'],
                'debit' => $detail['debit'],
                'credit' => $detail['credit'],
            ]);
        }

        return $entry;
    }

    protected function resolveAccountId(Account|int|string $account): int
    {
        if ($account instanceof Account) {
            return $account->id;
        }

        if (is_int($account)) {
            return $account;
        }

        $found = Account::where('code', $account)->first();

        if ($found === null) {
            throw new InvalidArgumentException("Akun dengan kode '{$account}' tidak ditemukan.");
        }

        return $found->id;
    }
}
