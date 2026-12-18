<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            // Profil perusahaan
            'company_name' => 'Perusahaan Demo',
            'company_address' => '',
            'company_phone' => '',
            'company_email' => '',

            // Pajak
            'default_tax_rate' => '11',

            // HR
            'work_start_time' => '08:00',
            'absent_deduction_per_day' => '0',
            'account_salary_expense' => '5200',

            // SCM / WMS
            'reorder_coverage_days' => '14',
            'require_qc_before_wo' => '0',

            // Pemetaan akun untuk posting jurnal otomatis (kode akun)
            'account_cash' => '1100',
            'account_bank' => '1200',
            'account_ar' => '1300',
            'account_inventory' => '1400',
            'account_tax_receivable' => '1500',
            'account_ap' => '2100',
            'account_tax_payable' => '2200',
            'account_sales_revenue' => '4100',
            'account_cogs' => '5100',
            'account_inventory_adjustment' => '5600',
        ];

        foreach ($defaults as $key => $value) {
            Setting::firstOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}
