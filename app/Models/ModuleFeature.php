<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class ModuleFeature extends Model
{
    protected $fillable = [
        'key',
        'label',
        'is_enabled',
        'sort',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => static::flushCache());
        static::deleted(fn () => static::flushCache());
    }

    /**
     * Semua fitur dalam bentuk [key => is_enabled], di-cache.
     */
    public static function cachedMap(): array
    {
        return Cache::rememberForever('module_features.map', function () {
            return static::query()
                ->orderBy('sort')
                ->pluck('is_enabled', 'key')
                ->all();
        });
    }

    public static function flushCache(): void
    {
        Cache::forget('module_features.map');
    }

    /**
     * Sinkronkan katalog fitur dari daftar modul (idempotent).
     */
    public static function syncCatalog(array $modules): void
    {
        $sort = 0;

        foreach ($modules as $key => $label) {
            static::firstOrCreate(
                ['key' => $key],
                ['label' => $label, 'is_enabled' => true, 'sort' => $sort++],
            );
        }

        static::flushCache();
    }
}
