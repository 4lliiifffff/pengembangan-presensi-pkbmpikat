<?php

namespace App\Support;

class Branding
{
    public static function name(): string
    {
        return (string) config('branding.name', 'PKBM Pintar Berbakat');
    }

    public static function shortName(): string
    {
        return (string) config('branding.short_name', 'PKBM Pikat');
    }

    public static function city(): string
    {
        return (string) config('branding.city', 'Bandung');
    }

    public static function address(): string
    {
        return (string) config('branding.address', 'Bandung, Jawa Barat');
    }

    public static function faviconPath(): string
    {
        $configured = ltrim((string) config('branding.favicon_path', 'assets/img/Logo.jpeg'), '/');

        return $configured !== '' ? $configured : 'assets/img/Logo.jpeg';
    }

    public static function logoPath(): string
    {
        $configured = ltrim((string) config('branding.logo_path', 'assets/img/Logo.jpeg'), '/');

        return $configured !== '' ? $configured : 'assets/img/Logo.jpeg';
    }

    public static function faviconUrl(): string
    {
        return self::versionedAssetUrl(self::faviconPath());
    }

    public static function logoUrl(): string
    {
        return self::versionedAssetUrl(self::logoPath());
    }

    public static function faviconMimeType(): string
    {
        $ext = strtolower(pathinfo(self::faviconPath(), PATHINFO_EXTENSION));

        return match ($ext) {
            'ico' => 'image/x-icon',
            'png' => 'image/png',
            'svg' => 'image/svg+xml',
            'webp' => 'image/webp',
            default => 'image/jpeg',
        };
    }

    private static function versionedAssetUrl(string $relativePath): string
    {
        $url = asset($relativePath);
        $fullPath = public_path($relativePath);

        if (is_file($fullPath)) {
            $mtime = @filemtime($fullPath);
            if ($mtime) {
                return $url.'?v='.$mtime;
            }
        }

        return $url;
    }
}
