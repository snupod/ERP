<x-filament-panels::page>
    <form wire:submit="save" class="max-w-3xl space-y-4">
        <div class="fi-ta rounded-xl bg-white dark:bg-gray-900 shadow-sm p-6">
            <h3 class="font-semibold mb-4">Profil Perusahaan</h3>
            <div class="grid gap-4 md:grid-cols-2">
                <label class="block">
                    <span class="text-sm text-gray-500">Nama Perusahaan</span>
                    <input type="text" wire:model="company_name"
                           class="mt-1 w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2 text-sm">
                    @error('company_name') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                </label>
                <label class="block">
                    <span class="text-sm text-gray-500">Telepon</span>
                    <input type="text" wire:model="company_phone"
                           class="mt-1 w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2 text-sm">
                </label>
                <label class="block md:col-span-2">
                    <span class="text-sm text-gray-500">Alamat</span>
                    <textarea wire:model="company_address" rows="2"
                              class="mt-1 w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2 text-sm"></textarea>
                </label>
                <label class="block">
                    <span class="text-sm text-gray-500">Email</span>
                    <input type="email" wire:model="company_email"
                           class="mt-1 w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2 text-sm">
                </label>
                <label class="block">
                    <span class="text-sm text-gray-500">Logo</span>
                    <input type="file" wire:model="logo" accept="image/png,image/jpeg"
                           class="mt-1 w-full text-sm">
                    @if ($currentLogo)
                        <img src="{{ asset('storage/' . $currentLogo) }}" class="mt-2 h-10">
                    @endif
                    @error('logo') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                </label>
            </div>
        </div>

        <div class="fi-ta rounded-xl bg-white dark:bg-gray-900 shadow-sm p-6">
            <h3 class="font-semibold mb-4">Operasional & Keuangan</h3>
            <div class="grid gap-4 md:grid-cols-3">
                <label class="block">
                    <span class="text-sm text-gray-500">PPN Default (%)</span>
                    <input type="number" step="0.01" wire:model="default_tax_rate"
                           class="mt-1 w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2 text-sm">
                </label>
                <label class="block">
                    <span class="text-sm text-gray-500">Jam Masuk Kerja</span>
                    <input type="time" wire:model="work_start_time"
                           class="mt-1 w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2 text-sm">
                </label>
                <label class="block">
                    <span class="text-sm text-gray-500">Potongan Absen/Hari (Rp)</span>
                    <input type="number" wire:model="absent_deduction_per_day"
                           class="mt-1 w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2 text-sm">
                </label>
            </div>
        </div>

        <button type="submit"
                class="px-5 py-2 rounded-lg bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 {{ $this->logo ? 'opacity-50' : '' }}"
                wire:loading.attr="disabled">
            Simpan Pengaturan
        </button>
    </form>

    <div class="fi-ta rounded-xl bg-white dark:bg-gray-900 shadow-sm p-6 mt-6 max-w-3xl">
        <h3 class="font-semibold mb-1">Manajemen Fitur</h3>
        <p class="text-xs text-gray-400 mb-4">Aktifkan / nonaktifkan modul untuk seluruh aplikasi. Modul nonaktif hilang dari navigasi dan tidak dapat diakses role apa pun.</p>
        <div class="grid gap-3 md:grid-cols-2">
            @forelse ($features as $key => $enabled)
                <div class="flex items-center justify-between rounded-lg bg-gray-50 dark:bg-gray-800 px-4 py-2 {{ $key === 'pengaturan' ? 'opacity-70' : '' }}">
                    <span class="text-sm font-medium capitalize">{{ str_replace('_', ' ', $key) }}</span>
                    <button type="button" wire:click="toggleFeature('{{ $key }}')"
                            class="relative inline-flex h-5 w-10 items-center rounded-full transition {{ $enabled ? 'bg-green-500' : 'bg-gray-300 dark:bg-gray-600' }}"
                            {{ $key === 'pengaturan' ? 'title="Modul sistem — tidak dapat dimatikan"' : '' }}>
                        <span class="inline-block h-3.5 w-3.5 transform rounded-full bg-white transition {{ $enabled ? 'translate-x-5' : 'translate-x-1' }}"></span>
                    </button>
                </div>
            @empty
                <p class="text-gray-400 text-sm">Katalog fitur belum ter-seed.</p>
            @endforelse
        </div>
    </div>
</x-filament-panels::page>
