<?php

namespace App\Services\Reports;

use App\Enums\AccountType;
use App\Models\Account;
use App\Models\JournalDetail;
use App\Models\JournalEntry;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class AccountingReportService
{
    /**
     * Total debit & kredit per akun dalam rentang waktu.
     * Koleksi berisi objek { account, debit, credit }.
     */
    public function accountTotals(?Carbon $from = null, ?Carbon $until = null): Collection
    {
        $query = Account::query()
            ->where('is_active', true)
            ->orderBy('code')
            ->withSum(['journalDetails as total_debit' => function ($q) use ($from, $until) {
                $q->whereHas('journalEntry', function ($entry) use ($from, $until) {
                    if ($from) {
                        $entry->whereDate('entry_date', '>=', $from);
                    }
                    if ($until) {
                        $entry->whereDate('entry_date', '<=', $until);
                    }
                });
            }], 'debit')
            ->withSum(['journalDetails as total_credit' => function ($q) use ($from, $until) {
                $q->whereHas('journalEntry', function ($entry) use ($from, $until) {
                    if ($from) {
                        $entry->whereDate('entry_date', '>=', $from);
                    }
                    if ($until) {
                        $entry->whereDate('entry_date', '<=', $until);
                    }
                });
            }], 'credit');

        return $query->get()->map(function (Account $account) {
            $account->total_debit = (float) $account->total_debit;
            $account->total_credit = (float) $account->total_credit;

            return $account;
        });
    }

    /**
     * Neraca saldo: setiap akun dengan total debit/kredit dan saldo
     * yang diletakkan pada sisi normalnya.
     */
    public function trialBalance(?Carbon $until = null): array
    {
        $rows = $this->accountTotals(null, $until)
            ->filter(fn (Account $account) => $account->total_debit != 0 || $account->total_credit != 0)
            ->map(function (Account $account) {
                $debitNormal = $account->isDebitNormal();
                $net = $account->total_debit - $account->total_credit;

                return (object) [
                    'account' => $account,
                    'debit' => $debitNormal ? max(0, $net) : 0,
                    'credit' => $debitNormal ? 0 : max(0, -$net),
                ];
            })
            ->values();

        return [
            'rows' => $rows,
            'total_debit' => $rows->sum('debit'),
            'total_credit' => $rows->sum('credit'),
        ];
    }

    /**
     * Buku besar satu akun dengan saldo berjalan.
     */
    public function ledger(Account $account, ?Carbon $from = null, ?Carbon $until = null): array
    {
        $query = JournalDetail::query()
            ->where('account_id', $account->id)
            ->whereHas('journalEntry', function ($entry) use ($from, $until) {
                if ($from) {
                    $entry->whereDate('entry_date', '>=', $from);
                }
                if ($until) {
                    $entry->whereDate('entry_date', '<=', $until);
                }
            })
            ->with('journalEntry')
            ->orderBy('id');

        $details = $query->get();

        // Saldo awal sebelum rentang
        $opening = 0.0;

        if ($from) {
            $before = JournalDetail::query()
                ->where('account_id', $account->id)
                ->whereHas('journalEntry', fn ($entry) => $entry->whereDate('entry_date', '<', $from))
                ->selectRaw('COALESCE(SUM(debit), 0) as d, COALESCE(SUM(credit), 0) as c')
                ->first();
            $net = (float) $before->d - (float) $before->c;
            $opening = $account->isDebitNormal() ? $net : -$net;
        }

        $balance = $opening;
        $rows = $details->map(function (JournalDetail $detail) use ($account, &$balance) {
            $balance += $account->isDebitNormal()
                ? (float) $detail->debit - (float) $detail->credit
                : (float) $detail->credit - (float) $detail->debit;

            return (object) [
                'detail' => $detail,
                'balance' => $balance,
            ];
        });

        return [
            'account' => $account,
            'opening' => $opening,
            'rows' => $rows,
            'total_debit' => (float) $details->sum('debit'),
            'total_credit' => (float) $details->sum('credit'),
            'closing' => $balance,
        ];
    }

    /**
     * Laba rugi dalam rentang waktu.
     */
    public function profitLoss(?Carbon $from = null, ?Carbon $until = null): array
    {
        $totals = $this->accountTotals($from, $until);

        $revenues = $totals->filter(fn (Account $a) => $a->type === AccountType::Revenue && ($a->total_debit != 0 || $a->total_credit != 0))
            ->map(fn (Account $a) => (object) ['account' => $a, 'amount' => $a->total_credit - $a->total_debit]);
        $expenses = $totals->filter(fn (Account $a) => $a->type === AccountType::Expense && ($a->total_debit != 0 || $a->total_credit != 0))
            ->map(fn (Account $a) => (object) ['account' => $a, 'amount' => $a->total_debit - $a->total_credit]);

        $totalRevenue = (float) $revenues->sum('amount');
        $totalExpense = (float) $expenses->sum('amount');

        return [
            'revenues' => $revenues,
            'expenses' => $expenses,
            'total_revenue' => $totalRevenue,
            'total_expense' => $totalExpense,
            'profit' => $totalRevenue - $totalExpense,
        ];
    }

    /**
     * Neraca per tanggal (saldo akumulatif sejak awal).
     */
    public function balanceSheet(?Carbon $until = null): array
    {
        $totals = $this->accountTotals(null, $until);
        $profitLoss = $this->profitLoss(null, $until);

        $byType = fn (AccountType $type) => $totals
            ->filter(fn (Account $a) => $a->type === $type && ($a->total_debit != 0 || $a->total_credit != 0))
            ->map(function (Account $a) {
                $net = $a->total_debit - $a->total_credit;

                return (object) ['account' => $a, 'amount' => $a->isDebitNormal() ? $net : -$net];
            });

        $assets = $byType(AccountType::Asset);
        $liabilities = $byType(AccountType::Liability);
        $equity = $byType(AccountType::Equity);

        return [
            'assets' => $assets,
            'liabilities' => $liabilities,
            'equity' => $equity,
            'total_assets' => (float) $assets->sum('amount'),
            'total_liabilities' => (float) $liabilities->sum('amount'),
            'total_equity' => (float) $equity->sum('amount'),
            'net_profit' => $profitLoss['profit'],
            'total_liabilities_and_equity' => (float) $liabilities->sum('amount')
                + (float) $equity->sum('amount')
                + $profitLoss['profit'],
        ];
    }
}
