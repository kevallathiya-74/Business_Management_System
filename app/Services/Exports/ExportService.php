<?php

namespace App\Services\Exports;

use Barryvdh\DomPDF\Facade\Pdf;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\CSV\Writer as CsvWriter;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportService
{
    /**
     * Neutralize spreadsheet formula-injection payloads on string cells.
     */
    public function sanitizeCell(mixed $value): string|int|float|bool|null
    {
        if ($value === null || is_int($value) || is_float($value) || is_bool($value)) {
            return $value;
        }

        $str = (string) $value;
        if ($str === '') {
            return '';
        }

        if (in_array($str[0], ["\t", "\r", "\n"], true) || preg_match('/^[\s\x00-\x1F]*[=+\-@]/', $str) === 1) {
            return "'" . $str;
        }

        return $str;
    }

    /**
     * Stream an Excel (.xlsx) download using OpenSpout v5.
     *
     * @param  array<int, string>  $headings
     * @param  array<int, array<int, mixed>>  $rows
     * @param  array<int, mixed>  $totalsRow
     * @param  array{title: string, date_range: string, branch_summary: string, warehouse_summary: string, generated_at: string, currency_symbol?: string, note?: string}  $meta
     */
    public function exportXlsx(
        string $filename,
        array $headings,
        array $rows,
        array $totalsRow,
        array $meta,
    ): StreamedResponse {
        $safeFilename = $this->safeFilename($filename, 'xlsx');

        return response()->streamDownload(function () use ($headings, $rows, $totalsRow, $meta): void {
            $writer = new XlsxWriter();
            $writer->openToFile('php://output');

            $boldStyle = (new Style())->setFontBold();

            foreach ($this->metadataRows($meta) as $metaRow) {
                $writer->addRow(Row::fromValues($metaRow, detectFormulas: false));
            }
            $writer->addRow(Row::fromValues([], detectFormulas: false));
            $writer->addRow(Row::fromValuesWithStyle(
                array_map(fn ($h) => $this->sanitizeCell($h), $headings),
                $boldStyle,
                detectFormulas: false
            ));

            foreach ($rows as $row) {
                $writer->addRow(Row::fromValues(
                    array_map(fn ($cell) => $this->sanitizeCell($cell), $row),
                    detectFormulas: false
                ));
            }

            if ($totalsRow !== []) {
                $writer->addRow(Row::fromValuesWithStyle(
                    array_map(fn ($cell) => $this->sanitizeCell($cell), $totalsRow),
                    $boldStyle,
                    detectFormulas: false
                ));
            }

            $writer->close();
        }, $safeFilename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Stream a CSV (.csv) download with strict formula-injection neutralization.
     *
     * @param  array<int, string>  $headings
     * @param  array<int, array<int, mixed>>  $rows
     * @param  array<int, mixed>  $totalsRow
     * @param  array{title: string, date_range: string, branch_summary: string, warehouse_summary: string, generated_at: string, currency_symbol?: string, note?: string}  $meta
     */
    public function exportCsv(
        string $filename,
        array $headings,
        array $rows,
        array $totalsRow,
        array $meta,
    ): StreamedResponse {
        $safeFilename = $this->safeFilename($filename, 'csv');

        return response()->streamDownload(function () use ($headings, $rows, $totalsRow, $meta): void {
            $writer = new CsvWriter();
            $writer->openToFile('php://output');

            foreach ($this->metadataRows($meta) as $metaRow) {
                $writer->addRow(Row::fromValues($metaRow, detectFormulas: false));
            }
            $writer->addRow(Row::fromValues([], detectFormulas: false));
            $writer->addRow(Row::fromValues(
                array_map(fn ($h) => $this->sanitizeCell($h), $headings),
                detectFormulas: false
            ));

            foreach ($rows as $row) {
                $writer->addRow(Row::fromValues(
                    array_map(fn ($cell) => $this->sanitizeCell($cell), $row),
                    detectFormulas: false
                ));
            }

            if ($totalsRow !== []) {
                $writer->addRow(Row::fromValues(
                    array_map(fn ($cell) => $this->sanitizeCell($cell), $totalsRow),
                    detectFormulas: false
                ));
            }

            $writer->close();
        }, $safeFilename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Generate a PDF (.pdf) download via DomPDF.
     *
     * @param  array<int, string>  $headings
     * @param  array<int, array<int, mixed>>  $rows
     * @param  array<int, mixed>  $totalsRow
     * @param  array{title: string, date_range: string, branch_summary: string, warehouse_summary: string, generated_at: string, currency_symbol?: string, note?: string}  $meta
     */
    public function exportPdf(
        string $filename,
        array $headings,
        array $rows,
        array $totalsRow,
        array $meta,
        bool $landscape = true,
    ): Response {
        $safeFilename = $this->safeFilename($filename, 'pdf');

        $pdf = Pdf::loadView('reports.export-pdf', [
            'headings' => $headings,
            'rows' => $rows,
            'totalsRow' => $totalsRow,
            'meta' => $meta,
        ])->setPaper('a4', $landscape ? 'landscape' : 'portrait');

        return $pdf->download($safeFilename);
    }

    /**
     * @param  array{title: string, date_range: string, branch_summary: string, warehouse_summary: string, generated_at: string, note?: string}  $meta
     * @return array<int, array<int, string>>
     */
    private function metadataRows(array $meta): array
    {
        $rows = [
            ['Report', (string) $this->sanitizeCell($meta['title'] ?? 'Report')],
            ['Date Range', (string) $this->sanitizeCell($meta['date_range'] ?? 'All Dates')],
            ['Branch Filter', (string) $this->sanitizeCell($meta['branch_summary'] ?? 'All Accessible Branches')],
            ['Warehouse Filter', (string) $this->sanitizeCell($meta['warehouse_summary'] ?? 'All Warehouses')],
            ['Generated At', (string) $this->sanitizeCell($meta['generated_at'] ?? now()->format('Y-m-d H:i:s'))],
        ];

        if (! empty($meta['note'])) {
            $rows[] = ['Note', (string) $this->sanitizeCell($meta['note'])];
        }

        return $rows;
    }

    private function safeFilename(string $filename, string $extension): string
    {
        $base = preg_replace('/[^A-Za-z0-9_\-]+/', '_', pathinfo($filename, PATHINFO_FILENAME));
        $base = trim((string) $base, '_') ?: 'report';

        return "{$base}.{$extension}";
    }
}
