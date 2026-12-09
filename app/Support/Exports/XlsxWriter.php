<?php

namespace App\Support\Exports;

use RuntimeException;
use ZipArchive;

/**
 * Minimal dependency-free XLSX writer.
 *
 * The workbook contains a single worksheet with inline strings, a bold
 * header row, frozen top row and automatic column widths. It deliberately
 * avoids shared strings and external packages.
 */
final class XlsxWriter
{
    /**
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, int|float|string|null>>  $rows
     */
    public static function make(string $sheetName, array $headers, array $rows): string
    {
        $sheetName = self::safeSheetName($sheetName);
        $sheet = self::sheetXml($headers, $rows);

        $parts = [
            '[Content_Types].xml' => self::contentTypesXml(),
            '_rels/.rels' => self::rootRelationsXml(),
            'xl/workbook.xml' => self::workbookXml($sheetName),
            'xl/_rels/workbook.xml.rels' => self::workbookRelationsXml(),
            'xl/styles.xml' => self::stylesXml(),
            'xl/worksheets/sheet1.xml' => $sheet,
        ];

        $temporary = tempnam(sys_get_temp_dir(), 'landa-xlsx-');

        if ($temporary === false) {
            throw new RuntimeException('Unable to create a temporary XLSX file.');
        }

        $zip = new ZipArchive;

        if ($zip->open($temporary, ZipArchive::OVERWRITE) !== true) {
            @unlink($temporary);

            throw new RuntimeException('Unable to create the XLSX archive.');
        }

        foreach ($parts as $path => $contents) {
            $zip->addFromString($path, $contents);
        }

        $zip->close();

        $binary = file_get_contents($temporary);
        @unlink($temporary);

        if ($binary === false) {
            throw new RuntimeException('Unable to read the generated XLSX file.');
        }

        return $binary;
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, int|float|string|null>>  $rows
     */
    private static function sheetXml(array $headers, array $rows): string
    {
        $columnCount = max(1, count($headers));
        $widths = [];

        foreach ($headers as $index => $header) {
            $widths[$index] = mb_strlen($header) + 2;
        }

        foreach ($rows as $row) {
            for ($index = 0; $index < $columnCount; $index++) {
                $value = (string) ($row[$index] ?? '');
                $widths[$index] = max($widths[$index] ?? 10, min(50, mb_strlen($value) + 2));
            }
        }

        $columns = '';

        for ($index = 0; $index < $columnCount; $index++) {
            $number = $index + 1;
            $columns .= '<col min="'.$number.'" max="'.$number.'" width="'.max(10, $widths[$index] ?? 10).'" customWidth="1"/>';
        }

        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $xml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';
        $xml .= '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>';
        $xml .= '<sheetFormatPr defaultRowHeight="15"/>';
        $xml .= '<cols>'.$columns.'</cols><sheetData>';

        if ($headers !== []) {
            $xml .= '<row r="1">';

            foreach (array_values($headers) as $index => $header) {
                $xml .= self::cell(self::columnLetter($index).'1', $header, 1);
            }

            $xml .= '</row>';
        }

        foreach ($rows as $rowIndex => $row) {
            $number = $rowIndex + 2;
            $xml .= '<row r="'.$number.'">';

            for ($index = 0; $index < $columnCount; $index++) {
                $xml .= self::cell(self::columnLetter($index).$number, (string) ($row[$index] ?? ''));
            }

            $xml .= '</row>';
        }

        $xml .= '</sheetData>';
        $xml .= '<autoFilter ref="A1:'.self::columnLetter($columnCount - 1).max(1, count($rows) + 1).'"/>';
        $xml .= '</worksheet>';

        return $xml;
    }

    private static function cell(string $reference, string $value, int $style = 0): string
    {
        return '<c r="'.$reference.'" t="inlineStr"'.($style > 0 ? ' s="'.$style.'"' : '').'>'
            .'<is><t xml:space="preserve">'.self::escape($value).'</t></is></c>';
    }

    private static function columnLetter(int $index): string
    {
        $index++;
        $letters = '';

        while ($index > 0) {
            $remainder = ($index - 1) % 26;
            $letters = chr(65 + $remainder).$letters;
            $index = intdiv($index - 1, 26);
        }

        return $letters;
    }

    private static function escape(string $value): string
    {
        $clean = preg_replace('/[^\x09\x0A\x0D\x20-\x{D7FF}\x{E000}-\x{FFFD}]/u', '', $value) ?? '';

        return htmlspecialchars($clean, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    private static function safeSheetName(string $name): string
    {
        $name = str_replace(['\\', '/', '?', '*', '[', ']', ':'], ' ', $name);
        $name = trim($name);

        return mb_substr($name !== '' ? $name : 'Export', 0, 31);
    }

    private static function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'</Types>';
    }

    private static function rootRelationsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    private static function workbookXml(string $sheetName): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="'.self::escape($sheetName).'" sheetId="1" r:id="rId1"/></sheets>'
            .'</workbook>';
    }

    private static function workbookRelationsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>';
    }

    private static function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
            .'<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>'
            .'<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/></cellXfs>'
            .'</styleSheet>';
    }
}
