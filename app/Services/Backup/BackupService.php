<?php

namespace App\Services\Backup;

use Carbon\CarbonImmutable;
use FilesystemIterator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use JsonException;
use PDO;
use PDOException;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use SplFileInfo;
use Throwable;
use ZipArchive;

/**
 * Creates and restores complete application backups.
 *
 * A backup ZIP contains the SQLite database snapshot, every private document
 * and a manifest with version, creation time, sizes and SHA-256 checksums.
 * Restore validates the manifest, archive paths, checksums, file types and the
 * SQLite database before replacing live data, and always creates a safety
 * backup first.
 */
class BackupService
{
    private const DATABASE_ENTRY = 'database/database.sqlite';

    private const MANIFEST_ENTRY = 'manifest.json';

    /**
     * @return array<int, BackupEntry>
     */
    public function entries(): array
    {
        $disk = Storage::disk($this->backupDisk());
        $directory = $this->backupDirectory();

        if (! $disk->exists($directory)) {
            return [];
        }

        $entries = [];

        foreach ($disk->files($directory) as $path) {
            $filename = basename($path);

            if (! str_ends_with(strtolower($filename), '.zip')) {
                continue;
            }

            $entries[] = new BackupEntry(
                $filename,
                (int) $disk->size($path),
                CarbonImmutable::createFromTimestamp((int) $disk->lastModified($path)),
            );
        }

        usort($entries, fn (BackupEntry $left, BackupEntry $right): int => $right->createdAt <=> $left->createdAt);

        return $entries;
    }

    public function create(): BackupEntry
    {
        $temporary = $this->temporaryDirectory('backup');

        try {
            $database = $this->snapshotDatabase($temporary);
            $documents = $this->collectDocuments();

            $manifest = [
                'version' => (int) config('property.backups.version', 1),
                'created_at' => now()->toIso8601String(),
                'application' => [
                    'name' => (string) config('app.name'),
                    'timezone' => (string) config('app.timezone'),
                ],
                'database' => [
                    'path' => self::DATABASE_ENTRY,
                    'size' => (int) filesize($database),
                    'sha256' => (string) hash_file('sha256', $database),
                ],
                'documents' => array_map(fn (array $document): array => [
                    'path' => $document['path'],
                    'size' => $document['size'],
                    'sha256' => $document['sha256'],
                ], $documents),
            ];

            $archivePath = $temporary.'/backup.zip';
            $archive = new ZipArchive;

            if ($archive->open($archivePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException(__('backups.create_failed'));
            }

            $archive->addFromString(
                self::MANIFEST_ENTRY,
                json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            );
            $archive->addFile($database, self::DATABASE_ENTRY);

            foreach ($documents as $document) {
                $archive->addFile($document['absolute'], $document['path']);
            }

            $archive->close();

            $binary = file_get_contents($archivePath);

            if ($binary === false) {
                throw new RuntimeException(__('backups.create_failed'));
            }

            $filename = $this->uniqueFilename();
            Storage::disk($this->backupDisk())->put($this->storagePath($filename), $binary);

            return new BackupEntry($filename, strlen($binary), CarbonImmutable::now());
        } finally {
            $this->deleteDirectory($temporary);
        }
    }

    public function restore(string $filename, bool $confirmed): RestoreResult
    {
        if (! $confirmed) {
            throw new RuntimeException(__('backups.confirmation_required'));
        }

        $this->assertSafeFilename($filename);
        $relative = $this->storagePath($filename);
        $disk = Storage::disk($this->backupDisk());

        if (! $disk->exists($relative)) {
            throw new RuntimeException(__('backups.backup_not_found'));
        }

        if ((int) $disk->size($relative) > $this->maxUploadBytes()) {
            throw new RuntimeException(__('backups.archive_too_large'));
        }

        return $this->restoreFromPath($disk->path($relative), $filename);
    }

    public function restoreUploaded(string $path, string $originalFilename, bool $confirmed): RestoreResult
    {
        if (! $confirmed) {
            throw new RuntimeException(__('backups.confirmation_required'));
        }

        if (! is_file($path)) {
            throw new RuntimeException(__('backups.backup_not_found'));
        }

        if (! str_ends_with(strtolower($originalFilename), '.zip')) {
            throw new RuntimeException(__('backups.invalid_archive'));
        }

        if ((int) filesize($path) > $this->maxUploadBytes()) {
            throw new RuntimeException(__('backups.archive_too_large'));
        }

        return $this->restoreFromPath($path, $originalFilename);
    }

    public function delete(string $filename): void
    {
        $this->assertSafeFilename($filename);
        Storage::disk($this->backupDisk())->delete($this->storagePath($filename));
    }

    private function restoreFromPath(string $archivePath, string $sourceName): RestoreResult
    {
        $liveDatabase = $this->liveDatabasePath();

        if ($liveDatabase === null || ! is_file($liveDatabase)) {
            throw new RuntimeException(__('backups.file_database_required'));
        }

        $temporary = $this->temporaryDirectory('restore');

        try {
            $archive = new ZipArchive;

            if ($archive->open($archivePath) !== true) {
                throw new RuntimeException(__('backups.invalid_archive'));
            }

            try {
                $manifest = $this->validateArchive($archive);
                $this->extractArchive($archive, $temporary, $manifest);
            } finally {
                $archive->close();
            }

            $restoredDatabase = $temporary.'/'.self::DATABASE_ENTRY;
            $this->validateDatabase($restoredDatabase);
            $this->validateDocumentFiles($temporary, $manifest);

            $safety = $this->create();
            $this->swapLiveData($liveDatabase, $restoredDatabase, $temporary.'/documents');

            return new RestoreResult($safety->filename, count($manifest['documents']));
        } finally {
            $this->deleteDirectory($temporary);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function validateArchive(ZipArchive $archive): array
    {
        $json = $archive->getFromName(self::MANIFEST_ENTRY);

        if ($json === false) {
            throw new RuntimeException(__('backups.invalid_manifest'));
        }

        try {
            $manifest = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new RuntimeException(__('backups.invalid_manifest'));
        }

        if (! is_array($manifest)) {
            throw new RuntimeException(__('backups.invalid_manifest'));
        }

        $expectedVersion = (int) config('property.backups.version', 1);

        if (($manifest['version'] ?? null) !== $expectedVersion) {
            throw new RuntimeException(__('backups.invalid_version'));
        }

        $database = $manifest['database'] ?? null;

        if (! is_array($database)
            || ($database['path'] ?? null) !== self::DATABASE_ENTRY
            || ! is_int($database['size'] ?? null)
            || ! is_string($database['sha256'] ?? null)
            || preg_match('/^[a-f0-9]{64}$/', $database['sha256']) !== 1) {
            throw new RuntimeException(__('backups.invalid_manifest'));
        }

        $documents = $manifest['documents'] ?? null;

        if (! is_array($documents)) {
            throw new RuntimeException(__('backups.invalid_manifest'));
        }

        $allowedExtensions = config('property.documents.allowed_extensions');
        $manifestDocuments = [];
        $totalBytes = (int) $database['size'];

        foreach ($documents as $document) {
            if (! is_array($document)) {
                throw new RuntimeException(__('backups.invalid_manifest'));
            }

            $path = $document['path'] ?? null;

            if (! is_string($path)
                || ! $this->isSafeEntryName($path)
                || ! str_starts_with($path, 'documents/')
                || ! is_int($document['size'] ?? null)
                || $document['size'] < 0
                || ! is_string($document['sha256'] ?? null)
                || preg_match('/^[a-f0-9]{64}$/', $document['sha256']) !== 1) {
                throw new RuntimeException(__('backups.invalid_manifest'));
            }

            $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

            if (! in_array($extension, $allowedExtensions, true)) {
                throw new RuntimeException(__('backups.invalid_file_type'));
            }

            $manifestDocuments[$path] = $document;
            $totalBytes += $document['size'];
        }

        if ($totalBytes > (int) config('property.backups.max_restore_bytes')) {
            throw new RuntimeException(__('backups.archive_too_large'));
        }

        $archiveEntries = [];
        $documentEntries = [];

        for ($index = 0; $index < $archive->numFiles; $index++) {
            $name = $archive->getNameIndex($index);

            if (! is_string($name)) {
                throw new RuntimeException(__('backups.invalid_manifest'));
            }

            $name = str_replace('\\', '/', $name);

            if ($name === '' || ! $this->isSafeEntryName($name) || isset($archiveEntries[$name])) {
                throw new RuntimeException(__('backups.unsafe_archive'));
            }

            if ($name !== self::MANIFEST_ENTRY
                && ! str_starts_with($name, 'database/')
                && ! str_starts_with($name, 'documents/')) {
                throw new RuntimeException(__('backups.unsafe_archive'));
            }

            $stat = $archive->statIndex($index);

            if ($stat === false || $stat['size'] < 0) {
                throw new RuntimeException(__('backups.invalid_manifest'));
            }

            $archiveEntries[$name] = $stat['size'];

            if (str_starts_with($name, 'documents/')) {
                $documentEntries[$name] = $stat['size'];
            }
        }

        if (($archiveEntries[self::MANIFEST_ENTRY] ?? null) === null
            || ($archiveEntries[self::DATABASE_ENTRY] ?? null) !== $database['size']) {
            throw new RuntimeException(__('backups.invalid_manifest'));
        }

        foreach ($manifestDocuments as $path => $document) {
            if (($archiveEntries[$path] ?? null) !== $document['size']) {
                throw new RuntimeException(__('backups.invalid_manifest'));
            }
        }

        if (count($documentEntries) !== count($manifestDocuments)) {
            throw new RuntimeException(__('backups.invalid_manifest'));
        }

        $databaseHash = $this->hashArchiveEntry($archive, self::DATABASE_ENTRY);

        if (! hash_equals($database['sha256'], $databaseHash)) {
            throw new RuntimeException(__('backups.checksum_mismatch'));
        }

        foreach ($manifestDocuments as $path => $document) {
            if (! hash_equals($document['sha256'], $this->hashArchiveEntry($archive, $path))) {
                throw new RuntimeException(__('backups.checksum_mismatch'));
            }
        }

        $manifest['documents'] = array_values($manifestDocuments);

        return $manifest;
    }

    /**
     * @param  array<string, mixed>  $manifest
     */
    private function extractArchive(ZipArchive $archive, string $destination, array $manifest): void
    {
        $entries = [self::MANIFEST_ENTRY, self::DATABASE_ENTRY];

        foreach ($manifest['documents'] as $document) {
            $entries[] = $document['path'];
        }

        $root = realpath($destination);

        if ($root === false) {
            throw new RuntimeException(__('backups.restore_failed'));
        }

        foreach ($entries as $entry) {
            $target = $destination.'/'.$entry;
            $directory = dirname($target);

            if (! is_dir($directory) && ! mkdir($directory, 0775, true) && ! is_dir($directory)) {
                throw new RuntimeException(__('backups.restore_failed'));
            }

            $resolvedDirectory = realpath($directory);

            if ($resolvedDirectory === false
                || ! str_starts_with(str_replace('\\', '/', $resolvedDirectory), str_replace('\\', '/', $root))) {
                throw new RuntimeException(__('backups.unsafe_archive'));
            }

            $stream = $archive->getStream($entry);

            if ($stream === false) {
                throw new RuntimeException(__('backups.invalid_archive'));
            }

            $output = fopen($target, 'wb');

            if ($output === false) {
                fclose($stream);

                throw new RuntimeException(__('backups.restore_failed'));
            }

            stream_copy_to_stream($stream, $output);
            fclose($stream);
            fclose($output);
        }
    }

    private function validateDatabase(string $path): void
    {
        if (! is_file($path) || filesize($path) <= 0) {
            throw new RuntimeException(__('backups.invalid_database'));
        }

        try {
            $pdo = new PDO('sqlite:'.$path);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            $integrityStatement = $pdo->query('PRAGMA integrity_check');

            if ($integrityStatement === false || $integrityStatement->fetchColumn() !== 'ok') {
                throw new RuntimeException(__('backups.invalid_database'));
            }

            $tablesStatement = $pdo->query("select name from sqlite_master where type = 'table' and name in ('users', 'migrations')");

            if ($tablesStatement === false) {
                throw new RuntimeException(__('backups.invalid_database'));
            }

            $tables = $tablesStatement->fetchAll(PDO::FETCH_COLUMN);

            if (count($tables) < 2) {
                throw new RuntimeException(__('backups.invalid_database'));
            }
        } catch (PDOException) {
            throw new RuntimeException(__('backups.invalid_database'));
        }
    }

    /**
     * @param  array<string, mixed>  $manifest
     */
    private function validateDocumentFiles(string $temporary, array $manifest): void
    {
        $allowedMimes = config('property.documents.allowed_mimes');
        $finfo = finfo_open(FILEINFO_MIME_TYPE);

        if ($finfo === false) {
            throw new RuntimeException(__('backups.restore_failed'));
        }

        try {
            foreach ($manifest['documents'] as $document) {
                $path = $temporary.'/'.$document['path'];

                if (! is_file($path) || filesize($path) <= 0) {
                    throw new RuntimeException(__('backups.invalid_file_type'));
                }

                $mime = finfo_file($finfo, $path);

                if (! is_string($mime) || ! in_array($mime, $allowedMimes, true)) {
                    throw new RuntimeException(__('backups.invalid_file_type'));
                }
            }
        } finally {
            finfo_close($finfo);
        }
    }

    private function swapLiveData(string $liveDatabase, string $restoredDatabase, string $restoredDocuments): void
    {
        $liveDocuments = $this->liveDocumentsPath();
        $databaseSafety = $liveDatabase.'.restore-safety';
        $documentsSafety = $liveDocuments.'.restore-safety';
        $documentsWereMoved = false;
        $purgedConnection = $this->usesActiveDatabase($liveDatabase);

        try {
            if (! copy($liveDatabase, $databaseSafety)) {
                throw new RuntimeException(__('backups.restore_failed'));
            }

            if ($purgedConnection) {
                DB::purge();
            }

            @unlink($liveDatabase.'-wal');
            @unlink($liveDatabase.'-shm');
            @unlink($liveDatabase.'-journal');

            if (! copy($restoredDatabase, $liveDatabase)) {
                throw new RuntimeException(__('backups.restore_failed'));
            }

            if (is_dir($liveDocuments)) {
                if (! rename($liveDocuments, $documentsSafety)) {
                    throw new RuntimeException(__('backups.restore_failed'));
                }

                $documentsWereMoved = true;
            }

            if (! is_dir($liveDocuments) && ! mkdir($liveDocuments, 0775, true) && ! is_dir($liveDocuments)) {
                throw new RuntimeException(__('backups.restore_failed'));
            }

            if (is_dir($restoredDocuments)) {
                $this->copyDirectory($restoredDocuments, $liveDocuments);
            }

            if ($purgedConnection) {
                DB::reconnect();
            }

            @unlink($databaseSafety);

            if ($documentsWereMoved) {
                $this->deleteDirectory($documentsSafety);
            }
        } catch (Throwable $exception) {
            if ($purgedConnection) {
                DB::purge();
            }

            if (is_file($databaseSafety)) {
                @copy($databaseSafety, $liveDatabase);
            }

            if ($documentsWereMoved) {
                $this->deleteDirectory($liveDocuments);

                if (is_dir($documentsSafety)) {
                    @rename($documentsSafety, $liveDocuments);
                }
            }

            if ($purgedConnection) {
                DB::reconnect();
            }

            throw $exception;
        }
    }

    private function usesActiveDatabase(string $liveDatabase): bool
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            return false;
        }

        $active = config('database.connections.sqlite.database');

        return is_string($active)
            && $active !== ''
            && $active !== ':memory:'
            && realpath($active) === realpath($liveDatabase);
    }

    private function snapshotDatabase(string $temporary): string
    {
        $override = config('property.backups.database_path');

        if (is_string($override) && $override !== '') {
            if (! is_file($override)) {
                throw new RuntimeException(__('backups.create_failed'));
            }

            $target = $temporary.'/database.sqlite';

            if (! copy($override, $target)) {
                throw new RuntimeException(__('backups.create_failed'));
            }

            return $target;
        }

        $connection = DB::connection();

        if ($connection->getDriverName() !== 'sqlite') {
            throw new RuntimeException(__('backups.unsupported_database'));
        }

        $target = $temporary.'/database.sqlite';

        if (is_file($target)) {
            @unlink($target);
        }

        $quoted = $connection->getPdo()->quote($target);
        $connection->statement('VACUUM INTO '.$quoted);

        if (! is_file($target)) {
            throw new RuntimeException(__('backups.create_failed'));
        }

        return $target;
    }

    /**
     * @return array<int, array{path: string, absolute: string, size: int, sha256: string}>
     */
    private function collectDocuments(): array
    {
        $root = $this->liveDocumentsPath();

        if (! is_dir($root)) {
            return [];
        }

        $root = str_replace('\\', '/', $root);
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
        );
        $documents = [];

        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            if (! $file->isFile() || $file->isLink()) {
                continue;
            }

            $absolute = str_replace('\\', '/', $file->getPathname());
            $relative = ltrim(substr($absolute, strlen($root)), '/');

            if ($relative === '' || str_starts_with($relative, '.') || str_contains($relative, '..')) {
                continue;
            }

            $documents[] = [
                'path' => 'documents/'.$relative,
                'absolute' => $absolute,
                'size' => (int) $file->getSize(),
                'sha256' => (string) hash_file('sha256', $absolute),
            ];
        }

        usort($documents, fn (array $left, array $right): int => strcmp($left['path'], $right['path']));

        return $documents;
    }

    private function hashArchiveEntry(ZipArchive $archive, string $entry): string
    {
        $stream = $archive->getStream($entry);

        if ($stream === false) {
            throw new RuntimeException(__('backups.invalid_archive'));
        }

        $context = hash_init('sha256');
        hash_update_stream($context, $stream);
        fclose($stream);

        return hash_final($context);
    }

    private function copyDirectory(string $source, string $destination): void
    {
        if (! is_dir($source)) {
            return;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST,
        );

        foreach ($iterator as $item) {
            /** @var SplFileInfo $item */
            $target = $destination.'/'.ltrim(substr(str_replace('\\', '/', $item->getPathname()), strlen(str_replace('\\', '/', $source))), '/');

            if ($item->isDir()) {
                if (! is_dir($target) && ! mkdir($target, 0775, true) && ! is_dir($target)) {
                    throw new RuntimeException(__('backups.restore_failed'));
                }
            } elseif (! copy($item->getPathname(), $target)) {
                throw new RuntimeException(__('backups.restore_failed'));
            }
        }
    }

    private function liveDatabasePath(): ?string
    {
        $override = config('property.backups.database_path');

        if (is_string($override) && $override !== '') {
            return $override;
        }

        if (DB::connection()->getDriverName() !== 'sqlite') {
            return null;
        }

        $path = config('database.connections.sqlite.database');

        if (! is_string($path) || $path === '' || $path === ':memory:') {
            return null;
        }

        return $path;
    }

    private function liveDocumentsPath(): string
    {
        $override = config('property.backups.documents_path');

        if (is_string($override) && $override !== '') {
            return $override;
        }

        return Storage::disk((string) config('property.documents.disk'))->path((string) config('property.documents.path'));
    }

    private function maxUploadBytes(): int
    {
        return (int) config('property.backups.max_upload_kilobytes') * 1024;
    }

    private function isSafeEntryName(string $name): bool
    {
        $normalized = str_replace('\\', '/', $name);

        return $normalized !== ''
            && ! str_starts_with($normalized, '/')
            && preg_match('/^[A-Za-z]:\//', $normalized) !== 1
            && ! in_array('..', explode('/', $normalized), true)
            && ! str_contains($normalized, "\0");
    }

    private function assertSafeFilename(string $filename): void
    {
        if (basename($filename) !== $filename
            || ! str_ends_with(strtolower($filename), '.zip')
            || ! $this->isSafeEntryName($filename)) {
            throw new RuntimeException(__('backups.invalid_filename'));
        }
    }

    private function uniqueFilename(): string
    {
        $base = 'landa-backup-'.now()->format('Ymd-His');
        $filename = $base.'.zip';
        $disk = Storage::disk($this->backupDisk());
        $suffix = 1;

        while ($disk->exists($this->storagePath($filename))) {
            $filename = $base.'-'.$suffix.'.zip';
            $suffix++;
        }

        return $filename;
    }

    private function backupDisk(): string
    {
        return (string) config('property.backups.disk', 'local');
    }

    private function backupDirectory(): string
    {
        return trim((string) config('property.backups.path', 'backups'), '/');
    }

    private function storagePath(string $filename): string
    {
        return $this->backupDirectory().'/'.$filename;
    }

    private function temporaryDirectory(string $prefix): string
    {
        $path = sys_get_temp_dir().'/landa-'.$prefix.'-'.Str::uuid()->toString();

        if (! mkdir($path, 0775, true) && ! is_dir($path)) {
            throw new RuntimeException(__('backups.create_failed'));
        }

        return $path;
    }

    private function deleteDirectory(string $path): void
    {
        if (! is_dir($path)) {
            return;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );

        foreach ($iterator as $item) {
            /** @var SplFileInfo $item */
            $item->isDir() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
        }

        @rmdir($path);
    }
}
