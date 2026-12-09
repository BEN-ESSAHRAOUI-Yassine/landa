<?php

namespace App\Http\Controllers;

use App\Models\Document;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Serve private document files through authenticated routes.
 *
 * Files are never linked directly: the controller resolves the generated
 * storage path from the database record and streams the content.
 */
class DocumentController extends Controller
{
    public function download(Document $document): Response
    {
        return $this->stream($document, 'attachment');
    }

    public function preview(Document $document): Response
    {
        abort_unless($document->isPreviewable(), 404);

        return $this->stream($document, 'inline');
    }

    private function stream(Document $document, string $disposition): Response
    {
        abort_unless($this->isSafePath($document->path), 404);

        $disk = Storage::disk($document->disk);

        try {
            abort_unless($disk->exists($document->path), 404);
        } catch (Throwable) {
            abort(404);
        }

        return $disk->response(
            $document->path,
            $document->original_filename,
            [
                'Content-Type' => $document->mime_type,
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store, max-age=0',
                'Referrer-Policy' => 'no-referrer',
            ],
            $disposition,
        );
    }

    /**
     * Only paths inside the configured document directory are ever served.
     * This rejects traversal attempts before the filesystem is touched.
     */
    private function isSafePath(string $path): bool
    {
        $normalized = str_replace('\\', '/', $path);
        $directory = trim((string) config('property.documents.path'), '/').'/';

        return ! str_contains($normalized, '..')
            && ! str_starts_with($normalized, '/')
            && str_starts_with($normalized, $directory);
    }
}
