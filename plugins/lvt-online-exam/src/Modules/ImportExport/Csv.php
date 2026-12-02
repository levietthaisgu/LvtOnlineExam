<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Modules\ImportExport;

/**
 * Minimal CSV encode/decode without external packages.
 */
final class Csv
{
    /**
     * @return list<list<string>>
     */
    public static function parse(string $csv): array
    {
        $csv = preg_replace('/^\xEF\xBB\xBF/', '', $csv) ?? $csv;
        $csv = str_replace(array("\r\n", "\r"), "\n", $csv);
        if (trim($csv) === '') {
            return array();
        }

        $handle = fopen('php://temp', 'r+');
        if ($handle === false) {
            return array();
        }
        fwrite($handle, $csv);
        rewind($handle);

        $rows = array();
        while (($row = fgetcsv($handle)) !== false) {
            if ($row === array(null) || $row === false) {
                continue;
            }
            $rows[] = array_map(static fn ($cell): string => trim((string) $cell), $row);
        }
        fclose($handle);

        return $rows;
    }

    /**
     * @param list<string> $header
     * @param list<list<string|int|float|null>> $rows
     */
    public static function stringify(array $header, array $rows): string
    {
        $handle = fopen('php://temp', 'r+');
        if ($handle === false) {
            return '';
        }
        // UTF-8 BOM helps Excel open Vietnamese CSV correctly.
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, $header);
        foreach ($rows as $row) {
            $normalized = array();
            foreach ($row as $cell) {
                $normalized[] = $cell === null ? '' : (string) $cell;
            }
            fputcsv($handle, $normalized);
        }
        rewind($handle);
        $out = stream_get_contents($handle);
        fclose($handle);

        return $out === false ? '' : $out;
    }

    /**
     * @param list<string> $header
     * @param list<string> $row
     * @return array<string, string>
     */
    public static function associate(array $header, array $row): array
    {
        $assoc = array();
        foreach ($header as $i => $key) {
            $key = strtolower(trim($key));
            if ($key === '') {
                continue;
            }
            $assoc[$key] = $row[$i] ?? '';
        }

        return $assoc;
    }
}
