<?php

namespace App\Filament\Resources\Projects\Tables;

use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Services\Projects\ProjectService;
use Filament\Actions\EditAction;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ProjectsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('code')
                    ->label('Kode')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Proyek')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('customer.name')
                    ->label('Pelanggan')
                    ->searchable(),
                TextColumn::make('budget')
                    ->label('Anggaran')
                    ->formatStateUsing(fn ($state) => 'Rp ' . number_format((float) $state, 0, ',', '.'))
                    ->alignEnd(),
                TextColumn::make('realization')
                    ->label('Realisasi Biaya')
                    ->formatStateUsing(fn ($record) => 'Rp ' . number_format($record->totalExpenses(), 0, ',', '.'))
                    ->alignEnd(),
                TextColumn::make('progress')
                    ->label('Progres')
                    ->getStateUsing(fn (Project $record) => $record->averageProgress() . '%'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (ProjectStatus $state) => $state->label())
                    ->color(fn (ProjectStatus $state) => $state->color()),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(collect(ProjectStatus::cases())
                        ->mapWithKeys(fn (ProjectStatus $case) => [$case->value => $case->label()])
                        ->all()),
            ])
            ->recordActions([
                Action::make('report')
                    ->label('Laporan')
                    ->icon(\Filament\Support\Icons\Heroicon::OutlinedDocumentChartBar)
                    ->color('gray')
                    ->modalHeading(fn (Project $record) => 'Laporan ' . $record->code)
                    ->modalContent(fn (Project $record) => view('filament.project-report', [
                        'project' => $record->load(['tasks', 'milestones', 'expenses.expenseAccount']),
                        'report' => app(ProjectService::class)->budgetReport($record),
                    ])),
                EditAction::make(),
            ])
            ->toolbarActions([]);
    }
}
