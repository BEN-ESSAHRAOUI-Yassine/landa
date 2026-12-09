<?php

use App\Livewire\Backups\Index;
use App\Models\User;
use App\Services\Backup\BackupService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create());

    Storage::fake('local');

    $root = sys_get_temp_dir().'/landa-backup-test-'.Str::uuid();
    File::ensureDirectoryExists($root.'/docs', 0775, true);

    $database = $root.'/database.sqlite';
    $pdo = new PDO('sqlite:'.$database);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec('CREATE TABLE users (id INTEGER PRIMARY KEY, name TEXT NOT NULL)');
    $pdo->exec('CREATE TABLE migrations (id INTEGER PRIMARY KEY)');
    $pdo->exec("INSERT INTO users (id, name) VALUES (1, 'Owner')");
    $pdo = null;

    file_put_contents($root.'/docs/photo.png', backupTestPng());

    config([
        'property.backups.disk' => 'local',
        'property.backups.path' => 'backups',
        'property.backups.database_path' => $database,
        'property.backups.documents_path' => $root.'/docs',
    ]);

    $this->backupRoot = $root;
    $this->backupDatabase = $database;
    $this->backupDocuments = $root.'/docs';
});

afterEach(function () {
    if (isset($this->backupRoot) && is_dir($this->backupRoot)) {
        File::deleteDirectory($this->backupRoot);
    }
});

function backupTestPng(): string
{
    return (string) base64_decode(
        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/p9sAAAAASUVORK5CYII=',
    );
}

function backupArchivePath(string $filename): string
{
    return Storage::disk('local')->path('backups/'.$filename);
}

test('a backup archive contains the database, private documents and a valid manifest', function () {
    $entry = app(BackupService::class)->create();

    expect($entry->filename)->toStartWith('landa-backup-')
        ->and($entry->filename)->toEndWith('.zip')
        ->and(Storage::disk('local')->exists('backups/'.$entry->filename))->toBeTrue();

    $archive = new ZipArchive;
    expect($archive->open(backupArchivePath($entry->filename)))->toBeTrue();

    $manifest = json_decode((string) $archive->getFromName('manifest.json'), true);

    expect($manifest['version'])->toBe(1)
        ->and($manifest['database']['path'])->toBe('database/database.sqlite')
        ->and($manifest['documents'])->toHaveCount(1)
        ->and($manifest['documents'][0]['path'])->toBe('documents/photo.png')
        ->and($archive->getFromName('database/database.sqlite'))->not->toBeFalse()
        ->and($archive->getFromName('documents/photo.png'))->not->toBeFalse();

    $archive->close();

    expect(app(BackupService::class)->entries())->toHaveCount(1);
});

test('restoring a backup replaces the database and documents and creates a safety backup', function () {
    $service = app(BackupService::class);
    $entry = $service->create();

    $pdo = new PDO('sqlite:'.$this->backupDatabase);
    $pdo->exec("UPDATE users SET name = 'Changed' WHERE id = 1");
    $pdo = null;

    unlink($this->backupDocuments.'/photo.png');
    file_put_contents($this->backupDocuments.'/extra.png', backupTestPng());

    $result = $service->restore($entry->filename, true);

    $pdo = new PDO('sqlite:'.$this->backupDatabase);
    $name = $pdo->query('select name from users where id = 1')->fetchColumn();
    $pdo = null;

    expect($name)->toBe('Owner')
        ->and(file_exists($this->backupDocuments.'/photo.png'))->toBeTrue()
        ->and(file_exists($this->backupDocuments.'/extra.png'))->toBeFalse()
        ->and($result->safetyBackup)->not->toBe($entry->filename)
        ->and(Storage::disk('local')->exists('backups/'.$result->safetyBackup))->toBeTrue()
        ->and($result->documentCount)->toBe(1);
});

test('restore requires explicit confirmation', function () {
    $service = app(BackupService::class);
    $entry = $service->create();

    expect(fn () => $service->restore($entry->filename, false))
        ->toThrow(RuntimeException::class);
});

test('restore rejects archive entries with unsafe paths', function () {
    $path = sys_get_temp_dir().'/landa-unsafe-'.Str::uuid().'.zip';
    $archive = new ZipArchive;
    $archive->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);

    $manifest = [
        'version' => 1,
        'created_at' => now()->toIso8601String(),
        'application' => ['name' => 'Landa', 'timezone' => 'Africa/Casablanca'],
        'database' => [
            'path' => 'database/database.sqlite',
            'size' => 0,
            'sha256' => str_repeat('a', 64),
        ],
        'documents' => [[
            'path' => 'documents/../evil.png',
            'size' => 4,
            'sha256' => str_repeat('b', 64),
        ]],
    ];

    $archive->addFromString('manifest.json', json_encode($manifest));
    $archive->addFromString('documents/../evil.png', backupTestPng());
    $archive->close();

    expect(fn () => app(BackupService::class)->restoreUploaded($path, 'unsafe.zip', true))
        ->toThrow(RuntimeException::class);

    @unlink($path);

    $pdo = new PDO('sqlite:'.$this->backupDatabase);
    expect($pdo->query('select name from users where id = 1')->fetchColumn())->toBe('Owner');
    $pdo = null;

    expect(file_exists($this->backupDocuments.'/photo.png'))->toBeTrue();
});

test('restore rejects archives whose checksums do not match', function () {
    $service = app(BackupService::class);
    $entry = $service->create();

    $tampered = sys_get_temp_dir().'/landa-tampered-'.Str::uuid().'.zip';
    copy(backupArchivePath($entry->filename), $tampered);

    $archive = new ZipArchive;
    $archive->open($tampered);
    $archive->addFromString('database/database.sqlite', 'corrupted database');
    $archive->close();

    expect(fn () => $service->restoreUploaded($tampered, 'tampered.zip', true))
        ->toThrow(RuntimeException::class);

    @unlink($tampered);

    $pdo = new PDO('sqlite:'.$this->backupDatabase);
    expect($pdo->query('select name from users where id = 1')->fetchColumn())->toBe('Owner');
    $pdo = null;
});

test('restore rejects archives without a manifest', function () {
    $path = sys_get_temp_dir().'/landa-no-manifest-'.Str::uuid().'.zip';
    $archive = new ZipArchive;
    $archive->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    $archive->addFromString('documents/photo.png', backupTestPng());
    $archive->close();

    expect(fn () => app(BackupService::class)->restoreUploaded($path, 'invalid.zip', true))
        ->toThrow(RuntimeException::class);

    @unlink($path);
});

test('the backups page creates, lists and restores backups', function () {
    Livewire::test(Index::class)
        ->call('createBackup')
        ->assertHasNoErrors();

    $entries = app(BackupService::class)->entries();

    expect($entries)->toHaveCount(1);

    $pdo = new PDO('sqlite:'.$this->backupDatabase);
    $pdo->exec("UPDATE users SET name = 'Changed' WHERE id = 1");
    $pdo = null;

    Livewire::test(Index::class)
        ->call('restoreExisting', $entries[0]->filename)
        ->assertRedirect(route('backups.index'));

    $pdo = new PDO('sqlite:'.$this->backupDatabase);
    expect($pdo->query('select name from users where id = 1')->fetchColumn())->toBe('Owner');
    $pdo = null;
});

test('a backup can be restored from an uploaded zip archive', function () {
    $service = app(BackupService::class);
    $entry = $service->create();

    $binary = (string) file_get_contents(backupArchivePath($entry->filename));

    $pdo = new PDO('sqlite:'.$this->backupDatabase);
    $pdo->exec("UPDATE users SET name = 'Changed' WHERE id = 1");
    $pdo = null;

    Livewire::test(Index::class)
        ->set('upload', UploadedFile::fake()->createWithContent('uploaded-backup.zip', $binary))
        ->call('restoreUpload')
        ->assertHasNoErrors();

    $pdo = new PDO('sqlite:'.$this->backupDatabase);
    expect($pdo->query('select name from users where id = 1')->fetchColumn())->toBe('Owner');
    $pdo = null;
});

test('backups can be deleted from the backups page', function () {
    $entry = app(BackupService::class)->create();

    Livewire::test(Index::class)
        ->call('deleteBackup', $entry->filename);

    expect(Storage::disk('local')->exists('backups/'.$entry->filename))->toBeFalse()
        ->and(app(BackupService::class)->entries())->toBeEmpty();
});

test('backups can be downloaded by the owner and not by guests', function () {
    $entry = app(BackupService::class)->create();

    $this->get(route('backups.download', $entry->filename))
        ->assertOk()
        ->assertHeader('content-type', 'application/zip');

    auth()->logout();

    $this->get(route('backups.download', $entry->filename))
        ->assertRedirect(route('login'));

    $this->get(route('backups.index'))
        ->assertRedirect(route('login'));
});

test('backup filenames cannot escape the backup directory', function () {
    expect(fn () => app(BackupService::class)->restore('../backups/landa-backup-20260101-000000.zip', true))
        ->toThrow(RuntimeException::class);

    $this->get(route('backups.download', '../../.env'))->assertNotFound();
});
