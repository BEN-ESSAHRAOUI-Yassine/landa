<?php

namespace App\Services\Backup;

use App\Models\Document;
use Carbon\CarbonImmutable;

final readonly class BackupEntry
{
    public function __construct(
        public string $filename,
        public int $size,
        public CarbonImmutable $createdAt,
    ) {}

    public function sizeForHumans(): string
    {
        return Document::formatBytes($this->size);
    }
}
