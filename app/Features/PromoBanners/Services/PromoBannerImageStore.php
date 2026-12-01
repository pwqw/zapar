<?php

namespace App\Features\PromoBanners\Services;

use App\Services\Image\ImageStorage;
use App\Services\Image\ImageWriter;
use Illuminate\Support\Str;

class PromoBannerImageStore
{
    private const string FILE_PREFIX = 'banner-';

    public function __construct(
        private readonly ImageStorage $imageStorage,
        private readonly ImageWriter $imageWriter,
    ) {}

    /**
     * Turn the image field of a request row into the file name to persist: a data URL is
     * stored, an existing file name is kept, and an empty value removes the image.
     *
     * @param array<array-key, mixed> $row
     */
    public function apply(array $row, string $field): ?string
    {
        $value = $row[$field] ?? null;

        if (!is_string($value) || $value === '') {
            return null;
        }

        if (!str_starts_with($value, 'data:')) {
            return $value;
        }

        return $this->imageStorage->storeImage($value, null, $this->fileName());
    }

    /**
     * Delete the files that the previous rows owned and the new rows no longer reference.
     *
     * @param list<?string> $previousFiles
     * @param list<?string> $currentFiles
     */
    public function deleteUnreferenced(array $previousFiles, array $currentFiles): void
    {
        $previous = array_filter($previousFiles, static fn (?string $file): bool => $file !== null && $file !== '');
        $current = array_filter($currentFiles, static fn (?string $file): bool => $file !== null && $file !== '');

        $this->imageStorage->delete(array_values(array_diff($previous, $current)));
    }

    private function fileName(): string
    {
        return sprintf('%s%s.%s', self::FILE_PREFIX, (string) Str::ulid(), $this->imageWriter->format());
    }
}
