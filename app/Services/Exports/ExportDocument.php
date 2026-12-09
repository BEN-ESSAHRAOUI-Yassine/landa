<?php

namespace App\Services\Exports;

final readonly class ExportDocument
{
    public function __construct(
        public string $filename,
        public string $mime,
        public string $content,
    ) {}
}
