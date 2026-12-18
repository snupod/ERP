<?php

namespace App\Filament\Pages;

use App\Models\DocumentActivity;
use App\Filament\Concerns\RestrictsNavigation;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class ActivityLogPage extends Page
{
    use RestrictsNavigation;

    protected static ?string $modulePermission = 'pengaturan.view';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentMagnifyingGlass;

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Log Aktivitas';

    protected static ?string $slug = 'activity-log';

    protected string $view = 'filament.pages.activity-log';

    protected static ?string $title = 'Log Aktivitas';

    public string $filterEvent = '';

    public string $search = '';

    public function getViewData(): array
    {
        $query = DocumentActivity::query()
            ->with('user')
            ->latest()
            ->limit(500);

        if ($this->filterEvent !== '') {
            $query->where('event', $this->filterEvent);
        }

        if ($this->search !== '') {
            $query->where(function ($q) {
                $q->where('description', 'like', '%' . $this->search . '%')
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', '%' . $this->search . '%'));
            });
        }

        return array_merge(parent::getViewData(), [
            'logs' => $query->get(),
        ]);
    }
}
