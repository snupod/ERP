<?php

namespace App\Services\Finance;

use App\Models\Account;
use App\Models\DocumentActivity;
use App\Models\JournalEntry;
use App\Models\PettyCashTransaction;
use App\Services\DocumentNumberService;
use App\Services\PostingService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class PettyCashService
{
    public function __construct(
        protected DocumentNumberService $documentNumber,
        protected PostingService $posting,
    ) {}

    /**
     * Top-up kas kecil: Dr Kas Kecil / Cr sumber (kas utama atau bank).
     */
    public function topUp(float $amount, Carbon|string|null $date, Account $sourceAccount, string $description): PettyCashTransaction
    {
        $date = $date ? Carbon::parse($date) : now();

        $pettyAccount = $this->pettyAccount();

        return $this->record('in', $amount, $date, $description, null, function (PettyCashTransaction $transaction) use ($pettyAccount, $sourceAccount, $amount) {
            return $this->posting->post(
                'Top-up kas kecil: ' . $transaction->description,
                $transaction->transaction_date,
                [
                    ['account' => $pettyAccount, 'debit' => $amount],
                    ['account' => $sourceAccount, 'credit' => $amount],
                ],
                'petty_cash',
                $transaction->id,
            );
        });
    }

    /**
     * Pengeluaran kas kecil: Dr akun beban / Cr Kas Kecil.
     */
    public function spend(float $amount, Carbon|string|null $date, Account $expenseAccount, string $description): PettyCashTransaction
    {
        $date = $date ? Carbon::parse($date) : now();

        if ($expenseAccount->type === 'asset' && ! $expenseAccount->is_cash) {
            // akun aset non-kas tidak wajar untuk pengeluaran; tetap diizinkan tapi diingatkan via exception
            throw new InvalidArgumentException('Pilih akun beban untuk pengeluaran kas kecil.');
        }

        $pettyAccount = $this->pettyAccount();

        $this->assertEnoughBalance($amount);

        return $this->record('out', $amount, $date, $description, $expenseAccount, function (PettyCashTransaction $transaction) use ($pettyAccount, $expenseAccount, $amount) {
            return $this->posting->post(
                'Kas kecil: ' . $transaction->description,
                $transaction->transaction_date,
                [
                    ['account' => $expenseAccount, 'debit' => $amount],
                    ['account' => $pettyAccount, 'credit' => $amount],
                ],
                'petty_cash',
                $transaction->id,
            );
        });
    }

    /**
     * Saldo kas kecil saat ini.
     */
    public function balance(): float
    {
        $in = (float) PettyCashTransaction::where('type', 'in')->sum('amount');
        $out = (float) PettyCashTransaction::where('type', 'out')->sum('amount');

        return round($in - $out, 2);
    }

    protected function record(
        string $type,
        float $amount,
        Carbon $date,
        string $description,
        ?Account $expenseAccount,
        \Closure $postJournal,
    ): PettyCashTransaction {
        if ($amount <= 0) {
            throw new InvalidArgumentException('Nominal harus lebih dari 0.');
        }

        return DB::transaction(function () use ($type, $amount, $date, $description, $expenseAccount, $postJournal) {
            $transaction = PettyCashTransaction::create([
                'code' => $this->documentNumber->generate('PET', $date),
                'type' => $type,
                'transaction_date' => $date,
                'amount' => $amount,
                'expense_account_id' => $expenseAccount?->id,
                'description' => $description,
                'created_by' => Auth::id(),
            ]);

            $entry = $postJournal($transaction);

            $transaction->update(['journal_entry_id' => $entry->id]);

            return $transaction;
        });
    }

    protected function pettyAccount(): Account
    {
        $account = Account::where('code', '1110')->first();

        if (! $account) {
            throw new RuntimeException('Akun Kas Kecil (1110) tidak ditemukan.');
        }

        return $account;
    }

    protected function assertEnoughBalance(float $amount): void
    {
        if ($amount > $this->balance() + 1e-9) {
            throw new RuntimeException(sprintf(
                'Saldo kas kecil tidak cukup (%s).',
                number_format($this->balance(), 0, ',', '.'),
            ));
        }
    }
}
