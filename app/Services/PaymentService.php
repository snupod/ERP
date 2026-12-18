<?php

namespace App\Services;

use App\Enums\BillStatus;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentDirection;
use App\Models\Account;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\SupplierBill;
use App\Services\DocumentNumberService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class PaymentService
{
    public function __construct(
        protected DocumentNumberService $documentNumber,
        protected PostingService $posting,
    ) {}

    /**
     * Catat pembayaran keluar (bayar tagihan supplier).
     * Jurnal: Dr Utang Usaha, Cr Kas/Bank.
     */
    public function paySupplierBill(
        SupplierBill $bill,
        Account $account,
        float $amount,
        Carbon|string|null $date,
        ?string $notes = null,
    ): Payment {
        $date = $date ? Carbon::parse($date) : now();

        if ($bill->status === BillStatus::Paid) {
            throw new RuntimeException('Tagihan ini sudah lunas.');
        }

        $outstanding = $bill->outstandingAmount();

        if ($amount <= 0) {
            throw new InvalidArgumentException('Nominal pembayaran harus lebih dari 0.');
        }

        if ($amount > $outstanding + 1e-9) {
            throw new RuntimeException(sprintf(
                'Nominal melebihi sisa tagihan (%s).',
                number_format($outstanding, 0, ',', '.'),
            ));
        }

        if (! $account->is_cash) {
            throw new InvalidArgumentException('Akun harus berupa kas/bank.');
        }

        return DB::transaction(function () use ($bill, $account, $amount, $date, $notes) {
            $payment = Payment::create([
                'code' => $this->documentNumber->generate('PAY', $date),
                'direction' => PaymentDirection::Out,
                'payment_date' => $date,
                'amount' => $amount,
                'method' => $account->code === '1100' ? 'cash' : 'bank',
                'account_id' => $account->id,
                'party_type' => 'supplier',
                'party_id' => $bill->supplier_id,
                'party_name' => $bill->supplier->name,
                'reference_type' => 'supplier_bill',
                'reference_id' => $bill->id,
                'notes' => $notes,
                'created_by' => Auth::id(),
            ]);

            $this->posting->post(
                'Pembayaran tagihan ' . $bill->code . ' - ' . $bill->supplier->name,
                $date,
                [
                    ['account' => AccountResolver::payable(), 'debit' => $amount],
                    ['account' => $account, 'credit' => $amount],
                ],
                'supplier_bill',
                $bill->id,
            );

            $this->syncBillStatus($bill);

            return $payment;
        });
    }

    /**
     * Catat penerimaan pembayaran dari customer untuk invoice.
     * Jurnal: Dr Kas/Bank, Cr Piutang Usaha.
     */
    public function receiveInvoicePayment(
        Invoice $invoice,
        Account $account,
        float $amount,
        Carbon|string|null $date,
        ?string $notes = null,
    ): Payment {
        $date = $date ? Carbon::parse($date) : now();

        if ($invoice->status === InvoiceStatus::Paid) {
            throw new RuntimeException('Invoice ini sudah lunas.');
        }

        $outstanding = $invoice->outstandingAmount();

        if ($amount <= 0) {
            throw new InvalidArgumentException('Nominal pembayaran harus lebih dari 0.');
        }

        if ($amount > $outstanding + 1e-9) {
            throw new RuntimeException(sprintf(
                'Nominal melebihi sisa invoice (%s).',
                number_format($outstanding, 0, ',', '.'),
            ));
        }

        if (! $account->is_cash) {
            throw new InvalidArgumentException('Akun harus berupa kas/bank.');
        }

        return DB::transaction(function () use ($invoice, $account, $amount, $date, $notes) {
            $payment = Payment::create([
                'code' => $this->documentNumber->generate('PAY', $date),
                'direction' => PaymentDirection::In,
                'payment_date' => $date,
                'amount' => $amount,
                'method' => $account->code === '1100' ? 'cash' : 'bank',
                'account_id' => $account->id,
                'party_type' => 'customer',
                'party_id' => $invoice->customer_id,
                'party_name' => $invoice->customer->name,
                'reference_type' => 'invoice',
                'reference_id' => $invoice->id,
                'notes' => $notes,
                'created_by' => Auth::id(),
            ]);

            $this->posting->post(
                'Pembayaran invoice ' . $invoice->code . ' - ' . $invoice->customer->name,
                $date,
                [
                    ['account' => $account, 'debit' => $amount],
                    ['account' => AccountResolver::receivable(), 'credit' => $amount],
                ],
                'invoice',
                $invoice->id,
            );

            $this->syncInvoiceStatus($invoice);

            return $payment;
        });
    }

    public function syncBillStatus(SupplierBill $bill): void
    {
        $paid = (float) $bill->payments()->sum('amount');
        $status = $paid <= 0
            ? BillStatus::Unpaid
            : ($paid + 1e-9 >= (float) $bill->total ? BillStatus::Paid : BillStatus::Partial);

        $bill->update([
            'paid_amount' => $paid,
            'status' => $status,
        ]);
    }

    public function syncInvoiceStatus(Invoice $invoice): void
    {
        $paid = (float) $invoice->payments()->sum('amount');
        $status = $paid <= 0
            ? InvoiceStatus::Unpaid
            : ($paid + 1e-9 >= (float) $invoice->total ? InvoiceStatus::Paid : InvoiceStatus::Partial);

        $invoice->update([
            'paid_amount' => $paid,
            'status' => $status,
        ]);
    }
}
