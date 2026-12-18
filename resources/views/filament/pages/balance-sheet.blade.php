<x-filament-panels::page>
    <div class="flex flex-wrap gap-3 mb-6">
        <input type="date" wire:model.live="until"
               class="rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 px-3 py-2 text-sm">
        <span class="text-xs text-gray-400 self-center">Kosongkan untuk per tanggal hari ini</span>
    </div>

    <div class="grid gap-4 md:grid-cols-2">
        <div class="fi-ta rounded-xl bg-white dark:bg-gray-900 shadow-sm p-4">
            <h3 class="font-semibold mb-3">Aset</h3>
            <table class="w-full text-sm">
                <tbody>
                    @forelse ($data['assets'] as $row)
                        <tr class="border-b border-gray-100 dark:border-gray-800">
                            <td class="py-2 pr-3">{{ $row->account->code }} - {{ $row->account->name }}</td>
                            <td class="py-2 text-right">Rp {{ number_format($row->amount, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td class="py-4 text-gray-400" colspan="2">Tidak ada data.</td></tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr class="font-semibold border-t border-gray-300 dark:border-gray-600">
                        <td class="py-2 pr-3">Total Aset</td>
                        <td class="py-2 text-right">Rp {{ number_format($data['total_assets'], 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="space-y-4">
            <div class="fi-ta rounded-xl bg-white dark:bg-gray-900 shadow-sm p-4">
                <h3 class="font-semibold mb-3">Kewajiban</h3>
                <table class="w-full text-sm">
                    <tbody>
                        @forelse ($data['liabilities'] as $row)
                            <tr class="border-b border-gray-100 dark:border-gray-800">
                                <td class="py-2 pr-3">{{ $row->account->code }} - {{ $row->account->name }}</td>
                                <td class="py-2 text-right">Rp {{ number_format($row->amount, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td class="py-4 text-gray-400" colspan="2">Tidak ada data.</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr class="font-semibold border-t border-gray-300 dark:border-gray-600">
                            <td class="py-2 pr-3">Total Kewajiban</td>
                            <td class="py-2 text-right">Rp {{ number_format($data['total_liabilities'], 0, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="fi-ta rounded-xl bg-white dark:bg-gray-900 shadow-sm p-4">
                <h3 class="font-semibold mb-3">Modal</h3>
                <table class="w-full text-sm">
                    <tbody>
                        @forelse ($data['equity'] as $row)
                            <tr class="border-b border-gray-100 dark:border-gray-800">
                                <td class="py-2 pr-3">{{ $row->account->code }} - {{ $row->account->name }}</td>
                                <td class="py-2 text-right">Rp {{ number_format($row->amount, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td class="py-4 text-gray-400" colspan="2">Tidak ada data.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="flex justify-between text-sm mt-3 pt-3 border-t border-gray-200 dark:border-gray-700">
                    <span>Laba Berjalan</span>
                    <span class="font-medium">Rp {{ number_format($data['net_profit'], 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between font-semibold text-sm mt-2">
                    <span>Total Modal</span>
                    <span>Rp {{ number_format($data['total_equity'] + $data['net_profit'], 0, ',', '.') }}</span>
                </div>
            </div>
        </div>
    </div>

    <div class="fi-ta rounded-xl bg-white dark:bg-gray-900 shadow-sm p-4 mt-4">
        <div class="flex justify-between text-base font-bold">
            <span>Total Aset = Kewajiban + Modal</span>
            <span>
                Rp {{ number_format($data['total_assets'], 0, ',', '.') }}
                &nbsp;=&nbsp;
                Rp {{ number_format($data['total_liabilities_and_equity'], 0, ',', '.') }}
            </span>
        </div>
    </div>
</x-filament-panels::page>
