<?php

namespace App\Branding;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BrandAssets
{
    public const DISK = 'public';

    public const CENTRAL_DIRECTORY = 'branding/central';

    /**
     * Store an uploaded branding file under a server-generated name.
     */
    public function store(UploadedFile $file, string $directory): string
    {
        $inspected = $this->inspect($file);

        if ($inspected === null) {
            throw ValidationException::withMessages([
                'file' => 'Upload a PNG, JPG, WebP, or ICO image.',
            ]);
        }

        $filename = Str::uuid()->toString().'.'.$inspected['extension'];
        $path = trim($directory, '/').'/'.$filename;

        Storage::disk(self::DISK)->put($path, file_get_contents($file->getRealPath()) ?: '');

        return $path;
    }

    /**
     * Delete a previously stored branding file when the path is safe.
     */
    public function delete(?string $path): void
    {
        if (! $this->isSafePath($path)) {
            return;
        }

        Storage::disk(self::DISK)->delete($path);
    }

    /**
     * Stream a stored branding file with a trusted content type.
     */
    public function response(string $path): StreamedResponse
    {
        abort_unless($this->isSafePath($path) && Storage::disk(self::DISK)->exists($path), 404);

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mime = match ($extension) {
            'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            'ico' => 'image/x-icon',
            default => abort(404),
        };

        return Storage::disk(self::DISK)->response($path, basename($path), [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Content-Disposition' => 'inline; filename="'.basename($path).'"',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    /**
     * Inspect file contents and return the detected image type.
     *
     * @return array{extension: string, mime: string, width: int, height: int}|null
     */
    public function inspect(UploadedFile $file): ?array
    {
        $path = $file->getRealPath();

        if (! is_string($path) || $path === '' || ! is_readable($path)) {
            return null;
        }

        $bytes = file_get_contents($path, false, null, 0, 32);

        if (! is_string($bytes) || $bytes === '') {
            return null;
        }

        if ($this->looksLikeRejectedPayload($bytes)) {
            return null;
        }

        if (str_starts_with($bytes, "\x89PNG\r\n\x1a\n")) {
            return $this->raster($path, 'png', 'image/png');
        }

        if (str_starts_with($bytes, "\xFF\xD8\xFF")) {
            return $this->raster($path, 'jpg', 'image/jpeg');
        }

        if (str_starts_with($bytes, 'RIFF') && substr($bytes, 8, 4) === 'WEBP') {
            return $this->raster($path, 'webp', 'image/webp');
        }

        if (str_starts_with($bytes, "\x00\x00\x01\x00")) {
            return $this->icon($path);
        }

        return null;
    }

    /**
     * Determine whether a stored path stays inside the branding directory.
     */
    public function isSafePath(?string $path): bool
    {
        if (! is_string($path) || $path === '' || str_contains($path, '..') || str_contains($path, '\\')) {
            return false;
        }

        return (bool) preg_match('#^branding/(central|workspaces/[0-9]+)/[0-9a-f-]{36}\.(png|jpg|jpeg|webp|ico)$#', $path);
    }

    /**
     * Workspace logo directory for the current tenant.
     */
    public function workspaceDirectory(int $teamId): string
    {
        return 'branding/workspaces/'.$teamId;
    }

    /**
     * Reject SVG, HTML, and PHP payloads even when the filename looks safe.
     */
    private function looksLikeRejectedPayload(string $bytes): bool
    {
        $trimmed = ltrim($bytes);

        return str_starts_with($trimmed, '<')
            || str_starts_with($trimmed, '<?')
            || str_starts_with(strtolower($trimmed), '<!doctype')
            || str_contains(strtolower($bytes), '<svg');
    }

    /**
     * Read raster dimensions with getimagesize.
     *
     * @return array{extension: string, mime: string, width: int, height: int}|null
     */
    private function raster(string $path, string $extension, string $mime): ?array
    {
        $size = @getimagesize($path);

        if ($size === false || $size[0] < 1 || $size[1] < 1) {
            return null;
        }

        return [
            'extension' => $extension,
            'mime' => $mime,
            'width' => (int) $size[0],
            'height' => (int) $size[1],
        ];
    }

    /**
     * Read ICO dimensions from the ICONDIR header.
     *
     * @return array{extension: string, mime: string, width: int, height: int}|null
     */
    private function icon(string $path): ?array
    {
        $header = file_get_contents($path, false, null, 0, 8);

        if (! is_string($header) || strlen($header) < 6 || ! str_starts_with($header, "\x00\x00\x01\x00")) {
            return null;
        }

        $count = unpack('v', substr($header, 4, 2))[1] ?? 0;

        if ($count < 1) {
            return null;
        }

        $entry = file_get_contents($path, false, null, 6, 8);

        if (! is_string($entry) || strlen($entry) < 2) {
            return null;
        }

        $width = ord($entry[0]);
        $height = ord($entry[1]);

        return [
            'extension' => 'ico',
            'mime' => 'image/x-icon',
            'width' => $width === 0 ? 256 : $width,
            'height' => $height === 0 ? 256 : $height,
        ];
    }
}
