<?php

namespace App\Services\Image;

use Illuminate\Support\Facades\File;

class LegacyArtworkMigrator
{
    public const string LEGACY_DIR = 'img/storage';

    public function pendingCount(): int
    {
        return self::hasLegacyDirectory() ? count(File::allFiles(self::legacyDirectory(), true)) : 0;
    }

    /**
     * List the legacy files the images disk does not have yet.
     *
     * @return list<string>
     */
    public function pendingKeys(): array
    {
        if (!self::hasLegacyDirectory()) {
            return [];
        }

        $disk = ImageStorage::disk();
        $keys = [];

        foreach (File::allFiles(self::legacyDirectory(), true) as $file) {
            $key = $file->getRelativePathname();

            if (!$disk->exists($key)) {
                $keys[] = $key;
            }
        }

        return $keys;
    }

    /**
     * Copy every legacy image onto the configured disk, removing the originals as they land.
     *
     * @return bool Whether every image made it across.
     */
    public function migrate(): bool
    {
        if (!self::hasLegacyDirectory()) {
            return true;
        }

        $disk = ImageStorage::disk();
        $migrated = true;

        foreach (File::allFiles(self::legacyDirectory()) as $file) {
            $key = $file->getRelativePathname();
            $stored = $disk->exists($key) || $disk->put($key, File::get($file->getPathname())) !== false;

            $migrated = $stored && File::delete($file->getPathname()) && $migrated;
        }

        if ($migrated) {
            File::deleteDirectory(self::legacyDirectory());
        }

        return $migrated;
    }

    /**
     * Copy every legacy image onto the configured disk, keeping the originals in place.
     *
     * @return array{copied: int, skipped: int, failed: int}
     */
    public function copy(): array
    {
        $counts = ['copied' => 0, 'skipped' => 0, 'failed' => 0];

        if (!self::hasLegacyDirectory()) {
            return $counts;
        }

        $disk = ImageStorage::disk();

        foreach (File::allFiles(self::legacyDirectory(), true) as $file) {
            $key = $file->getRelativePathname();

            if ($disk->exists($key)) {
                $counts['skipped']++;
                continue;
            }

            if ($disk->put($key, File::get($file->getPathname())) === false) {
                $counts['failed']++;
                continue;
            }

            $counts['copied']++;
        }

        return $counts;
    }

    public static function hasLegacyDirectory(): bool
    {
        return File::isDirectory(self::legacyDirectory());
    }

    public static function legacyDirectory(): string
    {
        return public_path(self::LEGACY_DIR);
    }
}
