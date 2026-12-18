<x-filament-panels::page>
    <div class="flex flex-wrap gap-3 mb-4">
        <select wire:model.live="warehouseId"
                class="rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 px-3 py-2 text-sm">
            @foreach ($warehouses as $warehouse)
                <option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>
            @endforeach
        </select>
    </div>

    <div class="space-y-4">
        @forelse ($locations as $location)
            <div class="fi-ta rounded-xl bg-white dark:bg-gray-900 shadow-sm p-4">
                <h3 class="font-semibold mb-2">
                    {{ $location->code }}
                    @if ($location->zone)
                        <span class="text-xs text-gray-400">({{ $location->zone }})</span>
                    @endif
                </h3>
                @forelse ($location->stocks->where('qty', '>', 0) as $stock)
                    <div class="inline-block mr-3 mb-2 px-3 py-2 rounded-lg bg-gray-50 dark:bg-gray-800 text-sm">
                        <span class="font-medium">{{ $stock->product->sku }}</span>
                        — {{ $stock->product->name }}
                        <span class="font-bold ml-2">{{ number_format((float) $stock->qty, 2, ',', '.') }} {{ $stock->product->unit?->code }}</span>
                    </div>
                @empty
                    <p class="text-gray-400 text-sm">Lokasi kosong.</p>
                @endforelse
            </div>
        @empty
            <p class="text-gray-400 text-sm">Belum ada lokasi. Buat di menu WMS → Lokasi Rak.</p>
        @endforelse
    </div>
</x-filament-panels::page>
