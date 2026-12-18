<?php

namespace Database\Seeders;

use App\Enums\AccountType;
use App\Models\Account;
use Illuminate\Database\Seeder;

class ChartOfAccountsSeeder extends Seeder
{
    /**
     * Daftar akun standar. Setiap baris: [kode, nama, tipe, kode induk, is_cash]
     */
    public function run(): void
    {
        $accounts = [
            ['1000', 'Aset', AccountType::Asset, null, false],
            ['1100', 'Kas', AccountType::Asset, '1000', true],
            ['1110', 'Kas Kecil', AccountType::Asset, '1000', true],
            ['1200', 'Bank', AccountType::Asset, '1000', true],
            ['1300', 'Piutang Usaha', AccountType::Asset, '1000', false],
            ['1400', 'Persediaan Barang', AccountType::Asset, '1000', false],
            ['1410', 'Persediaan Barang Jadi', AccountType::Asset, '1000', false],
            ['1500', 'PPN Masukan', AccountType::Asset, '1000', false],
            ['1600', 'Akumulasi Penyusutan', AccountType::Asset, '1000', false],
            ['2000', 'Kewajiban', AccountType::Liability, null, false],
            ['2100', 'Utang Usaha', AccountType::Liability, '2000', false],
            ['2200', 'Utang PPN', AccountType::Liability, '2000', false],
            ['3000', 'Modal', AccountType::Equity, null, false],
            ['3100', 'Modal Disetor', AccountType::Equity, '3000', false],
            ['3200', 'Laba Ditahan', AccountType::Equity, '3000', false],
            ['4000', 'Pendapatan', AccountType::Revenue, null, false],
            ['4100', 'Pendapatan Penjualan', AccountType::Revenue, '4000', false],
            ['5000', 'Beban', AccountType::Expense, null, false],
            ['5100', 'Harga Pokok Penjualan', AccountType::Expense, '5000', false],
            ['5200', 'Beban Gaji', AccountType::Expense, '5000', false],
            ['5300', 'Beban Sewa', AccountType::Expense, '5000', false],
            ['5400', 'Beban Listrik & Air', AccountType::Expense, '5000', false],
            ['5500', 'Beban Lain-lain', AccountType::Expense, '5000', false],
            ['5600', 'Selisih Persediaan', AccountType::Expense, '5000', false],
            ['5700', 'Beban Penyusutan', AccountType::Expense, '5000', false],
            ['5800', 'Beban Kas Kecil', AccountType::Expense, '5000', false],
            ['5900', 'Beban Perawatan Mesin', AccountType::Expense, '5000', false],
        ];

        foreach ($accounts as [$code, $name, $type, $parentCode, $isCash]) {
            Account::updateOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'type' => $type,
                    'parent_id' => $parentCode ? Account::where('code', $parentCode)->value('id') : null,
                    'is_cash' => $isCash,
                    'is_active' => true,
                ],
            );
        }
    }
}
