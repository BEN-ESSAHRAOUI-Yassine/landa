<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BackupsController extends Controller
{
    public function download(string $filename): StreamedResponse
    {
        abort_unless(
            basename($filename) === $filename
                && str_ends_with(strtolower($filename), '.zip')
                && ! str_contains($filename, '..'),
            404,
        );

        $disk = Storage::disk((string) config('property.backups.disk', 'local'));
        $path = trim((string) config('property.backups.path', 'backups'), '/').'/'.$filename;

        abort_unless($disk->exists($path), 404);

        return $disk->download($path, $filename, [
            'Content-Type' => 'application/zip',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }
}
