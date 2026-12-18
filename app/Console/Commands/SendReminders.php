<?php

namespace App\Console\Commands;

use App\Enums\BillStatus;
use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\SupplierBill;
use App\Services\ApprovalGate;
use Illuminate\Console\Command;

class SendReminders extends Command
{
    protected $signature = 'erp:reminders';

    protected $description = 'Kirim pengingat jatuh tempo invoice & tagihan (H-3 dan lewat tempo)';

    public function handle(): int
    {
        $this->sendInvoiceReminders();
        $this->sendBillReminders();

        return self::SUCCESS;
    }

    protected function sendInvoiceReminders(): void
    {
        Invoice::whereIn('status', [InvoiceStatus::Unpaid, InvoiceStatus::Partial])
            ->where(function ($q) {
                $q->whereDate('due_date', now()->toDateString())
                    ->orWhereDate('due_date', now()->addDays(3)->toDateString())
                    ->orWhereDate('due_date', '<', now()->toDateString());
            })
            ->with('customer')
            ->get()
            ->each(function (Invoice $invoice) {
                $overdue = $invoice->due_date->isPast();
                $label = $invoice->due_date->isToday() ? 'jatuh tempo HARI INI' : ($overdue ? 'LEWAT tempo' : 'jatuh tempo H-3');

                ApprovalGate::notifyRoles(
                    ['Keuangan', 'Sales'],
                    'Invoice ' . $invoice->code . ' ' . $label,
                    'Sisa Rp ' . number_format($invoice->outstandingAmount(), 0, ',', '.') . ' — ' . $invoice->customer->name,
                    '/admin/invoices',
                );

                $this->line('Invoice ' . $invoice->code . ' (' . $label . ')');
            });
    }

    protected function sendBillReminders(): void
    {
        SupplierBill::whereIn('status', [BillStatus::Unpaid, BillStatus::Partial])
            ->where(function ($q) {
                $q->whereDate('due_date', now()->toDateString())
                    ->orWhereDate('due_date', now()->addDays(3)->toDateString())
                    ->orWhereDate('due_date', '<', now()->toDateString());
            })
            ->with('supplier')
            ->get()
            ->each(function (SupplierBill $bill) {
                $overdue = $bill->due_date->isPast();
                $label = $bill->due_date->isToday() ? 'jatuh tempo HARI INI' : ($overdue ? 'LEWAT tempo' : 'jatuh tempo H-3');

                ApprovalGate::notifyRoles(
                    ['Keuangan', 'Purchasing'],
                    'Tagihan ' . $bill->code . ' ' . $label,
                    'Sisa Rp ' . number_format($bill->outstandingAmount(), 0, ',', '.') . ' — ' . $bill->supplier->name,
                    '/admin/supplier-bills',
                );

                $this->line('Tagihan ' . $bill->code . ' (' . $label . ')');
            });
    }
}
