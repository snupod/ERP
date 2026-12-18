<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Role internal ERP. Super Admin memiliki semua akses (implicit).
     */
    public function run(): void
    {
        $roles = [
            'Super Admin',
            'Admin',
            'Sales',
            'Purchasing',
            'Gudang',
            'Keuangan',
            'HR',
            'Produksi',
            'CS',
        ];

        foreach ($roles as $role) {
            Role::findOrCreate($role, 'web');
        }
    }
}
