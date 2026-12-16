<?php

namespace App\Support;

class MediaUrl
{
    /**
     * Resolve tenant-safe relative `/storage/...` paths (or preserve full CDN/external URLs)
     * so white-label portals load media from their active tenant origin without leaking
     * any central API hostname.
     */
    public static function url(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        $trimmed = trim($path);
        if ($trimmed === '') {
            return null;
        }

        if (str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://') || str_starts_with($trimmed, '//')) {
            return $trimmed;
        }

        $clean = ltrim($trimmed, '/');
        if (str_starts_with($clean, 'uploads/') || str_starts_with($clean, 'storage/')) {
            return '/'.$clean;
        }

        return '/storage/'.$clean;
    }
}
