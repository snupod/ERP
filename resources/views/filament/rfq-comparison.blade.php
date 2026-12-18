{{-- Perbandingan penawaran RFQ untuk satu PR --}}
<div class="overflow-x-auto">
    <table class="w-full text-sm">
        <thead>
            <tr class="border-b border-gray-200 dark:border-gray-700 text-left">
                <th class="py-2 pr-3">RFQ</th>
                <th class="py-2 pr-3">Pemasok</th>
                <th class="py-2 pr-3">Status</th>
                <th class="py-2 text-right">Total Penawaran</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rfqs as $rfq)
                <tr class="border-b border-gray-100 dark:border-gray-800">
                    <td class="py-2 pr-3 font-mono text-xs">{{ $rfq->code }}</td>
                    <td class="py-2 pr-3">{{ $rfq->supplier->name }}</td>
                    <td class="py-2 pr-3">
                        <span class="px-2 py-0.5 rounded text-xs {{ $rfq->status->value === 'won' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600' }}">
                            {{ $rfq->status->label() }}
                        </span>
                    </td>
                    <td class="py-2 text-right font-medium">Rp {{ number_format($rfq->quotedTotal(), 0, ',', '.') }}</td>
                </tr>
                <tr>
                    <td colspan="4" class="pb-3 pr-3 text-xs text-gray-500">
                        @foreach ($rfq->items as $item)
                            {{ $item->product->name }}: {{ $item->qty }} × Rp {{ number_format((float) $item->quoted_price, 0, ',', '.') }}@if(! $loop->last) &nbsp;•&nbsp; @endif
                        @endforeach
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <p class="text-xs text-gray-400 mt-2">Gunakan aksi "Menang → Jadi PO" pada salah satu RFQ di daftar RFQ.</p>
</div>
