<x-filament-panels::page>
    <div class="flex flex-wrap gap-3 mb-6">
        <input type="date" wire:model.live="from"
               class="rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 px-3 py-2 text-sm">
        <input type="date" wire:model.live="until"
               class="rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 px-3 py-2 text-sm">
    </div>

    <div class="grid gap-4 md:grid-cols-2">
        <div class="fi-ta rounded-xl bg-white dark:bg-gray-900 shadow-sm p-4">
            <h3 class="font-semibold mb-3 text-green-600">Pendapatan</h3>
            <table class="w-full text-sm">
                <tbody>
                    @forelse ($data['revenues'] as $row)
                        <tr class="border-b border-gray-100 dark:border-gray-800">
                            <td class="py-2 pr-3">{{ $row->account->code }} - {{ $row->account->name }}</td>
                            <td class="py-2 text-right">Rp {{ number_format($row->amount, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td class="py-4 text-gray-400" colspan="2">Tidak ada pendapatan.</td></tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr class="font-semibold border-t border-gray-300 dark:border-gray-600">
                        <td class="py-2 pr-3">Total Pendapatan</td>
                        <td class="py-2 text-right">Rp {{ number_format($data['total_revenue'], 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="fi-ta rounded-xl bg-white dark:bg-gray-900 shadow-sm p-4">
            <h3 class="font-semibold mb-3 text-red-600">Beban</h3>
            <table class="w-full text-sm">
                <tbody>
                    @forelse ($data['expenses'] as $row)
                        <tr class="border-b border-gray-100 dark:border-gray-800">
                            <td class="py-2 pr-3">{{ $row->account->code }} - {{ $row->account->name }}</td>
                            <td class="py-2 text-right">Rp {{ number_format($row->amount, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td class="py-4 text-gray-400" colspan="2">Tidak ada beban.</td></tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr class="font-semibold border-t border-gray-300 dark:border-gray-600">
                        <td class="py-2 pr-3">Total Beban</td>
                        <td class="py-2 text-right">Rp {{ number_format($data['total_expense'], 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <div class="fi-ta rounded-xl bg-white dark:bg-gray-900 shadow-sm p-4 mt-4">
        <div class="flex justify-between text-base font-bold">
            <span>{{ $data['profit'] >= 0 ? 'Laba Bersih' : 'Rugi Bersih' }}</span>
            <span class="{{ $data['profit'] >= 0 ? 'text-green-600' : 'text-red-600' }}">
                Rp {{ number_format(abs($data['profit']), 0, ',', '.') }}
            </span>
        </div>
    </div>
</x-filament-panels::page>
