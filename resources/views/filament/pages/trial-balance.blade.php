<x-filament-panels::page>
    <div class="flex flex-wrap gap-3 mb-6">
        <input type="date" wire:model.live="until"
               class="rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 px-3 py-2 text-sm">
        <span class="text-xs text-gray-400 self-center">Kosongkan untuk semua periode</span>
    </div>

    <div class="overflow-x-auto fi-ta rounded-xl bg-white dark:bg-gray-900 shadow-sm p-4">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-gray-200 dark:border-gray-700 text-left">
                    <th class="py-2 pr-3">Kode</th>
                    <th class="py-2 pr-3">Nama Akun</th>
                    <th class="py-2 pr-3 text-right">Debit</th>
                    <th class="py-2 text-right">Kredit</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($data['rows'] as $row)
                    <tr class="border-b border-gray-100 dark:border-gray-800">
                        <td class="py-2 pr-3 font-mono text-xs">{{ $row->account->code }}</td>
                        <td class="py-2 pr-3">{{ $row->account->name }}</td>
                        <td class="py-2 pr-3 text-right {{ $row->debit > 0 ? 'font-medium' : 'text-gray-400' }}">
                            {{ $row->debit > 0 ? number_format($row->debit, 0, ',', '.') : '-' }}
                        </td>
                        <td class="py-2 text-right {{ $row->credit > 0 ? 'font-medium' : 'text-gray-400' }}">
                            {{ $row->credit > 0 ? number_format($row->credit, 0, ',', '.') : '-' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="py-6 text-center text-gray-400">Belum ada transaksi.</td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr class="font-semibold border-t border-gray-300 dark:border-gray-600">
                    <td colspan="2" class="py-2 pr-3">Total</td>
                    <td class="py-2 pr-3 text-right">Rp {{ number_format($data['total_debit'], 0, ',', '.') }}</td>
                    <td class="py-2 text-right">Rp {{ number_format($data['total_credit'], 0, ',', '.') }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
</x-filament-panels::page>
