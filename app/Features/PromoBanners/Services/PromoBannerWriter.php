<?php

namespace App\Features\PromoBanners\Services;

use App\Features\PromoBanners\Values\Banner;
use App\Models\Setting;
use Illuminate\Support\Str;

class PromoBannerWriter
{
    public function __construct(
        private readonly PromoBannerRepository $repository,
        private readonly PromoBannerImageStore $imageStore,
    ) {}

    /**
     * Replace the whole banner list in a single setting write.
     *
     * @param array<array-key, mixed> $rows
     *
     * @return array{banners: list<array<string, mixed>>, deactivatedIds: list<string>}
     */
    public function replace(array $rows): array
    {
        $stored = $this->repository->all();
        $existingIds = [];

        foreach ($stored as $banner) {
            $existingIds[$banner->id] = true;
        }

        $banners = [];
        $usedIds = [];
        $deactivatedIds = [];
        $activePlacements = [];

        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }

            $id = self::resolveId($row['id'] ?? null, $existingIds, $usedIds);
            $usedIds[$id] = true;
            $enabled = (bool) ($row['enabled'] ?? false);

            if ($enabled) {
                $placement = (string) ($row['placement'] ?? '');

                if (isset($activePlacements[$placement])) {
                    $enabled = false;
                    $deactivatedIds[] = $id;
                } else {
                    $activePlacements[$placement] = true;
                }
            }

            $banners[] = Banner::make([
                ...$row,
                'id' => $id,
                'enabled' => $enabled,
                'image' => $this->imageStore->apply($row, 'image'),
                'qr_image' => $this->imageStore->apply($row, 'qr_image'),
            ]);
        }

        Setting::set(PromoBannerRepository::STORAGE_KEY, $banners ? self::storageRows($banners) : null);

        $this->imageStore->deleteUnreferenced(self::files($stored), self::files($banners));

        return [
            'banners' => array_map(static fn (Banner $banner): array => $banner->toArray(), $banners),
            'deactivatedIds' => $deactivatedIds,
        ];
    }

    /**
     * @param array<string, true> $existingIds
     * @param array<string, true> $usedIds
     */
    private static function resolveId(mixed $requested, array $existingIds, array $usedIds): string
    {
        if (!is_string($requested) || $requested === '') {
            return (string) Str::ulid();
        }

        if (!isset($existingIds[$requested]) || isset($usedIds[$requested])) {
            return (string) Str::ulid();
        }

        return $requested;
    }

    /**
     * @param list<Banner> $banners
     *
     * @return list<array<string, mixed>>
     */
    private static function storageRows(array $banners): array
    {
        return array_map(static fn (Banner $banner): array => $banner->toStorageArray(), $banners);
    }

    /**
     * @param list<Banner> $banners
     *
     * @return list<?string>
     */
    private static function files(array $banners): array
    {
        $files = [];

        foreach ($banners as $banner) {
            $files[] = $banner->image;
            $files[] = $banner->qrImage;
        }

        return $files;
    }
}
