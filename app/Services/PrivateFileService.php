<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrivateFileService
{
    public static function isSafeStoragePath(?string $path): bool
    {
        if (
            ! is_string($path)
            || $path === ''
            || str_contains($path, "\0")
            || str_contains($path, '\\')
            || str_starts_with($path, '/')
            || preg_match('/^[A-Za-z]:/', $path) === 1
            || parse_url($path, PHP_URL_SCHEME) !== null
        ) {
            return false;
        }

        foreach (explode('/', $path) as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                return false;
            }
        }

        return true;
    }

    public static function sanitizeFilename(?string $filename, string $fallback = 'file'): string
    {
        $clean = basename(str_replace('\\', '/', (string) $filename));
        $clean = preg_replace('/[\x00-\x1F\x7F]/u', '', $clean) ?? '';

        if ($clean === '' || $clean === '.' || $clean === '..') {
            return $fallback;
        }

        return mb_substr($clean, 0, 255);
    }

    public function download(
        ?string $storagePath,
        ?string $originalFilename,
        string $fallbackName = 'file',
        string $notFoundMessage = 'File tidak ditemukan.',
    ): StreamedResponse {
        if (! self::isSafeStoragePath($storagePath)) {
            abort(404, $notFoundMessage);
        }

        $disk = Storage::disk('private');

        if (! $disk->exists($storagePath)) {
            abort(404, $notFoundMessage);
        }

        return $disk->download(
            $storagePath,
            self::sanitizeFilename($originalFilename, $fallbackName),
            [
                'X-Content-Type-Options' => 'nosniff',
            ],
        );
    }

    /**
     * @param  list<string>  $allowedMimeTypes
     */
    public function previewImage(
        ?string $storagePath,
        ?string $mimeType,
        ?string $originalFilename,
        array $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/webp'],
        string $notFoundMessage = 'File tidak ditemukan.',
    ): StreamedResponse {
        if (! self::isSafeStoragePath($storagePath)) {
            abort(404, $notFoundMessage);
        }

        $normalizedMime = strtolower((string) $mimeType);

        if (! in_array($normalizedMime, $allowedMimeTypes, true)) {
            abort(415, 'Jenis file ini tidak dapat ditampilkan sebagai pratinjau gambar.');
        }

        $disk = Storage::disk('private');

        if (! $disk->exists($storagePath)) {
            abort(404, $notFoundMessage);
        }

        return $disk->response(
            $storagePath,
            self::sanitizeFilename($originalFilename, 'preview'),
            [
                'Content-Type' => $normalizedMime,
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store',
            ],
            'inline',
        );
    }
}
