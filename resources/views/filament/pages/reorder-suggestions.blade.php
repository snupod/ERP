<x-filament-panels::page>
    <form wire:submit="createPr">
        <div class="overflow-x-auto fi-ta rounded-xl bg-white dark:bg-gray-900 shadow-sm p-4">
            <p class="text-xs text-gray-400 mb-3">
                Produk dengan stok ≤ minimum. Saran = (rata-rata penjualan harian 30 hari × cakupan {{ $coverageDays }} hari) − stok tersedia, minimal stok minimum − stok tersedia.
            </p>
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-200 dark:border-gray-700 text-left">
                        <th class="py-2 pr-3 w-10"></th>
                        <th class="py-2 pr-3">Produk</th>
                        <th class="py-2 pr-3 text-right">Tersedia</th>
                        <th class="py-2 pr-3 text-right">Minimum</th>
                        <th class="py-2 pr-3 text-right">Penjualan/Hari</th>
                        <th class="py-2 text-right">Saran Beli</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr class="border-b border-gray-100 dark:border-gray-800">
                            <td class="py-2 pr-3">
                                <input type="checkbox" wire:model.live="selected.{{ $row->product->id }}">
                            </td>
                            <td class="py-2 pr-3">
                                <span class="font-medium">{{ $row->product->sku }}</span> — {{ $row->product->name }}
                            </td>
                            <td class="py-2 pr-3 text-right {{ $row->available <= 0 ? 'text-red-500 font-semibold' : '' }}">
                                {{ number_format($row->available, 2, ',', '.') }}
                            </td>
                            <td class="py-2 pr-3 text-right">{{ number_format($row->min_stock, 2, ',', '.') }}</td>
                            <td class="py-2 pr-3 text-right">{{ number_format($row->daily_sales, 2, ',', '.') }}</td>
                            <td class="py-2 text-right font-bold text-indigo-600">{{ number_format($row->suggested_qty, 2, ',', '.') }} {{ $row->product->unit?->code }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-6 text-center text-gray-400">Tidak ada produk di bawah stok minimum 🎉</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($rows->isNotEmpty())
            <button type="submit"
                    class="mt-4 px-5 py-2 rounded-lg bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700"
                    wire:loading.attr="disabled">
                Buat Permintaan Pembelian dari Terpilih
            </button>
        @endif
    </form>
</x-filament-panels::page>
