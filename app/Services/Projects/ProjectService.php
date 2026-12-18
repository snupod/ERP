<?php

namespace App\Services\Projects;

use App\Models\Account;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\ProjectMilestone;
use App\Services\AccountResolver;
use App\Services\DocumentNumberService;
use App\Services\PostingService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ProjectService
{
    public function __construct(
        protected DocumentNumberService $documentNumber,
        protected PostingService $posting,
    ) {}

    /**
     * Buat invoice dari milestone yang belum diinvois.
     * Jurnal: Dr Piutang / Cr Pendapatan (tanpa PPN — nilai kontrak).
     */
    public function invoiceMilestone(ProjectMilestone $milestone, Carbon|string|null $date = null, ?string $dueDate = null): Invoice
    {
        if ($milestone->invoice_id) {
            throw new RuntimeException('Milestone ini sudah diinvois.');
        }

        $project = $milestone->project;

        if (! $project->customer_id) {
            throw new RuntimeException('Proyek belum memiliki pelanggan.');
        }

        $date = $date ? Carbon::parse($date) : now();

        return DB::transaction(function () use ($milestone, $project, $date, $dueDate) {
            $invoice = Invoice::create([
                'code' => $this->documentNumber->generate('INV', $date),
                'customer_id' => $project->customer_id,
                'status' => 'unpaid',
                'invoice_date' => $date,
                'due_date' => $dueDate,
                'subtotal' => $milestone->value,
                'total' => $milestone->value,
                'notes' => 'Proyek ' . $project->code . ' — ' . $milestone->name,
                'created_by' => Auth::id(),
            ]);

            $this->posting->post(
                'Invoice milestone ' . $milestone->name . ' (' . $project->code . ')',
                $date,
                [
                    ['account' => AccountResolver::receivable(), 'debit' => (float) $milestone->value],
                    ['account' => AccountResolver::salesRevenue(), 'credit' => (float) $milestone->value],
                ],
                'invoice',
                $invoice->id,
            );

            $milestone->update([
                'invoice_id' => $invoice->id,
                'invoiced_at' => now(),
            ]);

            return $invoice;
        });
    }

    /**
     * Anggaran vs realisasi proyek.
     */
    public function budgetReport(Project $project): array
    {
        return [
            'budget' => (float) $project->budget,
            'contract_value' => (float) $project->milestones()->sum('value'),
            'invoiced' => $project->totalInvoiced(),
            'expenses' => $project->totalExpenses(),
            'remaining_budget' => round((float) $project->budget - $project->totalExpenses(), 2),
            'progress' => $project->averageProgress(),
        ];
    }
}
