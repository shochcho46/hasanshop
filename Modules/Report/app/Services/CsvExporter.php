<?php

namespace Modules\Report\Services;

use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Streams a CSV download with a UTF-8 BOM (so Excel shows ৳ and Bangla text correctly).
 * Text cells that start with = + - @ (or a tab / carriage return) are prefixed with ' so a
 * spreadsheet never runs them as formulas; plain numbers such as "-500.00" are left as numbers.
 */
class CsvExporter
{
    /**
     * @param  list<string>  $headers
     * @param  iterable<array<int, mixed>>|callable(callable(array<int, mixed>): void): void  $rows
     *                                                                                               rows, or a producer that receives a "write row" callback (for chunked queries)
     */
    public function download(string $filename, array $headers, iterable|callable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            $this->write($out, $headers);

            if (is_callable($rows)) {
                $rows(fn (array $row) => $this->write($out, $row));
            } else {
                foreach ($rows as $row) {
                    $this->write($out, $row);
                }
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    public static function cell(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_bool($value)) {
            return $value ? __('report::csv.yes') : __('report::csv.no');
        }

        $value = (string) $value;

        if (preg_match('/^-?\d+(\.\d+)?$/', $value)) {
            return $value;
        }

        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }

    /** @param resource $out */
    private function write($out, array $row): void
    {
        fputcsv($out, array_map(self::cell(...), array_values($row)), ',', '"', '');
    }
}
