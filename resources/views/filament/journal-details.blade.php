<div class="overflow-x-auto">
    <table class="w-full text-sm">
        <thead>
            <tr class="border-b border-gray-200 dark:border-gray-700 text-left">
                <th class="py-2 pr-3">Akun</th>
                <th class="py-2 pr-3">Keterangan</th>
                <th class="py-2 pr-3 text-right">Debit</th>
                <th class="py-2 text-right">Kredit</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($entry->details as $detail)
                <tr class="border-b border-gray-100 dark:border-gray-800">
                    <td class="py-2 pr-3 whitespace-nowrap">
                        <span class="font-mono text-xs text-gray-500">{{ $detail->account->code }}</span>
                        {{ $detail->account->name }}
                    </td>
                    <td class="py-2 pr-3 text-gray-500">{{ $detail->description }}</td>
                    <td class="py-2 pr-3 text-right {{ $detail->debit > 0 ? 'font-semibold' : 'text-gray-400' }}">
                        {{ $detail->debit > 0 ? number_format((float) $detail->debit, 0, ',', '.') : '-' }}
                    </td>
                    <td class="py-2 text-right {{ $detail->credit > 0 ? 'font-semibold' : 'text-gray-400' }}">
                        {{ $detail->credit > 0 ? number_format((float) $detail->credit, 0, ',', '.') : '-' }}
                    </td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="font-semibold border-t border-gray-300 dark:border-gray-600">
                <td colspan="2" class="py-2 pr-3">Total</td>
                <td class="py-2 pr-3 text-right">Rp {{ number_format((float) $entry->totalDebit(), 0, ',', '.') }}</td>
                <td class="py-2 text-right">Rp {{ number_format((float) $entry->totalCredit(), 0, ',', '.') }}</td>
            </tr>
        </tfoot>
    </table>
</div>
