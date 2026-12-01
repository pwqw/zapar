<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Support\Uri;

class PwaManifestService
{
    private const string PLACEHOLDER_HOST = 'https://your.koel.host';

    /** @var array<string, string> */
    private const array RASTER_IMAGE_MIME_TYPES = [
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'webp' => 'image/webp',
        'avif' => 'image/avif',
    ];

    /** @return array<mixed> */
    public function getAppManifest(): array
    {
        return $this->buildManifest((string) koel_branding('name'), base_url());
    }

    /** @return array<mixed> */
    public function getRemoteManifest(): array
    {
        return $this->buildManifest(__('app.remote_controller_title', [
            'brand' => koel_branding('name'),
        ]), base_url() . 'remote');
    }

    public function removeUncustomizedLegacyFiles(): void
    {
        foreach (['manifest.json', 'manifest-remote.json'] as $file) {
            $path = public_path($file);

            if (self::stillPointsAtPlaceholderHost($path)) {
                File::delete($path);
            }
        }
    }

    /** @return array<mixed> */
    private function buildManifest(string $name, string $startUrl): array
    {
        return [
            'name' => $name,
            'start_url' => $startUrl,
            'display' => 'standalone',
            'orientation' => 'portrait',
            'icons' => [self::buildIcon()],
            'background_color' => koel_branding('accent_color') ?: '#111111',
            'description' => koel_branding('description') ?: __('app.personal_audio_streaming_service'),
            'theme_color' => koel_branding('accent_color') ?: '#111111',
        ];
    }

    /** @return array{src: string, sizes: string, type: string} */
    private static function buildIcon(): array
    {
        $logo = koel_branding('logo');

        if (is_string($logo)) {
            $extension = strtolower(Str::afterLast(Uri::of($logo)->path(), '.'));
            $mimeType = self::RASTER_IMAGE_MIME_TYPES[$extension] ?? null;

            if ($mimeType) {
                return [
                    'src' => $logo,
                    'sizes' => '192x192',
                    'type' => $mimeType,
                ];
            }
        }

        return [
            'src' => static_url('img/icon.png'),
            'sizes' => '192x192',
            'type' => 'image/png',
        ];
    }

    private static function stillPointsAtPlaceholderHost(string $path): bool
    {
        if (!File::isFile($path)) {
            return false;
        }

        $startUrl = rescue(static fn () => json_decode(File::get($path), true)['start_url'] ?? null, report: false);

        return is_string($startUrl) && str_starts_with($startUrl, self::PLACEHOLDER_HOST);
    }
}
