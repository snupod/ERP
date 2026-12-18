<?php

namespace App\Filament\Pages;

use App\Models\ModuleFeature;
use App\Models\Setting;
use App\Filament\Concerns\RestrictsNavigation;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\WithFileUploads;
use UnitEnum;

class SettingsPage extends Page
{
    use RestrictsNavigation;

    protected static ?string $modulePermission = 'pengaturan.view';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Pengaturan';

    protected string $view = 'filament.pages.settings';

    protected static ?string $title = 'Pengaturan';

    protected static ?string $slug = 'settings';

    use WithFileUploads;

    public string $company_name = '';

    public string $company_address = '';

    public string $company_phone = '';

    public string $company_email = '';

    public string $default_tax_rate = '11';

    public string $work_start_time = '08:00';

    public string $absent_deduction_per_day = '0';

    public $logo;

    public ?string $currentLogo = null;

    public array $features = [];

    public function mount(): void
    {
        $this->company_name = Setting::get('company_name', '') ?? '';
        $this->company_address = Setting::get('company_address', '') ?? '';
        $this->company_phone = Setting::get('company_phone', '') ?? '';
        $this->company_email = Setting::get('company_email', '') ?? '';
        $this->default_tax_rate = Setting::get('default_tax_rate', '11') ?? '11';
        $this->work_start_time = Setting::get('work_start_time', '08:00') ?? '08:00';
        $this->absent_deduction_per_day = Setting::get('absent_deduction_per_day', '0') ?? '0';
        $this->currentLogo = Setting::get('company_logo');

        $this->features = ModuleFeature::query()
            ->orderBy('sort')
            ->pluck('is_enabled', 'key')
            ->all();
    }

    public function toggleFeature(string $key): void
    {
        $feature = ModuleFeature::where('key', $key)->first();

        if (! $feature) {
            return;
        }

        // Pengaturan tidak boleh dimatikan — mengunci akses ke halaman ini
        if ($key === 'pengaturan' && $feature->is_enabled) {
            \Filament\Notifications\Notification::make()
                ->title('Modul Pengaturan tidak boleh dinonaktifkan.')
                ->danger()
                ->send();

            return;
        }

        $feature->update(['is_enabled' => ! $feature->is_enabled]);
        ModuleFeature::flushCache();

        \Filament\Notifications\Notification::make()
            ->title('Modul ' . $feature->label . ($feature->is_enabled ? ' diaktifkan.' : ' dinonaktifkan.'))
            ->success()
            ->send();

        $this->features = ModuleFeature::query()
            ->orderBy('sort')
            ->pluck('is_enabled', 'key')
            ->all();
    }

    public function save(): void
    {
        $this->validate([
            'company_name' => 'required|string|max:255',
            'default_tax_rate' => 'numeric|min:0|max:100',
            'work_start_time' => 'date_format:H:i',
            'absent_deduction_per_day' => 'numeric|min:0',
            'logo' => 'nullable|image|max:2048',
        ]);

        Setting::set('company_name', $this->company_name);
        Setting::set('company_address', $this->company_address);
        Setting::set('company_phone', $this->company_phone);
        Setting::set('company_email', $this->company_email);
        Setting::set('default_tax_rate', $this->default_tax_rate);
        Setting::set('work_start_time', $this->work_start_time);
        Setting::set('absent_deduction_per_day', $this->absent_deduction_per_day);

        if ($this->logo) {
            $path = $this->logo->store('logos', 'public');
            Setting::set('company_logo', $path);
            $this->currentLogo = $path;
            $this->reset('logo');
        }

        \Filament\Notifications\Notification::make()
            ->title('Pengaturan disimpan.')
            ->success()
            ->send();
    }
}
