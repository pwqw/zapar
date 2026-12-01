<?php

namespace App\Features\Branding\Services;

use App\Helpers\Ulid;
use App\Services\Image\ImageStorage;
use App\Values\ImageWritingConfig;
use RuntimeException;

class BrandingImageStore
{
    public function __construct(
        private readonly ImageStorage $imageStorage,
    ) {}

    /**
     * @param array<string, mixed> $data
     * @param array<string, mixed> $validated
     */
    public function applyRasterImage(
        array &$data,
        array $validated,
        string $field,
        ?ImageWritingConfig $config = null,
    ): void {
        if (!array_key_exists($field, $validated)) {
            return;
        }

        $value = $validated[$field];

        if (!is_string($value) || $value === '') {
            unset($data[$field]);

            return;
        }

        if (!str_starts_with($value, 'data:')) {
            return;
        }

        $data[$field] = $this->imageStorage->storeImage($value, $config);
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, mixed> $validated
     */
    public function applyFavicon(array &$data, array $validated): void
    {
        if (!array_key_exists('favicon', $validated)) {
            return;
        }

        $value = $validated['favicon'];

        if (!is_string($value) || $value === '') {
            unset($data['favicon']);

            return;
        }

        if (!str_starts_with($value, 'data:')) {
            return;
        }

        $data['favicon'] = $this->storeRawFavicon($value);
    }

    private function storeRawFavicon(string $dataUrl): string
    {
        $encoded = (string) preg_replace('/^data:image\/[A-Za-z0-9.+-]+;base64,/', '', $dataUrl);
        $bytes = base64_decode($encoded, true);

        throw_if($bytes === false, RuntimeException::class, 'Failed to decode the favicon data.');

        $extension = self::faviconExtension((string) $bytes);
        $fileName = sprintf('favicon-%s.%s', Ulid::generate(), $extension);

        throw_if(
            $this->imageStorage->disk()->put($fileName, (string) $bytes) === false,
            RuntimeException::class,
            sprintf('Failed to store favicon %s', $fileName),
        );

        return $fileName;
    }

    private static function faviconExtension(string $bytes): string
    {
        return str_starts_with($bytes, "\x00\x00\x01\x00") ? 'ico' : 'png';
    }
}
