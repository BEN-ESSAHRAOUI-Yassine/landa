<?php

namespace App\Support\Exports;

/**
 * Small, dependency-free PDF document builder for tabular reports.
 *
 * Only the built-in Helvetica and Courier fonts are used, with WinAnsi
 * encoding so French accents and typographic punctuation render correctly.
 */
final class PdfDocument
{
    private const PAGE_WIDTH = 595.28;

    private const PAGE_HEIGHT = 841.89;

    private const MARGIN = 40.0;

    private const CONTENT_WIDTH = 515.28;

    private const BOTTOM = 60.0;

    /** @var array<int, array<int, string>> */
    private array $pages = [];

    private int $current = -1;

    private float $y = 750.0;

    public function __construct(
        private readonly string $title,
        private readonly string $subtitle = '',
    ) {
        $this->startPage(true);
    }

    public function heading(string $text): void
    {
        $this->ensureSpace(26);
        $this->y -= 4;
        $this->text(self::MARGIN, $this->y, $text, 'F2', 11);
        $this->y -= 17;
    }

    public function paragraph(string $text): void
    {
        foreach (explode("\n", wordwrap($text, 92, "\n", true)) as $line) {
            $this->ensureSpace(13);
            $this->text(self::MARGIN, $this->y, $line, 'F1', 9);
            $this->y -= 12;
        }

        $this->y -= 3;
    }

    public function spacer(float $height = 8): void
    {
        $this->y -= $height;
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, int|float|string|null>>  $rows
     * @param  array<int, string>  $alignments  left|right per column
     */
    public function table(array $headers, array $rows, array $alignments = []): void
    {
        if ($headers === []) {
            return;
        }

        $columnCount = count($headers);
        $fontSize = $columnCount > 8 ? 6.5 : ($columnCount > 6 ? 7.0 : 7.5);
        $width = self::CONTENT_WIDTH / $columnCount;
        $characterWidth = $fontSize * 0.6;
        $maxCharacters = max(3, (int) floor($width / $characterWidth) - 1);
        $rowHeight = $fontSize + 4;

        $this->drawTableHeader($headers, $fontSize, $width, $maxCharacters, $rowHeight);

        foreach ($rows as $row) {
            if ($this->y - $rowHeight < self::BOTTOM) {
                $this->startPage(false);
                $this->drawTableHeader($headers, $fontSize, $width, $maxCharacters, $rowHeight);
            }

            foreach (array_values($row) as $index => $value) {
                $x = self::MARGIN + ($index * $width);
                $text = $this->truncate((string) ($value ?? ''), $maxCharacters);
                $alignment = $alignments[$index] ?? 'left';

                if ($alignment === 'right') {
                    $text = str_pad($text, $maxCharacters, ' ', STR_PAD_LEFT);
                }

                $this->text($x, $this->y, $text, 'F3', $fontSize);
            }

            $this->y -= $rowHeight;
        }

        $this->y -= 6;
    }

    public function output(): string
    {
        $pageCount = count($this->pages);
        $generated = now()->translatedFormat('d/m/Y H:i');

        foreach ($this->pages as $index => $lines) {
            $lines[] = $this->textCommand(self::MARGIN, 28, 'Landa · '.$generated, 'F1', 8);
            $lines[] = $this->textCommand(
                self::PAGE_WIDTH - self::MARGIN - 70,
                28,
                'Page '.($index + 1).' / '.$pageCount,
                'F1',
                8,
            );
            $this->pages[$index] = $lines;
        }

        return $this->assemble();
    }

    private function startPage(bool $first): void
    {
        $this->pages[] = [];
        $this->current = count($this->pages) - 1;
        $this->y = $first ? 756.0 : 770.0;

        $this->text(self::MARGIN, 806, $first ? $this->title : $this->title.' · suite', 'F2', 14);
        $this->line(786);

        if ($first && $this->subtitle !== '') {
            $subtitleLines = explode("\n", wordwrap($this->subtitle, 96, "\n", true));

            foreach ($subtitleLines as $line) {
                $this->text(self::MARGIN, $this->y + 14, $line, 'F1', 9);
                $this->y -= 12;
            }
        }
    }

    /**
     * @param  array<int, string>  $headers
     */
    private function drawTableHeader(
        array $headers,
        float $fontSize,
        float $width,
        int $maxCharacters,
        float $rowHeight,
    ): void {
        $this->ensureSpace($rowHeight + 4);

        foreach (array_values($headers) as $index => $header) {
            $this->text(
                self::MARGIN + ($index * $width),
                $this->y,
                $this->truncate($header, $maxCharacters),
                'F4',
                $fontSize,
            );
        }

        $this->line($this->y - 3, 0.6);
        $this->y -= $rowHeight;
    }

    private function ensureSpace(float $height): void
    {
        if ($this->y - $height < self::BOTTOM) {
            $this->startPage(false);
        }
    }

    private function truncate(string $value, int $characters): string
    {
        $value = str_replace(["\r", "\n"], ' ', $value);

        if (mb_strlen($value) <= $characters) {
            return $value;
        }

        return mb_substr($value, 0, max(1, $characters - 1)).'…';
    }

    private function text(float $x, float $y, string $text, string $font, float $size): void
    {
        $this->pages[$this->current][] = $this->textCommand($x, $y, $text, $font, $size);
    }

    private function textCommand(float $x, float $y, string $text, string $font, float $size): string
    {
        return sprintf(
            'BT /%s %.2F Tf 1 0 0 1 %.2F %.2F Tm (%s) Tj ET',
            $font,
            $size,
            $x,
            $y,
            $this->encode($text),
        );
    }

    private function line(float $y, float $width = 1.0): void
    {
        $this->pages[$this->current][] = sprintf(
            '%.2F w %.2F %.2F m %.2F %.2F l S',
            $width,
            self::MARGIN,
            $y,
            self::PAGE_WIDTH - self::MARGIN,
            $y,
        );
    }

    private function encode(string $text): string
    {
        $text = str_replace(["\r", "\n"], ' ', $text);
        $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT', $text);

        if ($converted === false) {
            $converted = mb_convert_encoding($text, 'Windows-1252', 'UTF-8');
        }

        $escaped = '';

        for ($index = 0, $length = strlen($converted); $index < $length; $index++) {
            $byte = ord($converted[$index]);

            if ($byte === 40 || $byte === 41 || $byte === 92) {
                $escaped .= '\\'.chr($byte);
            } elseif ($byte < 32 || $byte > 126) {
                $escaped .= sprintf('\\%03o', $byte);
            } else {
                $escaped .= chr($byte);
            }
        }

        return $escaped;
    }

    private function assemble(): string
    {
        $pageCount = count($this->pages);
        $fontBase = 3 + ($pageCount * 2);
        $infoId = $fontBase + 4;
        $objects = [];

        $kids = [];

        foreach ($this->pages as $index => $lines) {
            $kids[] = (3 + ($index * 2)).' 0 R';
        }

        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', $kids).'] /Count '.$pageCount.' >>';

        foreach ($this->pages as $index => $lines) {
            $pageId = 3 + ($index * 2);
            $contentId = $pageId + 1;
            $stream = implode("\n", $lines);

            $objects[$pageId] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 '
                .self::PAGE_WIDTH.' '.self::PAGE_HEIGHT
                .'] /Resources << /Font << /F1 '.$fontBase.' 0 R /F2 '.($fontBase + 1)
                .' 0 R /F3 '.($fontBase + 2).' 0 R /F4 '.($fontBase + 3)
                .' 0 R >> >> /Contents '.$contentId.' 0 R >>';
            $objects[$contentId] = '<< /Length '.strlen($stream)." >>\nstream\n".$stream."\nendstream";
        }

        $fonts = [
            $fontBase => 'Helvetica',
            $fontBase + 1 => 'Helvetica-Bold',
            $fontBase + 2 => 'Courier',
            $fontBase + 3 => 'Courier-Bold',
        ];

        foreach ($fonts as $id => $name) {
            $objects[$id] = '<< /Type /Font /Subtype /Type1 /BaseFont /'.$name.' /Encoding /WinAnsiEncoding >>';
        }

        $objects[$infoId] = '<< /Title ('.$this->encode($this->title).') /Producer (Landa) /CreationDate (D:'
            .now()->format('YmdHis').') >>';

        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [];

        foreach ($objects as $id => $content) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id." 0 obj\n".$content."\nendobj\n";
        }

        $maxId = $infoId;
        $xref = strlen($pdf);
        $pdf .= "xref\n0 ".($maxId + 1)."\n0000000000 65535 f \n";

        for ($id = 1; $id <= $maxId; $id++) {
            $pdf .= isset($offsets[$id])
                ? sprintf("%010d 00000 n \n", $offsets[$id])
                : "0000000000 65535 f \n";
        }

        $pdf .= "trailer\n<< /Size ".($maxId + 1).' /Root 1 0 R /Info '.$infoId." 0 R >>\n";
        $pdf .= "startxref\n".$xref."\n%%EOF";

        return $pdf;
    }
}
