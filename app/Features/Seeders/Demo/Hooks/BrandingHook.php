<?php

namespace App\Features\Seeders\Demo\Hooks;

use App\Features\Seeders\Demo\Contracts\DemoFeatureHook;
use App\Models\Organization;
use App\Models\Setting;
use App\Services\Image\ImageStorage;
use App\Services\Image\ImageWriter;
use App\Settings\SettingGroupRegistry;
use App\Values\ImageWritingConfig;
use Illuminate\Support\Facades\File;
use RuntimeException;

/**
 * Seeds the demo branding identity.
 *
 * The branding group only accepts data URLs, so the files are written to the image disk under
 * fixed names and the stored setting points at those names directly, keeping every run
 * byte-for-byte and path-for-path reproducible.
 */
final class BrandingHook implements DemoFeatureHook
{
    private const string SETTING_GROUP = 'branding-identity';

    private const string DEMO_NAME = 'Zapar Demo';

    private const string DEMO_DIRECTORY = 'demo/branding';

    private const string LOGO_ASSET = 'public/img/icon.png';

    private const string FAVICON_ASSET = 'public/img/favicon.ico';

    private const string COVER_ASSET = 'resources/assets/img/themes/bg-dawn.jpg';

    public function __construct(
        private readonly SettingGroupRegistry $settingGroupRegistry,
        private readonly ImageStorage $imageStorage,
        private readonly ImageWriter $imageWriter,
        #[\Illuminate\Container\Attributes\Config('filesystems.disks.images.driver')]
        private readonly string $imageStorageDriver = 'local',
        #[\Illuminate\Container\Attributes\Config('filesystems.disks.images.root')]
        private readonly ?string $imageStorageRoot = null,
    ) {}

    public function isAvailable(): bool
    {
        return array_key_exists(self::SETTING_GROUP, $this->settingGroupRegistry->all());
    }

    public function seed(): void
    {
        if (
            $this->imageStorageDriver === 'local'
            && is_string($this->imageStorageRoot)
            && (!is_dir($this->imageStorageRoot) || !is_writable($this->imageStorageRoot))
        ) {
            throw new RuntimeException(sprintf(
                'Demo branding images directory is not writable: %s',
                $this->imageStorageRoot,
            ));
        }

        self::removeStoredDemoImages();

        $logo = $this->imageStorage->storeImage(
            self::dataUrl(base_path(self::LOGO_ASSET)),
            null,
            $this->imageFileName('logo'),
        );

        $cover = $this->imageStorage->storeImage(
            self::dataUrl(base_path(self::COVER_ASSET)),
            null,
            $this->imageFileName('cover'),
        );

        $favicon = self::storeFavicon();

        $shareImage = $this->imageStorage->storeImage(
            self::dataUrl(base_path(self::COVER_ASSET)),
            ImageWritingConfig::make(maxWidth: 1200),
            $this->imageFileName('share-image'),
        );

        self::pruneLegacyDemoImages([$logo, $cover, $favicon, $shareImage]);

        Setting::set(
            'branding',
            [
                'name' => self::DEMO_NAME,
                'logo' => $logo,
                'cover' => $cover,
                'favicon' => $favicon,
                'share_image' => $shareImage,
            ],
            Organization::default(),
        );
    }

    public function seededMessage(): string
    {
        return 'Branding: seeded demo identity';
    }

    private function imageFileName(string $baseName): string
    {
        return sprintf('%s/%s.%s', self::DEMO_DIRECTORY, $baseName, $this->imageWriter->format());
    }

    private static function removeStoredDemoImages(): void
    {
        $disk = ImageStorage::disk();
        $storedImages = $disk->files(self::DEMO_DIRECTORY);

        if (!$storedImages) {
            return;
        }

        $disk->delete($storedImages);
    }

    /**
     * Drops files left by earlier runs that used generated names, identified by their content.
     *
     * @param list<string> $seededImages
     */
    private static function pruneLegacyDemoImages(array $seededImages): void
    {
        $disk = ImageStorage::disk();
        $seededHashes = array_map(static fn (string $fileName): string => hash(
            'sha256',
            (string) $disk->get($fileName),
        ), $seededImages);

        $legacyImages = array_filter(
            $disk->allFiles(),
            static fn (string $fileName): bool => (
                !in_array($fileName, $seededImages, true)
                && in_array(hash('sha256', (string) $disk->get($fileName)), $seededHashes, true)
            ),
        );

        if (!$legacyImages) {
            return;
        }

        $disk->delete(array_values($legacyImages));
    }

    private static function storeFavicon(): string
    {
        $fileName = self::DEMO_DIRECTORY . '/favicon.ico';
        $contents = File::get(base_path(self::FAVICON_ASSET));

        throw_if(
            ImageStorage::disk()->put($fileName, $contents) === false,
            RuntimeException::class,
            sprintf('Failed to store demo favicon %s', $fileName),
        );

        return $fileName;
    }

    private static function dataUrl(string $path): string
    {
        throw_unless(
            File::isReadable($path),
            RuntimeException::class,
            sprintf('Demo branding asset %s is not readable.', $path),
        );

        $mimeType = File::mimeType($path) ?: 'application/octet-stream';

        return sprintf('data:%s;base64,%s', $mimeType, base64_encode(File::get($path)));
    }
}
