<?php

namespace App\Support;

use App\Models\ModuleFeature;

/**
 * Cek status fitur modul (aktif/nonaktif) dengan cache.
 * Modul dinonaktifkan dari Pengaturan → Manajemen Fitur.
 */
class FeatureManager
{
    /**
     * Apakah modul fitur aktif? Modul tak terdaftar dianggap aktif.
     */
    public static function isEnabled(string $module): bool
    {
        $map = ModuleFeature::cachedMap();

        // Katalog belum ter-seed → semua aktif
        if (empty($map)) {
            return true;
        }

        return (bool) ($map[$module] ?? true);
    }

    /**
     * Aktifkan / nonaktifkan modul.
     */
    public static function setEnabled(string $module, bool $enabled): void
    {
        ModuleFeature::where('key', $module)->update(['is_enabled' => $enabled]);
        ModuleFeature::flushCache();
    }

    /**
     * Ekstrak nama modul dari permission modul, mis. 'inventori.view' → 'inventori'.
     */
    public static function moduleFromPermission(string $permission): string
    {
        return \Illuminate\Support\Str::before($permission, '.');
    }
}
