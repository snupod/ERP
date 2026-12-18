<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User dibuat lebih dulu agar seeder lain (mis. DemoDataSeeder)
        // bisa menautkan data karyawan ke akun.
        $admin = User::create([
            'name' => 'Admin FRP',
            'email' => 'admin@frp.local',
            'password' => 'admin123',
        ]);

        User::create([
            'name' => 'Staff',
            'email' => 'staff@frp.local',
            'password' => 'staff123',
        ]);

        $this->call([
            RolesAndPermissionsSeeder::class,
            SettingsSeeder::class,
            ChartOfAccountsSeeder::class,
            MasterDataSeeder::class,
            LeaveTypesSeeder::class,
            PermissionsSeeder::class,
        ]);

        $admin->assignRole('Super Admin');
        User::where('email', 'staff@frp.local')->first()?->assignRole('Admin');

        $this->call([
            DemoDataSeeder::class,
        ]);
    }
}
