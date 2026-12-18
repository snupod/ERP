<?php

namespace App\Filament\Concerns;

/**
 * Membatasi akses resource/halaman berdasarkan permission modul
 * (dikelola dari menu Pengaturan → Roles). Super Admin selalu punya
 * akses penuh via Gate::before; role Admin mendapat semua permission
 * dari PermissionsSeeder.
 *
 * Class yang memakai trait ini mendeklarasikan:
 *   protected static ?string $modulePermission = 'inventori.view';
 */
trait RestrictsNavigation
{
    public static function canAccess(): bool
    {
        $user = auth()->user();

        if (! $user) {
            return false;
        }

        $permission = static::$modulePermission ?? null;

        // Manajemen Fitur: modul dinonaktifkan → tersembunyi untuk semua role
        if ($permission !== null && ! \App\Support\FeatureManager::isEnabled(
            \App\Support\FeatureManager::moduleFromPermission($permission)
        )) {
            return false;
        }

        if ($user->hasRole('Super Admin')) {
            return true;
        }

        if ($permission === null) {
            return true;
        }

        return $user->can($permission);
    }
}
