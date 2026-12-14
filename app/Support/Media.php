<?php

namespace App\Support;

use Cloudinary\Cloudinary;
use Illuminate\Support\Facades\Storage;

class Media
{
    public static function diskName(): string
    {
        return (string) config('filesystems.media', 'public');
    }

    public static function relativePath(?string $path): ?string
    {
        if ($path === null || trim($path) === '') {
            return null;
        }
        $path = ltrim(str_replace('\\', '/', trim($path)), '/');
        $path = preg_replace('#^(?:(?:public/)?storage/app/public/|(?:public/)?storage/)#i', '', $path);
        if ($path === '' || preg_match('#(^|/)\.\.(/|$)#', $path) || str_contains($path, "\0")) {
            return null;
        }

        return $path;
    }

    public static function url(?string $path): ?string
    {
        if ($path === null || trim($path) === '') {
            return null;
        }
        if (filter_var($path, FILTER_VALIDATE_URL)) {
            return in_array(strtolower(parse_url($path, PHP_URL_SCHEME)), ['http', 'https'], true) ? $path : null;
        }
        $relative = self::relativePath($path);
        if ($relative === null) {
            return null;
        }
        $disk = self::diskName();
        if (config("filesystems.disks.$disk.driver") === 'cloudinary') {
            // The package's getUrl() makes an Admin API call. Build image URLs locally.
            // The adapter uploads image "products/a.png" with public_id "products/a".
            $cloudinary = new Cloudinary(config("filesystems.disks.$disk.url"));
            $cloudinary->configuration->url->secure(true);

            return (string) $cloudinary->image($relative)->toUrl();
        }

        return url(Storage::disk($disk)->url($relative));
    }

    public static function delete(?string $path): void
    {
        // Absolute external URLs are not owned by this application's disk.
        if ($path === null || filter_var($path, FILTER_VALIDATE_URL)) {
            return;
        }
        $relative = self::relativePath($path);
        if ($relative !== null) {
            Storage::disk(self::diskName())->delete($relative);
        }
    }
}
