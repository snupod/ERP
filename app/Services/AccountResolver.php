<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Setting;
use RuntimeException;

class AccountResolver
{
    /**
     * Resolve akun dari pemetaan di settings (kode akun).
     */
    public static function setting(string $key): Account
    {
        $code = Setting::get($key);

        if ($code === null || $code === '') {
            throw new RuntimeException("Setting pemetaan akun '{$key}' belum diatur.");
        }

        $account = Account::where('code', $code)->first();

        if ($account === null) {
            throw new RuntimeException("Akun dengan kode '{$code}' (setting '{$key}') tidak ditemukan.");
        }

        return $account;
    }

    public static function cash(): Account
    {
        return static::setting('account_cash');
    }

    public static function bank(): Account
    {
        return static::setting('account_bank');
    }

    public static function receivable(): Account
    {
        return static::setting('account_ar');
    }

    public static function payable(): Account
    {
        return static::setting('account_ap');
    }

    public static function inventory(): Account
    {
        return static::setting('account_inventory');
    }

    public static function salesRevenue(): Account
    {
        return static::setting('account_sales_revenue');
    }

    public static function cogs(): Account
    {
        return static::setting('account_cogs');
    }

    public static function taxPayable(): Account
    {
        return static::setting('account_tax_payable');
    }

    public static function taxReceivable(): Account
    {
        return static::setting('account_tax_receivable');
    }

    public static function inventoryAdjustment(): Account
    {
        return static::setting('account_inventory_adjustment');
    }
}
