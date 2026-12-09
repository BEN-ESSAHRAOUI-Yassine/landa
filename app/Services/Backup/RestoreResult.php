<?php

namespace App\Services\Backup;

final readonly class RestoreResult
{
    public function __construct(
        public string $safetyBackup,
        public int $documentCount,
    ) {}
}
