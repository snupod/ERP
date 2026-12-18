<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionsSeeder extends Seeder
{
    /**
     * Katalog permission per modul fitur. Semua ber-akhiran .view
     * (mengatur akses navigasi & halaman modul).
     */
    public static array $modules = [
        'inventori' => 'Inventori',
        'wms' => 'Manajemen Gudang',
        'pengadaan' => 'Pengadaan',
        'penjualan' => 'Penjualan',
        'keuangan' => 'Keuangan & Akuntansi',
        'manufaktur' => 'Manufaktur',
        'scm' => 'Rantai Pasok',
        'crm' => 'CRM & Purnajual',
        'rekrutmen' => 'Rekrutmen',
        'pemasaran' => 'Pemasaran',
        'proyek' => 'Manajemen Proyek',
        'hr' => 'HR & Payroll',
        'aset' => 'Aset Tetap',
        'pengaturan' => 'Pengaturan Sistem',
    ];

    /**
     * Permission default per role (Super Admin otomatis semua via Gate::before).
     */
    public static array $roleDefaults = [
        'Admin' => '*', // semua modul
        'Sales' => ['penjualan', 'crm', 'pemasaran', 'inventori'],
        'Purchasing' => ['pengadaan', 'inventori', 'wms', 'scm'],
        'Gudang' => ['inventori', 'wms', 'scm'],
        'Keuangan' => ['keuangan', 'pengadaan', 'proyek', 'aset'],
        'HR' => ['hr', 'rekrutmen'],
        'Produksi' => ['manufaktur', 'inventori', 'wms'],
        'CS' => ['crm'],
    ];

    public function run(): void
    {
        // Katalog fitur untuk Manajemen Fitur (Pengaturan)
        \App\Models\ModuleFeature::syncCatalog(static::$modules);

        foreach (array_keys(static::$modules) as $module) {
            Permission::findOrCreate($module . '.view', 'web');
        }

        foreach (static::$roleDefaults as $roleName => $modules) {
            $role = Role::findOrCreate($roleName, 'web');

            // Hanya isi default bila role belum punya permission apa pun,
            // agar penyesuaian manual lewat UI tidak tertimpa reseed.
            if ($role->permissions()->count() === 0) {
                $permissions = $modules === '*'
                    ? Permission::all()
                    : Permission::whereIn('name', array_map(fn ($m) => $m . '.view', $modules))->get();

                $role->syncPermissions($permissions);
            }
        }
    }
}
