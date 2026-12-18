<?php

namespace Database\Seeders;

use App\Models\ProductCategory;
use App\Models\Unit;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        // Satuan dasar
        foreach (['PCS', 'KG', 'BOX', 'LTR'] as $unit) {
            Unit::firstOrCreate(['code' => $unit], ['name' => $unit]);
        }

        // Kategori contoh
        ProductCategory::firstOrCreate(['name' => 'Umum']);

        // Gudang utama
        Warehouse::firstOrCreate(['code' => 'WH01'], [
            'name' => 'Gudang Utama',
            'location' => 'Kantor Pusat',
            'is_active' => true,
        ]);
    }
}
