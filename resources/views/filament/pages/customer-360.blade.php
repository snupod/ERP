<x-filament-panels::page>
    <div class="flex flex-wrap gap-3 mb-4">
        <select wire:model.live="customerId"
                class="rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 px-3 py-2 text-sm w-80">
            <option value="">— Pilih Pelanggan —</option>
            @foreach ($customers as $customer)
                <option value="{{ $customer->id }}">{{ $customer->code }} - {{ $customer->name }}</option>
            @endforeach
        </select>
    </div>

    @if ($data)
        <div class="grid gap-3 md:grid-cols-4 mb-4">
            <div class="fi-ta rounded-xl bg-white dark:bg-gray-900 shadow-sm p-4 text-center">
                <p class="text-xs text-gray-500">Total Pembelian</p>
                <p class="font-bold text-indigo-600">Rp {{ number_format($data['total_purchases'], 0, ',', '.') }}</p>
            </div>
            <div class="fi-ta rounded-xl bg-white dark:bg-gray-900 shadow-sm p-4 text-center">
                <p class="text-xs text-gray-500">Piutang Belum Lunas</p>
                <p class="font-bold {{ $data['outstanding'] > 0 ? 'text-red-500' : 'text-green-600' }}">Rp {{ number_format($data['outstanding'], 0, ',', '.') }}</p>
            </div>
            <div class="fi-ta rounded-xl bg-white dark:bg-gray-900 shadow-sm p-4 text-center">
                <p class="text-xs text-gray-500">Tiket Terbuka</p>
                <p class="font-bold">{{ $data['tickets']->where('status', '!=', 'resolved')->count() }}</p>
            </div>
            <div class="fi-ta rounded-xl bg-white dark:bg-gray-900 shadow-sm p-4 text-center">
                <p class="text-xs text-gray-500">Retur</p>
                <p class="font-bold">{{ $data['returns']->count() }}</p>
            </div>
        </div>

        <div class="grid gap-4 md:grid-cols-2">
            <div class="fi-ta rounded-xl bg-white dark:bg-gray-900 shadow-sm p-4">
                <h3 class="font-semibold mb-2">Sales Order Terakhir</h3>
                <table class="w-full text-sm">
                    <tbody>
                        @forelse ($data['sales_orders'] as $so)
                            <tr class="border-b border-gray-100 dark:border-gray-800">
                                <td class="py-1 pr-3 font-mono text-xs">{{ $so->code }}</td>
                                <td class="py-1 pr-3">{{ $so->order_date->format('d-m-Y') }}</td>
                                <td class="py-1 pr-3">{{ $so->status->label() }}</td>
                                <td class="py-1 text-right">Rp {{ number_format((float) $so->total, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-3 text-gray-400 text-sm">Belum ada.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="fi-ta rounded-xl bg-white dark:bg-gray-900 shadow-sm p-4">
                <h3 class="font-semibold mb-2">Invoice Terakhir</h3>
                <table class="w-full text-sm">
                    <tbody>
                        @forelse ($data['invoices'] as $invoice)
                            <tr class="border-b border-gray-100 dark:border-gray-800">
                                <td class="py-1 pr-3 font-mono text-xs">{{ $invoice->code }}</td>
                                <td class="py-1 pr-3">{{ $invoice->status->label() }}</td>
                                <td class="py-1 text-right">Rp {{ number_format((float) $invoice->total, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="py-3 text-gray-400 text-sm">Belum ada.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="fi-ta rounded-xl bg-white dark:bg-gray-900 shadow-sm p-4">
                <h3 class="font-semibold mb-2">Tiket Purnajual</h3>
                @forelse ($data['tickets'] as $ticket)
                    <div class="border-b border-gray-100 dark:border-gray-800 py-1 text-sm">
                        <span class="font-mono text-xs text-gray-400">{{ $ticket->code }}</span>
                        {{ $ticket->subject }}
                        <span class="text-xs text-gray-400">({{ $ticket->status }})</span>
                    </div>
                @empty
                    <p class="text-gray-400 text-sm">Belum ada tiket.</p>
                @endforelse
            </div>

            <div class="fi-ta rounded-xl bg-white dark:bg-gray-900 shadow-sm p-4">
                <h3 class="font-semibold mb-2">Pembayaran Terakhir</h3>
                @forelse ($data['payments'] as $payment)
                    <div class="border-b border-gray-100 dark:border-gray-800 py-1 text-sm flex justify-between">
                        <span><span class="font-mono text-xs text-gray-400">{{ $payment->code }}</span> {{ $payment->payment_date->format('d-m-Y') }}</span>
                        <span class="font-medium">Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</span>
                    </div>
                @empty
                    <p class="text-gray-400 text-sm">Belum ada pembayaran.</p>
                @endforelse
            </div>
        </div>
    @endif
</x-filament-panels::page>
