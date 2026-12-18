<x-filament-panels::page>
    <div class="flex flex-wrap gap-3 mb-6">
        <select wire:model.live="accountId"
                class="rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 px-3 py-2 text-sm">
            <option value="">— Pilih Akun —</option>
            @foreach ($accounts as $account)
                <option value="{{ $account->id }}">{{ $account->code }} - {{ $account->name }}</option>
            @endforeach
        </select>
        <input type="date" wire:model.live="from"
               class="rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 px-3 py-2 text-sm">
        <input type="date" wire:model.live="until"
               class="rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 px-3 py-2 text-sm">
    </div>

    @if ($data)
        <div class="overflow-x-auto fi-ta rounded-xl bg-white dark:bg-gray-900 shadow-sm p-4">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-200 dark:border-gray-700 text-left">
                        <th class="py-2 pr-3">Tanggal</th>
                        <th class="py-2 pr-3">Nomor</th>
                        <th class="py-2 pr-3">Deskripsi</th>
                        <th class="py-2 pr-3 text-right">Debit</th>
                        <th class="py-2 pr-3 text-right">Kredit</th>
                        <th class="py-2 text-right">Saldo</th>
                    </tr>
                </thead>
                <tbody>
                    @if ($data['opening'] != 0)
                        <tr class="border-b border-gray-100 dark:border-gray-800 text-gray-500">
                            <td colspan="5" class="py-2 pr-3">Saldo Awal</td>
                            <td class="py-2 text-right">Rp {{ number_format($data['opening'], 0, ',', '.') }}</td>
                        </tr>
                    @endif
                    @foreach ($data['rows'] as $row)
                        <tr class="border-b border-gray-100 dark:border-gray-800">
                            <td class="py-2 pr-3 whitespace-nowrap">{{ $row->detail->journalEntry->entry_date->format('d-m-Y') }}</td>
                            <td class="py-2 pr-3 font-mono text-xs">{{ $row->detail->journalEntry->code }}</td>
                            <td class="py-2 pr-3">{{ $row->detail->journalEntry->description }}</td>
                            <td class="py-2 pr-3 text-right">{{ $row->detail->debit > 0 ? number_format((float) $row->detail->debit, 0, ',', '.') : '-' }}</td>
                            <td class="py-2 pr-3 text-right">{{ $row->detail->credit > 0 ? number_format((float) $row->detail->credit, 0, ',', '.') : '-' }}</td>
                            <td class="py-2 text-right font-medium">Rp {{ number_format($row->balance, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                    @if ($data['rows']->isEmpty() && $data['opening'] == 0)
                        <tr>
                            <td colspan="6" class="py-6 text-center text-gray-400">Tidak ada transaksi.</td>
                        </tr>
                    @endif
                </tbody>
                <tfoot>
                    <tr class="font-semibold border-t border-gray-300 dark:border-gray-600">
                        <td colspan="3" class="py-2 pr-3">Total Mutasi</td>
                        <td class="py-2 pr-3 text-right">Rp {{ number_format($data['total_debit'], 0, ',', '.') }}</td>
                        <td class="py-2 pr-3 text-right">Rp {{ number_format($data['total_credit'], 0, ',', '.') }}</td>
                        <td class="py-2 text-right">Rp {{ number_format($data['closing'], 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    @else
        <p class="text-gray-400 text-sm">Pilih akun untuk melihat buku besar.</p>
    @endif
</x-filament-panels::page>
