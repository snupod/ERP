<x-filament-panels::page>
    <div class="flex flex-wrap gap-3 mb-4">
        <select wire:model.live="filterEvent"
                class="rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 px-3 py-2 text-sm">
            <option value="">Semua Kejadian</option>
            <option value="login">Login</option>
            <option value="logout">Logout</option>
            <option value="login_failed">Login Gagal</option>
            <option value="created">Dokumen Dibuat</option>
            <option value="status_changed">Ubah Status</option>
        </select>
        <input type="text" wire:model.live.debounce.400ms="search" placeholder="Cari keterangan/user..."
               class="rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 px-3 py-2 text-sm w-64">
    </div>

    <div class="overflow-x-auto fi-ta rounded-xl bg-white dark:bg-gray-900 shadow-sm p-4">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-gray-200 dark:border-gray-700 text-left">
                    <th class="py-2 pr-3">Waktu</th>
                    <th class="py-2 pr-3">Kejadian</th>
                    <th class="py-2 pr-3">Keterangan</th>
                    <th class="py-2">User</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($logs as $log)
                    <tr class="border-b border-gray-100 dark:border-gray-800">
                        <td class="py-2 pr-3 whitespace-nowrap">{{ $log->created_at->format('d-m-Y H:i:s') }}</td>
                        <td class="py-2 pr-3">
                            <span class="badge px-2 py-0.5 rounded text-xs {{ $log->event === 'login_failed' ? 'bg-red-100 text-red-700' : 'bg-indigo-100 text-indigo-700' }}">
                                {{ $log->event }}
                            </span>
                        </td>
                        <td class="py-2 pr-3">{{ $log->description }}</td>
                        <td class="py-2">{{ $log->user?->name ?? 'Anonim' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="py-6 text-center text-gray-400">Belum ada aktivitas.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-filament-panels::page>
