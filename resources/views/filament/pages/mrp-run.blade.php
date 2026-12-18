<x-filament-panels::page>
    <div class="flex flex-wrap items-end gap-3 mb-4">
        <select wire:model.live="salesOrderId"
                class="rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 px-3 py-2 text-sm w-80">
            <option value="">— Pilih Sales Order —</option>
            @foreach ($salesOrders as $order)
                <option value="{{ $order->id }}">{{ $order->code }} — {{ $order->customer->name }}</option>
            @endforeach
        </select>
        <button type="button" wire:click="calculate"
                class="px-4 py-2 rounded-lg bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700"
                wire:loading.attr="disabled">
            Hitung Kebutuhan
        </button>
    </div>

    @if ($result)
        <div class="fi-ta rounded-xl bg-white dark:bg-gray-900 shadow-sm p-4 mb-4">
            <h3 class="font-semibold mb-2">Kebutuhan Barang Jadi</h3>
            @forelse ($result['fg_needs'] as $need)
                <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 py-2">
                    <div>
                        <span class="font-medium">{{ $need->product->name }}</span>
                        <span class="text-xs text-gray-400">via {{ $need->bom->name }}</span>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="font-bold">Butuh {{ number_format($need->needed_qty, 2, ',', '.') }} {{ $need->product->unit?->code }}</span>
                        <button type="button" wire:click="createWorkOrder({{ $need->bom->id }}, {{ $need->needed_qty }})"
                                class="px-3 py-1.5 rounded-lg bg-indigo-600 text-white text-xs font-semibold hover:bg-indigo-700">
                            Buat WO
                        </button>
                    </div>
                </div>
            @empty
                <p class="text-gray-400 text-sm">Semua barang jadi tersedia di stok ✅</p>
            @endforelse
        </div>

        <div class="fi-ta rounded-xl bg-white dark:bg-gray-900 shadow-sm p-4">
            <div class="flex items-center justify-between mb-2">
                <h3 class="font-semibold">Kekurangan Bahan Baku</h3>
                @if (collect($result['component_needs'])->isNotEmpty())
                    <button type="button" wire:click="createPurchaseRequest"
                            class="px-3 py-1.5 rounded-lg bg-green-600 text-white text-xs font-semibold hover:bg-green-700">
                        Buat PR dari Kekurangan
                    </button>
                @endif
            </div>
            @forelse ($result['component_needs'] as $need)
                <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 py-2 text-sm">
                    <span class="font-medium">{{ $need->product->name }}</span>
                    <span>
                        Butuh <b>{{ number_format($need->required, 2, ',', '.') }}</b>
                        − tersedia {{ number_format($need->available, 2, ',', '.') }}
                        = <span class="text-red-500 font-bold">kurang {{ number_format($need->shortage, 2, ',', '.') }}</span>
                    </span>
                </div>
            @empty
                <p class="text-gray-400 text-sm">Bahan baku cukup ✅</p>
            @endforelse
        </div>
    @endif
</x-filament-panels::page>
