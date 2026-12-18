<?php

namespace App\Filament\Resources\Roles\Schemas;

use Database\Seeders\PermissionsSeeder;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class RoleForm
{
    public static function configure(Schema $schema): Schema
    {
        // Opsi flat per modul, key = ID permission (relasi sinkron per ID)
        $options = [];

        foreach (PermissionsSeeder::$modules as $module => $label) {
            $permission = \Spatie\Permission\Models\Permission::where('name', $module . '.view')
                ->where('guard_name', 'web')
                ->first();

            if ($permission) {
                $options[$permission->id] = $label . ' — akses modul';
            }
        }

        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama Role')
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true)
                    ->columnSpanFull(),
                CheckboxList::make('permissions')
                    ->label('Akses Modul (Fitur)')
                    ->relationship('permissions', 'name')
                    ->options($options)
                    ->searchable()
                    ->bulkToggleable()
                    ->columns(2)
                    ->required()
                    ->helperText('Centang modul yang boleh diakses role ini. Role "Super Admin" otomatis memiliki semua akses.')
                    ->columnSpanFull(),
            ]);
    }
}
