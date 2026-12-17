<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

class PublicMedia
{
    private const ALLOWED_EXTENSIONS = ['png', 'jpg', 'jpeg', 'webp'];

    /**
     * Normalize a stored media path or URL to a relative path on the public disk.
     */
    public static function normalizePath(?string $path): ?string
    {
        if (! is_string($path)) {
            return null;
        }

        $normalized = trim(str_replace('\\', '/', $path));
        if ($normalized === '') {
            return null;
        }

        if (filter_var($normalized, FILTER_VALIDATE_URL)) {
            $normalized = (string) parse_url($normalized, PHP_URL_PATH);
        }

        $normalized = ltrim($normalized, '/');
        $normalized = preg_replace('#^(?:public/)?storage/app/public/#i', '', $normalized);
        $normalized = preg_replace('#^(?:public/)?storage/#i', '', (string) $normalized);

        return $normalized !== '' ? $normalized : null;
    }

    /**
     * Check whether a media path points to an existing supported image on the public disk.
     */
    public static function exists(?string $path): bool
    {
        $normalized = self::normalizePath($path);
        if ($normalized === null) {
            return false;
        }

        $extension = strtolower(pathinfo($normalized, PATHINFO_EXTENSION));
        if (! in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            return false;
        }

        return Storage::disk('public')->exists($normalized);
    }

    /**
     * Resolve the public URL for an existing image, or null when missing/unsupported.
     */
    public static function url(?string $path): ?string
    {
        $normalized = self::normalizePath($path);
        if ($normalized === null || ! self::exists($normalized)) {
            return null;
        }

        return Storage::disk('public')->url($normalized);
    }
}
