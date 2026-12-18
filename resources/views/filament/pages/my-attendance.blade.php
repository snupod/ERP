<x-filament-panels::page>
    @if (! $employee)
        <div class="fi-ta rounded-xl bg-white dark:bg-gray-900 shadow-sm p-6 text-center text-gray-500">
            Akun Anda belum tertaut dengan data karyawan. Hubungi HR untuk menautkan karyawan ke akun ini.
        </div>
    @else
        <div class="fi-ta rounded-xl bg-white dark:bg-gray-900 shadow-sm p-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="text-lg font-semibold">{{ $employee->name }}</p>
                    <p class="text-sm text-gray-500">{{ $now->translatedFormat('l, d F Y H:i') }}</p>
                </div>
                <div class="flex gap-3">
                    @if (! $today || ! $today->check_in)
                        <button wire:click="checkIn"
                                class="px-4 py-2 rounded-lg bg-green-600 text-white text-sm font-semibold hover:bg-green-700">
                            Check-In
                        </button>
                    @elseif (! $today->check_out)
                        <button wire:click="checkOut"
                                class="px-4 py-2 rounded-lg bg-red-600 text-white text-sm font-semibold hover:bg-red-700">
                            Check-Out
                        </button>
                    @else
                        <span class="px-4 py-2 rounded-lg bg-gray-100 dark:bg-gray-800 text-gray-500 text-sm">
                            Absensi hari ini lengkap ✓
                        </span>
                    @endif
                </div>
            </div>

            @if ($today)
                <div class="mt-4 grid grid-cols-3 gap-4 text-center text-sm">
                    <div class="rounded-lg bg-gray-50 dark:bg-gray-800 p-3">
                        <p class="text-gray-500">Status</p>
                        <p class="font-semibold">{{ $today->status->label() }}</p>
                    </div>
                    <div class="rounded-lg bg-gray-50 dark:bg-gray-800 p-3">
                        <p class="text-gray-500">Jam Masuk</p>
                        <p class="font-semibold">{{ $today->check_in?->format('H:i') ?? '-' }}</p>
                    </div>
                    <div class="rounded-lg bg-gray-50 dark:bg-gray-800 p-3">
                        <p class="text-gray-500">Jam Keluar</p>
                        <p class="font-semibold">{{ $today->check_out?->format('H:i') ?? '-' }}</p>
                    </div>
                </div>
            @endif
        </div>

        @if ($summary)
            <div class="fi-ta rounded-xl bg-white dark:bg-gray-900 shadow-sm p-6 mt-4">
                <h3 class="font-semibold mb-3">Rekap Bulan Ini</h3>
                <div class="grid grid-cols-3 md:grid-cols-6 gap-3 text-center text-sm">
                    <div class="rounded-lg bg-green-50 dark:bg-green-900/20 p-3">
                        <p class="text-gray-500">Hadir</p>
                        <p class="text-lg font-bold text-green-600">{{ $summary['present'] }}</p>
                    </div>
                    <div class="rounded-lg bg-yellow-50 dark:bg-yellow-900/20 p-3">
                        <p class="text-gray-500">Terlambat</p>
                        <p class="text-lg font-bold text-yellow-600">{{ $summary['late'] }}</p>
                    </div>
                    <div class="rounded-lg bg-red-50 dark:bg-red-900/20 p-3">
                        <p class="text-gray-500">Absen</p>
                        <p class="text-lg font-bold text-red-600">{{ $summary['absent'] }}</p>
                    </div>
                    <div class="rounded-lg bg-blue-50 dark:bg-blue-900/20 p-3">
                        <p class="text-gray-500">Cuti</p>
                        <p class="text-lg font-bold text-blue-600">{{ $summary['leave'] }}</p>
                    </div>
                    <div class="rounded-lg bg-gray-50 dark:bg-gray-800 p-3">
                        <p class="text-gray-500">Sakit</p>
                        <p class="text-lg font-bold text-gray-600">{{ $summary['sick'] }}</p>
                    </div>
                    <div class="rounded-lg bg-gray-50 dark:bg-gray-800 p-3">
                        <p class="text-gray-500">Libur</p>
                        <p class="text-lg font-bold text-gray-600">{{ $summary['holiday'] }}</p>
                    </div>
                </div>
            </div>
        @endif
    @endif
</x-filament-panels::page>
