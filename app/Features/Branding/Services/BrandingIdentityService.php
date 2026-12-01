<?php

namespace App\Features\Branding\Services;

use App\Models\Organization;
use App\Models\Setting;
use App\Services\SettingService;
use App\Values\ImageWritingConfig;
use Illuminate\Support\Str;
use Illuminate\Support\Uri;

class BrandingIdentityService
{
    private const string SETTING_KEY = 'branding';

    private const array FAVICON_TYPES = [
        'ico' => 'image/x-icon',
        'png' => 'image/png',
        'svg' => 'image/svg+xml',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'webp' => 'image/webp',
    ];

    public function __construct(
        private readonly BrandingImageStore $imageStore,
        private readonly SettingService $settingService,
    ) {}

    /**
     * @return array{
     *     name: string,
     *     description: string,
     *     logo: ?string,
     *     cover: ?string,
     *     favicon: string,
     *     favicon_type: string,
     *     share_image: string,
     *     accent_color: ?string,
     *     has_custom: array{logo: bool, cover: bool, favicon: bool, share_image: bool},
     * }
     */
    public function resolved(): array
    {
        $stored = $this->stored();
        $branding = $this->settingService->getBranding(Organization::default());

        $favicon = $branding->favicon ?? $branding->logo ?? static_url('img/favicon.ico');
        $shareImage = $branding->shareImage ?? $branding->logo ?? static_url('img/icon.png');

        return [
            'name' => $branding->name,
            'description' => self::storedString($stored, 'description') ?? (string) __('app.tagline'),
            'logo' => $branding->logo,
            'cover' => $branding->cover,
            'favicon' => $favicon,
            'favicon_type' => self::faviconType($favicon),
            'share_image' => $shareImage,
            'accent_color' => $branding->accentColor,
            'has_custom' => [
                'logo' => self::storedString($stored, 'logo') !== null,
                'cover' => self::storedString($stored, 'cover') !== null,
                'favicon' => self::storedString($stored, 'favicon') !== null,
                'share_image' => self::storedString($stored, 'share_image') !== null,
            ],
        ];
    }

    public function isCustomized(): bool
    {
        $identity = $this->resolved();

        $indicators = [
            $identity['name'] !== (string) config('app.name'),
            $identity['description'] !== (string) __('app.tagline'),
            $identity['has_custom']['logo'],
            $identity['has_custom']['favicon'],
            $identity['has_custom']['share_image'],
        ];

        return in_array(true, $indicators, true);
    }

    /** @param array<string, mixed> $validated */
    public function store(array $validated): void
    {
        $data = $this->stored();

        foreach (['name', 'description', 'accent_color'] as $field) {
            self::applyText($data, $validated, $field);
        }

        $this->imageStore->applyRasterImage($data, $validated, 'logo');
        $this->imageStore->applyRasterImage($data, $validated, 'cover');
        $this->imageStore->applyFavicon($data, $validated);
        $this->imageStore->applyRasterImage($data, $validated, 'share_image', ImageWritingConfig::make(maxWidth: 1200));

        Setting::set(self::SETTING_KEY, $data ?: null, Organization::default());
    }

    /** @return array<string, mixed> */
    private function stored(): array
    {
        $stored = Setting::get(self::SETTING_KEY, Organization::default());

        return is_array($stored) ? $stored : [];
    }

    /** @param array<string, mixed> $stored */
    private static function storedString(array $stored, string $key): ?string
    {
        $value = $stored[$key] ?? null;

        return is_string($value) && trim($value) !== '' ? $value : null;
    }

    private static function faviconType(string $url): string
    {
        $extension = Str::lower(pathinfo(Uri::of($url)->path(), PATHINFO_EXTENSION));

        return self::FAVICON_TYPES[$extension] ?? 'image/x-icon';
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, mixed> $validated
     */
    private static function applyText(array &$data, array $validated, string $field): void
    {
        if (!array_key_exists($field, $validated)) {
            return;
        }

        $value = $validated[$field];

        if (!is_string($value) || trim($value) === '') {
            unset($data[$field]);

            return;
        }

        $data[$field] = $value;
    }
}
