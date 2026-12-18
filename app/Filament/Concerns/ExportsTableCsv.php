<?php

namespace App\Filament\Concerns;

use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Method Livewire untuk export data table aktif (termasuk filter)
 * menjadi CSV dengan delimiter titik-koma (ramah Excel ID).
 */
trait ExportsTableCsv
{
    public function exportCsv(): StreamedResponse
    {
        $query = $this->getTableQueryForExport();
        $columns = $this->getTable()->getVisibleColumns();
        $filename = 'export-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($query, $columns) {
            $out = fopen('php://output', 'w');

            fputcsv($out, $columns->map(fn ($column) => $column->getLabel())->all(), ';');

            $query->chunk(500, function ($records) use ($out, $columns) {
                foreach ($records as $record) {
                    $row = [];

                    foreach ($columns as $column) {
                        $state = $column->getState($record);

                        if (is_array($state)) {
                            $state = implode(', ', $state);
                        }

                        $row[] = (string) $state;
                    }

                    fputcsv($out, $row, ';');
                }
            });

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
