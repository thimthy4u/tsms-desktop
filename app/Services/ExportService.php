<?php

namespace App\Services;

use App\Exports\ArrayExport;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;

class ExportService
{
    /**
     * Download tabular data as XLSX, CSV, or PDF.
     */
    public static function download(
        string $format,
        string $name,
        string $title,
        array $headings,
        array $rows
    ) {
        $format = in_array(
            $format,
            ['xlsx', 'csv', 'pdf'],
            true
        ) ? $format : 'xlsx';

        $file = $name.'-'.now()->format('Ymd').'.'.$format;

        // Add automatic row numbering for Excel and CSV.
        if ($format !== 'pdf') {
            $headings = ['#', ...$headings];

            $rows = collect($rows)
                ->values()
                ->map(fn ($row, $index) => [
                    $index + 1,
                    ...array_values($row),
                ])
                ->all();

            return Excel::download(
                new ArrayExport($headings, $rows),
                $file
            );
        }

        return Pdf::loadView('pdf.table', [
            'title' => $title,
            'headings' => $headings,
            'rows' => $rows,
        ])
            ->setPaper('a4', 'landscape')
            ->download($file);
    }
}
