{{-- Laporan anggaran vs realisasi proyek --}}
<div class="space-y-4">
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 text-sm">
        <div class="rounded-lg bg-gray-50 dark:bg-gray-800 p-3 text-center">
            <p class="text-gray-500">Anggaran</p>
            <p class="font-bold">Rp {{ number_format($report['budget'], 0, ',', '.') }}</p>
        </div>
        <div class="rounded-lg bg-gray-50 dark:bg-gray-800 p-3 text-center">
            <p class="text-gray-500">Nilai Kontrak</p>
            <p class="font-bold">Rp {{ number_format($report['contract_value'], 0, ',', '.') }}</p>
        </div>
        <div class="rounded-lg bg-gray-50 dark:bg-gray-800 p-3 text-center">
            <p class="text-gray-500">Sudah Diinvois</p>
            <p class="font-bold">Rp {{ number_format($report['invoiced'], 0, ',', '.') }}</p>
        </div>
        <div class="rounded-lg bg-gray-50 dark:bg-gray-800 p-3 text-center {{ $report['remaining_budget'] < 0 ? 'text-red-500' : '' }}">
            <p class="text-gray-500">Sisa Anggaran</p>
            <p class="font-bold">Rp {{ number_format($report['remaining_budget'], 0, ',', '.') }}</p>
        </div>
    </div>

    <div>
        <h4 class="font-semibold mb-1">Milestones</h4>
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-gray-200 dark:border-gray-700 text-left">
                    <th class="py-1 pr-3">Nama</th>
                    <th class="py-1 pr-3 text-right">Nilai</th>
                    <th class="py-1 pr-3 text-right">Progres</th>
                    <th class="py-1">Status Tagihan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($project->milestones as $milestone)
                    <tr class="border-b border-gray-100 dark:border-gray-800">
                        <td class="py-1 pr-3">{{ $milestone->name }}</td>
                        <td class="py-1 pr-3 text-right">Rp {{ number_format((float) $milestone->value, 0, ',', '.') }}</td>
                        <td class="py-1 pr-3 text-right">{{ $milestone->percentage }}%</td>
                        <td class="py-1">
                            @if ($milestone->invoice_id)
                                <span class="text-green-600 text-xs">Diinvois</span>
                            @else
                                <span class="text-gray-400 text-xs">Belum</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="py-3 text-gray-400 text-sm">Belum ada milestone.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>
        <h4 class="font-semibold mb-1">Biaya Realisasi</h4>
        <table class="w-full text-sm">
            <tbody>
                @forelse ($project->expenses as $expense)
                    <tr class="border-b border-gray-100 dark:border-gray-800">
                        <td class="py-1 pr-3">{{ $expense->expense_date->format('d-m-Y') }}</td>
                        <td class="py-1 pr-3">{{ $expense->expenseAccount->name }}</td>
                        <td class="py-1 pr-3">{{ $expense->description }}</td>
                        <td class="py-1 text-right">Rp {{ number_format((float) $expense->amount, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="py-3 text-gray-400 text-sm">Belum ada biaya.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
