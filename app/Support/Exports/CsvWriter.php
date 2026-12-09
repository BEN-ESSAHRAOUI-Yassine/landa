<?php

namespace App\Support\Exports;

use RuntimeException;

final class CsvWriter
{
    /**
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, int|float|string|null>>  $rows
     */
    public static function make(array $headers, array $rows): string
    {
        $stream = fopen('php://temp', 'r+');

        if ($stream === false) {
            throw new RuntimeException('Unable to create the CSV stream.');
        }

        fwrite($stream, "\xEF\xBB\xBF");
        fputcsv($stream, $headers, ',', '"', '');

        foreach ($rows as $row) {
            fputcsv(
                $stream,
                array_map(fn (int|float|string|null $value): string => (string) ($value ?? ''), array_values($row)),
                ',',
                '"',
                '',
            );
        }

        rewind($stream);
        $contents = stream_get_contents($stream);
        fclose($stream);

        if ($contents === false) {
            throw new RuntimeException('Unable to read the CSV stream.');
        }

        return $contents;
    }
}
