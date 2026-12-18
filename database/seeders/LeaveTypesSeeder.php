<?php

namespace Database\Seeders;

use App\Models\LeaveType;
use Illuminate\Database\Seeder;

class LeaveTypesSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            ['name' => 'Cuti Tahunan', 'quota_days' => 12],
            ['name' => 'Cuti Sakit', 'quota_days' => 12],
            ['name' => 'Izin', 'quota_days' => 6],
            ['name' => 'Cuti Melahirkan', 'quota_days' => 90],
        ];

        foreach ($types as $type) {
            LeaveType::firstOrCreate(['name' => $type['name']], $type);
        }
    }
}
